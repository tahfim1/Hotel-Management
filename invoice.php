<?php
session_start();
include 'db_connect.php';

// --- SECURITY LOCKDOWN ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { 
    header("Location: login.php"); 
    exit(); 
}
// -------------------------

if (!isset($_GET['bid'])) { die("Invalid Booking ID"); }
$bid = $_GET['bid'];

// 1. GET BOOKING & ROOM DETAILS
$sql = "SELECT Booking.*, Customer.name as cname, Customer.email, Room.room_no, Category.name as cat_name, Category.base_price,
        DATEDIFF(check_out, check_in) as nights
        FROM Booking 
        JOIN Customer ON Booking.customer_id = Customer.customer_id
        JOIN Room ON Booking.room_id = Room.room_id
        JOIN Category ON Room.cat_id = Category.cat_id
        WHERE booking_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $bid);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

// Calculate Room Cost
$nights = $booking['nights'];
$room_total = $nights * $booking['base_price'];

// 2. GET SERVICE ORDERS
$sql_services = "SELECT Service.name, Service.cost, Service_Order.qty, (Service.cost * Service_Order.qty) as subtotal
                 FROM Service_Order
                 JOIN Service ON Service_Order.service_id = Service.service_id
                 WHERE booking_id = ?";
$stmt2 = $conn->prepare($sql_services);
$stmt2->bind_param("i", $bid);
$stmt2->execute();
$services = $stmt2->get_result();

$service_total = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?php echo $bid; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .invoice-box { max-width: 800px; margin: auto; padding: 30px; border: 1px solid #eee; background: white; }
        .invoice-header { display: flex; justify-content: space-between; margin-bottom: 40px; }
        .total-row { font-size: 1.2em; font-weight: bold; background: #eee; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="no-print" style="margin-bottom:20px;">
            <a href="bookings.php" class="action-btn" style="background:#7f8c8d;">&larr; Back</a>
            <button onclick="window.print()" class="action-btn" style="background:var(--primary-dark);">Print Invoice</button>
        </div>

        <div class="invoice-box">
            <div class="invoice-header">
                <div>
                    <h2>HOTEL INVOICE</h2>
                    <p><strong>Date:</strong> <?php echo date("Y-m-d"); ?></p>
                </div>
                <div style="text-align:right;">
                    <h3>Guest: <?php echo $booking['cname']; ?></h3>
                    <p>Room: <?php echo $booking['room_no']; ?> (<?php echo $booking['cat_name']; ?>)</p>
                    <p>Booking ID: #<?php echo $bid; ?></p>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Qty / Nights</th>
                        <th>Unit Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Room Charge (<?php echo $booking['check_in']; ?> to <?php echo $booking['check_out']; ?>)</td>
                        <td><?php echo $nights; ?> Nights</td>
                        <td>$<?php echo number_format($booking['base_price'], 2); ?></td>
                        <td>$<?php echo number_format($room_total, 2); ?></td>
                    </tr>

                    <?php while($s = $services->fetch_assoc()) { 
                        $service_total += $s['subtotal'];
                    ?>
                    <tr>
                        <td>Service: <?php echo $s['name']; ?></td>
                        <td><?php echo $s['qty']; ?></td>
                        <td>$<?php echo number_format($s['cost'], 2); ?></td>
                        <td>$<?php echo number_format($s['subtotal'], 2); ?></td>
                    </tr>
                    <?php } ?>

                    <tr class="total-row">
                        <td colspan="3" style="text-align:right;">GRAND TOTAL:</td>
                        <td>$<?php echo number_format($room_total + $service_total, 2); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <p style="margin-top:50px; text-align:center; font-style:italic;">Thank you for staying with us!</p>
        </div>
    </div>
</body>
</html>