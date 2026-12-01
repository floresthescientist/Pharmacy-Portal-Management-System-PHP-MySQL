<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Process Sale — Student TODO | Pharmacy Portal 2.0</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header>
        <h1>Process Sale — Student TODO</h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <form method="post" action="index.php?action=processSale">
            <label>Prescription ID <input type="number" name="prescription_id" min="1" required></label>
            <p></p>
            <label>Quantity sold <input type="number" name="quantity_sold" min="1" required></label>
            <p></p>
            <button type="submit">Process Sale</button>
        </form>
        <p>TODO: Validate, invoke ProcessSale stored procedure, and show success or rollback errors safely.</p>
        <?php if (!empty($error)): ?>
            <p style="color:#b00020;"><strong><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <p style="color:#1d6b2f;"><strong><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></strong></p>
        <?php endif; ?>
        <?php if (is_array($before) && is_array($after)): ?>
            <h2>Inventory before and after this sale</h2>
            <table border="1" cellpadding="6">
                <thead>
                    <tr>
                        <th>Medication</th>
                        <th>Before</th>
                        <th>After</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($before as $i => $row): ?>
                        <tr>
                            <td><?= htmlspecialchars((string) $row['medicationName'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $row['quantityAvailable'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($after[$i]['quantityAvailable'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>
</body>

</html>