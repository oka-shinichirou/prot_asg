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
    </div>
  </header>

  <main class="wrap">
    <section class="card">
      <div class="card-head">
        <div>
          <h2>登録フォーム</h2>
          <p class="hint">売上、ギャランティは「万円」で入力してください。</p>
        </div>
        <div>
          <div class="inline-row">
            <p class="subtitle">
              <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>さん
            </p>
            <a href="read.php" class="link-btn">登録一覧</a>
          </div>
        </div>
      </div>

      <form action="create.php" method="POST">
        <div class="grid">

          <!-- 1. サロン名 -->
          <div class="row">
            <label>1. サロン名 <span class="req">必須</span></label>
            <input type="text" name="salon_name" placeholder="例）美容室ダリア" required>
          </div>

          <!-- 2. 都道府県 -->
          <div class="row">
            <label>2. 都道府県 <span class="req">必須</span></label>
            <select name="prefectures" required>
              <option value="" selected disabled>選択してください</option>
              <option>北海道</option><option>青森県</option><option>岩手県</option><option>宮城県</option><option>秋田県</option><option>山形県</option><option>福島県</option>
              <option>茨城県</option><option>栃木県</option><option>群馬県</option><option>埼玉県</option><option>千葉県</option><option>東京都</option><option>神奈川県</option>
              <option>新潟県</option><option>富山県</option><option>石川県</option><option>福井県</option><option>山梨県</option><option>長野県</option>
              <option>岐阜県</option><option>静岡県</option><option>愛知県</option><option>三重県</option>
              <option>滋賀県</option><option>京都府</option><option>大阪府</option><option>兵庫県</option><option>奈良県</option><option>和歌山県</option>
              <option>鳥取県</option><option>島根県</option><option>岡山県</option><option>広島県</option><option>山口県</option>
              <option>徳島県</option><option>香川県</option><option>愛媛県</option><option>高知県</option>
              <option>福岡県</option><option>佐賀県</option><option>長崎県</option><option>熊本県</option><option>大分県</option><option>宮崎県</option><option>鹿児島県</option>
              <option>沖縄県</option>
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
            <input type="text" name="instagram" placeholder="例）dalia_official_jp" required>
          </div>

          <!-- 6.生年月日 -->
          <div class="row">
            <label>6. 生年月日 <span class="req">必須</span></label>
            <input type="date" name="birthdate" required>
          </div>

          <!-- 7.性別 -->
          <div class="row">
            <label>7. 性別 <span class="req">必須</span></label>

          <div class="radios">
            <label class="radio">
             <input type="radio" name="genders" value="男" required>
             男
            </label>

            <label class="radio">
             <input type="radio" name="genders" value="女">
             女
            </label>

            <label class="radio">
             <input type="radio" name="genders" value="どちらでもない / 回答しない">
             どちらでもない / 回答しない
            </label>
          </div>
          </div>

          <!-- 8. 過去最高売上/万円 -->
          <div class="row">
            <label>8. ギネス総売上（万円）<span class="req">必須</span></label>
            <div class="unit">
              <input type="number" name="total_sales" placeholder="例）200" min="0" step="1">
              <span>万円</span>
            </div>
          </div>

          <!-- 9. 過去最高技術売上/万円 -->
          <div class="row">
            <label>9. ギネス技術売上（万円）<span class="req">必須</span></label>
            <div class="unit">
              <input type="number" name="technical_sales" placeholder="例）150" min="0" step="1">
              <span>万円</span>
            </div>
          </div>

          <!-- 10. 過去最高店販売上/万円 -->
          <div class="row">
            <label>10. ギネス店販売上（万円）<span class="req">必須</span></label>
            <div class="unit">
              <input type="number" name="retail_sales" placeholder="例）50" min="0" step="1">
              <span>万円</span>
            </div>
          </div>

          <!-- 11. ギャランティ金額（2時間講習想定） -->
          <div class="row">
            <label>11. ギャランティ金額（2時間講習想定） <span class="req">必須</span></label>
            <div class="unit">
              <input type="number" name="guarantee" placeholder="例）3" min="0" step="1">
              <span>万円</span>
            </div>
            <p class="subnote">※ 2時間の講習・セミナーを想定した希望金額を入力してください</p>
          </div>

          <!-- 12. 自身の強み/ウリ -->
          <div class="row span2">
            <label>12. 自身の強み / ウリ <span class="req">必須</span></label>
            <textarea name="strength" placeholder="例）ショートの似合わせ、指名が増えるカウンセリング、ハイトーンカラー提案など" required></textarea>
          </div>

          <!-- 13. 他の美容師に伝えられること -->
          <div class="row span2">
            <label>13. 他の美容師に伝えられること <span class="req">必須</span></label>
            <textarea name="message" placeholder="例）新規リピートを増やす会話、単価UPの提案方法、SNS集客のコツなど" required></textarea>
          </div>

          <!-- 14.対応できる項目（複数選択） -->
          <div class="row span2">
            <label>14. 対応できる項目（複数選択可） <span class="req">必須</span></label>

            <div class="checks">
              <label class="check"><input type="checkbox" name="menu_items[]" value="1"> カット</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="2"> カラー</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="3"> パーマ</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="4"> ストレート/縮毛矯正</label>
              <label class="check"><input type="checkbox" name="menu_items[]" value="5"> 髪質改善</label>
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

        </div>

        <div class="actions">
          <button type="reset" class="btn btn-ghost">クリア</button>
          <button type="submit" class="btn btn-primary">登録する</button>
        </div>
      </form>
    </section>
  </main>
</body>
</html>

