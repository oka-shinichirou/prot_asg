<?php
session_start();
include('functions.php');
check_session_id();
check_admin();

$pdo = connect_to_db();
$me = (int)$_SESSION['user_id'];

// ===== 検索パラメータ（GET）=====
$prefecture_id = (isset($_GET['prefecture_id']) && $_GET['prefecture_id'] !== '') ? (int)$_GET['prefecture_id'] : null;
$gender_id     = (isset($_GET['gender_id']) && $_GET['gender_id'] !== '') ? (int)$_GET['gender_id'] : null;

$age_min = (isset($_GET['age_min']) && $_GET['age_min'] !== '') ? (int)$_GET['age_min'] : null;
$age_max = (isset($_GET['age_max']) && $_GET['age_max'] !== '') ? (int)$_GET['age_max'] : null;

$menu_items = (isset($_GET['menu_items']) && is_array($_GET['menu_items']))
  ? array_values(array_filter(array_map('intval', $_GET['menu_items'])))
  : [];

$manufacturers = (isset($_GET['manufacturers']) && is_array($_GET['manufacturers']))
  ? array_values(array_filter(array_map('intval', $_GET['manufacturers'])))
  : [];

$sales_min = (isset($_GET['sales_min']) && $_GET['sales_min'] !== '') ? (int)$_GET['sales_min'] : null;
$sales_max = (isset($_GET['sales_max']) && $_GET['sales_max'] !== '') ? (int)$_GET['sales_max'] : null;

$badge = (isset($_GET['badge']) && $_GET['badge'] !== '') ? (int)$_GET['badge'] : null;

$sort = $_GET['sort'] ?? 'new'; // new | likes | sales
$customer_type = (isset($_GET['customer_type']) && $_GET['customer_type'] !== '')
  ? $_GET['customer_type']
  : null;

// ===== 都道府県マスター（prefectures）=====
$sql_pref = "SELECT id, name FROM prefectures ORDER BY id ASC";
$stmt_pref = $pdo->prepare($sql_pref);

try {
  $stmt_pref->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => $e->getMessage()]);
  exit();
}

$prefectures = $stmt_pref->fetchAll(PDO::FETCH_ASSOC);

// ===== 性別マスター（genders）=====
$sql_gender = "SELECT id, name FROM genders ORDER BY id ASC";
$stmt_gender = $pdo->prepare($sql_gender);
try {
  $stmt_gender->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => $e->getMessage()]);
  exit();
}
$genders = $stmt_gender->fetchAll(PDO::FETCH_ASSOC);

// ===== 対応項目マスター（menu_items）=====
$sql_menu = "SELECT id, name FROM menu_items ORDER BY id ASC";
$stmt_menu = $pdo->prepare($sql_menu);
try {
  $stmt_menu->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => $e->getMessage()]);
  exit();
}
$menu_master = $stmt_menu->fetchAll(PDO::FETCH_ASSOC);

// ===== メーカーマスター（manufacturers）=====
$sql_mf = "SELECT id, name FROM manufacturers ORDER BY id ASC";
$stmt_mf = $pdo->prepare($sql_mf);
try {
  $stmt_mf->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => $e->getMessage()]);
  exit();
}
$manufacturer_master = $stmt_mf->fetchAll(PDO::FETCH_ASSOC);

/* escape */
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/* URLリンク（空なら未入力） */
function link_or_empty(string $v): string {
  $v = trim($v);
  if ($v === '') return "<span class='muted'>未入力</span>";
  $hv = h($v);
  return "<a href='{$hv}' target='_blank' rel='noopener noreferrer'>{$hv}</a>";
}

function insta_link_or_empty(string $user): string {
  $user = trim($user);
  if ($user === '') return "<span class='muted'>未入力</span>";

  $user = ltrim($user, '@'); // 念のため
  $user = preg_replace('/[^a-zA-Z0-9._]/', '', $user); // 安全化
  if ($user === '') return "<span class='muted'>未入力</span>";

  $safe = htmlspecialchars($user, ENT_QUOTES, 'UTF-8');

  return "<a href='https://www.instagram.com/{$safe}/'
           target='_blank'
           rel='noopener noreferrer'>@{$safe}</a>";
}

// ===== SQL（動的WHERE）=====
$where  = [];
$params = [':me' => $me];

// ベース条件
$where[] = 'sp.deleted_at IS NULL';

// 都道府県
if ($prefecture_id !== null) {
  $where[] = 'sp.prefecture_id = :prefecture_id';
  $params[':prefecture_id'] = $prefecture_id;
}

// 性別
if ($gender_id !== null) {
  $where[] = 'sp.gender_id = :gender_id';
  $params[':gender_id'] = $gender_id;
}

// 売上 min/max
if ($sales_min !== null) {
  $where[] = 'sp.total_sales >= :sales_min';
  $params[':sales_min'] = $sales_min;
}
if ($sales_max !== null) {
  $where[] = 'sp.total_sales <= :sales_max';
  $params[':sales_max'] = $sales_max;
}

// バッジ（=売上しきい値）
if ($badge !== null) {
  $where[] = 'sp.total_sales >= :badge_min';
  $params[':badge_min'] = $badge;
}

// 年齢 min/max（birthdateから計算）
if ($age_min !== null) {
  $where[] = 'sp.birthdate <= DATE_SUB(CURDATE(), INTERVAL :age_min YEAR)';
  $params[':age_min'] = $age_min;
}
if ($age_max !== null) {
  $where[] = 'sp.birthdate >= DATE_SUB(CURDATE(), INTERVAL :age_max_plus YEAR)';
  $params[':age_max_plus'] = $age_max + 1;
}

// OR検索：対応できる項目（menu_items）
if (count($menu_items) > 0) {
  $phs = [];
  foreach ($menu_items as $i => $val) {
    $ph = ":menu_$i";
    $phs[] = $ph;
    $params[$ph] = $val;
  }
  $where[] = 'spmi.menu_item_id IN (' . implode(',', $phs) . ')';
}

// OR検索：メーカー（manufacturers）
if (count($manufacturers) > 0) {
  $phs = [];
  foreach ($manufacturers as $i => $val) {
    $ph = ":mf_$i";
    $phs[] = $ph;
    $params[$ph] = $val;
  }
  $where[] = 'spm.manufacturer_id IN (' . implode(',', $phs) . ')';
}

// 顧客タイプ
if ($customer_type !== null) {
  $where[] = 'sp.customer_type = :customer_type';
  $params[':customer_type'] = $customer_type;
}

// ORDER BY
$orderBy = 'sp.id DESC';
if ($sort === 'likes') {
  $orderBy = 'like_count DESC, sp.id DESC';
} elseif ($sort === 'sales') {
  $orderBy = 'sp.total_sales DESC, sp.id DESC';
}

$sql = 'SELECT sp.*,
  p.name AS prefecture_name,
  g.name AS gender_name,
  et.name AS employment_type_name,
  u.username AS user_name,

  GROUP_CONCAT(DISTINCT mi.name ORDER BY mi.id SEPARATOR " / ") AS menu_items_names,
  GROUP_CONCAT(DISTINCT mf.name ORDER BY mf.id SEPARATOR " / ") AS manufacturer_names,

  COUNT(DISTINCT l.id) AS like_count,
  MAX(CASE WHEN l.user_id = :me THEN 1 ELSE 0 END) AS liked_by_me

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

WHERE ' . implode(' AND ', $where) . '
GROUP BY sp.id
ORDER BY ' . $orderBy . '
';

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
  $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
}

try {
  $stmt->execute();
} catch (PDOException $e) {
  echo json_encode(["sql error" => $e->getMessage(), "sql" => $sql, "params" => $params]);
  exit();
}

$result = $stmt->fetchAll(PDO::FETCH_ASSOC);
$count = count($result);

$is_search = !empty($_GET);

if ($is_search) {
  $result_label = "検索結果 <strong>{$count}</strong> 件";
} else {
  $result_label = "<strong>{$count}</strong> 件";
}

$output = '';

foreach ($result as $record) {
  $id = (int)$record['id'];

  // 検索条件付きの戻りURL作成
  $query = $_SERVER['QUERY_STRING'] ?? '';
  $return_qs = $query !== ''
    ? '&back=' . urlencode('total_list.php?' . $query . '#item' . $id)
    : '&back=' . urlencode('total_list.php#item' . $id);

  $insta_user = trim((string)($record['instagram'] ?? ''));
  $insta_user = ltrim($insta_user, '@');
  $insta_user = preg_replace('/[^a-zA-Z0-9._]/', '', $insta_user);
  $insta_safe = htmlspecialchars($insta_user, ENT_QUOTES, 'UTF-8');

  // 実績バッジ（万円想定：200/300/400/500）
  $total_sales_raw = (int)($record['total_sales'] ?? 0);
  $badge = '';
  if ($total_sales_raw >= 500) {
    $badge = "<span class='badge achievement'>★★★★★ 500万</span>";
  } elseif ($total_sales_raw >= 400) {
    $badge = "<span class='badge achievement'>★★★★ 400万</span>";
  } elseif ($total_sales_raw >= 300) {
    $badge = "<span class='badge achievement'>★★★ 300万</span>";
  } elseif ($total_sales_raw >= 200) {
    $badge = "<span class='badge achievement'>★★ 200万</span>";
  }elseif ($total_sales_raw >= 100) {
    $badge = "<span class='badge achievement'>★ 100万</span>";
  }

  // 売上
  $total = number_format((int)($record['total_sales'] ?? 0));
  $tech  = number_format((int)($record['technical_sales'] ?? 0));
  $ret   = number_format((int)($record['retail_sales'] ?? 0));
  $guinness_updated_view = "<span class='muted'>未設定</span>";
  if (!empty($record['guinness_updated_at'])) {
    $dt = new DateTime($record['guinness_updated_at']);
    $guinness_updated_view = $dt->format('Y年m月');
  }

  // テキスト
  $salon_name = h($record['salon_name'] ?? '');
  $address    = h($record['address'] ?? '');
  $birthdate  = h($record['birthdate'] ?? '');
  $user_name  = h($record['user_name'] ?? '未設定');

  $prefecture = h($record['prefecture_name'] ?? '未設定');
  $gender     = h($record['gender_name'] ?? '未設定');

  $menu_names    = h($record['menu_items_names'] ?? '未設定');
  $manufacturer_names = h($record['manufacturer_names'] ?? '未設定');

  // 年齢
  $age_view = '未設定';
  if (!empty($record['birthdate'])) {
    $birth = new DateTime($record['birthdate']);
    $today = new DateTime('today');
    $age_view = $birth->diff($today)->y . '歳';
  }

  // いいね
  $like_count  = (int)($record['like_count'] ?? 0);
  $liked_by_me = (int)($record['liked_by_me'] ?? 0);
  $heart = ($liked_by_me === 1) ? '♥' : '♡';
  $btnClass = ($liked_by_me === 1) ? 'danger' : 'ghost';

  // 画像
  $profile_image_html = '';

  if (!empty($record['profile_image'])) {
  $img = h($record['profile_image']);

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
}

  else {
    $profile_image_html = "
      <div class='insta-ring'>
        <div class='insta-inner'>
          <div class='fav-round' style='background:#333; display:flex; align-items:center; justify-content:center; font-size:12px;'>No Image</div>
        </div>
      </div>
    ";
  }

  // リンク（空は未入力）
  $website_html   = link_or_empty((string)($record['website'] ?? ''));
  $instagram_html = insta_link_or_empty((string)($record['instagram'] ?? ''));

  $current_type = $record['customer_type'] ?? '';
  $existingClass = ($current_type === 'existing') ? 'active' : 'inactive';
  $newClass      = ($current_type === 'new') ? 'active' : 'inactive';

  $output .= "
  <article class='item' id='item{$id}'>
  <header class='item-head'>
    <div class='item-title'>
      {$profile_image_html}
      {$badge}
      <h2>サロン名：{$salon_name}</h2>
      <h2>氏名：{$user_name}</h2>
      <p class='muted'>生年月日：{$birthdate}</p>
      <div class='customer_type'>
        <button type='button' class='btn type-btn {$existingClass}' data-id='{$id}' data-type='existing'>既存</button>
        <button type='button' class='btn type-btn {$newClass}' data-id='{$id}' data-type='new'>攻略</button>
        <span class='type-label'>※担当者が選択</span>
      </div>
    </div>

    <div class='item-actions'>
      <div class='item-actions-top'>
        <button type='button' class='btn {$btnClass} like-btn' data-id='{$id}'>
          <span class='heart'>{$heart}</span>
          <span class='like-count'>{$like_count}</span>
          
        </button>
        <a href='detail.php?id={$id}{$return_qs}' class='btn detail-btn'>詳細</a>
      </div>
    </div>
  </header>

      <div class='item-body'>
        <div class='grid2'>
          <div class='kv'><span>サロン住所</span><p>{$address}</p></div>
          <div class='kv'><span>都道府県</span><p>{$prefecture}</p></div>

          <div class='kv'><span>サロンHP・<br>HOT PEPPER Beauty</span><p>{$website_html}</p></div>

          <div class='kv'><span>instagramアカウント名</span><p>{$instagram_html}</p></div>

          <div class='kv'><span>年齢</span><p>{$age_view}</p></div>
          <div class='kv'><span>性別</span><p>{$gender}</p></div>
        </div>

        <div class='sales'>
          <div class='chip'><span>ギネス総売上</span><strong>{$total}万円</strong></div>
          <div class='chip'><span>ギネス技術売上</span><strong>{$tech}万円</strong></div>
          <div class='chip'><span>ギネス店販売上</span><strong>{$ret}万円</strong></div>
          <div class='chip'><span>ギネス売上更新年月</span><strong>{$guinness_updated_view}</strong></div>
        </div>

        <div class='textblock'>
          <h3>対応できる項目</h3>
          <p>{$menu_names}</p>
        </div>

        <div class='textblock'>
          <h3>取り扱いメーカー</h3>
          <p>{$manufacturer_names}</p>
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
  <main class="page" id="top">
    <section class="card">

      <div class="head">
        <h1 class="title">Discover new talent</h1>

        <div class="subtitle-row">
        <p class="subtitle">登録一覧（全ユーザー）</p>
        <p class="subtitle"><?= $result_label ?></p>
        </div>

        <p class="subtitle">「<?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?> さん、気になる美容師をチェックしよう」</p>
      </div>

      <div class="top-links">   
        <div class="top-links-left">
        <a class="btn" href="favorites.php">お気に入り</a>
        <a class="btn" href="total_list.php">検索クリア</a>
        </div>
        <a class="btn ghost logout-btn" href="logout.php">Logout</a>
      </div>

  <form method="GET" action="total_list.php" class="search-box closed">
  <div class="search-header">
    <button type="button" class="search-toggle" aria-expanded="false">
      <span>検索</span>
      <span class="arrow">▼</span>
    </button>
  </div>

  <div class="search-body">
    <div class="search-grid">

      <div class="row">
        <label>都道府県</label>
        <select name="prefecture_id">
          <option value="">指定なし</option>
          <?php foreach($prefectures as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= ($prefecture_id === (int)$p['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="row">
        <label>性別</label>
        <select name="gender_id">
          <option value="">指定なし</option>
          <?php foreach($genders as $g): ?>
            <option value="<?= (int)$g['id'] ?>" <?= ($gender_id === (int)$g['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="row">
        <label>年齢</label>
        <div class="inline">
          <input type="number" name="age_min" placeholder="最小" min="0" value="<?= htmlspecialchars((string)($age_min ?? ''),ENT_QUOTES,'UTF-8') ?>">
          <span class="sep">〜</span>
          <input type="number" name="age_max" placeholder="最大" min="0" value="<?= htmlspecialchars((string)($age_max ?? ''),ENT_QUOTES,'UTF-8') ?>">
        </div>
      </div>

      <div class="row">
        <label>ギネス総売上（万円）</label>
        <div class="inline">
          <input type="number" name="sales_min" placeholder="最小" min="0" value="<?= htmlspecialchars((string)($sales_min ?? ''),ENT_QUOTES,'UTF-8') ?>">
          <span class="sep">〜</span>
          <input type="number" name="sales_max" placeholder="最大" min="0" value="<?= htmlspecialchars((string)($sales_max ?? ''),ENT_QUOTES,'UTF-8') ?>">
        </div>
      </div>

      <div class="row span2">
        <label>対応できる項目</label>
        <div class="checks">
          <?php foreach($menu_master as $m): ?>
            <?php $mid = (int)$m['id']; ?>
            <label class="check">
              <input type="checkbox" name="menu_items[]" value="<?= $mid ?>"
                <?= in_array($mid, $menu_items, true) ? 'checked' : '' ?>>
              <?= htmlspecialchars($m['name'], ENT_QUOTES, 'UTF-8') ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="row span2">
        <label>取り扱いメーカー</label>
        <div class="checks">
          <?php foreach($manufacturer_master as $mf): ?>
            <?php $mid = (int)$mf['id']; ?>
            <label class="check">
              <input type="checkbox" name="manufacturers[]" value="<?= $mid ?>"
                <?= in_array($mid, $manufacturers, true) ? 'checked' : '' ?>>
              <?= htmlspecialchars($mf['name'], ENT_QUOTES, 'UTF-8') ?>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="row">
        <label>実績バッジ</label>
        <select name="badge">
          <option value="">指定なし</option>
          <option value="100" <?= ($badge===100)?'selected':'' ?>>★ 100万以上</option>
          <option value="200" <?= ($badge===200)?'selected':'' ?>>★★ 200万以上</option>
          <option value="300" <?= ($badge===300)?'selected':'' ?>>★★★ 300万以上</option>
          <option value="400" <?= ($badge===400)?'selected':'' ?>>★★★★ 400万以上</option>
          <option value="500" <?= ($badge===500)?'selected':'' ?>>★★★★★ 500万以上</option>
        </select>
      </div>

      <div class="row">
        <label>顧客タイプ</label>
        <select name="customer_type">
          <option value="">指定なし</option>
          <option value="existing" <?= ($customer_type==='existing')?'selected':'' ?>>既存</option>
          <option value="new" <?= ($customer_type==='new')?'selected':'' ?>>攻略</option>
        </select>
      </div>

      <div class="row">
        <label>並び替え</label>
        <select name="sort">
          <option value="new"   <?= ($sort==='new')?'selected':'' ?>>新着順</option>
          <option value="likes" <?= ($sort==='likes')?'selected':'' ?>>いいね数順</option>
          <option value="sales" <?= ($sort==='sales')?'selected':'' ?>>売上順</option>
        </select>
      </div>

    </div>

    <div class="search-actions">
      <button type="submit" class="btn">検索</button>
      <a href="total_list.php" class="btn ghost">クリア</a>
    </div>
  </div>
</form>

      <div class="list">
        <?= $output !== '' ? $output : "<p class='empty'>まだ登録がありません。</p>" ?>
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
        alert(data.message || "エラーが発生しました");
        return;
      }

      btn.toggleClass("danger", data.liked);
      btn.toggleClass("ghost", !data.liked);

      btn.find(".heart").text(data.liked ? "♥" : "♡");
      btn.find(".like-count").text(data.count);
    })
    .fail(function(jqXHR){
      console.log("ajax fail", jqXHR.status, jqXHR.responseText);
      alert("通信エラー");
    });
  });
  </script>

  <script>
  (function(){
    const hash = location.hash;
    if(!hash) return;

    const el = document.querySelector(hash);
    if(!el) return;

    // 金色枠を付ける
    el.classList.add("last-viewed");

    // 3秒後に消す
    setTimeout(() => {
      el.classList.add("fade-out");

      // さらに少し後に完全にクラス削除（任意）
      setTimeout(() => {
        el.classList.remove("last-viewed","fade-out");
      }, 600);

    }, 2000);
  })();
  </script>

  <script>
$(function(){

  $(".search-toggle").on("click", function(){

    const $box = $(".search-box");

    $box.toggleClass("closed");

    // aria-expanded も更新（アクセシビリティ対応）
    const isClosed = $box.hasClass("closed");
    $(this).attr("aria-expanded", !isClosed);

  });

});
</script>

<!-- 既存・新規ボタン -->
 <script>
$(document).on('click', '.type-btn', function () {
  const btn = $(this);
  const id = btn.data('id');
  const type = btn.data('type');

    // 追加：確認アラート
  const typeName = type === 'existing' ? '既存' : '攻略';

  if (!confirm('顧客タイプを「' + typeName + '」に変更しますか？')) {
    return;   // キャンセルなら処理停止
  }

  $.ajax({
    url: 'customer_type_update.php',
    type: 'POST',
    dataType: 'json',
    data: {
      salon_profile_id: id,
      customer_type: type
    }
  })
  .done(function(res){
    if (!res.ok) {
      alert(res.message || '保存できませんでした');
      return;
    }

    const wrap = btn.closest('.customer_type');

    wrap.find('.type-btn')
      .removeClass('active')
      .addClass('inactive');

    btn.removeClass('inactive')
       .addClass('active');
  })
  .fail(function(){
    alert('通信エラー');
  });
});
</script>

</body>
</html>
