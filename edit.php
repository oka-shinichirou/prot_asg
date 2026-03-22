<?php
session_start();
include('functions.php');
check_session_id();

if (!isset($_GET['id'])) {
  exit('ParamError: id');
}
$id = (int)$_GET['id'];

$pdo = connect_to_db();

/* =========================
  1) プロフィール本体
========================= */
$sql = 'SELECT * FROM salon_profiles WHERE id=:id AND deleted_at IS NULL';
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);

try {
  $stmt->execute();
} catch (PDOException $e) {
  exit('sqlError:' . $e->getMessage());
}
$record = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$record) {
  exit('Not Found');
}

/* =========================
  2) チェック済み menu_items
========================= */
$sql = 'SELECT menu_item_id FROM salon_profile_menu_items WHERE salon_profile_id=:id';
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$menu_ids = $stmt->fetchAll(PDO::FETCH_COLUMN); // [1,2,3...]

/* =========================
  3) チェック済み manufacturers
========================= */
$sql = 'SELECT manufacturer_id FROM salon_profile_manufacturers WHERE salon_profile_id=:id';
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$manufacturer_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

/* 値を安全に表示する関数（短く） */
function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/* checked判定 */
function is_checked($arr, $val){
  return in_array((string)$val, array_map('strval', $arr), true) ? 'checked' : '';
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Discover new talent｜編集</title>
  <link rel="stylesheet" href="./css/input.css">
</head>

<body>
  <header>
    <div class="wrap head">
      <h1>編集｜Discover new talent</h1>
      <p class="subtitle"><?= h($_SESSION['username']) ?>さん</p>
    </div>
  </header>

  <main class="wrap">
    <section class="card">
      <div class="card-head">
        <div>
          <h2>編集フォーム</h2>
          <p class="hint">売上、ギャランティは「万円」で入力してください。</p>
        </div>
      </div>

      <form action="update.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= (int)$record['id'] ?>">

        <?php
        $img = !empty($record['profile_image']) ? $record['profile_image'] : '';?>

        <div class="field">
          <label>プロフィール写真</label>

          <?php if ($img): ?>
            <img src="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>"class="profile-img"alt="profile">
          <?php else: ?>
            <div class="no-img">No Image</div>
          <?php endif; ?>
        </div>

        <div class="file-upload">
          <input type="file" name="profile_image" accept="image/jpeg,image/png,image/webp">
          <input type="hidden" name="profile_image_current"value="<?= htmlspecialchars($img, ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="grid">
          <!-- 1. サロン名 -->
          <div class="row">
            <label>1. サロン名 <span class="req">必須</span></label>
            <input type="text" name="salon_name" required value="<?= h($record['salon_name']) ?>">
          </div>

          <!-- 2. 都道府県 -->
          <div class="row">
            <label>2. 都道府県 <span class="req">必須</span></label>
            <select name="prefecture_id" required>
              <option value="" disabled <?= empty($record['prefecture_id']) ? 'selected' : '' ?>>選択してください</option>

              <option value="1"  <?= ((int)$record['prefecture_id']===1)  ? 'selected' : '' ?>>北海道</option>
              <option value="2"  <?= ((int)$record['prefecture_id']===2)  ? 'selected' : '' ?>>青森県</option>
              <option value="3"  <?= ((int)$record['prefecture_id']===3)  ? 'selected' : '' ?>>岩手県</option>
              <option value="4"  <?= ((int)$record['prefecture_id']===4)  ? 'selected' : '' ?>>宮城県</option>
              <option value="5"  <?= ((int)$record['prefecture_id']===5)  ? 'selected' : '' ?>>秋田県</option>
              <option value="6"  <?= ((int)$record['prefecture_id']===6)  ? 'selected' : '' ?>>山形県</option>
              <option value="7"  <?= ((int)$record['prefecture_id']===7)  ? 'selected' : '' ?>>福島県</option>

              <option value="8"  <?= ((int)$record['prefecture_id']===8)  ? 'selected' : '' ?>>茨城県</option>
              <option value="9"  <?= ((int)$record['prefecture_id']===9)  ? 'selected' : '' ?>>栃木県</option>
              <option value="10" <?= ((int)$record['prefecture_id']===10) ? 'selected' : '' ?>>群馬県</option>
              <option value="11" <?= ((int)$record['prefecture_id']===11) ? 'selected' : '' ?>>埼玉県</option>
              <option value="12" <?= ((int)$record['prefecture_id']===12) ? 'selected' : '' ?>>千葉県</option>
              <option value="13" <?= ((int)$record['prefecture_id']===13) ? 'selected' : '' ?>>東京都</option>
              <option value="14" <?= ((int)$record['prefecture_id']===14) ? 'selected' : '' ?>>神奈川県</option>

              <option value="15" <?= ((int)$record['prefecture_id']===15) ? 'selected' : '' ?>>新潟県</option>
              <option value="16" <?= ((int)$record['prefecture_id']===16) ? 'selected' : '' ?>>富山県</option>
              <option value="17" <?= ((int)$record['prefecture_id']===17) ? 'selected' : '' ?>>石川県</option>
              <option value="18" <?= ((int)$record['prefecture_id']===18) ? 'selected' : '' ?>>福井県</option>
              <option value="19" <?= ((int)$record['prefecture_id']===19) ? 'selected' : '' ?>>山梨県</option>
              <option value="20" <?= ((int)$record['prefecture_id']===20) ? 'selected' : '' ?>>長野県</option>
              <option value="21" <?= ((int)$record['prefecture_id']===21) ? 'selected' : '' ?>>岐阜県</option>

              <option value="22" <?= ((int)$record['prefecture_id']===22) ? 'selected' : '' ?>>静岡県</option>
              <option value="23" <?= ((int)$record['prefecture_id']===23) ? 'selected' : '' ?>>愛知県</option>
              <option value="24" <?= ((int)$record['prefecture_id']===24) ? 'selected' : '' ?>>三重県</option>
              <option value="25" <?= ((int)$record['prefecture_id']===25) ? 'selected' : '' ?>>滋賀県</option>
              <option value="26" <?= ((int)$record['prefecture_id']===26) ? 'selected' : '' ?>>京都府</option>
              <option value="27" <?= ((int)$record['prefecture_id']===27) ? 'selected' : '' ?>>大阪府</option>
              <option value="28" <?= ((int)$record['prefecture_id']===28) ? 'selected' : '' ?>>兵庫県</option>

              <option value="29" <?= ((int)$record['prefecture_id']===29) ? 'selected' : '' ?>>奈良県</option>
              <option value="30" <?= ((int)$record['prefecture_id']===30) ? 'selected' : '' ?>>和歌山県</option>
              <option value="31" <?= ((int)$record['prefecture_id']===31) ? 'selected' : '' ?>>鳥取県</option>
              <option value="32" <?= ((int)$record['prefecture_id']===32) ? 'selected' : '' ?>>島根県</option>
              <option value="33" <?= ((int)$record['prefecture_id']===33) ? 'selected' : '' ?>>岡山県</option>
              <option value="34" <?= ((int)$record['prefecture_id']===34) ? 'selected' : '' ?>>広島県</option>
              <option value="35" <?= ((int)$record['prefecture_id']===35) ? 'selected' : '' ?>>山口県</option>

              <option value="36" <?= ((int)$record['prefecture_id']===36) ? 'selected' : '' ?>>徳島県</option>
              <option value="37" <?= ((int)$record['prefecture_id']===37) ? 'selected' : '' ?>>香川県</option>
              <option value="38" <?= ((int)$record['prefecture_id']===38) ? 'selected' : '' ?>>愛媛県</option>
              <option value="39" <?= ((int)$record['prefecture_id']===39) ? 'selected' : '' ?>>高知県</option>
              <option value="40" <?= ((int)$record['prefecture_id']===40) ? 'selected' : '' ?>>福岡県</option>
              <option value="41" <?= ((int)$record['prefecture_id']===41) ? 'selected' : '' ?>>佐賀県</option>
              <option value="42" <?= ((int)$record['prefecture_id']===42) ? 'selected' : '' ?>>長崎県</option>

              <option value="43" <?= ((int)$record['prefecture_id']===43) ? 'selected' : '' ?>>熊本県</option>
              <option value="44" <?= ((int)$record['prefecture_id']===44) ? 'selected' : '' ?>>大分県</option>
              <option value="45" <?= ((int)$record['prefecture_id']===45) ? 'selected' : '' ?>>宮崎県</option>
              <option value="46" <?= ((int)$record['prefecture_id']===46) ? 'selected' : '' ?>>鹿児島県</option>
              <option value="47" <?= ((int)$record['prefecture_id']===47) ? 'selected' : '' ?>>沖縄県</option>
            </select>
          </div>


          <!-- 3. 住所 -->
          <div class="row span2">
            <label>3. 住所 <span class="req">必須</span></label>
            <input type="text" name="address" required value="<?= h($record['address']) ?>">
          </div>

          <!-- 4. ホームページ -->
          <div class="row">
            <label>4. ホームページ、もしくは HOT PEPPER リンク先</label>
            <input type="text" name="website" value="<?= h($record['website']) ?>">
          </div>

          <!-- 5. Instagram -->
          <div class="row">
            <label>5. instagramアカウント名 <span class="req">必須</span></label>
            <input type="text" name="instagram" required value="<?= h($record['instagram']) ?>">
          </div>

          <!-- 6. 生年月日 -->
          <div class="row">
            <label>6. 生年月日 <span class="req">必須</span></label>
            <input type="date" name="birthdate" required value="<?= h($record['birthdate']) ?>">
          </div>

          <!-- 7. 性別 -->
          <div class="row">
            <label>7. 性別 <span class="req">必須</span></label>
            <select name="gender_id" required>
              <option value="" disabled>選択してください</option>
              <option value="1" <?= ((int)$record['gender_id']===1)?'selected':'' ?>>男性</option>
              <option value="2" <?= ((int)$record['gender_id']===2)?'selected':'' ?>>女性</option>
              <option value="3" <?= ((int)$record['gender_id']===3)?'selected':'' ?>>どちらでもない / 回答しない</option>
            </select>
          </div>

          <!-- 出身専門学校 -->
          <div class="row">
            <label>8. 出身専門学校 又は高等科<span class="req">必須</span></label>
            <input type="text" name="school_name" value="<?= h($record['school_name']) ?>">
          </div>

          <!-- 美容師歴（開始年月） -->
          <div class="row">
            <label>9. 美容師歴（開始年月）<span class="req">必須</span></label>
            <input type="month" name="debut_date"
            value="<?= !empty($record['debut_date']) ? h(substr($record['debut_date'], 0, 7)) : '' ?>">
            <p class="subnote">※ 美容師として働き始めた年月（例：2020年4月）</p>
          </div>
          


          <!-- 入社形態 -->
          <div class="row">
            <label>10. 現在勤務しているサロンへの入社形態 <span class="req">必須</span></label>
            <select name="employment_type_id" required>
              <option value="" disabled>選択してください</option>
              <option value="1" <?= ((int)$record['employment_type_id']===1)?'selected':'' ?>>新卒入社</option>
              <option value="2" <?= ((int)$record['employment_type_id']===2)?'selected':'' ?>>中途入社</option>
            </select>
          </div>

          <!-- 同時枠数 -->
          <div class="row">
            <label>11. 同時枠数<span class="req">必須</span></label>
            <select name="concurrent_slots">
              <option value="" <?= empty($record['concurrent_slots'])?'selected':'' ?>>選択してください</option>
              <?php for($i=1;$i<=5;$i++): ?>
                <option value="<?= $i ?>" <?= ((int)$record['concurrent_slots']===$i)?'selected':'' ?>><?= $i ?>枠</option>
              <?php endfor; ?>
            </select>
          </div>

          <!-- 売上 -->
          <div class="row">
            <label>12. ギネス総売上（万円）<span class="req">必須</span></label>
            <div class="unit">
              <input type="number" name="total_sales" min="0" step="1" value="<?= h($record['total_sales']) ?>">
              <span>万円</span>
            </div>
          </div>

          <div class="row">
            <label>13. ギネス技術売上（万円）<span class="req">必須</span></label>
            <div class="unit">
              <input type="number" name="technical_sales" min="0" step="1" value="<?= h($record['technical_sales']) ?>">
              <span>万円</span>
            </div>
          </div>

          <div class="row">
            <label>14. ギネス店販売上（万円）<span class="req">必須</span></label>
            <div class="unit">
              <input type="number" name="retail_sales" min="0" step="1" value="<?= h($record['retail_sales']) ?>">
              <span>万円</span>
            </div>
          </div>

          <div class="row">
            <label>15. ギネス売上更新年月 <span class="req">必須</span></label>
            <input
              type="month"
              name="guinness_updated_at"
              required
              value="<?= !empty($record['guinness_updated_at']) ? h(substr($record['guinness_updated_at'], 0, 7)) : '' ?>">
            <p class="subnote">※ 例：2025年12月</p>
          </div>

          <!-- 強み -->
          <div class="row span2">
            <label>16. 自身の強み / ウリ <span class="req">必須</span></label>
            <textarea name="strength" required><?= h($record['strength']) ?></textarea>
          </div>

          <!-- メッセージ -->
          <div class="row span2">
            <label>17. 他の美容師に伝えられること <span class="req">必須</span></label>
            <textarea name="message" required><?= h($record['message']) ?></textarea>
          </div>

          <!-- menu_items -->
          <div class="row span2">
            <label>18. 対応できる項目（複数選択可） <span class="req">必須</span></label>
            <div class="checks">
              <label class="check"><input type="checkbox" name="menu_items[]" value="1" <?= is_checked($menu_ids, 1) ?>> カット</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="2" <?= is_checked($menu_ids, 2) ?>> カラー</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="3" <?= is_checked($menu_ids, 3) ?>> パーマ</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="4" <?= is_checked($menu_ids, 4) ?>> ストレート/縮毛矯正</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="5" <?= is_checked($menu_ids, 5) ?>> ヘアアレンジ</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="6" <?= is_checked($menu_ids, 6) ?>> トリートメント</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="7" <?= is_checked($menu_ids, 7) ?>> フィニッシング</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="8" <?= is_checked($menu_ids, 8) ?>> クリエイション</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="9" <?= is_checked($menu_ids, 9) ?>> カウンセリング</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="10" <?= is_checked($menu_ids, 10) ?>> 店販</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="11" <?= is_checked($menu_ids, 11) ?>> 撮影</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="12" <?= is_checked($menu_ids, 12) ?>> 集客/SNS</label>
            </div>
          </div>

          <!-- manufacturers -->
          <div class="row span2">
            <label>19. 取り扱いメーカー（複数選択可）</label>
            <div class="checks">
              <label class="check"><input type="checkbox" name="manufacturers[]" value="1" <?= is_checked($manufacturer_ids, 1) ?>> アリミノ</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="2" <?= is_checked($manufacturer_ids, 2) ?>> b-ex</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="3" <?= is_checked($manufacturer_ids, 3) ?>> deartech</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="4" <?= is_checked($manufacturer_ids, 4) ?>> デミ</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="5" <?= is_checked($manufacturer_ids, 5) ?>> フィヨーレ</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="6" <?= is_checked($manufacturer_ids, 6) ?>> hoyu</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="7" <?= is_checked($manufacturer_ids, 7) ?>> ルベル</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="8" <?= is_checked($manufacturer_ids, 8) ?>> ロレアル</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="9" <?= is_checked($manufacturer_ids, 9) ?>> ミルボン</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="10" <?= is_checked($manufacturer_ids, 10) ?>> 中野製薬</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="11" <?= is_checked($manufacturer_ids, 11) ?>> ナプラ</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="12" <?= is_checked($manufacturer_ids, 12) ?>> シュワルツコフ</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="13" <?= is_checked($manufacturer_ids, 13) ?>> 資生堂</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="14" <?= is_checked($manufacturer_ids, 14) ?>> タマリス</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="15" <?= is_checked($manufacturer_ids, 15) ?>> ウエラ</label>
            </div>
          </div>

        </div>

        <div class="actions">
          <a href="read.php" class="btn btn-ghost">戻る</a>
          <button type="submit" class="btn btn-primary">編集する</button>
        </div>
      </form>
    </section>
  </main>
</body>
</html>
