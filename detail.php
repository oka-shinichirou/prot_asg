<?php
session_start();
include('functions.php');
check_session_id();
check_admin();

$pdo = connect_to_db();

$back = $_GET['back'] ?? 'total_list.php';
$back = htmlspecialchars($back, ENT_QUOTES, 'UTF-8');

if (!isset($_GET['id'])) exit('ParamError: id');
$id = (int)$_GET['id'];

$sql = 'SELECT sp.*,
  p.name AS prefecture_name,
  g.name AS gender_name,
  et.name AS employment_type_name,
  u.username AS user_name,
  GROUP_CONCAT(DISTINCT mi.name ORDER BY mi.id SEPARATOR " / ") AS menu_items_names,
  GROUP_CONCAT(DISTINCT mf.name ORDER BY mf.id SEPARATOR " / ") AS manufacturer_names,
  COUNT(DISTINCT l.id) AS like_count
FROM salon_profiles sp
LEFT JOIN prefectures p ON sp.prefecture_id = p.id
LEFT JOIN genders g ON sp.gender_id = g.id
LEFT JOIN employment_types et ON sp.employment_type_id = et.id
LEFT JOIN login_table u ON sp.user_id = u.id
LEFT JOIN salon_profile_menu_items spmi ON sp.id = spmi.salon_profile_id
LEFT JOIN menu_items mi ON spmi.menu_item_id = mi.id
LEFT JOIN salon_profile_manufacturers spm ON sp.id = spm.salon_profile_id
LEFT JOIN manufacturers mf ON mf.id = spm.manufacturer_id
LEFT JOIN likes l ON sp.id = l.salon_profile_id
WHERE sp.id=:id AND sp.deleted_at IS NULL
GROUP BY sp.id';

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);

try {
  $stmt->execute();
} catch (PDOException $e) {
  exit('sqlError: '.$e->getMessage());
}

$r = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$r) exit('Not Found');

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function link_or_empty($url){
  $url = trim((string)$url);
  if ($url === '') {
    return "<span class='muted'>未入力</span>";
  }

  $safe = h($url);

  if (!preg_match('/^https?:\/\//', $safe)) {
    $safe = 'https://' . $safe;
  }

  return "<a href='{$safe}' target='_blank' rel='noopener noreferrer'>{$safe}</a>";
}

  function insta_link_or_empty($user){
  $user = trim((string)$user);
  if ($user === '') return "<span class='muted'>未入力</span>";

  $user = ltrim($user, '@');                 // 念のため
  $user = preg_replace('/[^a-zA-Z0-9._]/', '', $user); // 安全化
  if ($user === '') return "<span class='muted'>未入力</span>";

  $safe = htmlspecialchars($user, ENT_QUOTES, 'UTF-8');
  return "<a href='https://www.instagram.com/{$safe}/' target='_blank' rel='noopener noreferrer'>@{$safe}</a>";
}

// 実績バッジ（total_list.php と同じロジック）
$total_sales_raw = (int)($r['total_sales'] ?? 0);
$badge_text = '';
if ($total_sales_raw >= 500)      $badge_text = '★★★★★ 500万';
elseif ($total_sales_raw >= 400)  $badge_text = '★★★★ 400万';
elseif ($total_sales_raw >= 300)  $badge_text = '★★★ 300万';
elseif ($total_sales_raw >= 200)  $badge_text = '★★ 200万';
elseif ($total_sales_raw >= 100)  $badge_text = '★ 100万';

// 数値
$total = (int)($r['total_sales'] ?? 0);
$tech  = (int)($r['technical_sales'] ?? 0);
$ret   = (int)($r['retail_sales'] ?? 0);

$total_f = number_format($total);
$tech_f  = number_format($tech);
$ret_f   = number_format($ret);
$guinness_updated_view = '未設定';
if (!empty($r['guinness_updated_at'])) {
  $dt = new DateTime($r['guinness_updated_at']);
  $guinness_updated_view = $dt->format('Y年m月');
}

/* 年齢 */
$age = '';
if (!empty($r['birthdate'])) {
  $birth = new DateTime($r['birthdate']);
  $today = new DateTime('today');
  $age = $birth->diff($today)->y . '歳';
} else {
  $age = '未設定';
}

/* 美容師歴 */
$career = '未設定';
if (!empty($r['debut_date'])) {
  $start = new DateTime($r['debut_date']);
  $today = new DateTime('today');
  $diff  = $start->diff($today);
  $career = $diff->y . '年' . $diff->m . 'ヶ月';
}

/* 枠数 */
$concurrent = $r['concurrent_slots'] ?? null;
$concurrent_view = $concurrent ? ((int)$concurrent . '枠') : '未設定';

/* URL/表示 */
$website   = trim((string)($r['website'] ?? ''));
$instagram = trim((string)($r['instagram'] ?? ''));

function link_or_text($v){
  $v = trim((string)$v);
  if ($v === '') return "<span class='muted'>未入力</span>";
  $hv = htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
  // URLっぽい場合だけリンクに（httpが無い場合はそのまま文字で）
  if (preg_match('/^https?:\/\//i', $v)) {
    return "<a href='{$hv}' target='_blank' rel='noopener noreferrer'>{$hv}</a>";
  }
  return $hv;
}

$img_html = '';
if (!empty($r['profile_image'])) {
  $img_html = "<img class='detail-img' src='".h($r['profile_image'])."' alt='profile'>";
}
?>
<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Discover new talent｜詳細</title>
  <link rel="stylesheet" href="./css/detail.css">
</head>
<body>

<main class="page">
  <section class="card detail-card detail-wrap">

    <div class="head">
      <h1 class="title">Discover new talent</h1>
      <p class="subtitle">詳細</p>

        <div class="top-links">
          <a class="btn ghost" href="<?= $back ?>">一覧へ戻る</a>
        </div>
    </div>

    <div class="detail-hero">
      <div>
        <?= $img_html !== '' ? $img_html : "<div class='no-img' style='height:380px;'>No Image</div>" ?>
      </div>

      <div>
        <h2 style="margin:0;">サロン名：<?= h($r['salon_name'] ?? '') ?></h2>
        <p class="muted" style="margin:6px 0 0;">氏名：<?= h($r['user_name'] ?? '未設定') ?></p>
        <p class="muted" style="margin:6px 0 0;">
          <?= h($r['prefecture_name'] ?? '未設定') ?> /
          <?= h($r['employment_type_name'] ?? '未設定') ?> 
        </p>

        <?php if ($badge_text !== ''): ?>
          <div class="big-badge">
            <span class="stars"><?= h($badge_text) ?></span>
            <span class="label"></span>
          </div>
        <?php endif; ?>

        <div class="sales" style="margin-top:14px;">
          <div class="chip"><span>ギネス総売上</span><strong><?= $total_f ?>万円</strong></div>
          <div class="chip"><span>ギネス技術売上</span><strong><?= $tech_f ?>万円</strong></div>
          <div class="chip"><span>ギネス店販売上</span><strong><?= $ret_f ?>万円</strong></div>
          <div class="chip"><span>ギネス売上更新年月</span><strong><?= h($guinness_updated_view) ?></strong></div>
        </div>

        <div class="detail-grid2">
          <div class="kv"><span>サロン住所</span><p><?= h($r['address'] ?? '未設定') ?></p></div>
          <div class="kv"><span>出身美容専門学校</span><p><?= h($r['school_name'] ?? '未設定') ?></p></div>
          
          <div class="kv"><span>サロンHP・HOT PEPPER Beauty</span><p><?= link_or_empty($website) ?></p></div>
          <div class="kv"><span>instagramアカウント名</span><p><?= insta_link_or_empty($instagram) ?></p></div>

          <div class="kv"><span>年齢</span><p><?= h($age) ?></p></div>
          <div class="kv"><span>性別</span><p><?= h($r['gender_name'] ?? '未設定') ?></p></div>
          

          <div class="kv"><span>美容師歴</span><p><?= h($career) ?></p></div>
          <div class="kv"><span>枠数</span><p><?= h($concurrent_view) ?></p></div>
        </div>
      </div>
    </div>

    <!-- 強み/伝えられること -->
    <div class="section">
      <h3>自身の強み / ウリ</h3>
      <p><?= nl2br(h($r['strength'] ?? '未入力')) ?></p>
    </div>

    <div class="section">
      <h3>他の美容師に伝えられること</h3>
      <p><?= nl2br(h($r['message'] ?? '未入力')) ?></p>
    </div>

    <div class="section">
      <h3>対応できる項目</h3>
      <p><?= h($r['menu_items_names'] ?? '未設定') ?></p>
    </div>

    <div class="section">
      <h3>取り扱いメーカー</h3>
      <p><?= h($r['manufacturer_names'] ?? '未設定') ?></p>
    </div>

  </section>
</main>
</body>
</html>