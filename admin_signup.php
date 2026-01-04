<?php
include 'db_connect.php';
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $designation = $_POST['designation'];
    $role = 'admin';

    // 1. Check if Username or Email exists
    $check = $conn->prepare("SELECT user_id FROM User WHERE email = ? OR username = ?");
    $check->bind_param("ss", $email, $username);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $message = "<div style='color:red; margin-bottom:10px;'>Error: Username or Email already taken!</div>";
    } else {
        // 2. Insert into User Table
        $stmt = $conn->prepare("INSERT INTO User (name, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $username, $email, $password, $role);

        if ($stmt->execute()) {
            $new_id = $stmt->insert_id;
            
            // 3. Insert into Admin Table
            $stmt2 = $conn->prepare("INSERT INTO Admin (user_id, designation) VALUES (?, ?)");
            $stmt2->bind_param("is", $new_id, $designation);
            
            if ($stmt2->execute()) {
                $message = "<div style='color:green; margin-bottom:10px;'>Success! Account Created.</div>";
            } else {
                $message = "<div style='color:red;'>Error saving Admin details.</div>";
            }
        } else {
            $message = "<div style='color:red;'>Database Error.</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="signup-wrapper">

    <div class="signup-card">
        <h2 style="color:var(--primary-dark); margin-bottom:20px;">Register New Admin</h2>
        
        <?php echo $message; ?>

        <form method="post">
            <input type="text" name="name" placeholder="Full Name" required>
            
            <input type="text" name="username" placeholder="Choose a Username" required>
            
            <input type="email" name="email" placeholder="Email Address" required>
            
            <input type="password" name="password" placeholder="Password" required>
            
            <select name="designation" required>
                <option value="" disabled selected>Select Designation...</option>
                <option value="General Manager">General Manager</option>
                <option value="Hotel Manager">Hotel Manager</option>
                <option value="IT Administrator">IT Administrator</option>
                <option value="Director">Director</option>
            </select>

            <button type="submit" style="background-color:var(--primary-dark); color:white; margin-top:20px;">Create Account</button>
        </form>

        <p style="margin-top: 20px;">
            <a href="login.php" style="color:var(--primary-dark); font-weight:bold;">← Back to Login</a>
        </p>
    </div>

</body>
</html>