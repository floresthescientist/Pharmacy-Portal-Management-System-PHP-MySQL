<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Medication Inventory — Student TODO | Pharmacy Portal 2.0</title>
        <link rel="stylesheet" href="style.css">
    </head>
<body>
    <header><h1>Medication Inventory — Student TODO</h1>
        <nav>
            <a href="index.php">Home</a> 
            | <a href="index.php?action=addPrescription">Add Prescription</a> 
            | <a href="index.php?action=viewPrescription">View Prescriptions</a> 
            | <a href="index.php?action=viewInventory">Inventory</a>
        </nav>
    </header>
    <main>
    <?php /* TODO: controller passes $inventory rows from medicationInventory(). */ ?>
        <p>TODO: Display MedicationInventoryView rows in a table. Escape every displayed value.</p>
        <?php if (is_array($inventory)): ?>
            <table border="1" cellpadding="6">
                <thead>
                    <tr>
                    <th>Medication ID</th>
                    <th>Medication</th>
                    <th>Dosage</th>
                    <th>Manufacturer</th>
                    <th>Quantity Available</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inventory as $row): ?>
                        <tr>
                            <?php foreach (['medicationId', 'medicationName', 'dosage', 'manufacturer', 'quantityAvailable'] as $field): ?>
                                <td><?= htmlspecialchars((string) ($row[$field] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (empty($inventory)): ?>
                <p>No medications found.</p>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
