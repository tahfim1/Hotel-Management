<?php
session_start();
include 'db_connect.php';

// Security: Admin Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { 
    header("Location: login.php"); exit(); 
}

// ---------------------------------------------------------
// REPORT 1: INNER JOIN (The Standard)
// Goal: "Show me complete details of every confirmed booking."
// Why: We only want records where data exists in ALL linked tables.
// ---------------------------------------------------------
$sql_inner = "SELECT Booking.booking_id, Customer.name AS guest, Room.room_no, Category.name AS type
              FROM Booking
              INNER JOIN Customer ON Booking.customer_id = Customer.customer_id
              INNER JOIN Room ON Booking.room_id = Room.room_id
              INNER JOIN Category ON Room.cat_id = Category.cat_id
              WHERE Booking.status = 'confirmed'";
$result_inner = $conn->query($sql_inner);

// ---------------------------------------------------------
// REPORT 2: LEFT JOIN (The "Audit")
// Goal: "Show me ALL rooms, even if they have never been booked."
// Why: An INNER JOIN would hide rooms with no bookings. LEFT JOIN keeps them visible (showing NULL for guest).
// ---------------------------------------------------------
$sql_left = "SELECT Room.room_no, Booking.status, Customer.name AS guest
             FROM Room
             LEFT JOIN Booking ON Room.room_id = Booking.room_id
             LEFT JOIN Customer ON Booking.customer_id = Customer.customer_id
             ORDER BY Room.room_no ASC";
$result_left = $conn->query($sql_left);

// ---------------------------------------------------------
// REPORT 3: RIGHT JOIN (The "Unpopular Items")
// Goal: "Show me ALL Services, and how many times they have been ordered."
// Why: We want to see services with '0' orders. RIGHT JOIN on Service ensures the Service table (right side) is fully listed.
// ---------------------------------------------------------
$sql_right = "SELECT Service.name, COUNT(Service_Order.order_id) as total_sold
              FROM Service_Order
              RIGHT JOIN Service ON Service_Order.service_id = Service.service_id
              GROUP BY Service.service_id";
$result_right = $conn->query($sql_right);

// ---------------------------------------------------------
// REPORT 4: MULTI-ALIAS JOIN (Joining the same table twice)
// Goal: "Show me who assigned a task AND who performed it."
// Why: Both 'Admin' and 'Employee' are in the 'User' table. We join 'User' twice with different nicknames (TaskGiver, TaskDoer).
// ---------------------------------------------------------
$sql_alias = "SELECT Task.description, TaskDoer.name AS employee_name, TaskGiver.name AS admin_name
              FROM Task
              JOIN User AS TaskDoer ON Task.assigned_to = TaskDoer.user_id
              JOIN User AS TaskGiver ON Task.assigned_by = TaskGiver.user_id";
$result_alias = $conn->query($sql_alias);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Reports</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .report-section { margin-bottom: 50px; border: 1px solid #ddd; padding: 20px; background: white; border-radius: 8px; }
        h3 { border-bottom: 2px solid var(--primary-dark); padding-bottom: 10px; margin-bottom: 20px; color: var(--primary-dark); }
        .explanation { font-size: 0.9em; color: #666; font-style: italic; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1>Advanced Reports</h1>
            <a href="admin_dashboard.php" class="action-btn" style="background:#3498db;">Back</a>
        </div>

        <div class="report-section">
            <h3>1. Confirmed Bookings (INNER JOIN)</h3>
            <p class="explanation">Logic: Combines Booking + Customer + Room + Category. Only shows rows where all links exist.</p>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>ID</th><th>Guest</th><th>Room</th><th>Type</th></tr></thead>
                    <tbody>
                        <?php while($row = $result_inner->fetch_assoc()) { ?>
                        <tr>
                            <td>#<?php echo $row['booking_id']; ?></td>
                            <td><?php echo $row['guest']; ?></td>
                            <td><?php echo $row['room_no']; ?></td>
                            <td><?php echo $row['type']; ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="report-section">
            <h3>2. Room Utilization (LEFT JOIN)</h3>
            <p class="explanation">Logic: Shows ALL Rooms (Left Table). If no booking exists, Guest Name will be empty (NULL).</p>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Room</th><th>Status</th><th>Guest Name</th></tr></thead>
                    <tbody>
                        <?php while($row = $result_left->fetch_assoc()) { ?>
                        <tr>
                            <td><?php echo $row['room_no']; ?></td>
                            <td><?php echo $row['status'] ? $row['status'] : '<span style="color:green">Available</span>'; ?></td>
                            <td><?php echo $row['guest'] ? $row['guest'] : '-'; ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="report-section">
            <h3>3. Service Popularity (RIGHT JOIN)</h3>
            <p class="explanation">Logic: Shows ALL Services (Right Table). Counts how many times they appear in orders.</p>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Service Name</th><th>Total Sold</th></tr></thead>
                    <tbody>
                        <?php while($row = $result_right->fetch_assoc()) { ?>
                        <tr>
                            <td><?php echo $row['name']; ?></td>
                            <td><?php echo $row['total_sold']; ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="report-section">
            <h3>4. Task Audit (MULTI-TABLE ALIAS)</h3>
            <p class="explanation">Logic: Joins the 'User' table twice. Once to find the Employee (Assigned To) and once to find the Admin (Assigned By).</p>
            <div class="table-wrapper">
                <table>
                    <thead><tr><th>Task</th><th>Performer (Employee)</th><th>Assigner (Admin)</th></tr></thead>
                    <tbody>
                        <?php while($row = $result_alias->fetch_assoc()) { ?>
                        <tr>
                            <td><?php echo $row['description']; ?></td>
                            <td><?php echo $row['employee_name']; ?></td>
                            <td><?php echo $row['admin_name']; ?></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</body>
</html>