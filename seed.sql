
-- CIS 344 - Pharmacy Portal 2.0
-- seed.sql : fictional demo data only (no real patients).
-- run AFTER schema.sql and procedures_views_triggers.sql.

USE pharmacy_portal_db;

INSERT INTO Users (userId, userName, contactInfo, userType) VALUES
 (1, 'jdoe',        'jdoe@example.com',        'patient'),
 (2, 'msmith',      'msmith@example.com',      'patient'),
 (3, 'alee',        'alee@example.com',        'patient'),
 (4, 'pharm_rivera','rivera@pharmacy.example', 'pharmacist'),
 (5, 'pharm_chen',  'chen@pharmacy.example',   'pharmacist');

-- price = unit price used for saleAmount (quantitySold * price)
INSERT INTO Medications (medicationId, medicationName, dosage, manufacturer, price) VALUES
 (1, 'Amoxicillin',  '500 mg', 'Generic Pharma Co.', 0.50),
 (2, 'Lisinopril',   '10 mg',  'HeartWell Labs',     0.30),
 (3, 'Metformin',    '850 mg', 'GlucoCare Inc.',     0.25),
 (4, 'Atorvastatin', '20 mg',  'StatinWorks',        0.75),
 (5, 'Albuterol',    '90 mcg', 'BreatheEasy Ltd.',  25.00);

-- mix of plenty, low, and very low stock so every feature can be demonstrated.
INSERT INTO Inventory (medicationId, quantityAvailable) VALUES
 (1, 200),   -- plenty: use for the SUCCESSFUL sale demo
 (2, 150),
 (3, 8),     -- low stock
 (4, 60),
 (5, 3);     -- very low: use for the INSUFFICIENT-STOCK demo

INSERT INTO Prescriptions
 (prescriptionId, userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount) VALUES
 (1, 1, 1, '2026-10-01 09:15:00', 'Take 1 capsule 3 times daily for 10 days', 30, 0),
 (2, 1, 2, '2026-10-20 14:00:00', 'Take 1 tablet every morning',              30, 2),
 (3, 2, 3, '2026-11-02 10:30:00', 'Take 1 tablet twice daily with meals',     60, 3),
 (4, 3, 5, '2026-11-10 16:45:00', 'Inhale 2 puffs every 4-6 hours as needed',  2, 1),
 (5, 2, 4, '2026-11-15 11:00:00', 'Take 1 tablet at bedtime',                 30, 5);

-- past sales (history only; inventory above already reflects them).
INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount) VALUES
 (1, '2026-10-01 10:00:00', 30, 15.00),
 (2, '2026-10-20 15:00:00', 30,  9.00),
 (3, '2026-11-02 11:00:00', 60, 15.00);
