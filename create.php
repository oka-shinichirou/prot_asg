<?php

session_start();
include('functions.php');
check_session_id();

if (!isset($_SESSION['user_id'])) {
  exit('SessionError');
}

$user_id = $_SESSION['user_id'];


// if (
//   !isset($_POST['salon_name']) || $_POST['salon_name'] === '' ||
//   !isset($_POST['prefectures']) || $_POST['prefectures'] === '' ||
//   !isset($_POST['address']) || $_POST['address'] === '' ||
//   !isset($_POST['website']) || $_POST['website'] === '' ||
//   !isset($_POST['instagram']) || $_POST['instagram'] === '' ||
//   !isset($_POST['birthdate']) || $_POST['birthdate'] === '' ||
//   !isset($_POST['genders']) || $_POST['genders'] === '' ||
//   !isset($_POST['total_sales']) || $_POST['total_sales'] === '' ||
//   !isset($_POST['technical_sales']) || $_POST['technical_sales'] === '' ||
//   !isset($_POST['retail_sales']) || $_POST['retail_sales'] === '' ||
//   !isset($_POST['guarantee']) || $_POST['guarantee'] === '' ||
//   !isset($_POST['strength']) || $_POST['strength'] === '' ||
//   !isset($_POST['message']) || $_POST['message'] === '' ||
//   !isset($_POST['menu_items']) || $_POST['menu_items'] === ''
// ) {
//   echo json_encode(["error_msg" => "no input"]);
//   exit();
// }


$salon_name = $_POST['salon_name'];
$prefecture_id = (int)$_POST['prefectures'];
$address = $_POST['address'];
$website = $_POST['website'];
$instagram = $_POST['instagram'];
$birthdate = $_POST['birthdate'];
$gender_id = (int)$_POST['genders'];
$total_sales = (int)$_POST['total_sales'];
$technical_sales = (int)$_POST['technical_sales'];
$retail_sales = (int)$_POST['retail_sales'];
$guarantee = (int)$_POST['guarantee'];
$strength = $_POST['strength'];
$message = $_POST['message'];
$menu_items = $_POST['menu_items'];



$pdo = connect_to_db();

$sql ='INSERT INTO salon_profiles (user_id, salon_name, prefecture_id, address, website, instagram, birthdate, gender_id, total_sales, technical_sales, retail_sales, guarantee, strength, message, created_at, updated_at, deleted_at ) VALUES (:user_id, :salon_name, :prefecture_id, :address, :website, :instagram, :birthdate, :gender_id, :total_sales, :technical_sales, :retail_sales, :guarantee, :strength, :message,  NOW(), NOW(), NULL )';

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

header("Location:input.php");
exit();