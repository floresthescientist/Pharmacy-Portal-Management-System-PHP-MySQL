<?php
/**
 * CIS 344 — Pharmacy Portal 2.0 (STUDENT STARTER)
 * Database access layer. Complete the marked TODO methods.
 * Expected tables: Users, Medications, Prescriptions, Inventory, Sales.
 * Expected view: MedicationInventoryView.
 * Uses the schema from the project handout; no real patient information.
 */
class PharmacyDatabase
{
    private mysqli $connection;

    public function __construct()
    {
        // Set these environment variables, or replace the defaults locally.
        // Never commit real credentials to a public repository.
        $host = getenv('PHARMACY_DB_HOST') ?: '127.0.0.1';
        $port = (int) (getenv('PHARMACY_DB_PORT') ?: 3306);
        $name = getenv('PHARMACY_DB_NAME') ?: 'pharmacy_portal_db';
        $user = getenv('PHARMACY_DB_USER') ?: 'root';
        $password = getenv('PHARMACY_DB_PASSWORD') ?: '';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($host, $user, $password, $name, $port);
        $this->connection->set_charset('utf8mb4');
    }

    /** WORKING EXAMPLE: retrieve prescriptions and medication names with a JOIN. */
    public function getAllPrescriptions(): array
    {
        $sql = 'SELECT p.prescriptionId, p.userId, p.medicationId,
                       m.medicationName, p.prescribedDate,
                       p.dosageInstructions, p.quantity, p.refillCount
                FROM Prescriptions AS p
                INNER JOIN Medications AS m ON m.medicationId = p.medicationId
                ORDER BY p.prescribedDate DESC';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** WORKING EXAMPLE: look up a patient safely using a prepared statement. */
    public function findPatientByUsername(string $userName): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT userId, userName, contactInfo, userType
             FROM Users WHERE userName = ? AND userType = 'patient'"
        );
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** STUDENT TASK 1: complete prescription creation. */
    public function addPrescription(
        string $patientUserName,
        int $medicationId,
        string $dosageInstructions,
        int $quantity
    ): int {
        // TODO: Validate positive quantity and valid medication ID.
        // TODO: Use findPatientByUsername() to locate an existing patient.
        // TODO: Check that the medication exists.
        // TODO: Insert using a prepared statement. Include prescribedDate
        //       (required by the original schema), e.g. NOW().
        // TODO: Return the new prescriptionId. Throw a helpful exception on failure.
        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be a positive number.');
        }
        if ($medicationId < 1) {
            throw new InvalidArgumentException('Medication ID must be a positive number.');
        }

        $patient = $this->findPatientByUsername(trim($patientUserName));
        if ($patient === null) {
            throw new InvalidArgumentException("No patient found with username '{$patientUserName}'.");
        }

        $check = $this->connection->prepare('SELECT medicationId FROM Medications WHERE medicationId = ?');
        $check->bind_param('i', $medicationId);
        $check->execute();
        $medicationFound = $check->get_result()->fetch_assoc() !== null;
        $check->close();
        if (!$medicationFound) {
            throw new InvalidArgumentException("Medication ID {$medicationId} does not exist.");
        }

        $stmt = $this->connection->prepare(
            'INSERT INTO Prescriptions
                 (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount)
             VALUES (?, ?, NOW(), ?, ?, 0)'
        );
        $userId = (int) $patient['userId'];
        $stmt->bind_param('iisi', $userId, $medicationId, $dosageInstructions, $quantity);
        $stmt->execute();
        $newPrescriptionId = (int) $stmt->insert_id;
        $stmt->close();
        return $newPrescriptionId;
    }

    /** STUDENT TASK 2: add a user, validating the user type and duplicates. */
    public function addUser(string $userName, string $contactInfo, string $userType): int
    {
        // TODO: Allow only 'patient' or 'pharmacist'.
        // TODO: Reject blank usernames and handle duplicate usernames.
        // TODO: Use a prepared INSERT and return the new userId.
        $userName = trim($userName);
        $contactInfo = trim($contactInfo);

        if (!in_array($userType, ['patient', 'pharmacist'], true)) {
            throw new InvalidArgumentException('User type must be patient or pharmacist.');
        }
        if ($userName === '') {
            throw new InvalidArgumentException('Username cannot be blank.');
        }

        $check = $this->connection->prepare('SELECT userId FROM Users WHERE userName = ?');
        $check->bind_param('s', $userName);
        $check->execute();
        $alreadyTaken = $check->get_result()->fetch_assoc() !== null;
        $check->close();
        if ($alreadyTaken) {
            throw new InvalidArgumentException("The username '{$userName}' is already taken.");
        }

        try {
            $stmt = $this->connection->prepare(
                'INSERT INTO Users (userName, contactInfo, userType) VALUES (?, ?, ?)'
            );
            $stmt->bind_param('sss', $userName, $contactInfo, $userType);
            $stmt->execute();
            $newUserId = (int) $stmt->insert_id;
            $stmt->close();
            return $newUserId;
        } catch (mysqli_sql_exception $e) {
            // 1062 = duplicate key: the UNIQUE constraint caught a duplicate username.
            if ($e->getCode() === 1062) {
                throw new InvalidArgumentException("The username '{$userName}' is already taken.");
            }
            throw $e;
        }
    }

    /** STUDENT TASK 3: query the required database view. */
    public function medicationInventory(): array
    {
        // TODO: SELECT from MedicationInventoryView.
        // TODO: Return an array of associative rows.
        $sql = 'SELECT medicationId, medicationName, dosage, manufacturer, quantityAvailable
                FROM MedicationInventoryView
                ORDER BY medicationId';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** STUDENT TASK 4: patient-specific prescription history using JOINs. */
    public function getPatientPrescriptionHistory(int $patientId): array
    {
        // TODO: Query prescriptions for this patient with medication details.
        // TODO: Use a prepared statement and order newest first.
        if ($patientId < 1) {
            throw new InvalidArgumentException('Patient ID must be a positive number.');
        }

        $stmt = $this->connection->prepare(
            'SELECT p.prescriptionId, u.userName, m.medicationId, m.medicationName,
                    m.dosage, p.prescribedDate, p.dosageInstructions,
                    p.quantity, p.refillCount
             FROM Prescriptions AS p
             INNER JOIN Users AS u ON u.userId = p.userId
             INNER JOIN Medications AS m ON m.medicationId = p.medicationId
             WHERE p.userId = ? AND u.userType = \'patient\'
             ORDER BY p.prescribedDate DESC, p.prescriptionId DESC'
        );
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** STUDENT TASK 5: low-stock report with a configurable threshold. */
    public function getLowStockMedications(int $threshold): array
    {
        // TODO: Validate threshold >= 0.
        // TODO: Join Medications with Inventory and filter low stock.
        if ($threshold < 0) {
            throw new InvalidArgumentException('Threshold must be 0 or greater.');
        }

        $stmt = $this->connection->prepare(
            'SELECT m.medicationId, m.medicationName, m.dosage, m.manufacturer,
                    i.quantityAvailable, i.lastUpdated
             FROM Medications AS m
             INNER JOIN Inventory AS i ON i.medicationId = m.medicationId
             WHERE i.quantityAvailable <= ?
             ORDER BY i.quantityAvailable ASC'
        );
        $stmt->bind_param('i', $threshold);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** STUDENT TASK 6: call a transactional MySQL ProcessSale procedure. */
    public function processSale(int $prescriptionId, int $quantitySold): void
    {
        // TODO: Validate inputs and CALL ProcessSale(?, ?).
        // The stored procedure must atomically record the sale and decrement
        // inventory; insufficient stock must leave both tables unchanged.
        if ($prescriptionId < 1) {
            throw new InvalidArgumentException('Prescription ID must be a positive number.');
        }
        if ($quantitySold < 1) {
            throw new InvalidArgumentException('Quantity sold must be a positive number.');
        }

        try {
            $stmt = $this->connection->prepare('CALL ProcessSale(?, ?)');
            $stmt->bind_param('ii', $prescriptionId, $quantitySold);
            $stmt->execute();
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            // 1644 = an error raised by SIGNAL inside ProcessSale (for example,
            // insufficient stock). The procedure already rolled back, and its
            // message is safe to show the user.
            if ($e->getCode() === 1644) {
                throw new DomainException($e->getMessage());
            }
            throw $e;
        }
    }
}
