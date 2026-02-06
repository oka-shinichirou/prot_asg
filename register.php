<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Discover new talent 新規登録</title>
  <link rel="stylesheet" href="./css/login.css" />
</head>

<body>
  <main class="page">
    <section class="card">

      <h1 class="title">新規登録</h1>
      <p class="subtitle">Discover new talent に新規登録</p>

      <form action="register_act.php" method="POST" class="form">
        <label class="field">
          <span class="label">Username</span>
          <!-- required空のまま送信される事故を防ぐ -->
          <input
            type="text"
            name="username"
            required
          />
        </label>

        <label class="field">
          <span class="label">Password</span>
          <input
            type="password"
            name="password"
            required
          />
        </label>

        <button class="btn" type="submit">Register</button>

        <p class="link-row">
          すでにアカウントをお持ちですか？
          <a href="login.php">ログイン</a>
        </p>
      </form>
    </section>
  </main>
</body>
</html>
