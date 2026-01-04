<?php
session_start();
include 'db_connect.php';

// --- SECURITY LOCKDOWN ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { 
    header("Location: login.php"); 
    exit(); 
}
// -------------------------

// HANDLE ORDER
if (isset($_POST['place_order'])) {
    $booking_id = $_POST['booking_id'];
    $service_id = $_POST['service_id'];
    $qty = $_POST['qty'];
    
    $stmt = $conn->prepare("INSERT INTO Service_Order (booking_id, service_id, qty) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $booking_id, $service_id, $qty);
    
    if ($stmt->execute()) {
        $msg = "<p style='color:green'>Service Ordered Successfully!</p>";
    } else {
        $msg = "<p style='color:red'>Error placing order.</p>";
    }
}

// FETCH ACTIVE BOOKINGS (Only confirmed ones)
$bookings = $conn->query("SELECT Booking.booking_id, Room.room_no, Customer.name 
                          FROM Booking 
                          JOIN Room ON Booking.room_id = Room.room_id
                          JOIN Customer ON Booking.customer_id = Customer.customer_id
                          WHERE Booking.status = 'confirmed'
                          ORDER BY Room.room_no ASC");

// FETCH SERVICES
$services = $conn->query("SELECT * FROM Service");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Room Service</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1>Order Room Service</h1>
            <a href="admin_dashboard.php" class="action-btn" style="background:#3498db;">Back to Dashboard</a>
        </div>

        <div class="card" style="max-width:600px; margin:0 auto;">
            <h3>Add Service to Room</h3>
            <?php if(isset($msg)) echo $msg; ?>
            
            <form method="post">
                <label><strong>Select Room / Guest:</strong></label>
                <select name="booking_id" required>
                    <option value="">-- Choose Active Booking --</option>
                    <?php while($b = $bookings->fetch_assoc()) { ?>
                        <option value="<?php echo $b['booking_id']; ?>">
                            Room <?php echo $b['room_no']; ?> - <?php echo $b['name']; ?>
                        </option>
                    <?php } ?>
                </select>

                <label style="display:block; margin-top:15px;"><strong>Select Service:</strong></label>
                <select name="service_id" required>
                    <option value="">-- Choose Item --</option>
                    <?php while($s = $services->fetch_assoc()) { ?>
                        <option value="<?php echo $s['service_id']; ?>">
                            <?php echo $s['name']; ?> ($<?php echo $s['cost']; ?>)
                        </option>
                    <?php } ?>
                </select>

                <label style="display:block; margin-top:15px;"><strong>Quantity:</strong></label>
                <input type="number" name="qty" value="1" min="1" required>

                <button type="submit" name="place_order" style="background:var(--primary-dark); color:white; margin-top:20px;">Add Charge</button>
            </form>
        </div>
    </div>
</body>
</html>