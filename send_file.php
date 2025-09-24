<?php
session_start();
header('Content-Type: application/json');
include('config/db.php');

if (!isset($_SESSION['user_id'], $_POST['receiver_id']) || !isset($_FILES['file'])) {
    echo json_encode(['status'=>'error','msg'=>'Missing parameters']);
    exit();
}

$sender_id = (int)$_SESSION['user_id'];
$receiver_id = (int)$_POST['receiver_id'];
$file = $_FILES['file'];

// Allowed extensions
$allowed_images = ['jpg','jpeg','png','gif'];
$allowed_docs   = ['pdf','doc','docx','txt','zip'];
$allowed_audio  = ['mp3','wav','webm'];

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

$upload_dir = 'uploads/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

$filename = time() . '_' . preg_replace('/\s+/', '_', $file['name']);
$target   = $upload_dir . $filename;

// Try to move file
if (move_uploaded_file($file['tmp_name'], $target)) {
    
    // Detect file type
    if (in_array($ext, $allowed_images)) {
        $file_type = 'image';
    } elseif (in_array($ext, $allowed_audio)) {
        $file_type = 'audio';
    } elseif (in_array($ext, $allowed_docs)) {
        $file_type = 'document';
    } else {
        $file_type = 'file';
    }

    // Save in DB
    $stmt = $conn->prepare("
        INSERT INTO messages (sender_id, receiver_id, type, file_url, file_type, status, created_at)
        VALUES (?, ?, 'file', ?, ?, 'sent', NOW())
    ");
    $stmt->bind_param('iiss', $sender_id, $receiver_id, $target, $file_type);

    if ($stmt->execute()) {
        echo json_encode(['status'=>'success']);
    } else {
        echo json_encode(['status'=>'error','msg'=>'Database insert failed']);
    }

} else {
    echo json_encode(['status'=>'error','msg'=>'File upload failed']);
}
?>
