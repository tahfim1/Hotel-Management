<?php
session_start();
include 'db_connect.php';

// --- SECURITY LOCKDOWN ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { 
    header("Location: login.php"); 
    exit(); 
}
// -------------------------

$selected_cust = isset($_GET['cust_id']) ? $_GET['cust_id'] : '';

// HANDLE BOOKING SUBMISSION
if (isset($_POST['create_booking'])) {
    $cust_id = $_POST['customer_id'];
    $room_id = $_POST['room_id'];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    
    if ($check_out <= $check_in) {
        $msg = "<p style='color:red'>Error: Check-out date must be after Check-in.</p>";
    } else {
        $stmt = $conn->prepare("INSERT INTO Booking (customer_id, room_id, check_in, check_out, status) VALUES (?, ?, ?, ?, 'confirmed')");
        $stmt->bind_param("iiss", $cust_id, $room_id, $check_in, $check_out);
        
        if ($stmt->execute()) {
            $msg = "<p style='color:green'>Booking Confirmed! <a href='bookings.php' style='color:var(--employee-accent); font-weight:bold;'>View All Reservations</a></p>";
        } else {
            $msg = "<p style='color:red'>Error creating booking.</p>";
        }
    }
}

// Fetch Data for Dropdowns
$customers = $conn->query("SELECT * FROM Customer ORDER BY name ASC");
$rooms = $conn->query("SELECT Room.room_id, Room.room_no, Category.name, Category.base_price 
                       FROM Room JOIN Category ON Room.cat_id = Category.cat_id 
                       ORDER BY Room.room_no ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Booking</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1>New Reservation</h1>
            <a href="bookings.php" class="action-btn" style="background:#3498db;">View All Bookings</a>
        </div>

        <div class="card" style="max-width: 700px; margin: 0 auto;">
            <h3>Booking Details</h3>
            <?php if(isset($msg)) echo $msg; ?>
            
            <form method="post">
                <label><strong>Select Guest:</strong></label>
                <select name="customer_id" required>
                    <option value="">-- Choose Guest --</option>
                    <?php 
                    if ($customers->num_rows > 0) {
                        while($c = $customers->fetch_assoc()) { 
                            $selected = ($c['customer_id'] == $selected_cust) ? 'selected' : '';
                            echo "<option value='".$c['customer_id']."' $selected>".$c['name']." (User: ".$c['username'].")</option>";
                        }
                    }
                    ?>
                </select>
                <p style="font-size:0.8em; margin-bottom:15px; color:#666;">Guest not listed? <a href="customers.php" style="color:var(--employee-accent);">Register them here first.</a></p>

                <label style="display:block;"><strong>Select Room:</strong></label>
                <select name="room_id" required>
                    <option value="">-- Choose Room --</option>
                    <?php 
                    if ($rooms->num_rows > 0) {
                        while($r = $rooms->fetch_assoc()) { 
                            echo "<option value='".$r['room_id']."'>Room ".$r['room_no']." - ".$r['name']." ($".$r['base_price'].")</option>";
                        }
                    }
                    ?>
                </select>

                <div style="display:flex; gap:15px; margin-top:15px;">
                    <div style="flex:1;">
                        <label><strong>Check-In Date:</strong></label>
                        <input type="date" name="check_in" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div style="flex:1;">
                        <label><strong>Check-Out Date:</strong></label>
                        <input type="date" name="check_out" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <button type="submit" name="create_booking" style="margin-top:20px; background:var(--primary-dark); color:white;">Confirm Booking</button>
            </form>
        </div>
    </div>
</body>
</html>