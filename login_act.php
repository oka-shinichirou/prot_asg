<?php
// session_start();
// include('functions.php');

// if (
//   !isset($_POST['username']) || $_POST['username'] === '' ||
//   !isset($_POST['password']) || $_POST['password'] === ''
// ) {
//   exit('ParamError');
// }

// // DB接続
// $username = $_POST['username'];
// $password = $_POST['password'];

// //DB接続
// $pdo = connect_to_db();

// // SQL実行

// // username，password，deleted_atの3項目全ての条件満たすデータを抽出する．
// $sql = 'SELECT * FROM login_table WHERE username=:username AND deleted_at IS NULL';

// $stmt = $pdo->prepare($sql);
// $stmt->bindValue(':username', $username, PDO::PARAM_STR);
// $stmt->bindValue(':password', $password, PDO::PARAM_STR);
// $stmt->execute();

// $user = $stmt->fetch(PDO::FETCH_ASSOC);

// try {
//   $status = $stmt->execute();
// } catch (PDOException $e) {
//   echo json_encode(["sql error" => "{$e->getMessage()}"]);
//   exit();
// }


// // ユーザ有無で条件分岐
// if (!$user) {
//   echo "<p>ログイン情報に誤りがあります</p>";
//   echo "<a href=todo_login.php>ログイン</a>";
//   exit();
// } 

//   // ログイン成功時のみセッションに保存
// $_SESSION['session_id'] = session_id();
// $_SESSION['user_id']    = $user['id'];
// $_SESSION['username']   = $user['username'];

//   header("Location:input.php");
//   exit();

session_start();
include('functions.php');

// POSTチェック（ここはOK）
if (
  !isset($_POST['username']) || $_POST['username'] === '' ||
  !isset($_POST['password']) || $_POST['password'] === ''
) {
  exit('ParamError');
}

$username = $_POST['username'];
$password = $_POST['password'];

$pdo = connect_to_db();

// 🔴 まずは「平文password」で一致確認（今はこれでOK）
$sql = 'SELECT * FROM login_table
        WHERE username = :username
        AND password = :password
        AND deleted_at IS NULL';

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':username', $username, PDO::PARAM_STR);
$stmt->bindValue(':password', $password, PDO::PARAM_STR);
$stmt->execute();

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
  exit('ログイン失敗');
}

// ✅ ここで必ず user_id を入れる
$_SESSION['session_id'] = session_id();
$_SESSION['user_id']    = $user['id'];
$_SESSION['username']   = $user['username'];

header('Location: input.php');
exit();
