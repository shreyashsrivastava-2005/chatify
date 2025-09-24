<?php
session_start();
header('Content-Type: application/json');
include('config/db.php');

if (!isset($_SESSION['user_id'], $_GET['user_id'])) {
    echo json_encode([]);
    exit();
}

$currentUser = (int)$_SESSION['user_id'];
$otherUser = (int)$_GET['user_id'];

// Mark messages as delivered
$upd = $conn->prepare("
    UPDATE messages
    SET status = 'delivered'
    WHERE sender_id = ? AND receiver_id = ? AND status = 'sent'
");
$upd->bind_param('ii', $otherUser, $currentUser);
$upd->execute();

// Fetch conversation
$stmt = $conn->prepare("
    SELECT id, sender_id, receiver_id, message, type, status, file_url, file_type, created_at
    FROM messages
    WHERE (sender_id = ? AND receiver_id = ?)
       OR (sender_id = ? AND receiver_id = ?)
    ORDER BY created_at ASC
");
$stmt->bind_param('iiii', $currentUser, $otherUser, $otherUser, $currentUser);
$stmt->execute();
$res = $stmt->get_result();

$messages = [];
while ($row = $res->fetch_assoc()) {
    if ($row['type'] === 'file' && !empty($row['file_url'])) {
        // Ensure proper file_type
        $ext = strtolower(pathinfo($row['file_url'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif'])) $row['file_type'] = 'image';
        elseif (in_array($ext, ['mp3','wav','webm'])) $row['file_type'] = 'audio';
        else $row['file_type'] = 'file';
    }
    $messages[] = $row;
}

echo json_encode($messages);
exit();
?>
