
-- CIS 344 - Pharmacy Portal 2.0
-- procedures_views_triggers.sql : views, stored procedures, triggers.
-- Run AFTER schema.sql. Works in the phpMyAdmin SQL tab (DELIMITER is supported).

USE pharmacy_portal_db;


-- VIEW 1: MedicationInventoryView
-- Every medication with its current stock. LEFT JOIN so a medication
-- with no inventory row still appears (with 0 in stock).
-- Used by PharmacyDatabase::medicationInventory().

CREATE OR REPLACE VIEW MedicationInventoryView AS
SELECT m.medicationId,
       m.medicationName,
       m.dosage,
       m.manufacturer,
       COALESCE(i.quantityAvailable, 0) AS quantityAvailable
FROM Medications AS m
LEFT JOIN Inventory AS i ON i.medicationId = m.medicationId;


-- VIEW 2: PatientPrescriptionSummaryView
-- each patient's prescriptions with the medication name (Users JOIN
-- prescriptions JOIN Medications).

CREATE OR REPLACE VIEW PatientPrescriptionSummaryView AS
SELECT p.prescriptionId,
       u.userId,
       u.userName,
       m.medicationName,
       p.prescribedDate,
       p.quantity,
       p.refillCount
FROM Prescriptions AS p
INNER JOIN Users       AS u ON u.userId = p.userId
INNER JOIN Medications AS m ON m.medicationId = p.medicationId
WHERE u.userType = 'patient';

DELIMITER $$


-- TRIGGERS: inventory integrity rule
-- rule: Inventory.quantityAvailable can never be negative.
-- checked on INSERT and on UPDATE with a clear error message.
-- (The CHECK constraint is a second safety net.)
-- stock is NOT touched when a prescription is created; it only goes
-- down when ProcessSale records a sale.

DROP TRIGGER IF EXISTS trg_inventory_before_insert $$
CREATE TRIGGER trg_inventory_before_insert
BEFORE INSERT ON Inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Inventory error: quantityAvailable cannot be negative.';
    END IF;
END $$

DROP TRIGGER IF EXISTS trg_inventory_before_update $$
CREATE TRIGGER trg_inventory_before_update
BEFORE UPDATE ON Inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Inventory error: quantityAvailable cannot be negative.';
    END IF;
    SET NEW.lastUpdated = NOW();
END $$


-- PROCEDURE: ProcessSale(prescriptionId, quantitySold)
-- 1. validates quantitySold > 0 and that the prescription exists.
-- 2. locks the medication's inventory row (FOR UPDATE) and checks stock.
-- 3. In ONE transaction: inserts the Sales row and subtracts the stock.
-- 4. any error -> ROLLBACK, then the error is re-raised to the caller.
-- saleAmount = quantitySold * Medications.price

DROP PROCEDURE IF EXISTS ProcessSale $$
CREATE PROCEDURE ProcessSale(
    IN p_prescriptionId INT,
    IN p_quantitySold   INT
)
BEGIN
    DECLARE v_medicationId INT DEFAULT NULL;
    DECLARE v_price        DECIMAL(8,2) DEFAULT NULL;
    DECLARE v_available    INT DEFAULT NULL;
    DECLARE v_message      VARCHAR(255);

    -- if anything fails, undo everything and pass the error up.
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_quantitySold IS NULL OR p_quantitySold <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Quantity sold must be a positive whole number.';
    END IF;

    START TRANSACTION;

    SELECT p.medicationId, m.price
      INTO v_medicationId, v_price
      FROM Prescriptions AS p
      INNER JOIN Medications AS m ON m.medicationId = p.medicationId
     WHERE p.prescriptionId = p_prescriptionId;

    IF v_medicationId IS NULL THEN
        SET v_message = CONCAT('Prescription ', COALESCE(p_prescriptionId, 'NULL'), ' does not exist.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_message;
    END IF;

    -- lock this inventory row until COMMIT/ROLLBACK.
    SELECT quantityAvailable
      INTO v_available
      FROM Inventory
     WHERE medicationId = v_medicationId
       FOR UPDATE;

    IF v_available IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No inventory record exists for this medication.';
    END IF;

    IF v_available < p_quantitySold THEN
        SET v_message = CONCAT('Insufficient stock: requested ', p_quantitySold,
                               ', only ', v_available, ' available. No changes were made.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_message;
    END IF;

    INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount)
    VALUES (p_prescriptionId, NOW(), p_quantitySold, p_quantitySold * v_price);

    UPDATE Inventory
       SET quantityAvailable = quantityAvailable - p_quantitySold
     WHERE medicationId = v_medicationId;

    COMMIT;
END $$


-- PROCEDURE: AddOrUpdateUser
-- Parameters:
--   p_userId      INT          NULL  -> insert a new user
--                              value -> update that existing user
--   p_userName    VARCHAR(45)  required, must be unique
--   p_contactInfo VARCHAR(200) optional
--   p_userType    VARCHAR(20)  must be 'patient' or 'pharmacist'
--   p_resultId    OUT INT      the inserted / updated userId

DROP PROCEDURE IF EXISTS AddOrUpdateUser $$
CREATE PROCEDURE AddOrUpdateUser(
    IN  p_userId      INT,
    IN  p_userName    VARCHAR(45),
    IN  p_contactInfo VARCHAR(200),
    IN  p_userType    VARCHAR(20),
    OUT p_resultId    INT
)
BEGIN
    IF p_userName IS NULL OR TRIM(p_userName) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Username is required.';
    END IF;

    IF p_userType IS NULL OR p_userType NOT IN ('patient', 'pharmacist') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'User type must be patient or pharmacist.';
    END IF;

    IF p_userId IS NULL THEN
        -- INSERT: username must not exist yet.
        IF EXISTS (SELECT 1 FROM Users WHERE userName = TRIM(p_userName)) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'That username is already taken.';
        END IF;

        INSERT INTO Users (userName, contactInfo, userType)
        VALUES (TRIM(p_userName), p_contactInfo, p_userType);
        SET p_resultId = LAST_INSERT_ID();
    ELSE
        -- UPDATE: user must exist, and the new username can't belong to someone else.
        IF NOT EXISTS (SELECT 1 FROM Users WHERE userId = p_userId) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User to update does not exist.';
        END IF;

        IF EXISTS (SELECT 1 FROM Users
                    WHERE userName = TRIM(p_userName) AND userId <> p_userId) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'That username is already taken.';
        END IF;

        UPDATE Users
           SET userName = TRIM(p_userName),
               contactInfo = p_contactInfo,
               userType = p_userType
         WHERE userId = p_userId;
        SET p_resultId = p_userId;
    END IF;
END $$

DELIMITER ;
