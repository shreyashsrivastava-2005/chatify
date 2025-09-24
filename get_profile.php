<?php
session_start();
include("config/db.php");

if(!isset($_SESSION['user_id'])){ echo json_encode([]); exit; }

$stmt = $conn->prepare("SELECT username, about, profile_pic FROM users WHERE id=?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();

echo json_encode($result);
