<?php
require 'config/config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$sql = "SELECT p.*, v.vehicle_number 
        FROM payments p
        JOIN vehicles v ON p.vehicle_id = v.id
        ORDER BY p.paid_at DESC";
$payments = $conn->query($sql);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Records</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h2>Payment Records</h2>
    <table border="1" cellpadding="5">
        <tr>
            <th>Vehicle</th>
            <th>Amount</th>
            <th>Hours</th>
            <th>Rate/hour</th>
            <th>Method</th>
            <th>Date</th>
        </tr>
        <?php while ($p = $payments->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($p['vehicle_number']); ?></td>
                <td><?php echo number_format($p['amount'], 2); ?></td>
                <td><?php echo $p['hours_parked']; ?></td>
                <td><?php echo $p['rate_per_hour']; ?></td>
                <td><?php echo $p['payment_method']; ?></td>
                <td><?php echo $p['paid_at']; ?></td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>
</body>
</html>
