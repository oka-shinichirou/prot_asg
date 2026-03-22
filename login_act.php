<?php
session_start();
include('functions.php');

if (
  !isset($_POST['username']) || $_POST['username'] === '' ||
  !isset($_POST['password']) || $_POST['password'] === ''
) {
  exit('ParamError');
}

$username = $_POST['username'];
$password = $_POST['password'];

$pdo = connect_to_db();

// username だけで取得
$sql = 'SELECT * FROM login_table
        WHERE username = :username
        AND deleted_at IS NULL';

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':username', $username, PDO::PARAM_STR);
$stmt->execute();

$user = $stmt->fetch(PDO::FETCH_ASSOC);

// ユーザーが存在しない
if (!$user) {
  exit('ログイン失敗（ユーザーなし）');
}

// パスワード検証
if (!password_verify($password, $user['password'])) {
  exit('ログイン失敗（パスワード違い）');
}

// ログイン成功（セッション再生成推奨）
session_regenerate_id(true);

$_SESSION['session_id'] = session_id();
$_SESSION['user_id']    = (int)$user['id'];
$_SESSION['username']   = $user['username'];
$_SESSION['is_admin']   = (int)($user['is_admin'] ?? 0);

// ===== 分岐：管理者 =====
if ($_SESSION['is_admin'] === 1) {
  header('Location: total_list.php');
  exit();
}

// ===== 分岐：一般ユーザー =====

// ★プロフィール存在チェック（未削除のみ）
$sql2 = 'SELECT id FROM salon_profiles
         WHERE user_id = :user_id
         AND deleted_at IS NULL
         LIMIT 1';
$stmt2 = $pdo->prepare($sql2);
$stmt2->bindValue(':user_id', $_SESSION['user_id'], PDO::PARAM_INT);
$stmt2->execute();
$profile = $stmt2->fetch(PDO::FETCH_ASSOC);

// ★分岐：存在する→read / 存在しない→input
if ($profile) {
  header('Location: read.php');
  exit();
} else {
  header('Location: input.php');
  exit();
}

