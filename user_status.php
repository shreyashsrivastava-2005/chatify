<?php
session_start();
include("config/db.php");

$data = [];
$res = $conn->query("SELECT id, last_active FROM users");
while($row=$res->fetch_assoc()){
    $isOnline = (time() - strtotime($row['last_active']) <= 60);
    $data[$row['id']] = $isOnline ? "online" : "offline";
}
echo json_encode($data);
