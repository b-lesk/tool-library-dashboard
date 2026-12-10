<?php
require 'lib.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $row = q('SELECT username, full_name, password_hash, is_manager FROM staff WHERE username = ?',
             [trim($_POST['username'] ?? '')])->fetch();
    if ($row && password_verify($_POST['password'] ?? '', $row['password_hash'])) {
        session_regenerate_id(true);
        unset($row['password_hash']);
        $row['is_manager'] = (bool)$row['is_manager'];
        $_SESSION['user'] = $row;
        header('Location: index.php'); exit;
    }
    $error = 'Wrong username or password.';
}
header_html('Sign in'); ?>
<form method="post" class="card narrow">
  <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
  <label>Username <input name="username" required autofocus></label>
  <label>Password <input name="password" type="password" required></label>
  <button>Sign in</button>
  <p class="muted">Sample accounts: manager / demo123, helper / demo123</p>
</form>
<?php footer_html();
