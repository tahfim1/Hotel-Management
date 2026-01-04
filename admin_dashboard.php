<?php
session_start();
include 'db_connect.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') { 
    header("Location: login.php"); 
    exit(); 
}

// --- 1. FETCH LIVE STATS (New Feature) ---
$stats = [];
$stats['employees'] = $conn->query("SELECT COUNT(*) FROM Employee")->fetch_row()[0];
$stats['rooms'] = $conn->query("SELECT COUNT(*) FROM Room")->fetch_row()[0];
$stats['bookings'] = $conn->query("SELECT COUNT(*) FROM Booking WHERE status='confirmed'")->fetch_row()[0];
$stats['guests'] = $conn->query("SELECT COUNT(*) FROM Customer")->fetch_row()[0];

// --- 2. HANDLE FORMS ---
$msg_emp = "";
$msg_task = "";

// Create Employee Logic
if (isset($_POST['add_employee'])) {
    $name = $_POST['name'];
    $user = $_POST['username'];
    $email = $_POST['email'];
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $desig = $_POST['designation'];
    $salary = $_POST['salary'];
    
    $check = $conn->prepare("SELECT user_id FROM User WHERE email = ? OR username = ?");
    $check->bind_param("ss", $email, $user);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $msg_emp = "<div style='color:red; margin-bottom:10px;'>⚠ Error: Username or Email taken.</div>";
    } else {
        $stmt = $conn->prepare("INSERT INTO User (name, username, email, password, role) VALUES (?, ?, ?, ?, 'employee')");
        $stmt->bind_param("ssss", $name, $user, $email, $pass);
        if ($stmt->execute()) {
            $uid = $stmt->insert_id;
            $conn->query("INSERT INTO Employee (user_id, designation, salary, hotel_id) VALUES ($uid, '$desig', $salary, 1)");
            $msg_emp = "<div style='color:green; margin-bottom:10px;'>✔ Employee Created!</div>";
        }
    }
}

// Assign Task Logic
if (isset($_POST['assign_task'])) {
    $desc = $_POST['task_desc'];
    $emp_id = $_POST['emp_id'];
    $admin_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("INSERT INTO Task (description, assigned_to, assigned_by) VALUES (?, ?, ?)");
    $stmt->bind_param("sii", $desc, $emp_id, $admin_id);
    if($stmt->execute()) {
        $msg_task = "<div style='color:green; margin-bottom:10px;'>✔ Task Assigned!</div>";
    }
}

// Fetch Employees for Dropdown
$employees = $conn->query("SELECT User.user_id, User.name, Employee.designation FROM User JOIN Employee ON User.user_id = Employee.user_id WHERE role='employee'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manager Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Extra Dashboard Styles */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); text-align: center; border-bottom: 4px solid var(--primary-dark); }
        .stat-number { font-size: 2.5em; font-weight: bold; color: var(--primary-dark); display: block; }
        .stat-label { color: #777; font-size: 0.9em; text-transform: uppercase; letter-spacing: 1px; }
        
        .action-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 15px; }
        .menu-btn { padding: 20px; text-align: center; border-radius: 8px; color: white; transition: transform 0.2s; font-weight: 600; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .menu-btn:hover { transform: translateY(-3px); opacity: 0.95; }
        .menu-icon { font-size: 1.5em; }

        .section-title { font-size: 1.1em; color: #555; margin-bottom: 15px; border-left: 4px solid var(--primary-dark); padding-left: 10px; }
    </style>
</head>
<body>
    <div class="dashboard-container">
        
        <div class="header">
            <div>
                <h1>Welcome, Manager</h1>
                <p style="color:#777; margin-top:5px;">Overview of Hotel Operations</p>
            </div>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-number"><?php echo $stats['bookings']; ?></span>
                <span class="stat-label">Active Bookings</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?php echo $stats['rooms']; ?></span>
                <span class="stat-label">Total Rooms</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?php echo $stats['guests']; ?></span>
                <span class="stat-label">Registered Guests</span>
            </div>
            <div class="stat-card">
                <span class="stat-number"><?php echo $stats['employees']; ?></span>
                <span class="stat-label">Staff Members</span>
            </div>
        </div>

        <div class="card">
            <h3 class="section-title">Front Desk Operations</h3>
            <div class="action-grid">
                <a href="create_booking.php" class="menu-btn" style="background:#27ae60;">
                    <span class="menu-icon">📅</span> New Booking
                </a>
                <a href="bookings.php" class="menu-btn" style="background:#2980b9;">
                    <span class="menu-icon">🏨</span> Reservations
                </a>
                <a href="customers.php" class="menu-btn" style="background:#f39c12;">
                    <span class="menu-icon">👥</span> Guest List
                </a>
                <a href="order_service.php" class="menu-btn" style="background:#e67e22;">
                    <span class="menu-icon">🍽</span> Room Service
                </a>
            </div>
        </div>

        <div class="card">
            <h3 class="section-title">System Management</h3>
            <div class="action-grid">
                <a href="manage_rooms.php" class="menu-btn" style="background:#34495e;">
                    <span class="menu-icon">🛏</span> Manage Rooms
                </a>
                <a href="manage_services.php" class="menu-btn" style="background:#34495e;">
                    <span class="menu-icon">☕</span> Hotel Services
                </a>
                <a href="reports.php" class="menu-btn" style="background:#8e44ad;">
                    <span class="menu-icon">📊</span> View Reports
                </a>
            </div>
        </div>

        <div style="display:flex; gap:30px; flex-wrap: wrap;">
            
            <div class="card" style="flex:1; min-width: 300px;">
                <h3 class="section-title">Add New Staff</h3>
                <?php echo $msg_emp; ?>
                <form method="post">
                    <input type="text" name="name" placeholder="Full Name" required>
                    <input type="text" name="username" placeholder="System Username" required>
                    <input type="email" name="email" placeholder="Email Address" required>
                    <input type="password" name="password" placeholder="Password" required>
                    
                    <select name="designation" required>
                        <option value="" disabled selected>Select Role...</option>
                        <option value="Receptionist">Receptionist</option>
                        <option value="Housekeeper">Housekeeper</option>
                        <option value="Chef">Chef</option>
                        <option value="Waiter">Waiter</option>
                        <option value="Security">Security</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>

                    <input type="number" name="salary" placeholder="Salary" required>
                    <button type="submit" name="add_employee" style="background:var(--primary-dark); margin-top:10px;">Create Employee</button>
                </form>
            </div>

            <div class="card" style="flex:1; min-width: 300px;">
                <h3 class="section-title">Assign Task</h3>
                <?php echo $msg_task; ?>
                <form method="post">
                    <select name="emp_id" required>
                        <option value="">Select Staff Member...</option>
                        <?php 
                        if ($employees->num_rows > 0) {
                            while($row = $employees->fetch_assoc()) { 
                                echo "<option value='".$row['user_id']."'>".$row['name']." (".$row['designation'].")</option>";
                            }
                        }
                        ?>
                    </select>
                    <textarea name="task_desc" placeholder="Task Description (e.g. Clean Room 101, Repair AC in Lobby)" required style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px; min-height:100px; font-family:inherit;"></textarea>
                    <button type="submit" name="assign_task" style="background:#e67e22; margin-top:10px;">Assign Task</button>
                </form>
            </div>

        </div>
    </div>
</body>
</html>