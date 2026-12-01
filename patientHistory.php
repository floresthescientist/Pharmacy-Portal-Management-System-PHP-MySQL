<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Patient History — Student TODO | Pharmacy Portal 2.0</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header>
        <h1>Patient History — Student TODO</h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <form method="get" action="index.php"><input type="hidden" name="action" value="patientHistory">
            <label>Patient ID <input type="number" name="patient_id" min="1" required></label><button
                type="submit">Search</button>
        </form>
        <p>TODO: Controller validates patient_id, queries the database, and displays the patient's prescriptions.</p>
        <?php if (!empty($error)): ?>
            <p style="color:#b00020;"><strong><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <p style="color:#1d6b2f;"><strong><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <?php endif; ?>
        <?php if (is_array($history)): ?>
            <h2>Prescription history for patient ID <?= htmlspecialchars((string) $patientId, ENT_QUOTES, 'UTF-8') ?></h2>
        <?php endif; ?>
        <?php if (is_array($history)): ?>
            <table border="1" cellpadding="6">
                <thead>
                    <tr>
                    <th>Rx ID</th>
                    <th>Patient</th>
                    <th>Medication</th>
                    <th>Dosage</th>
                    <th>Date</th>
                    <th>Instructions</th>
                    <th>Quantity</th>
                    <th>Refills</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $row): ?>
                        <tr>
                            <?php foreach (['prescriptionId', 'userName', 'medicationName', 'dosage', 'prescribedDate', 'dosageInstructions', 'quantity', 'refillCount'] as $field): ?>
                                <td><?= htmlspecialchars((string) ($row[$field] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (empty($history)): ?>
                <p>No prescriptions found for this patient ID.</p>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>

</html>