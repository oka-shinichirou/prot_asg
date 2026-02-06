<?php
session_start();
include('functions.php');
check_session_id();

if (!isset($_SESSION['user_id'])) {
  exit('SessionError');
}

$user_id = $_SESSION['user_id'];
$pdo = connect_to_db();

$sql = 'SELECT * FROM salon_profiles
        WHERE user_id = :user_id
        AND deleted_at IS NULL
        ORDER BY id DESC';

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);

try {
  $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}

$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

$output = '';
foreach ($result as $record) {
  $id = (int)$record['id'];

  // 数字を見やすく
  $total = number_format((int)$record['total_sales']);
  $tech  = number_format((int)$record['technical_sales']);
  $ret   = number_format((int)$record['retail_sales']);
  $gua   = number_format((int)$record['guarantee']);

  // URLっぽいならリンクに（空も考慮）
  $website = htmlspecialchars($record['website'] ?? '', ENT_QUOTES, 'UTF-8');
  $instagram = htmlspecialchars($record['instagram'] ?? '', ENT_QUOTES, 'UTF-8');
  $salon_name = htmlspecialchars($record['salon_name'] ?? '', ENT_QUOTES, 'UTF-8');
  $address    = htmlspecialchars($record['address'] ?? '', ENT_QUOTES, 'UTF-8');
  $birthdate  = htmlspecialchars($record['birthdate'] ?? '', ENT_QUOTES, 'UTF-8');
  $strength   = nl2br(htmlspecialchars($record['strength'] ?? '', ENT_QUOTES, 'UTF-8'));
  $message    = nl2br(htmlspecialchars($record['message'] ?? '', ENT_QUOTES, 'UTF-8'));



  $output .= "
    <article class='item'>
      <header class='item-head'>
        <div class='item-title'>
          <h2>サロン名：{$salon_name}</h2>
        </div>

        <div class='item-title'>
          <h2>氏名：{$_SESSION['username']}</h2>
          <p class='muted'>生年月日：{$birthdate}</p>
        </div>

        <div class='item-actions'>
          <a class='btn ghost' href='edit.php?id={$id}'>編集</a>
          <a class='btn danger' href='delete.php?id={$id}'>削除</a>
        </div>
      </header>

      <div class='item-body'>
        <div class='grid2'>
          <div class='kv'><span>サロン住所</span><p>{$address}</p></div>

          <div class='kv'><span>サロンHP・HOT PEPPER Beauty</span>
            <p>" . ($website !== '' ? "<a href='{$website}' target='_blank' rel='noopener noreferrer'>{$website}</a>" : "<span class='muted'>未入力</span>") . "</p>
          </div>

          <div class='kv'><span>instagramアカウント名</span>
            <p>" . ($instagram !== '' ? "<a href='{$instagram}' target='_blank' rel='noopener noreferrer'>{$instagram}</a>" : "<span class='muted'>未入力</span>") . "</p>
          </div>
        </div>

        <div class='sales'>
          <div class='chip'><span>ギネス総売上</span><strong>{$total}万円</strong></div>
          <div class='chip'><span>ギネス技術売上</span><strong>{$tech}万円</strong></div>
          <div class='chip'><span>ギネス店販売上</span><strong>{$ret}万円</strong></div>
          <div class='chip'><span>希望ギャランティ</span><strong>{$gua}万円</strong></div>
        </div>

        <div class='textblock'>
          <h3>自身の強み/ウリ</h3>
          <p>{$strength}</p>
        </div>

        <div class='textblock'>
          <h3>他の美容師に伝えられること</h3>
          <p>{$message}</p>
        </div>
      </div>
    </article>
  ";
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Discover new talent｜一覧</title>
  <link rel="stylesheet" href="./css/read.css">
</head>

<body>
  <main class="page">
    <section class="card">

      <div class="head">
        <h1 class="title">Discover new talent</h1>
        <p class="subtitle"><?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?> さんの登録一覧</p>

        <div class="top-links">
          <a class="btn" href="input.php">登録フォームへ戻る</a>
          <a class="btn ghost" href="logout.php">Logout</a>
        </div>
      </div>

      <div class="list">
        <?= $output !== '' ? $output : "<p class='empty'>まだ登録がありません。上の「登録フォームへ戻る」から追加してください。</p>" ?>
      </div>
    </section>
  </main>
</body>
</html>


