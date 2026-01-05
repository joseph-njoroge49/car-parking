<?php
require 'config/config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $slot_id = (int)($_POST['slot_id'] ?? 0);

    $stmt = $conn->prepare("UPDATE parking_slots SET status='booked' WHERE id=? AND status='available'");
    $stmt->bind_param("i", $slot_id);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = "Slot booked successfully.";
    } else {
        $message = "Slot not available.";
    }
}

$slots = $conn->query("SELECT * FROM parking_slots WHERE status='available'");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Slot Booking</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h2>Slot Booking</h2>
    <?php if ($message): ?><p class="info"><?php echo htmlspecialchars($message); ?></p><?php endif; ?>

    <form method="POST">
        <label>Select Slot</label>
        <select name="slot_id" required>
            <option value="">--Choose--</option>
 <option value="">-slot1-</option>
 <option value="">--slot2--</option>
 <option value="">--slot3-</option>
 <option value="">--slot4--</option>
            <?php while ($s = $slots->fetch_assoc()): ?>
                <option value="<?php echo $s['id']; ?>">
                    <?php echo htmlspecialchars($s['slot_number']); ?>
                </option>
            <?php endwhile; ?>
        </select>
        <button type="submit">Book Slot</button>
    </form>
</div>
</body>
</html>
