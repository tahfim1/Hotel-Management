<?php
session_start();
include 'db_connect.php';

// --- SECURITY LOCKDOWN ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { 
    header("Location: login.php"); 
    exit(); 
}
// -------------------------

$sql = "SELECT Booking.*, Customer.name as cust_name, Room.room_no 
        FROM Booking 
        JOIN Customer ON Booking.customer_id = Customer.customer_id
        JOIN Room ON Booking.room_id = Room.room_id
        ORDER BY Booking.check_in DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reservations</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1>Reservations</h1>
            <a href="admin_dashboard.php" class="action-btn" style="background:#3498db;">Back to Dashboard</a>
        </div>

        <div class="card">
            <h3>All Bookings</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Guest Name</th>
                            <th>Room</th>
                            <th>Check-In</th>
                            <th>Check-Out</th>
                            <th>Status</th>
                            <th>Action</th> </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) { 
                                $status_class = 'status-pending';
                                if($row['status'] == 'confirmed') $status_class = 'status-completed';
                        ?>
                        <tr>
                            <td>#<?php echo $row['booking_id']; ?></td>
                            <td><?php echo $row['cust_name']; ?></td>
                            <td><?php echo $row['room_no']; ?></td>
                            <td><?php echo $row['check_in']; ?></td>
                            <td><?php echo $row['check_out']; ?></td>
                            <td>
                                <span class="<?php echo $status_class; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="invoice.php?bid=<?php echo $row['booking_id']; ?>" 
                                   style="color:var(--primary-dark); font-weight:bold; text-decoration:underline;">
                                   View Invoice
                                </a>
                            </td>
                        </tr>
                        <?php 
                            }
                        } else {
                            echo "<tr><td colspan='7' style='text-align:center;'>No bookings found.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>