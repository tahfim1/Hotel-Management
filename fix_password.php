<?php
include 'db_connect.php';

// The account you want to fix
$email = "admin@hotel.com";
$new_pass = "admin123";

// Generate a fresh, valid hash
$new_hash = password_hash($new_pass, PASSWORD_DEFAULT);

// Update the database directly
$sql = "UPDATE User SET password = '$new_hash' WHERE email = '$email'";

if ($conn->query($sql) === TRUE) {
    echo "<h1>SUCCESS</h1>";
    echo "<p>Password for <b>$email</b> has been reset.</p>";
    echo "<p>New Hash stored: $new_hash</p>";
    echo "<p>You can now login with password: <b>admin123</b></p>";
    echo "<a href='login.php'>Go to Login</a>";
} else {
    echo "Error updating record: " . $conn->error;
}
?>