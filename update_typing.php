<?php
session_start();
error_reporting(0);
header('Content-Type: application/json');
include('config/db.php');
if(!isset($_SESSION['user_id'])) { echo json_encode(['status'=>'error']); exit(); }
$userId = $_SESSION['user_id'];
$isTyping = isset($_POST['is_typing']) ? (int)$_POST['is_typing'] : 0;
$stmt = $conn->prepare('INSERT INTO typing_status (user_id, is_typing) VALUES (?,?) ON DUPLICATE KEY UPDATE is_typing=?');
$stmt->bind_param('iii', $userId, $isTyping, $isTyping);
$stmt->execute();
echo json_encode(['status'=>'ok']);
?>