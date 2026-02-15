<?php
session_start();
include('functions.php');
check_session_id(); // ログインしてる人だけ見れる（全件表示でも管理画面としてはこれ推奨）

$pdo = connect_to_db();

// ★全件表示：user_id 条件を外す（deleted_at は残す）
$sql = '
SELECT
  sp.*,
  p.name AS prefecture_name,
  g.name AS gender_name,
  et.name AS employment_type_name,
  u.username AS user_name,
  GROUP_CONCAT(DISTINCT mi.name ORDER BY mi.id SEPARATOR " / ") AS menu_items_names,
  GROUP_CONCAT(DISTINCT mf.name ORDER BY mf.id SEPARATOR " / ") AS manufacturer_names
FROM salon_profiles sp
LEFT JOIN prefectures p
  ON sp.prefecture_id = p.id
LEFT JOIN genders g
  ON sp.gender_id = g.id
LEFT JOIN employment_types et
  ON sp.employment_type_id = et.id

-- ★誰の登録かも表示したいなら users を JOIN（テーブル名/カラム名はあなたのDBに合わせて）

LEFT JOIN login_table u
  ON sp.user_id = u.id

LEFT JOIN salon_profile_menu_items spmi
  ON sp.id = spmi.salon_profile_id
LEFT JOIN menu_items mi
  ON spmi.menu_item_id = mi.id
LEFT JOIN salon_profile_manufacturers spm
  ON sp.id = spm.salon_profile_id
LEFT JOIN manufacturers mf
  ON mf.id = spm.manufacturer_id

WHERE sp.deleted_at IS NULL
GROUP BY sp.id
ORDER BY sp.id DESC
';

$stmt = $pdo->prepare($sql);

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
  $total = number_format((int)($record['total_sales'] ?? 0));
  $tech  = number_format((int)($record['technical_sales'] ?? 0));
  $ret   = number_format((int)($record['retail_sales'] ?? 0));
  $gua   = number_format((int)($record['guarantee'] ?? 0));

  // URLっぽいならリンクに（空も考慮）
  $website   = htmlspecialchars($record['website'] ?? '', ENT_QUOTES, 'UTF-8');
  $instagram = htmlspecialchars($record['instagram'] ?? '', ENT_QUOTES, 'UTF-8');

  $salon_name = htmlspecialchars($record['salon_name'] ?? '', ENT_QUOTES, 'UTF-8');
  $address    = htmlspecialchars($record['address'] ?? '', ENT_QUOTES, 'UTF-8');
  $birthdate  = htmlspecialchars($record['birthdate'] ?? '', ENT_QUOTES, 'UTF-8');

  // ★誰の登録か（JOINできていれば表示、できてないなら未設定）
  $user_name = htmlspecialchars($record['user_name'] ?? '未設定', ENT_QUOTES, 'UTF-8');

  // 年齢
  $age = '';
  if (!empty($record['birthdate'])) {
    $birth = new DateTime($record['birthdate']);
    $today = new DateTime('today');
    $age = $birth->diff($today)->y;
  }

  // 美容師歴
  $career = '未設定';
  if (!empty($record['debut_date'])) {
    $start = new DateTime($record['debut_date']);
    $today = new DateTime('today');
    $diff  = $start->diff($today);
    $career = $diff->y . '年' . $diff->m . 'ヶ月';
  }

  $strength   = nl2br(htmlspecialchars($record['strength'] ?? '', ENT_QUOTES, 'UTF-8'));
  $message    = nl2br(htmlspecialchars($record['message'] ?? '', ENT_QUOTES, 'UTF-8'));
  $prefecture = htmlspecialchars($record['prefecture_name'] ?? '未設定', ENT_QUOTES, 'UTF-8');
  $gender     = htmlspecialchars($record['gender_name'] ?? '未設定', ENT_QUOTES, 'UTF-8');

  $menu_names     = htmlspecialchars($record['menu_items_names'] ?? '未設定', ENT_QUOTES, 'UTF-8');
  $manufacturers  = htmlspecialchars($record['manufacturer_names'] ?? '未設定', ENT_QUOTES, 'UTF-8');

  $school = htmlspecialchars($record['school_name'] ?? '未設定', ENT_QUOTES, 'UTF-8');
  $employment_type = htmlspecialchars($record['employment_type_name'] ?? '未設定', ENT_QUOTES, 'UTF-8');

  $concurrent = $record['concurrent_slots'] ?? null;
  $concurrent_view = $concurrent ? "{$concurrent}枠" : "未設定";

  $output .= "
    <article class='item'>
      <header class='item-head'>
        <div class='item-title'>
          <h2>サロン名：{$salon_name}</h2>
          <h2>氏名：{$user_name}</h2>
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
          <div class='kv'><span>都道府県</span><p>{$prefecture}</p></div>

          <div class='kv'><span>サロンHP・<br>HOT PEPPER Beauty</span>
            <p>" . ($website !== '' ? "<a href='{$website}' target='_blank' rel='noopener noreferrer'>{$website}</a>" : "<span class='muted'>未入力</span>") . "</p>
          </div>

          <div class='kv'><span>instagramアカウント名</span>
            <p>" . ($instagram !== '' ? "<a href='{$instagram}' target='_blank' rel='noopener noreferrer'>{$instagram}</a>" : "<span class='muted'>未入力</span>") . "</p>
          </div>

          <div class='kv'><span>年齢</span><p>" . ($age !== '' ? "{$age}歳" : "未設定") . "</p></div>
          <div class='kv'><span>性別</span><p>{$gender}</p></div>
          <div class='kv'><span>出身美容専門学校</span><p>{$school}</p></div>
          <div class='kv'><span>美容師歴</span><p>{$career}</p></div>
          <div class='kv'><span>現在勤務している<br>サロンへの入社形態</span><p>{$employment_type}</p></div>
          <div class='kv'><span>枠数</span><p>{$concurrent_view}</p></div>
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

        <div class='textblock'>
          <h3>対応できる項目</h3>
          <p>{$menu_names}</p>
        </div>

        <div class='textblock'>
          <h3>取り扱いメーカー</h3>
          <p>{$manufacturers}</p>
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
  <title>Discover new talent｜一覧（全件）</title>
  <link rel="stylesheet" href="./css/total_list.css">
</head>

<body>
  <main class="page">
    <section class="card">

      <div class="head">
        <h1 class="title">Discover new talent</h1>
        <p class="subtitle">登録一覧（全ユーザー）</p>

        <div class="top-links">
          <a class="btn" href="read.php">※個人一覧</a>
          <a class="btn ghost" href="logout.php">Logout</a>
        </div>
      </div>

      <div class="list">
        <?= $output !== '' ? $output : "<p class='empty'>まだ登録がありません。</p>" ?>
      </div>
    </section>
  </main>
</body>
</html>
