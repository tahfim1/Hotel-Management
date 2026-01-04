<?php
session_start();
include 'db_connect.php';

$error_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $expected_role = $_POST['expected_role'];

    $stmt = $conn->prepare("SELECT user_id, password, role, name FROM User WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $hashed_password, $role, $name);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            if ($role == $expected_role) {
                $_SESSION['user_id'] = $id;
                $_SESSION['role'] = $role;
                $_SESSION['name'] = $name;

                if ($role == 'admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: employee_dashboard.php");
                }
                exit();
            } else {
                $error_msg = "Access Denied: You are in the wrong login box.";
            }
        } else {
            $error_msg = "Invalid Password!";
        }
    } else {
        $error_msg = "Username not found!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hotel Login</title>
    <link rel="stylesheet" href="style.css"> </head>
<body class="login-body"> <div class="login-container">
        <div class="login-box admin-side">
            <h2>Admin Login</h2>
            <?php if($error_msg && $_POST['expected_role']=='admin') echo "<p style='color:orange'>$error_msg</p>"; ?>
            
            <form method="post">
                <input type="hidden" name="expected_role" value="admin">
                <input type="text" name="username" placeholder="Admin Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit">Login</button>
            </form>
            
            <p style="margin-top: 15px; font-size: 0.9em;">
                New? <a href="admin_signup.php">Register as Admin</a>
            </p>
        </div>

        <div class="login-box employee-side">
            <h2>Employee Login</h2>
            <?php if($error_msg && $_POST['expected_role']=='employee') echo "<p style='color:red'>$error_msg</p>"; ?>
            
            <form method="post">
                <input type="hidden" name="expected_role" value="employee">
                <input type="text" name="username" placeholder="Staff Username" required>
                <input type="password" name="password" placeholder="Password" required>
                <button type="submit">Login to Dashboard</button>
            </form>
        </div>
    </div>

</body>
</html>