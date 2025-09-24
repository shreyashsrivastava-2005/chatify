<?php
// Update credentials if needed
$host = "localhost";
$user = "root";
$pass = "";
$db   = "chat_app";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    // In production you may want to log this instead of showing.
    die("DB Connection failed: " . $conn->connect_error);
}
?>