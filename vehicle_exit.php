<?php
require 'config/config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$rate_per_hour = 50; // you can change this
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicle_id = (int)($_POST['vehicle_id'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'cash';

    $stmt = $conn->prepare(
        "SELECT v.*, s.id AS slot_id
         FROM vehicles v
         JOIN parking_slots s ON v.slot_id = s.id
         WHERE v.id = ? AND v.status='parked'"
    );
    $stmt->bind_param("i", $vehicle_id);
    $stmt->execute();
    $vehicle = $stmt->get_result()->fetch_assoc();

    if ($vehicle) {
        $checkin = strtotime($vehicle['checkin_time']);
        $checkout = time();
        $seconds = $checkout - $checkin;
        $hours = $seconds / 3600;
        if ($hours < 1) {
            $hours = 1; // minimum 1 hour
        }
        $hours_rounded = round($hours, 2);
        $amount = $hours_rounded * $rate_per_hour;

        $conn->begin_transaction();
        try {
            // Update vehicle
            $stmt1 = $conn->prepare(
                "UPDATE vehicles SET checkout_time = NOW(), status='checked_out' WHERE id=?"
            );
            $stmt1->bind_param("i", $vehicle_id);
            $stmt1->execute();

            // Free slot
            $stmt2 = $conn->prepare("UPDATE parking_slots SET status='available' WHERE id=?");
            $stmt2->bind_param("i", $vehicle['slot_id']);
            $stmt2->execute();

            // Insert payment
            $stmt3 = $conn->prepare(
                "INSERT INTO payments (vehicle_id, amount, hours_parked, rate_per_hour, paid_at, payment_method)
                 VALUES (?,?,?,?,NOW(),?)"
            );
            $stmt3->bind_param("iddis", $vehicle_id, $amount, $hours_rounded, $rate_per_hour, $payment_method);
            $stmt3->execute();

            $conn->commit();
            $message = "Vehicle checked out. Amount to pay: " . number_format($amount, 2);
        } catch (Exception $e) {
            $conn->rollback();
            $message = "Error during checkout.";
        }
    } else {
        $message = "Vehicle not found or already checked out.";
    }
}

$vehicles = $conn->query("SELECT * FROM vehicles WHERE status='parked'");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Vehicle Exit & Fees</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h2>Vehicle Exit & Parking Fees</h2>
    <?php if ($message): ?><p class="info"><?php echo htmlspecialchars($message); ?></p><?php endif; ?>

    <form method="POST">
        <label>Select Vehicle</label>
        <select name="vehicle_id" required>
            <option value="">--Choose--</option>
<option value="">--001--</option>
<option value="">--002--</option>
<option value="">--003--</option>
<option value="">--004--</option>
<option value="">--005--</option>
<option value="">--006--</option>
<option value="">--007--</option>
            <?php while ($v = $vehicles->fetch_assoc()): ?>
                <option value="<?php echo $v['id']; ?>">
                    <?php echo htmlspecialchars($v['vehicle_number']) . " | " . $v['checkin_time']; ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Payment Method</label>
        <select name="payment_method">
            <option value="cash">Cash</option>
            <option value="mpesa">M-Pesa</option>
            <option value="card">Card</option>
        </select>

        <button type="submit">Check Out & Compute Fees</button>
    </form>
</div>
</body>
</html>
