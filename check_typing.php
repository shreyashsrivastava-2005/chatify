<?php
session_start();
error_reporting(0);
header('Content-Type: application/json');
include('config/db.php');
if(!isset($_SESSION['user_id']) || !isset($_GET['user_id'])){ echo json_encode(['is_typing'=>0]); exit(); }
$otherUser = (int)$_GET['user_id'];
$stmt = $conn->prepare('SELECT is_typing FROM typing_status WHERE user_id=?');
$stmt->bind_param('i', $otherUser);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
echo json_encode(['is_typing' => $row ? (int)$row['is_typing'] : 0]);
?>