<?php
session_start();
include('functions.php');
check_session_id();
check_admin();

$pdo = connect_to_db();
$me = (int)$_SESSION['user_id'];

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/* =========================
  お気に入り一覧（likes JOIN）
========================= */
$sql = 'SELECT
  sp.*,
  p.name AS prefecture_name,
  g.name AS gender_name,
  u.username AS user_name,
  COUNT(DISTINCT l2.id) AS like_count
FROM likes l
INNER JOIN salon_profiles sp
  ON sp.id = l.salon_profile_id
LEFT JOIN prefectures p
  ON sp.prefecture_id = p.id
LEFT JOIN genders g
  ON sp.gender_id = g.id
LEFT JOIN login_table u
  ON sp.user_id = u.id

/* ★全体のいいね数（人気度）を数える用 */
LEFT JOIN likes l2
  ON sp.id = l2.salon_profile_id

WHERE l.user_id = :me
  AND sp.deleted_at IS NULL
GROUP BY sp.id
ORDER BY MAX(l.id) DESC
';

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':me', $me, PDO::PARAM_INT);

try {
  $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => $e->getMessage()]);
  exit();
}

$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

$fav_count = count($result);

$output = '';
foreach ($result as $r) {
  $id = (int)$r['id'];
  $like_count = (int)($r['like_count'] ?? 0);
  $heart = '♥';
  $btnClass = 'danger';

$insta_user = trim((string)($r['instagram'] ?? ''));
$insta_user = ltrim($insta_user, '@');
$insta_user = preg_replace('/[^a-zA-Z0-9._]/', '', $insta_user);
$insta_safe = htmlspecialchars($insta_user, ENT_QUOTES, 'UTF-8');

// ===== プロフィール画像HTML=====
$profile_image_html = '';

if (!empty($r['profile_image'])) {
  $img = h($r['profile_image']);

  if ($insta_user !== '') {
    $profile_image_html = "
      <a href='https://www.instagram.com/{$insta_safe}/'
         target='_blank'
         rel='noopener noreferrer'
         class='insta-link'>
        <div class='insta-ring'>
          <div class='insta-inner'>
            <img src='{$img}' alt='プロフィール画像' class='fav-round'>
          </div>
        </div>
      </a>
    ";
  } else {
    $profile_image_html = "
      <div class='insta-ring'>
        <div class='insta-inner'>
          <img src='{$img}' alt='プロフィール画像' class='fav-round'>
        </div>
      </div>
    ";
  }

} else {
  $profile_image_html = "
    <div class='insta-ring'>
      <div class='insta-inner'>
        <div class='fav-round' style='background:#333; display:flex; align-items:center; justify-content:center; font-size:12px;'>
          No Image
        </div>
      </div>
    </div>
  ";
}

  $like_btn_html = "
    <button type='button' class='btn {$btnClass} like-btn' data-id='{$id}'>
      <span class='heart'>{$heart}</span>
      <span class='like-count'>{$like_count}</span>
    </button>
  ";

  // 売上バッジ（万円想定）
  $total_sales_raw = (int)($r['total_sales'] ?? 0);
  $badge = '';
  if ($total_sales_raw >= 500) {
    $badge = "<span class='badge achievement'>★★★★★ 500万</span>";
  } elseif ($total_sales_raw >= 400) {
    $badge = "<span class='badge achievement'>★★★★ 400万</span>";
  } elseif ($total_sales_raw >= 300) {
    $badge = "<span class='badge achievement'>★★★ 300万</span>";
  } elseif ($total_sales_raw >= 200) {
    $badge = "<span class='badge achievement'>★★ 200万</span>";
  } elseif ($total_sales_raw >= 100) {
    $badge = "<span class='badge achievement'>★ 100万</span>";
  }

  // 年齢
  $age_view = '未設定';
  if (!empty($r['birthdate'])) {
    $birth = new DateTime($r['birthdate']);
    $today = new DateTime('today');
    $age_view = $birth->diff($today)->y . '歳';
  }

  // 表示
  $salon_name  = h($r['salon_name'] ?? '');
  $user_name   = h($r['user_name'] ?? '未設定');
  $prefecture  = h($r['prefecture_name'] ?? '未設定');
  $gender      = h($r['gender_name'] ?? '未設定');
  $total_sales = number_format((int)($r['total_sales'] ?? 0));

  // 既存・新規
  $customer_type = $r['customer_type'] ?? '';
  $type_view = '未設定';
  if ($customer_type === 'existing') {
    $type_view = '既存';
  } elseif ($customer_type === 'new') {
    $type_view = '攻略';
  }

  $output .= "
    <article class='item' id='item{$id}'>
      <header class='item-head'>
        <div class='item-title'>
          {$profile_image_html}
          {$badge}
          <h2>サロン名：{$salon_name}</h2>
          <h2>氏名：{$user_name}</h2>
        </div>

        <div class='item-actions'>
          <div class='item-actions-top'>
            {$like_btn_html}
            <a href='detail.php?id={$id}&back=favorites.php' class='btn detail-btn js-detail-link'>詳細</a>
          </div>
        </div>
        
      </header>

      <div class='item-body'>
        <div class='grid2'>
          <div class='kv kv-sales'><span>ギネス総売上</span><p>{$total_sales}万円</p></div>
          <div class='kv'><span>都道府県</span><p>{$prefecture}</p></div>
          <div class='kv'><span>年齢</span><p>{$age_view}</p></div>
          <div class='kv'><span>性別</span><p>{$gender}</p></div>
          <div class='kv'><span>顧客タイプ</span><p>{$type_view}</p></div>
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
  <title>Discover new talent｜お気に入り</title>
  <link rel="stylesheet" href="./css/total_list.css">
</head>

<body class="favorites-page">
  <main class="page">
    <section class="card">
      <div class="head">
        <h1 class="title">Discover new talent</h1>
        <p class="subtitle">お気に入り <span><strong><?= $fav_count ?></strong> 件</span></p>

      </div>
      <div class="top-links">
        <a class="btn" href="total_list.php">戻る</a>
      </div>

      <div class="list">
        <?= $output !== '' ? $output : "<p class='empty'>まだお気に入りがありません。</p>" ?>
      </div>
    </section>
  </main>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).on("click", ".like-btn", function(){
  const btn = $(this);
  const id = btn.data("id");

  $.ajax({
    url: "like_toggle.php",
    type: "POST",
    data: { salon_profile_id: id },
    dataType: "json"
  })
  .done(function(data){
    if(!data.ok){
      alert("エラーが発生しました");
      return;
    }

    // 取り消したら一覧から消す
    if(!data.liked){
      $("#item"+id).fadeOut(200, function(){
        $(this).remove();

        if($(".item").length === 0){
          $(".list").html("<p class='empty'>まだお気に入りがありません。</p>");
        }
      });
    }
  })
  .fail(function(){
    alert("通信エラー");
  });
});

$(document).on("click", ".js-detail-link", function(){
  sessionStorage.setItem("favoritesScrollY", String(window.scrollY));
});

window.addEventListener("load", function() {
  const y = sessionStorage.getItem("favoritesScrollY");
  if (y !== null) {
    window.scrollTo(0, parseInt(y, 10));
    sessionStorage.removeItem("favoritesScrollY");
  }
});
</script>
</body>
</html>
