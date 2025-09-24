<?php
session_start();
error_reporting(0);
header('Content-Type: application/json');
include('config/db.php');

if (!isset($_SESSION['user_id']) || !isset($_POST['from_user'])) {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid request']);
    exit();
}

$currentUser = (int)$_SESSION['user_id'];
$fromUser = (int)$_POST['from_user'];

/* Mark messages from $fromUser to $currentUser as 'seen' */
$stmt = $conn->prepare("
    UPDATE messages
    SET status = 'seen'
    WHERE sender_id = ? AND receiver_id = ? AND status != 'seen'
");
$stmt->bind_param('ii', $fromUser, $currentUser);
$stmt->execute();

echo json_encode(['status' => 'ok']);
exit();
?>
