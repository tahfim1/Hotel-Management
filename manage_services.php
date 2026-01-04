<?php
session_start();
include 'db_connect.php';

// --- SECURITY LOCKDOWN ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { 
    header("Location: login.php"); 
    exit(); 
}
// -------------------------

// Handle Add Service
if (isset($_POST['add_service'])) {
    $name = $_POST['name'];
    $cost = $_POST['cost'];
    $conn->query("INSERT INTO Service (name, cost) VALUES ('$name', '$cost')");
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM Service WHERE service_id=$id");
    header("Location: manage_services.php");
    exit();
}

$services = $conn->query("SELECT * FROM Service");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Services</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1>Hotel Services</h1>
            <a href="admin_dashboard.php" class="action-btn" style="background:#3498db;">Back to Dashboard</a>
        </div>

        <div class="card">
            <h3>Add New Service</h3>
            <form method="post" style="display:flex; gap:10px;">
                <input type="text" name="name" placeholder="Service Name (e.g. Breakfast)" required>
                <input type="number" step="0.01" name="cost" placeholder="Cost ($)" required>
                <button type="submit" name="add_service" style="width:200px; background:var(--primary-dark); color:white;">Add</button>
            </form>
        </div>

        <div class="card">
            <h3>Available Services</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Service Name</th>
                            <th>Cost</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $services->fetch_assoc()) { ?>
                        <tr>
                            <td><?php echo $row['name']; ?></td>
                            <td>$<?php echo number_format($row['cost'], 2); ?></td>
                            <td><a href="?delete=<?php echo $row['service_id']; ?>" style="color:red;">Delete</a></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>