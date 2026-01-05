<?php
require 'config/config.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $vehicle_number = trim($_POST['vehicle_number'] ?? '');
    $owner_name = trim($_POST['owner_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $slot_id = (int)($_POST['slot_id'] ?? 0);

    if ($vehicle_number && $slot_id) {
        $conn->begin_transaction();
        try {
            // Insert vehicle
            $stmt = $conn->prepare(
                "INSERT INTO vehicles (vehicle_number, owner_name, phone, slot_id, checkin_time)
                 VALUES (?,?,?,?,NOW())"
            );
            $stmt->bind_param("sssi", $vehicle_number, $owner_name, $phone, $slot_id);
            $stmt->execute();

            // Update slot to occupied
            $stmt2 = $conn->prepare("UPDATE parking_slots SET status='occupied' WHERE id=?");
            $stmt2->bind_param("i", $slot_id);
            $stmt2->execute();

            $conn->commit();
            $message = "Vehicle checked in successfully.";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "Error while checking in.";
        }
    } else {
        $message = "Vehicle number and slot are required.";
    }
}

$slots = $conn->query("SELECT * FROM parking_slots WHERE status IN ('available','booked')");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Vehicle Entry</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h2>Vehicle Entry</h2>
    <?php if ($message): ?><p class="info"><?php echo htmlspecialchars($message); ?></p><?php endif; ?>

    <form method="POST">
        <label>Vehicle Number</label>
        <input type="text" name="vehicle_number" required>

        <label>Owner Name</label>
        <input type="text" name="owner_name">

        <label>Phone</label>
        <input type="text" name="phone">

        <label>Select Slot</label>
        <select name="slot_id" required>
            <option value="">--Choose--</option>
<option value="">--001--</option>
<option value="">--002--</option>
<option value="">--003--</option>
<option value="">--004--</option>
<option value="">--005--</option>
<option value="">--006--</option>
<option value="">--007--</option>
<option value="">--008--</option>
            <?php while ($s = $slots->fetch_assoc()): ?>
                <option value="<?php echo $s['id']; ?>">
                    <?php echo htmlspecialchars($s['slot_number']) . " (" . $s['status'] . ")"; ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit">Check In</button>
    </form>
</div>
</body>
</html>
