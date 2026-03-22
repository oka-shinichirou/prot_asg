<?php
include('config.php');

function connect_to_db()
{
  global $db_host, $db_name, $db_user, $db_pass;

  $dbn = "mysql:dbname={$db_name};charset=utf8mb4;host={$db_host}";

  try {
    return new PDO($dbn, $db_user, $db_pass, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
      PDO::ATTR_TIMEOUT => 10,
    ]);
  } catch (PDOException $e) {
    exit('DBError: ' . $e->getMessage());
  }
}

// ログイン状態のチェック関数
function check_session_id()
{
  if (!isset($_SESSION['session_id']) || $_SESSION['session_id'] !== session_id()) {
    header('Location:login.php');
    exit();
  } else {
    session_regenerate_id(true);
    $_SESSION['session_id'] = session_id();
  }
}

// 管理者のチェック関数
function check_admin()
{
  if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== 1) {
    header("Location:read.php");
    exit();
  } else {
    session_regenerate_id(true);
    $_SESSION['session_id'] = session_id();
  }
}