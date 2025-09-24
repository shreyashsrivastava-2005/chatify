<?php
session_start();
include("config/db.php");

if (!isset($_SESSION['user_id'])) {
    exit();
}

$currentUserId = $_SESSION['user_id'];

// Fetch all other users with their last_active
$stmt = $conn->prepare("SELECT id, username, last_active FROM users WHERE id != ?");
$stmt->bind_param("i", $currentUserId);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $status = "Offline";
    if ($row['last_active']) {
        $last_active = strtotime($row['last_active']);
        if ($last_active > strtotime("-2 minutes")) {
            $status = "<span style='color:limegreen;'>● Online</span>";
        } else {
            $status = "Last seen " . date("d M H:i", $last_active);
        }
    }
    ?>
    <div class="user" data-id="<?php echo $row['id']; ?>">
        <strong><?php echo htmlspecialchars($row['username']); ?></strong><br>
        <small><?php echo $status; ?></small>
    </div>
    <?php
}
?>
