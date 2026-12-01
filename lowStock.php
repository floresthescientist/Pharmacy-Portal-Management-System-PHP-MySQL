<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Low Stock — Student TODO | Pharmacy Portal 2.0</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header>
        <h1>Low Stock — Student TODO</h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <form method="get" action="index.php"><input type="hidden" name="action" value="lowStock">
            <label>Threshold <input type="number" name="threshold" min="0" value="10" required></label><button
                type="submit">Show</button>
        </form>
        <p>TODO: Display results from getLowStockMedications().</p>
        <?php if (!empty($error)): ?>
            <p style="color:#b00020;"><strong><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <p style="color:#1d6b2f;"><strong><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <?php endif; ?>
        <?php if (is_array($medications)): ?>
            <h2>Medications with <?= htmlspecialchars((string) $threshold, ENT_QUOTES, 'UTF-8') ?> or fewer units in stock</h2>
        <?php endif; ?>
        <?php if (is_array($medications)): ?>
            <table border="1" cellpadding="6">
                <thead>
                    <tr>
                    <th>Medication ID</th>
                    <th>Medication</th>
                    <th>Dosage</th>
                    <th>Manufacturer</th>
                    <th>Quantity Available</th>
                    <th>Last Updated</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($medications as $row): ?>
                        <tr>
                            <?php foreach (['medicationId', 'medicationName', 'dosage', 'manufacturer', 'quantityAvailable', 'lastUpdated'] as $field): ?>
                                <td><?= htmlspecialchars((string) ($row[$field] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (empty($medications)): ?>
                <p>No medications are at or below this threshold.</p>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>

</html>