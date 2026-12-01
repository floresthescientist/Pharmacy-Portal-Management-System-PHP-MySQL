
-- cis 344 - Pharmacy Portal 2.0
-- schema.sql  creates the database and the five tables.
-- run order: 1) schema.sql  2) procedures_views_triggers.sql  3) seed.sql


CREATE DATABASE IF NOT EXISTS pharmacy_portal_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE pharmacy_portal_db;

-- drop in child-to-parent order so the script can be re-run safely.
DROP TABLE IF EXISTS Sales;
DROP TABLE IF EXISTS Inventory;
DROP TABLE IF EXISTS Prescriptions;
DROP TABLE IF EXISTS Medications;
DROP TABLE IF EXISTS Users;

-- patients and pharmacists.
CREATE TABLE Users (
    userId       INT AUTO_INCREMENT PRIMARY KEY,
    userName     VARCHAR(45)  NOT NULL,
    contactInfo  VARCHAR(200),
    userType     ENUM('patient', 'pharmacist') NOT NULL,
    CONSTRAINT uq_users_username UNIQUE (userName)
) ENGINE = InnoDB;

-- medication catalog. "price" is the unit price used to calculate saleAmount:
--     saleAmount = quantitySold * Medications.price
CREATE TABLE Medications (
    medicationId    INT AUTO_INCREMENT PRIMARY KEY,
    medicationName  VARCHAR(45)  NOT NULL,
    dosage          VARCHAR(45)  NOT NULL,
    manufacturer    VARCHAR(100),
    price           DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT chk_medications_price CHECK (price >= 0)
) ENGINE = InnoDB;

CREATE TABLE Prescriptions (
    prescriptionId      INT AUTO_INCREMENT PRIMARY KEY,
    userId              INT NOT NULL,
    medicationId        INT NOT NULL,
    prescribedDate      DATETIME NOT NULL,
    dosageInstructions  VARCHAR(200),
    quantity            INT NOT NULL,
    refillCount         INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_prescriptions_user
        FOREIGN KEY (userId) REFERENCES Users(userId),
    CONSTRAINT fk_prescriptions_medication
        FOREIGN KEY (medicationId) REFERENCES Medications(medicationId),
    CONSTRAINT chk_prescriptions_quantity CHECK (quantity > 0),
    CONSTRAINT chk_prescriptions_refills  CHECK (refillCount >= 0)
) ENGINE = InnoDB;

-- one inventory row per medication (medicationId is UNIQUE).
CREATE TABLE Inventory (
    inventoryId        INT AUTO_INCREMENT PRIMARY KEY,
    medicationId       INT NOT NULL,
    quantityAvailable  INT NOT NULL DEFAULT 0,
    lastUpdated        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                       ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_inventory_medication UNIQUE (medicationId),
    CONSTRAINT fk_inventory_medication
        FOREIGN KEY (medicationId) REFERENCES Medications(medicationId),
    CONSTRAINT chk_inventory_nonnegative CHECK (quantityAvailable >= 0)
) ENGINE = InnoDB;

CREATE TABLE Sales (
    saleId          INT AUTO_INCREMENT PRIMARY KEY,
    prescriptionId  INT NOT NULL,
    saleDate        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    quantitySold    INT NOT NULL,
    saleAmount      DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_sales_prescription
        FOREIGN KEY (prescriptionId) REFERENCES Prescriptions(prescriptionId),
    CONSTRAINT chk_sales_quantity CHECK (quantitySold > 0),
    CONSTRAINT chk_sales_amount   CHECK (saleAmount >= 0)
) ENGINE = InnoDB;
