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
$instagram = $_POST['instagram'] ?? '';
$instagram = trim($instagram);
$instagram = ltrim($instagram, '@'); 
$instagram = preg_replace('/[^a-zA-Z0-9._]/', '', $instagram);
$birthdate = $_POST['birthdate'];
$gender_id = (int)($_POST['gender_id'] ?? 0);
$total_sales = (int)$_POST['total_sales'];
$technical_sales = (int)$_POST['technical_sales'];
$retail_sales = (int)$_POST['retail_sales'];
$guinness_updated_at = $_POST['guinness_updated_at'] ?? '';
$guinness_updated_at = ($guinness_updated_at !== '') ? ($guinness_updated_at . '-01') : null;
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

/* ===== （5MB制限 + EXIF回転 + 自動圧縮 + 最大1200px） ===== */
function save_profile_image(
  array $file,
  string $save_dir_abs,
  string $save_dir_rel = 'uploads',
  int $max_bytes = 5242880,
  int $max_width = 1200
): ?string
{
  if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
  if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) exit('uploadError');

  if (($file['size'] ?? 0) > $max_bytes) {
    exit('画像が大きすぎます（5MB以下にしてください）');
  }

  $tmp = $file['tmp_name'];

  // MIME判定
  $mime = mime_content_type($tmp);
  $allowed = ['image/jpeg', 'image/png', 'image/webp'];
  if (!in_array($mime, $allowed, true)) {
    exit('jpg/png/webp の画像のみアップロードできます');
  }

  // 読み込み（元画像）
  switch ($mime) {
    case 'image/jpeg': $src = imagecreatefromjpeg($tmp); break;
    case 'image/png' : $src = imagecreatefrompng($tmp); break;
    case 'image/webp': $src = imagecreatefromwebp($tmp); break;
  }
  if (!$src) exit('画像の読み込みに失敗しました');

  // ✅ JPEGだけ EXIF Orientation を見て回転（リサイズ前にやる）
  if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
    $exif = @exif_read_data($tmp);
    $orientation = isset($exif['Orientation']) ? (int)$exif['Orientation'] : 1;

    if (in_array($orientation, [3, 6, 8], true)) {
      switch ($orientation) {
        case 3: $src = imagerotate($src, 180, 0); break;
        case 6: $src = imagerotate($src, -90, 0); break; // 右回転
        case 8: $src = imagerotate($src, 90, 0); break;  // 左回転
      }
    }
  }

  // サイズ取得（回転後に取り直すのがポイント）
  $w = imagesx($src);
  $h = imagesy($src);

  $new_w = $w;
  $new_h = $h;
  if ($w > $max_width) {
    $ratio = $max_width / $w;
    $new_w = (int)round($w * $ratio);
    $new_h = (int)round($h * $ratio);
  }

  if (!is_dir($save_dir_abs)) mkdir($save_dir_abs, 0755, true);

  // リサイズ
  $dst = $src;
  if ($new_w !== $w) {
    $dst = imagecreatetruecolor($new_w, $new_h);

    // 背景（JPEG化するので白でOK）
    $white = imagecolorallocate($dst, 255, 255, 255);
    imagefill($dst, 0, 0, $white);

    imagecopyresampled($dst, $src, 0, 0, 0, 0, $new_w, $new_h, $w, $h);
    imagedestroy($src);
  }

  // 保存（常にjpgへ）
  $filename = 'profile_' . bin2hex(random_bytes(8)) . '.jpg';
  $abs_path = rtrim($save_dir_abs, '/') . '/' . $filename;

  imagejpeg($dst, $abs_path, 80);
  imagedestroy($dst);

  return rtrim($save_dir_rel, '/') . '/' . $filename;
}

$pdo = connect_to_db();

$profile_image_path = save_profile_image(
  $_FILES['profile_image'] ?? [],
  __DIR__ . '/uploads',   // 保存先（絶対パス）
  'uploads'               // DB保存用（相対パス）
);


$sql ='INSERT INTO salon_profiles (user_id, salon_name, prefecture_id, address, website, instagram, birthdate, gender_id, employment_type_id, debut_date, school_name, total_sales, technical_sales, retail_sales, guinness_updated_at, concurrent_slots, strength, message, created_at, updated_at, deleted_at, profile_image ) VALUES (:user_id, :salon_name, :prefecture_id, :address, :website, :instagram, :birthdate, :gender_id, :employment_type_id, :debut_date, :school_name, :total_sales, :technical_sales, :retail_sales, :guinness_updated_at, :concurrent_slots, :strength, :message,  NOW(), NOW(), NULL, :profile_image )';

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
if ($guinness_updated_at === null) {
  $stmt->bindValue(':guinness_updated_at', null, PDO::PARAM_NULL);
} else {
  $stmt->bindValue(':guinness_updated_at', $guinness_updated_at, PDO::PARAM_STR);
}
$stmt->bindValue(':strength', $strength, PDO::PARAM_STR);
$stmt->bindValue(':message', $message, PDO::PARAM_STR);
$stmt->bindValue(':school_name', $school_name, PDO::PARAM_STR);
$employment_type_id = (int)($_POST['employment_type_id'] ?? 0);
$stmt->bindValue(':employment_type_id', $employment_type_id, PDO::PARAM_INT);
$stmt->bindValue(':debut_date', $debut_date, PDO::PARAM_STR);
$stmt->bindValue(':concurrent_slots',$concurrent_slots,$concurrent_slots === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
if ($profile_image_path === null) {
  $stmt->bindValue(':profile_image', null, PDO::PARAM_NULL);
} else {
  $stmt->bindValue(':profile_image', $profile_image_path, PDO::PARAM_STR);
}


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