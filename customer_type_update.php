<?php
session_start();
include('functions.php');
check_session_id();

$pdo = connect_to_db();

$id = $_POST['salon_profile_id'] ?? '';
$type = $_POST['customer_type'] ?? '';

if ($id === '' || $type === '') {
    echo json_encode(['ok'=>false,'message'=>'param error']);
    exit;
}

$sql = "UPDATE salon_profiles
        SET customer_type = :type
        WHERE id = :id";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':type', $type, PDO::PARAM_STR);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);

$status = $stmt->execute();

echo json_encode([
    'ok'=>$status
]);