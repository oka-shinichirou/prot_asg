<?php
session_start();
include('functions.php');
check_session_id();

$pdo = connect_to_db();

/* =========================
  1) POSTチェック
========================= */
$required = [
  'id','salon_name','prefecture_id','address','instagram',
  'birthdate','gender_id','school_name','debut_date',
  'employment_type_id','concurrent_slots',
  'total_sales','technical_sales','retail_sales','guarantee',
  'strength','message'
];

foreach ($required as $k) {
  if (!isset($_POST[$k])) {
    exit('paramError: ' . $k);
  }
}

if (!isset($_POST['menu_items']) || !is_array($_POST['menu_items']) || count($_POST['menu_items']) === 0) {
  exit('paramError: menu_items');
}

/* manufacturers は任意なので未選択なら空でOK */
$manufacturers = isset($_POST['manufacturers']) && is_array($_POST['manufacturers'])
  ? $_POST['manufacturers']
  : [];

/* =========================
  2) 取り出し＆型整形
========================= */
$id = (int)$_POST['id'];

$salon_name = $_POST['salon_name'];
$prefecture_id = (int)$_POST['prefecture_id'];
$address = $_POST['address'];
$website = $_POST['website'] ?? '';
$instagram = $_POST['instagram'];

$birthdate = $_POST['birthdate'];
$gender_id = (int)$_POST['gender_id'];
$school_name = $_POST['school_name'];
$debut_date_raw = trim($_POST['debut_date']);
$debut_date = null;

if ($debut_date_raw !== '') {
  $debut_date = $debut_date_raw . '-01'; // YYYY-MM → YYYY-MM-01
}
$employment_type_id = (int)$_POST['employment_type_id'];
$concurrent_slots = (int)$_POST['concurrent_slots'];

$total_sales = (int)$_POST['total_sales'];
$technical_sales = (int)$_POST['technical_sales'];
$retail_sales = (int)$_POST['retail_sales'];
$guarantee = (int)$_POST['guarantee'];

$strength = $_POST['strength'];
$message = $_POST['message'];

$menu_items = array_map('intval', $_POST['menu_items']);
$manufacturers = array_map('intval', $manufacturers);

/* =========================
  3) 権限（本人 or 管理者）
========================= */
$user_id = (int)$_SESSION['user_id'];
$is_admin = isset($_SESSION['is_admin']) ? (int)$_SESSION['is_admin'] : 0;

/* 本当にそのレコードが存在し、編集していいか確認 */
$sql = 'SELECT user_id FROM salon_profiles WHERE id=:id AND deleted_at IS NULL';
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$owner = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$owner) {
  exit('Not Found');
}
if ($is_admin !== 1 && (int)$owner['user_id'] !== $user_id) {
  exit('Forbidden');
}

/* =========================
  4) UPDATE + 中間テーブル更新（トランザクション）
========================= */
try {
  $pdo->beginTransaction();

  // 本体UPDATE
  $sql = 'UPDATE salon_profiles SET
    salon_name=:salon_name,
    prefecture_id=:prefecture_id,
    address=:address,
    website=:website,
    instagram=:instagram,
    birthdate=:birthdate,
    gender_id=:gender_id,
    school_name=:school_name,
    debut_date=:debut_date,
    employment_type_id=:employment_type_id,
    concurrent_slots=:concurrent_slots,
    total_sales=:total_sales,
    technical_sales=:technical_sales,
    retail_sales=:retail_sales,
    guarantee=:guarantee,
    strength=:strength,
    message=:message,
    updated_at=NOW()
  WHERE id=:id';

  $stmt = $pdo->prepare($sql);
  $stmt->bindValue(':salon_name', $salon_name, PDO::PARAM_STR);
  $stmt->bindValue(':prefecture_id', $prefecture_id, PDO::PARAM_INT);
  $stmt->bindValue(':address', $address, PDO::PARAM_STR);
  $stmt->bindValue(':website', $website, PDO::PARAM_STR);
  $stmt->bindValue(':instagram', $instagram, PDO::PARAM_STR);
  $stmt->bindValue(':birthdate', $birthdate, PDO::PARAM_STR);
  $stmt->bindValue(':gender_id', $gender_id, PDO::PARAM_INT);
  $stmt->bindValue(':school_name', $school_name, PDO::PARAM_STR);
  if ($debut_date === null) {
    $stmt->bindValue(':debut_date', null, PDO::PARAM_NULL);
    } else {
    $stmt->bindValue(':debut_date', $debut_date, PDO::PARAM_STR);
    }

  $stmt->bindValue(':employment_type_id', $employment_type_id, PDO::PARAM_INT);
  $stmt->bindValue(':concurrent_slots', $concurrent_slots, PDO::PARAM_INT);
  $stmt->bindValue(':total_sales', $total_sales, PDO::PARAM_INT);
  $stmt->bindValue(':technical_sales', $technical_sales, PDO::PARAM_INT);
  $stmt->bindValue(':retail_sales', $retail_sales, PDO::PARAM_INT);
  $stmt->bindValue(':guarantee', $guarantee, PDO::PARAM_INT);
  $stmt->bindValue(':strength', $strength, PDO::PARAM_STR);
  $stmt->bindValue(':message', $message, PDO::PARAM_STR);
  $stmt->bindValue(':id', $id, PDO::PARAM_INT);
  $stmt->execute();

  /* --- menu_items: いったん削除→入れ直し --- */
  $sql = 'DELETE FROM salon_profile_menu_items WHERE salon_profile_id=:id';
  $stmt = $pdo->prepare($sql);
  $stmt->bindValue(':id', $id, PDO::PARAM_INT);
  $stmt->execute();

  $sql = 'INSERT INTO salon_profile_menu_items (salon_profile_id, menu_item_id) VALUES (:id, :menu_id)';
  $stmt = $pdo->prepare($sql);
  foreach ($menu_items as $menu_id) {
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->bindValue(':menu_id', (int)$menu_id, PDO::PARAM_INT);
    $stmt->execute();
  }

  /* --- manufacturers: いったん削除→入れ直し（未選択なら空でOK） --- */
  $sql = 'DELETE FROM salon_profile_manufacturers WHERE salon_profile_id=:id';
  $stmt = $pdo->prepare($sql);
  $stmt->bindValue(':id', $id, PDO::PARAM_INT);
  $stmt->execute();

  if (count($manufacturers) > 0) {
    $sql = 'INSERT INTO salon_profile_manufacturers (salon_profile_id, manufacturer_id) VALUES (:id, :m_id)';
    $stmt = $pdo->prepare($sql);
    foreach ($manufacturers as $m_id) {
      $stmt->bindValue(':id', $id, PDO::PARAM_INT);
      $stmt->bindValue(':m_id', (int)$m_id, PDO::PARAM_INT);
      $stmt->execute();
    }
  }

  $pdo->commit();

} catch (PDOException $e) {
  $pdo->rollBack();
  echo json_encode(["sql error" => $e->getMessage()]);
  exit();
}

/* =========================
  5) 完了後の遷移
========================= */
header('Location: read.php');
exit();
