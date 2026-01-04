<?php
session_start();
include 'db_connect.php';

// Security: STRICTLY Employee Only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'employee') { 
    header("Location: login.php"); 
    exit(); 
}

$my_id = $_SESSION['user_id'];

// HANDLE STATUS TOGGLE (Finished / Not Finished)
if (isset($_GET['toggle_task'])) {
    $task_id = $_GET['toggle_task'];
    $current_status = $_GET['status'];
    
    // If currently pending -> make completed. If completed -> make pending.
    $new_status = ($current_status == 'pending') ? 'completed' : 'pending';
    
    // Security: Ensure this task actually belongs to this employee
    $stmt = $conn->prepare("UPDATE Task SET status = ? WHERE task_id = ? AND assigned_to = ?");
    $stmt->bind_param("sii", $new_status, $task_id, $my_id);
    $stmt->execute();
    
    // Refresh page to show change
    header("Location: employee_dashboard.php");
    exit();
}

// Fetch My Tasks
$tasks = $conn->query("SELECT * FROM Task WHERE assigned_to = $my_id ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Tasks</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1>Staff Panel: <?php echo $_SESSION['name']; ?></h1>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>

        <div class="card">
            <h3>Your Assigned Tasks</h3>
            
            <?php if ($tasks->num_rows > 0): ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Task Description</th>
                            <th>Assigned Date</th>
                            <th>Current Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $tasks->fetch_assoc()) { 
                            $is_done = ($row['status'] == 'completed');
                        ?>
                        <tr style="<?php echo $is_done ? 'opacity:0.6; background:#f9f9f9;' : ''; ?>">
                            <td>
                                <?php echo $row['description']; ?>
                            </td>
                            <td><?php echo date("M d, h:i A", strtotime($row['created_at'])); ?></td>
                            <td>
                                <span class="<?php echo $is_done ? 'status-completed' : 'status-pending'; ?>">
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="?toggle_task=<?php echo $row['task_id']; ?>&status=<?php echo $row['status']; ?>" 
                                   class="action-btn"
                                   style="background-color: <?php echo $is_done ? '#e74c3c' : '#27ae60'; ?>;">
                                   
                                   <?php echo $is_done ? 'Mark Not Done' : 'Mark Finished'; ?>
                                </a>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
                <p style="text-align:center; padding:20px; color:#777;">You have no assigned tasks at the moment.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>