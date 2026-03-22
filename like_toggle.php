<?php
session_start();
include('functions.php');
check_session_id();
check_admin();

header('Content-Type: application/json; charset=UTF-8');

$user_id = (int)$_SESSION['user_id'];
$salon_profile_id = isset($_POST['salon_profile_id']) ? (int)$_POST['salon_profile_id'] : 0;
if ($salon_profile_id === 0) {
  echo json_encode(['ok' => false, 'message' => 'paramError']);
  exit();
}

$pdo = connect_to_db();

// いいね済み？
$sql = 'SELECT 1 FROM likes WHERE user_id=:user_id AND salon_profile_id=:sid LIMIT 1';
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':sid', $salon_profile_id, PDO::PARAM_INT);
$stmt->execute();
$liked = (bool)$stmt->fetchColumn();

if ($liked) {
  $sql = 'DELETE FROM likes WHERE user_id=:user_id AND salon_profile_id=:sid';
  $newLiked = false;
} else {
  $sql = 'INSERT IGNORE INTO likes (user_id, salon_profile_id) VALUES (:user_id, :sid)';
  $newLiked = true;
}
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':sid', $salon_profile_id, PDO::PARAM_INT);
$stmt->execute();

// 数
$sql = 'SELECT COUNT(*) FROM likes WHERE salon_profile_id=:sid';
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':sid', $salon_profile_id, PDO::PARAM_INT);
$stmt->execute();
$count = (int)$stmt->fetchColumn();

echo json_encode(['ok' => true, 'liked' => $newLiked, 'count' => $count]);
