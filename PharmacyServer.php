<?php
/**
 * CIS 344 — Pharmacy Portal 2.0 (STUDENT STARTER)
 * Controller / routing layer. Complete the marked TODO actions.
 * The original project's templates are NOT included in these two PHP files.
 * Keep or create the referenced templates as part of your implementation.
 */
require_once __DIR__ . '/PharmacyDatabase.php';

class PharmacyPortal
{
    private PharmacyDatabase $db;

    public function __construct()
    {
        $this->db = new PharmacyDatabase();
    }

    public function handleRequest(): void
    {
        $action = $_GET['action'] ?? 'home';
        try {
            switch ($action) {
                case 'addPrescription':
                    $this->addPrescription();
                    break;
                case 'viewPrescription':
                    $this->viewPrescriptions();
                    break;
                case 'viewInventory':
                    $this->viewInventory();
                    break;
                case 'addUser':
                    $this->addUser();
                    break;
                case 'patientHistory':
                    $this->patientHistory();
                    break;
                case 'lowStock':
                    $this->lowStock();
                    break;
                case 'processSale':
                    $this->processSale();
                    break;
                default:
                    $this->home();
            }
        } catch (Throwable $error) {
            // Starter-only error handler. Students should avoid displaying
            // sensitive DB details in production and implement user-friendly errors.
            http_response_code(500);
            error_log($error->getMessage());
            echo 'Unable to complete the request. Check the application log.';
        }
    }

    /** WORKING EXAMPLE: include the homepage template. */
    private function home(): void
    {
        include __DIR__ . '/templates/home.php';
    }

    /** WORKING EXAMPLE: call a DB method and pass rows to a template. */
    private function viewPrescriptions(): void
    {
        $prescriptions = $this->db->getAllPrescriptions();
        include __DIR__ . '/templates/viewPrescription.php';
    }

    /** PARTIAL EXAMPLE: validation + routing provided; DB insert is student work. */
    private function addPrescription(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            include __DIR__ . '/templates/addPrescription.php';
            return;
        }

        $patientUserName = trim((string) ($_POST['patient_username'] ?? ''));
        $medicationId = filter_var($_POST['medication_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $instructions = trim((string) ($_POST['dosage_instructions'] ?? ''));

        if ($patientUserName === '' || $medicationId === false || $medicationId < 1
            || $quantity === false || $quantity < 1) {
            http_response_code(400);
            echo 'Provide a patient username, valid medication ID, and positive quantity.';
            return;
        }

        // TODO: Complete PharmacyDatabase::addPrescription() so this works.
        try {
            $this->db->addPrescription($patientUserName, $medicationId, $instructions, $quantity);
        } catch (InvalidArgumentException $e) {
            // Unknown patient or medication: show a friendly message instead of a 500 error.
            http_response_code(400);
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            return;
        }
        header('Location: index.php?action=viewPrescription');
        exit;
    }

    /** STUDENT TASK: finish each route and create the corresponding template. */
    private function viewInventory(): void
    {
        // TODO: Call medicationInventory() and display inventory rows.
        $inventory = $this->db->medicationInventory();
        include __DIR__ . '/templates/viewInventory.php';
    }

    private function addUser(): void
    {
        // TODO: Handle GET form + POST validation + addUser() + redirect.
        $error = null;
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $createdId = filter_var($_GET['created'] ?? null, FILTER_VALIDATE_INT);
            if ($createdId !== false && $createdId !== null) {
                $success = "User created successfully with ID {$createdId}.";
            }
            include __DIR__ . '/templates/addUser.php';
            return;
        }

        $userName = trim((string) ($_POST['user_name'] ?? ''));
        $contactInfo = trim((string) ($_POST['contact_info'] ?? ''));
        $userType = (string) ($_POST['user_type'] ?? '');

        try {
            $newUserId = $this->db->addUser($userName, $contactInfo, $userType);
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            $error = $e->getMessage();
            include __DIR__ . '/templates/addUser.php';
            return;
        }
        header('Location: index.php?action=addUser&created=' . $newUserId);
        exit;
    }

    private function patientHistory(): void
    {
        // TODO: Validate patient ID, call getPatientPrescriptionHistory(), display results.
        $error = null;
        $history = null;
        $patientId = null;

        if (isset($_GET['patient_id'])) {
            $patientId = filter_var($_GET['patient_id'], FILTER_VALIDATE_INT);
            if ($patientId === false || $patientId < 1) {
                http_response_code(400);
                $error = 'Patient ID must be a positive whole number.';
            } else {
                $history = $this->db->getPatientPrescriptionHistory($patientId);
            }
        }
        include __DIR__ . '/templates/patientHistory.php';
    }

    private function lowStock(): void
    {
        // TODO: Validate threshold, call getLowStockMedications(), display results.
        $error = null;
        $medications = null;
        $threshold = null;

        if (isset($_GET['threshold'])) {
            $threshold = filter_var($_GET['threshold'], FILTER_VALIDATE_INT);
            if ($threshold === false || $threshold < 0) {
                http_response_code(400);
                $error = 'Threshold must be a whole number of 0 or more.';
            } else {
                $medications = $this->db->getLowStockMedications($threshold);
            }
        }
        include __DIR__ . '/templates/lowStock.php';
    }

    private function processSale(): void
    {
        // TODO: Handle GET form + POST validation; call processSale().
        // TODO: Show success/failure and demonstrate insufficient-stock rollback.
        $error = null;
        $success = null;
        $before = null;
        $after = null;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            include __DIR__ . '/templates/processSale.php';
            return;
        }

        $prescriptionId = filter_var($_POST['prescription_id'] ?? null, FILTER_VALIDATE_INT);
        $quantitySold = filter_var($_POST['quantity_sold'] ?? null, FILTER_VALIDATE_INT);

        if ($prescriptionId === false || $prescriptionId < 1
            || $quantitySold === false || $quantitySold < 1) {
            http_response_code(400);
            $error = 'Enter a valid prescription ID and a positive quantity.';
            include __DIR__ . '/templates/processSale.php';
            return;
        }

        // Inventory before and after the sale, so the page shows that a failed
        // sale (for example, insufficient stock) leaves inventory unchanged.
        $before = $this->db->medicationInventory();
        try {
            $this->db->processSale($prescriptionId, $quantitySold);
            $success = "Sale recorded: {$quantitySold} unit(s) for prescription #{$prescriptionId}.";
        } catch (InvalidArgumentException | DomainException $e) {
            http_response_code(400);
            $error = 'Sale failed and was rolled back: ' . $e->getMessage();
        }
        $after = $this->db->medicationInventory();
        include __DIR__ . '/templates/processSale.php';
    }
}

$portal = new PharmacyPortal();
$portal->handleRequest();
