-- =====================================================================
-- CIS 344 - Pharmacy Portal 2.0
-- demo_tests.sql : run these ONE BLOCK AT A TIME in phpMyAdmin and
-- screenshot each result for the report / live demo.
-- Run on freshly seeded data (re-run schema -> procedures -> seed to reset).
-- =====================================================================
USE pharmacy_portal_db;

-- ---------- 1. Views ----------
SELECT * FROM MedicationInventoryView;
SELECT * FROM PatientPrescriptionSummaryView ORDER BY prescribedDate DESC;

-- ---------- 2. Successful sale ----------
-- Before: Amoxicillin (med 1) has 200; Sales has 3 rows.
SELECT quantityAvailable FROM Inventory WHERE medicationId = 1;
SELECT COUNT(*) AS salesRows FROM Sales;

CALL ProcessSale(1, 10);      -- prescription 1 = Amoxicillin, sell 10

-- After: inventory is 190; Sales has 4 rows; newest sale amount = 10 * 0.50 = 5.00
SELECT quantityAvailable FROM Inventory WHERE medicationId = 1;
SELECT * FROM Sales ORDER BY saleId DESC LIMIT 1;

-- ---------- 3. Failed sale (insufficient stock -> rollback) ----------
-- Albuterol (med 5) has only 3. Prescription 4 is Albuterol.
SELECT quantityAvailable FROM Inventory WHERE medicationId = 5;
SELECT COUNT(*) AS salesRows FROM Sales;

CALL ProcessSale(4, 50);      -- EXPECTED ERROR: Insufficient stock ...

-- After: still 3 in stock and the same number of Sales rows (nothing changed).
SELECT quantityAvailable FROM Inventory WHERE medicationId = 5;
SELECT COUNT(*) AS salesRows FROM Sales;

-- Other ProcessSale errors:
CALL ProcessSale(999, 1);     -- EXPECTED ERROR: Prescription 999 does not exist.
CALL ProcessSale(1, 0);       -- EXPECTED ERROR: Quantity sold must be positive.

-- ---------- 4. Trigger: negative inventory is rejected ----------
UPDATE Inventory SET quantityAvailable = -5 WHERE medicationId = 2;
-- EXPECTED ERROR: Inventory error: quantityAvailable cannot be negative.
SELECT quantityAvailable FROM Inventory WHERE medicationId = 2;   -- unchanged (150)

-- ---------- 5. AddOrUpdateUser ----------
-- Insert a new user (p_userId = NULL):
CALL AddOrUpdateUser(NULL, 'tgarcia', 'tgarcia@example.com', 'patient', @newId);
SELECT @newId AS newUserId;
SELECT * FROM Users WHERE userId = @newId;

-- Update that user's contact info:
CALL AddOrUpdateUser(@newId, 'tgarcia', 'tina.garcia@example.com', 'patient', @updatedId);
SELECT * FROM Users WHERE userId = @updatedId;

-- Rejections:
CALL AddOrUpdateUser(NULL, 'jdoe', 'x@example.com', 'patient', @x);    -- EXPECTED ERROR: username taken
CALL AddOrUpdateUser(NULL, 'newguy', 'x@example.com', 'doctor', @x);   -- EXPECTED ERROR: bad user type
