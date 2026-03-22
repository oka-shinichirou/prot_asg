<?php
session_start();
include('functions.php');
check_session_id();

if (!isset($_SESSION['user_id'])) {
  exit('SessionError');
}

$user_id = $_SESSION['user_id'];
$pdo = connect_to_db();

$sql = 'SELECT sp.*, p.name AS prefecture_name, g.name AS gender_name,et.name AS employment_type_name,
GROUP_CONCAT(DISTINCT mi.name ORDER BY mi.id SEPARATOR " / ") AS menu_items_names,
GROUP_CONCAT(DISTINCT mf.name ORDER BY mf.id SEPARATOR " / ") AS manufacturer_names
FROM salon_profiles sp
LEFT JOIN prefectures p
  ON sp.prefecture_id = p.id
LEFT JOIN genders g
  ON sp.gender_id = g.id
LEFT JOIN salon_profile_menu_items spmi
  ON sp.id = spmi.salon_profile_id
LEFT JOIN menu_items mi
  ON spmi.menu_item_id = mi.id
LEFT JOIN salon_profile_manufacturers spm
  ON sp.id = spm.salon_profile_id
LEFT JOIN manufacturers mf
  ON mf.id = spm.manufacturer_id
LEFT JOIN employment_types et
  ON sp.employment_type_id = et.id
WHERE sp.user_id = :user_id
  AND sp.deleted_at IS NULL
GROUP BY sp.id
ORDER BY sp.id DESC
';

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
  // ギネス売上更新年月（DATE: YYYY-MM-DD → 表示: YYYY年MM月）
  $guinness_updated_view = '未設定';
  if (!empty($record['guinness_updated_at'])) {
    $d = new DateTime($record['guinness_updated_at']);
    $guinness_updated_view = $d->format('Y年m月');
  }
  $total = number_format((int)$record['total_sales']);
  $tech  = number_format((int)$record['technical_sales']);
  $ret   = number_format((int)$record['retail_sales']);

  // URLっぽいならリンクに（空も考慮）
  $website = htmlspecialchars($record['website'] ?? '', ENT_QUOTES, 'UTF-8');
  $instagram_raw = $record['instagram'] ?? '';
  $instagram = htmlspecialchars($instagram_raw, ENT_QUOTES, 'UTF-8');
  $salon_name = htmlspecialchars($record['salon_name'] ?? '', ENT_QUOTES, 'UTF-8');
  $address    = htmlspecialchars($record['address'] ?? '', ENT_QUOTES, 'UTF-8');
  $birthdate  = htmlspecialchars($record['birthdate'] ?? '', ENT_QUOTES, 'UTF-8');
  $age = '';
  if (!empty($record['birthdate'])) {
    $birth = new DateTime($record['birthdate']);
    $today = new DateTime('today');
    $age = $birth->diff($today)->y;
  }
  $career = '未設定';
  if (!empty($record['debut_date'])) {
    $start = new DateTime($record['debut_date']);
    $today = new DateTime('today');
    $diff  = $start->diff($today);
  // 例）12年3ヶ月
  $career = $diff->y . '年' . $diff->m . 'ヶ月';
  }
  $strength   = nl2br(htmlspecialchars($record['strength'] ?? '', ENT_QUOTES, 'UTF-8'));
  $message    = nl2br(htmlspecialchars($record['message'] ?? '', ENT_QUOTES, 'UTF-8'));
  $prefecture = htmlspecialchars($record['prefecture_name'] ?? '未設定', ENT_QUOTES, 'UTF-8');
  $gender = htmlspecialchars($record['gender_name'] ?? '未設定', ENT_QUOTES, 'UTF-8');
  $menu_names = htmlspecialchars($record['menu_items_names'] ?? '未設定', ENT_QUOTES, 'UTF-8');
  $manufacturers = htmlspecialchars($record['manufacturer_names'] ?? '未設定', ENT_QUOTES, 'UTF-8');
  $school = htmlspecialchars($record['school_name'] ?? '未設定', ENT_QUOTES, 'UTF-8');
  $employment_type = htmlspecialchars($record['employment_type_name'] ?? '未設定',ENT_QUOTES,'UTF-8');
  $concurrent = $record['concurrent_slots'];$concurrent_view = $concurrent ? "{$concurrent}枠" : "未設定";

  $profile_image_html = '';

  if (!empty($record['profile_image'])) {
    $img = htmlspecialchars($record['profile_image'], ENT_QUOTES, 'UTF-8');
    $profile_image_html = "
      <img src='{$img}'
          alt='プロフィール画像'
          class='profile-img'>
    ";
  }

  $output .= "
    <article class='item'>
      <header class='item-head'>
      <div class='item-title'>
       {$profile_image_html}
        <h2>サロン名：{$salon_name}</h2>
        <p class='muted'>氏名：" . htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') . "</p>
        <p class='birth'>生年月日：{$birthdate}</p>
      </div>

        <div class='item-actions'>
          <a class='btn ghost' href='edit.php?id={$id}'>編集</a>
          <a class='btn danger js-delete' href='delete.php?id={$id}'>削除</a>
        </div>
      </header>

      <div class='item-body'>
        <div class='grid2'>
          <div class='kv'><span>サロン住所</span><p>{$address}</p></div>

          <div class='kv'><span>都道府県</span><p>{$prefecture}</p></div>

          <div class='kv'><span>サロンHP・HOT PEPPER Beauty</span>
            <p>" . ($website !== '' ? "<a href='{$website}' target='_blank' rel='noopener noreferrer'>{$website}</a>" : "<span class='muted'>未入力</span>") . "</p>
          </div>

          <div class='kv'><span>instagramアカウント名</span>
            <p>" . (!empty($instagram_raw)
              ? "<a href='https://www.instagram.com/{$instagram_raw}/' target='_blank' rel='noopener noreferrer'>@{$instagram}</a>"
              : "<span class='muted'>未入力</span>"
            ) . "</p>
          </div>

          <div class='kv'><span>年齢</span><p>{$age}歳</p></div>

          <div class='kv'><span>性別</span><p>{$gender}</p></div>

          <div class='kv'><span>出身美容専門学校</span><p>{$school}</p></div>

          <div class='kv'><span>美容師歴</span><p>{$career}</p></div>

          <div class='kv'><span>現在勤務しているサロンへの入社形態</span><p>{$employment_type}</p></div>

          <div class='kv'><span>枠数</span><p>{$concurrent_view}</p></div>

        </div>

        <div class='sales'>
          <div class='chip'><span>ギネス総売上</span><strong>{$total}万円</strong></div>
          <div class='chip'><span>ギネス技術売上</span><strong>{$tech}万円</strong></div>
          <div class='chip'><span>ギネス店販売上</span><strong>{$ret}万円</strong></div>
          <div class='chip'><span>ギネス売上更新年月</span><strong>{$guinness_updated_view}</strong></div>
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
  <title>Discover new talent｜一覧</title>
  <link rel="stylesheet" href="./css/read.css">
</head>

<body>
  <main class="page">
    <section class="card">

      <div class="head">
        <div class="head-left">
        <h1 class="title">Discover new talent</h1>
        <p class="subtitle"><?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?> さんの登録一覧</p>
      </div>

      <div class="top-links">
        <a class="btn ghost" href="logout.php">Logout</a>
      </div>
      </div>

      <div class="list">
        <?= $output !== '' ? $output : "<p class='empty'>まだ登録がありません。上の「登録フォームへ戻る」から追加してください。</p>" ?>
      </div>
    </section>
  </main>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <script>
$(function(){

  $('.js-delete').on('click', function(e){

    if(!confirm('このプロフィールを削除します。よろしいですか？')){
      e.preventDefault(); // キャンセルなら遷移を止める
    }

  });

});
</script>
</body>
</html>


