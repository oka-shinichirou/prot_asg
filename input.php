<?php
session_start();
include('functions.php');
check_session_id();
?>

<!doctype html>
<html lang="ja">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>登録ページ｜Discover new talent</title>
  <link rel="stylesheet" href="./css/input.css">
</head>

<body>
  <header>
    <div class="wrap head">
      <h1>登録｜Discover new talent</h1>
      <div class="header-right">
      <span class="username">
        <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>さん
      </span>
    </div>
    </div>
  </header>

  <main class="wrap">
    <section class="card">
      <div class="card-head">
        <div>
          <h2>登録フォーム</h2>
          <p class="hint">売上は「万円」で入力してください。</p>
        </div>
        <div>
          <div class="inline-row">
            <p class="subtitle">
              <a class="btn ghost logout-btn" href="logout.php">Logout</a>
            </p>
          </div>
        </div>
      </div>

      <form action="create.php" method="POST" enctype="multipart/form-data">

        <div class="grid">

          <!-- 1. サロン名 -->
          <div class="row">
            <label>1. サロン名 <span class="req">必須</span></label>
            <input type="text" name="salon_name" placeholder="例）美容室ダリア" required>
          </div>

          <!-- 2. 都道府県 -->
          <div class="row">
            <label>2. 都道府県 <span class="req">必須</span></label>
            <select name="prefecture_id" required>
              <option value="" selected disabled>選択してください</option>
              <option value="1">北海道</option><option value="2">青森県</option><option value="3">岩手県</option><option value="4">宮城県</option><option value="5">秋田県</option><option value="6">山形県</option><option value="7">福島県</option>
              <option value="8">茨城県</option><option value="9">栃木県</option><option value="10">群馬県</option><option value="11">埼玉県</option><option value="12">千葉県</option><option value="13">東京都</option><option value="14">神奈川県</option>
              <option value="15">新潟県</option><option value="16">富山県</option><option value="17">石川県</option><option value="18">福井県</option><option value="19">山梨県</option><option value="20">長野県</option><option value="21">岐阜県</option>
              <option value="22">静岡県</option><option value="23">愛知県</option><option value="24">三重県</option><option value="25">滋賀県</option><option value="26">京都府</option><option value="27">大阪府</option><option value="28">兵庫県</option>
              <option value="29">奈良県</option><option value="30">和歌山県</option><option value="31">鳥取県</option><option value="32">島根県</option><option value="33">岡山県</option><option value="34">広島県</option><option value="35">山口県</option>
              <option value="36">徳島県</option><option value="37">香川県</option><option value="38">愛媛県</option><option value="39">高知県</option><option value="40">福岡県</option><option value="41">佐賀県</option><option value="42">長崎県</option>
              <option value="43">熊本県</option><option value="44">大分県</option><option value="45">宮崎県</option><option value="46">鹿児島県</option><option value="47">沖縄県</option>
            </select>
          </div>

          <!-- 3. 住所 -->
          <div class="row span2">
            <label>3. 住所 <span class="req">必須</span></label>
            <input type="text" name="address" placeholder="例）福岡市博多区博多駅南⚪︎丁目⚪︎-⚪︎⚪︎" required>
          </div>

          <!-- 4. ホームページもしくしはホットペッパーリンク先 -->
          <div class="row">
            <label>4. ホームページ、もしくは HOT PEPPER リンク先 </label>
            <input type="text" name="website" placeholder="例）https://dalia.co.jp">
          </div>

          <!-- 5. Instagram -->
          <div class="row">
            <label>5. instagramアカウント名 <span class="req">必須</span></label>
            <input type="text" name="instagram" placeholder="※ @は入力不要です" required>
          </div>

          <!-- 6.生年月日 -->
          <div class="row">
            <label>6. 生年月日 <span class="req">必須</span></label>
            <input type="date" name="birthdate" required>
          </div>

          <!-- 7. 性別 -->
          <div class="row">
            <label>7. 性別 <span class="req">必須</span></label>
            <select name="gender_id" required>
              <option value="" selected disabled>選択してください</option>
              <option value="1">男性</option>
              <option value="2">女性</option>
              <option value="3">どちらでもない / 回答しない</option>
            </select>
          </div>  

          <!-- 8. 出身専門学校 -->
          <div class="row">
            <label>8. 出身専門学校 又は高等科<span class="req">必須</span></label>
            <input type="text" name="school_name" placeholder="例）DALIA美容専門学校">
          </div>

          <div class="row">
          <label>9. 美容師歴（開始年月）<span class="req">必須</span></label>
            <input type="month" name="debut_date">
            <p class="subnote">※ 美容師として働き始めた年月（例：2020年4月）</p>
          </div>


          <!-- 9. 現在勤務しているサロンへの入社形態 -->
          <div class="row">
            <label>10. 現在勤務しているサロンへの入社形態 <span class="req">必須</span></label>
            <select name="employment_type_id" required>
              <option value="" selected disabled>選択してください</option>
              <option value="1">新卒入社</option>
              <option value="2">中途入社</option>
            </select>
          </div>

          <!-- 10. 同時枠数 -->
          <div class="row">
            <label>11. 同時枠数<span class="req">必須</span></label>
          <select name="concurrent_slots">
            <option value="" selected>選択してください</option>
            <option value="1">1枠</option>
            <option value="2">2枠</option>
            <option value="3">3枠</option>
            <option value="4">4枠</option>
            <option value="5">5枠</option>
          </select>
          </div>


          <!-- 11. 過去最高売上/万円 -->
          <div class="row">
            <label>12. ギネス総売上（万円）<span class="req">必須</span></label>
            <div class="unit">
              <input type="number" name="total_sales" placeholder="例）200" min="0" step="1">
              <span>万円</span>
            </div>
          </div>

          <!-- 12. 過去最高技術売上/万円 -->
          <div class="row">
            <label>13. ギネス技術売上（万円）<span class="req">必須</span></label>
            <div class="unit">
              <input type="number" name="technical_sales" placeholder="例）150" min="0" step="1">
              <span>万円</span>
            </div>
          </div>

          <!-- 13. 過去最高店販売上/万円 -->
          <div class="row">
            <label>14. ギネス店販売上（万円）<span class="req">必須</span></label>
            <div class="unit">
              <input type="number" name="retail_sales" placeholder="例）50" min="0" step="1">
              <span>万円</span>
            </div>
          </div>

          <!-- 14. ギネス売上更新年月 -->
          <div class="row">
            <label>15. ギネス売上更新年月 <span class="req">必須</span></label>
            <input type="month" name="guinness_updated_at" required>
            <p class="subnote">※ 例：2025年12月</p>
          </div>

          <!-- 15. 自身の強み/ウリ -->
          <div class="row span2">
            <label>16. 自身の強み / ウリ <span class="req">必須</span></label>
            <textarea name="strength" placeholder="例）ショートの似合わせ、指名が増えるカウンセリング、ハイトーンカラー提案など" required></textarea>
          </div>

          <!-- 16. 他の美容師に伝えられること -->
          <div class="row span2">
            <label>17. 他の美容師に伝えられること <span class="req">必須</span></label>
            <textarea name="message" placeholder="例）新規リピートを増やす会話、単価UPの提案方法、SNS集客のコツなど" required></textarea>
          </div>

          <!-- 17.対応できる項目（複数選択） -->
          <div class="row span2">
            <label>18. 対応できる項目（複数選択可） <span class="req">必須</span></label>

            <div class="checks">
              <label class="check"><input type="checkbox" name="menu_items[]" value="1"> カット</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="2"> カラー</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="3"> パーマ</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="4"> ストレート/縮毛矯正</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="5"> ヘアアレンジ</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="6"> トリートメント</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="7"> フィニッシング</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="8"> クリエイション</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="9"> カウンセリング</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="10"> 店販</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="11"> 撮影</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="12"> 集客/SNS</label>
            </div>
            <p class="subnote">※ 複数選択できます（例：カット＋カラー＋集客）</p>
          </div>

          <!-- 18. 取り扱いメーカー -->
          <div class="row span2">
            <label>19. 取り扱いメーカー（複数選択可）</label>

            <div class="checks">
              <label class="check"><input type="checkbox" name="manufacturers[]" value="1"> アリミノ</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="2"> b-ex</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="3"> deartech</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="4"> デミ</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="5"> フィヨーレ</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="6"> hoyu</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="7"> ルベル</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="8"> ロレアル</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="9"> ミルボン</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="10"> 中野製薬</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="11"> ナプラ</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="12"> シュワルツコフ</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="13"> 資生堂</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="14"> タマリス</label>
              <label class="check"><input type="checkbox" name="manufacturers[]" value="15"> ウエラ</label>
            </div>
            <p class="subnote">※ 複数選択できます（例：ミルボン＋アリミノ＋b-ex）</p>
          </div>
        
        <div class="row span2">
          <label>プロフィール写真</label>
          <input type="file" name="profile_image" accept="image/*">
          <p class="subnote">5MBまで。自動で圧縮（最大1200px）されます。</p>
        </div>

        </div>

        <div class="actions">
          <button type="reset" class="btn btn ghost">クリア</button>
          <button type="submit" class="btn btn-primary">登録する</button>
        </div>
      </form>
    </section>
  </main>
</body>
</html>

