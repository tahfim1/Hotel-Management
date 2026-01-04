<?php
session_start();
include 'db_connect.php';

// --- SECURITY LOCKDOWN ---
// If the user is NOT logged in OR the user is NOT an admin...
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { 
    // ...send them back to login.
    header("Location: login.php"); 
    exit(); 
}
// -------------------------

// HANDLE ADD ROOM
if (isset($_POST['add_room'])) {
    $room_no = $_POST['room_no'];
    $floor = $_POST['floor'];
    $cat_id = $_POST['cat_id'];
    
    // We assume Hotel ID 1 for now
    $stmt = $conn->prepare("INSERT INTO Room (room_no, floor, hotel_id, cat_id) VALUES (?, ?, 1, ?)");
    $stmt->bind_param("sii", $room_no, $floor, $cat_id);
    
    if($stmt->execute()) {
        $msg = "Room Added Successfully!";
    } else {
        $msg = "Error: Room Number might already exist.";
    }
}

// FETCH DATA
$categories = $conn->query("SELECT * FROM Category");
$rooms = $conn->query("SELECT Room.*, Category.name as cat_name, Category.base_price 
                       FROM Room 
                       JOIN Category ON Room.cat_id = Category.cat_id 
                       ORDER BY Room.room_no ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Rooms</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1>Manage Rooms</h1>
            <a href="admin_dashboard.php" class="action-btn" style="background:#3498db;">Back to Dashboard</a>
        </div>

        <div class="card">
            <h3>Add New Room</h3>
            <?php if(isset($msg)) echo "<p style='color:green'>$msg</p>"; ?>
            
            <form method="post">
                <div style="display:flex; gap:10px;">
                    <input type="text" name="room_no" placeholder="Room Number (e.g. 101)" required>
                    <input type="number" name="floor" placeholder="Floor No" required>
                </div>
                
                <select name="cat_id" required>
                    <option value="" disabled selected>Select Category...</option>
                    <?php 
                    $categories->data_seek(0); 
                    while($cat = $categories->fetch_assoc()) { ?>
                        <option value="<?php echo $cat['cat_id']; ?>">
                            <?php echo $cat['name']; ?> ($<?php echo $cat['base_price']; ?>)
                        </option>
                    <?php } ?>
                </select>
                
                <button type="submit" name="add_room" style="background:var(--primary-dark); color:white;">Add Room</button>
            </form>
        </div>

        <div class="card">
            <h3>Current Rooms</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Room No</th>
                            <th>Floor</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $rooms->fetch_assoc()) { ?>
                        <tr>
                            <td><?php echo $row['room_no']; ?></td>
                            <td><?php echo $row['floor']; ?></td>
                            <td><?php echo $row['cat_name']; ?></td>
                            <td>$<?php echo $row['base_price']; ?></td>
                            <td>
                                <a href="#" style="color:red; font-size:0.9em;">Delete</a>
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