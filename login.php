<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Discover new talent ログイン</title>
  <link rel="stylesheet" href="./css/login.css" />
</head>

<body>
  <main class="page">
    <section class="card">
      <!-- ロゴ画像 -->
      <div class="logo-wrap">
        <img src="./images/タイトル画像new.png" alt="Discover new talent" class="logo" />
      </div>

      <h1 class="title">Login</h1>
      <p class="subtitle">Discover new talent にログイン</p>

      <form action="login_act.php" method="POST" class="form">
        <label class="field">
          <span class="label">Username</span>
          <input type="text" name="username" required autocomplete="username" />
        </label>

        <label class="field">
          <span class="label">Password</span>
          <input type="password" name="password" required autocomplete="current-password" />
        </label>

        <button class="btn" type="submit">Login</button>

        <p class="link-row">
          はじめての方は <a href="register.php">新規登録</a>
        </p>
      </form>
    </section>
  </main>
</body>
</html>