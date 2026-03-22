<?php
session_start();
include('functions.php');
check_session_id();

$id = (int)$_GET["id"];
$pdo = connect_to_db();

/* =========================
  ① 画像パス取得
========================= */
$sql = "SELECT profile_image FROM salon_profiles WHERE id=:id";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();

$record = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$record) {
  exit('Not Found');
}

$img = trim($record['profile_image'] ?? '');

/* =========================
  ② DELETE
========================= */
$sql = "DELETE FROM salon_profiles WHERE id=:id";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);

try {
  $stmt->execute();

  /* =========================
    ③ 画像削除
  ========================= */
  if (
    $img !== '' &&
    file_exists(__DIR__ . '/' . $img)
  ) {
    unlink(__DIR__ . '/' . $img);
  }

} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}

/* =========================
  ④ リダイレクト
========================= */
header("Location:input.php");
exit();