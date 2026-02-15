<?php

session_start();
include('functions.php');
check_session_id();

if (!isset($_SESSION['user_id'])) {
  exit('SessionError');
}

$user_id = $_SESSION['user_id'];

$salon_name = $_POST['salon_name'];
$address = $_POST['address'];
$website = $_POST['website'];
$instagram = $_POST['instagram'];
$birthdate = $_POST['birthdate'];
$gender_id = (int)($_POST['gender_id'] ?? 0);
$total_sales = (int)$_POST['total_sales'];
$technical_sales = (int)$_POST['technical_sales'];
$retail_sales = (int)$_POST['retail_sales'];
$guarantee = (int)$_POST['guarantee'];
$strength = $_POST['strength'];
$message = $_POST['message'];
$menu_items = $_POST['menu_items'] ?? [];
$prefecture_id = (int)($_POST['prefecture_id'] ?? 0);
$manufacturers = $_POST['manufacturers'] ?? [];
$school_name = $_POST['school_name'] ?? '';
$debut_date = $_POST['debut_date'] ?? null;

if (!empty($debut_date)) {
  $debut_date = $debut_date . '-01'; // YYYY-MM → YYYY-MM-01
} else {
  $debut_date = null;
}
$concurrent_slots = isset($_POST['concurrent_slots']) && $_POST['concurrent_slots'] !== ''
  ? (int)$_POST['concurrent_slots']
  : null;

$pdo = connect_to_db();

$sql ='INSERT INTO salon_profiles (user_id, salon_name, prefecture_id, address, website, instagram, birthdate, gender_id, employment_type_id, debut_date, school_name, total_sales, technical_sales, retail_sales, guarantee, concurrent_slots, strength, message, created_at, updated_at, deleted_at ) VALUES (:user_id, :salon_name, :prefecture_id, :address, :website, :instagram, :birthdate, :gender_id, :employment_type_id, :debut_date, :school_name, :total_sales, :technical_sales, :retail_sales, :guarantee, :concurrent_slots, :strength, :message,  NOW(), NOW(), NULL )';

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
$stmt->bindValue(':salon_name', $salon_name, PDO::PARAM_STR);
$stmt->bindValue(':prefecture_id', $prefecture_id, PDO::PARAM_INT);
$stmt->bindValue(':address', $address, PDO::PARAM_STR);
$stmt->bindValue(':website', $website, PDO::PARAM_STR);
$stmt->bindValue(':instagram', $instagram, PDO::PARAM_STR);
$stmt->bindValue(':birthdate', $birthdate, PDO::PARAM_STR);
$stmt->bindValue(':gender_id', $gender_id, PDO::PARAM_INT);
$stmt->bindValue(':total_sales', $total_sales, PDO::PARAM_INT);
$stmt->bindValue(':technical_sales', $technical_sales, PDO::PARAM_INT);
$stmt->bindValue(':retail_sales', $retail_sales, PDO::PARAM_INT);
$stmt->bindValue(':guarantee', $guarantee, PDO::PARAM_INT);
$stmt->bindValue(':strength', $strength, PDO::PARAM_STR);
$stmt->bindValue(':message', $message, PDO::PARAM_STR);
$stmt->bindValue(':school_name', $school_name, PDO::PARAM_STR);
$employment_type_id = (int)($_POST['employment_type_id'] ?? 0);
$stmt->bindValue(':employment_type_id', $employment_type_id, PDO::PARAM_INT);
$stmt->bindValue(':debut_date', $debut_date, PDO::PARAM_STR);
$stmt->bindValue(':debut_date', $debut_date, PDO::PARAM_STR);
$stmt->bindValue(':concurrent_slots',$concurrent_slots,$concurrent_slots === null ? PDO::PARAM_NULL : PDO::PARAM_INT);

try {
  $stmt->execute();
  $salon_profile_id = (int)$pdo->lastInsertId();
} catch (PDOException $e) {
  echo json_encode(["sql error" => "{$e->getMessage()}"]);
  exit();
}

$sql2 = 'INSERT INTO salon_profile_menu_items (salon_profile_id, menu_item_id)
         VALUES (:salon_profile_id, :menu_item_id)';
$stmt2 = $pdo->prepare($sql2);

foreach ($menu_items as $menu_item_id) {
  $stmt2->bindValue(':salon_profile_id', $salon_profile_id, PDO::PARAM_INT);
  $stmt2->bindValue(':menu_item_id', (int)$menu_item_id, PDO::PARAM_INT);
  $stmt2->execute();
}

$sql3 = 'INSERT INTO salon_profile_manufacturers
         (salon_profile_id, manufacturer_id)
         VALUES (:salon_profile_id, :manufacturer_id)';

$stmt3 = $pdo->prepare($sql3);

foreach ($manufacturers as $manufacturer_id) {
  $stmt3->bindValue(':salon_profile_id', $salon_profile_id, PDO::PARAM_INT);
  $stmt3->bindValue(':manufacturer_id', (int)$manufacturer_id, PDO::PARAM_INT);
  $stmt3->execute();
}


header("Location:read.php");
exit();