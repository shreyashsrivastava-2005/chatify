<?php
session_start();
header('Content-Type: application/json');
include('config/db.php');

if (!isset($_SESSION['user_id'], $_POST['receiver_id'], $_POST['message'])) {
    echo json_encode(['status'=>'error','msg'=>'Missing parameters']);
    exit();
}

$sender_id = (int)$_SESSION['user_id'];
$receiver_id = (int)$_POST['receiver_id'];
$message = trim($_POST['message']);

if ($message === '') {
    echo json_encode(['status'=>'error','msg'=>'Message is empty']);
    exit();
}

// Insert text message
$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message, type) VALUES (?, ?, ?, 'text')");
$stmt->bind_param('iis', $sender_id, $receiver_id, $message);

if ($stmt->execute()) {
    echo json_encode(['status'=>'success']);
} else {
    echo json_encode(['status'=>'error','msg'=>'Failed to send']);
}
