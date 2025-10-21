<?php
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/app/db.php';

header('Content-Type: text/html; charset=UTF-8');
session_start();

function setCookieDays(string $name, string $value, int $days = 7): void {
    setcookie($name, $value, [
        'expires'  => time() + 86400 * $days,
        'path'     => '/',
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
}
function logout(): void {
    foreach (['uid','name','bg','fg','logged'] as $c) setcookie($c, '', time()-3600, '/');
    $_SESSION = []; session_destroy();
}

// автологин по cookies
if (!isset($_SESSION['uid']) && ($_COOKIE['logged'] ?? '') === '1' && !empty($_COOKIE['uid'])) {
    $stmt = pdo()->prepare('SELECT id, full_name, bg_color, text_color FROM users WHERE id = ?');
    $stmt->execute([(int)$_COOKIE['uid']]);
    if ($u = $stmt->fetch()) {
        $_SESSION['uid']  = (int)$u['id'];
        $_SESSION['name'] = $u['full_name'];
        setCookieDays('name', $u['full_name']);
        setCookieDays('bg',   $u['bg_color']);
        setCookieDays('fg',   $u['text_color']);
        setCookieDays('logged', '1');
    } else {
        logout();
    }
}

// действия
$action = $_GET['action'] ?? '';
$error  = '';

if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $name  = trim($_POST['name']  ?? '');
    $pass  = (string)($_POST['pass'] ?? '');
    $bg    = $_POST['bg'] ?? '#ffffff';
    $fg    = $_POST['fg'] ?? '#000000';

    if ($email === '' || $name === '' || $pass === '') {
        $error = 'Заполните все поля.';
    } else {
        try {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            pdo()->prepare('INSERT INTO users (email, full_name, password_hash, bg_color, text_color) VALUES (?,?,?,?,?)')
                 ->execute([$email, $name, $hash, $bg, $fg]);
            $uid = (int)pdo()->lastInsertId();
            $_SESSION['uid']  = $uid;
            $_SESSION['name'] = $name;

            setCookieDays('uid', (string)$uid);
            setCookieDays('name', $name);
            setCookieDays('bg',   $bg);
            setCookieDays('fg',   $fg);
            setCookieDays('logged', '1');

            header('Location: /'); exit;
        } catch (Throwable $e) {
            $error = 'Ошибка регистрации: ' . htmlspecialchars($e->getMessage());
        }
    }
}

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = (string)($_POST['pass'] ?? '');
    if ($email === '' || $pass === '') {
        $error = 'Введите email и пароль.';
    } else {
        $q = pdo()->prepare('SELECT * FROM users WHERE email = ?');
        $q->execute([$email]);
        if ($u = $q->fetch()) {
            if (password_verify($pass, $u['password_hash'])) {
                $_SESSION['uid']  = (int)$u['id'];
                $_SESSION['name'] = $u['full_name'];

                setCookieDays('uid', (string)$u['id']);
                setCookieDays('name', $u['full_name']);
                setCookieDays('bg',   $u['bg_color']);
                setCookieDays('fg',   $u['text_color']);
                setCookieDays('logged', '1');

                header('Location: /'); exit;
            } else {
                $error = 'Неверный пароль.';
            }
        } else {
            $error = 'Пользователь не найден.';
        }
    }
}

if ($action === 'save-settings' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['uid'])) {
    $bg = $_POST['bg'] ?? '#ffffff';
    $fg = $_POST['fg'] ?? '#000000';
    pdo()->prepare('UPDATE users SET bg_color=?, text_color=? WHERE id=?')
        ->execute([$bg, $fg, $_SESSION['uid']]);
    setCookieDays('bg', $bg);
    setCookieDays('fg', $fg);
    header('Location: /'); exit;
}

if ($action === 'logout') {
    logout(); header('Location: /'); exit;
}

// оформление
$bg   = $_COOKIE['bg']   ?? '#ffffff';
$fg   = $_COOKIE['fg']   ?? '#000000';
$name = $_SESSION['name'] ?? ($_COOKIE['name'] ?? '');
?>
<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <title>ЛР3 — Авторизация и Cookies</title>
  <style>
    :root{ --bg: <?= htmlspecialchars($bg) ?>; --fg: <?= htmlspecialchars($fg) ?>; }
    html,body{height:100%}
    body{
      background:var(--bg);
      color:var(--fg);
      font:16px/1.45 system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;
      margin:0; display:flex; align-items:center; justify-content:center;
      transition:background .25s,color .25s;
    }

    /* карточка и всё внутри подстраиваются под выбранные цвета */
    .card{
      background:var(--bg);
      color:var(--fg);
      width:min(92vw,560px);
      border:1px solid rgba(0,0,0,.15);
      border-radius:14px;
      box-shadow:0 10px 30px rgba(0,0,0,.12);
      overflow:hidden;
      transition:background .25s,color .25s,border-color .25s;
    }
    .card .header{
      display:flex;
      border-bottom:2px solid var(--fg);
      transition:border-color .25s;
    }
    .tab{
      flex:1; padding:14px 18px; text-align:center; cursor:pointer; user-select:none; font-weight:600;
      background:rgba(255,255,255,.08); color:var(--fg); transition:all .25s;
    }
    .tab.active{ background:var(--bg); border-bottom:3px solid var(--fg); }

    .pane{ padding:18px; display:none; }
    .pane.active{ display:block; }

    label{ font-size:14px; color:var(--fg); display:block; margin:10px 0 6px; opacity:.95; }
    input[type="email"],input[type="password"],input[type="text"],input[type="color"]{
      width:100%; padding:10px 12px; border:1px solid rgba(0,0,0,.25); border-radius:10px;
      outline:none; background:rgba(255,255,255,.12); color:var(--fg); transition:all .2s;
    }
    input:focus{ border-color:var(--fg); }
    .row{ display:grid; grid-template-columns:1fr 1fr; gap:10px; }

    /* кнопки инвертируют цвета для контраста */
    .btn{
      width:100%; margin-top:14px; padding:10px 14px; border-radius:10px; border:0;
      font-weight:700; cursor:pointer; background:var(--fg); color:var(--bg);
      transition:filter .2s, background .2s, color .2s;
    }
    .btn:hover{ filter:brightness(1.1); }

    .muted{ color:var(--fg); opacity:.7; font-size:13px; margin-top:8px; }

    .error{
      color:#b91c1c; background:#fee2e2; border:1px solid #fecaca;
      padding:10px; border-radius:10px; margin:14px 18px 0;
    }

    .topbar{ position:fixed; top:12px; right:12px; }
    .topbar a{
      color:var(--fg); text-decoration:none; padding:8px 12px; border:1px solid var(--fg); border-radius:10px;
      transition:background .2s,color .2s;
    }
    .topbar a:hover{ background:var(--fg); color:var(--bg); }
  </style>
</head>
<body>

<?php if(!isset($_SESSION['uid'])): ?>
  <?php $activeTab = ($action === 'register') ? 'register' : 'login'; ?>
  <div class="card" id="authCard" data-active="<?= $activeTab ?>">
    <div class="header">
      <div class="tab <?= $activeTab==='login'?'active':'' ?>" data-tab="login">Войти</div>
      <div class="tab <?= $activeTab==='register'?'active':'' ?>" data-tab="register">Регистрация</div>
    </div>

    <?php if($error): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="pane <?= $activeTab==='login'?'active':'' ?>" id="pane-login">
      <form method="post" action="?action=login">
        <label>Email</label>
        <input type="email" name="email" required>
        <label>Пароль</label>
        <input type="password" name="pass" required>
        <button class="btn" type="submit">Войти</button>
      </form>
    </div>

    <div class="pane <?= $activeTab==='register'?'active':'' ?>" id="pane-register">
      <form method="post" action="?action=register">
        <label>ФИО</label>
        <input type="text" name="name" required>
        <label>Email</label>
        <input type="email" name="email" required>
        <label>Пароль</label>
        <input type="password" name="pass" required>
        <div class="row">
          <div>
            <label>Фон</label>
            <input type="color" name="bg" value="#ffffff">
          </div>
          <div>
            <label>Текст</label>
            <input type="color" name="fg" value="#000000">
          </div>
        </div>
        <button class="btn" type="submit">Зарегистрироваться</button>
        <p class="muted">Настройки сохраняются в БД и дублируются в cookies.</p>
      </form>
    </div>
  </div>

  <script>
    (function(){
      const card = document.getElementById('authCard');
      const tabs = card.querySelectorAll('.tab');
      const panes = {
        login: document.getElementById('pane-login'),
        register: document.getElementById('pane-register'),
      };
      tabs.forEach(t => t.addEventListener('click', () => {
        tabs.forEach(x => x.classList.remove('active'));
        panes.login.classList.remove('active');
        panes.register.classList.remove('active');
        t.classList.add('active');
        const tab = t.getAttribute('data-tab');
        panes[tab].classList.add('active');
        history.replaceState(null,'', tab === 'login' ? '/' : '/?tab=register');
      }));
    })();
  </script>

<?php else: ?>
  <div class="topbar"><a href="?action=logout">Выйти</a></div>
  <div class="card">
    <div class="header"><div class="tab active">Личный кабинет</div></div>
    <div class="pane active">
      <h2 style="margin:0 0 6px">Здравствуйте, <?= htmlspecialchars($name) ?>!</h2>
      <p class="muted" style="margin-top:0">Цвета берём из cookies и применяем сразу.</p>

      <h3 style="margin-top:20px">Настройки оформления</h3>
      <form method="post" action="?action=save-settings">
        <div class="row">
          <div>
            <label>Фон</label>
            <input type="color" name="bg" value="<?= htmlspecialchars($bg) ?>">
          </div>
          <div>
            <label>Текст</label>
            <input type="color" name="fg" value="<?= htmlspecialchars($fg) ?>">
          </div>
        </div>
        <button class="btn" type="submit">Сохранить</button>
        <p class="muted">Настройки сохраняются в БД и в cookies. При следующем визите применяются автоматически.</p>
      </form>
    </div>
  </div>
<?php endif; ?>

</body>
</html>
