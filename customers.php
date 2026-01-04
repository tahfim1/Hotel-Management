<?php
session_start();
include 'db_connect.php';

// --- SECURITY LOCKDOWN ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { 
    header("Location: login.php"); 
    exit(); 
}
// -------------------------

// HANDLE ADD CUSTOMER
if (isset($_POST['add_customer'])) {
    $name = $_POST['name'];
    $user = $_POST['username']; 
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $pass = password_hash('1234', PASSWORD_DEFAULT); 
    
    $check = $conn->prepare("SELECT customer_id FROM Customer WHERE email = ? OR username = ?");
    $check->bind_param("ss", $email, $user);
    $check->execute();
    $check->store_result();
    
    if($check->num_rows > 0) {
        $msg = "<p style='color:red'>Error: Username or Email already exists.</p>";
    } else {
        $stmt = $conn->prepare("INSERT INTO Customer (name, username, email, phone, password) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $user, $email, $phone, $pass);
        if ($stmt->execute()) {
            $msg = "<p style='color:green'>Guest Added Successfully!</p>";
        } else {
            $msg = "<p style='color:red'>Database Error</p>";
        }
    }
}

// HANDLE DELETE
if (isset($_GET['del'])) {
    $id = $_GET['del'];
    $conn->query("DELETE FROM Customer WHERE customer_id=$id");
    header("Location: customers.php");
    exit();
}

$customers = $conn->query("SELECT * FROM Customer ORDER BY customer_id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Guests</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1>Guest List</h1>
            <a href="admin_dashboard.php" class="action-btn" style="background:#3498db;">Back to Dashboard</a>
        </div>

        <div class="card">
            <h3>Register New Guest</h3>
            <?php if(isset($msg)) echo $msg; ?>
            <form method="post" style="display:grid; grid-template-columns: 1fr 1fr; gap:15px;">
                <input type="text" name="name" placeholder="Full Name" required>
                <input type="text" name="username" placeholder="Username (Unique)" required>
                <input type="email" name="email" placeholder="Email Address" required>
                <input type="text" name="phone" placeholder="Phone Number" required>
                <button type="submit" name="add_customer" style="grid-column: span 2; background:var(--primary-dark); color:white;">Register Guest</button>
            </form>
        </div>

        <div class="card">
            <h3>Registered Guests</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $customers->fetch_assoc()) { ?>
                        <tr>
                            <td><?php echo $row['name']; ?></td>
                            <td><?php echo $row['username']; ?></td>
                            <td><?php echo $row['email']; ?></td>
                            <td><?php echo $row['phone']; ?></td>
                            <td>
                                <a href="create_booking.php?cust_id=<?php echo $row['customer_id']; ?>" style="color:var(--success); font-weight:bold; margin-right:10px;">Book Room</a>
                                <a href="?del=<?php echo $row['customer_id']; ?>" style="color:var(--accent);" onclick="return confirm('Delete this guest?');">Delete</a>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>