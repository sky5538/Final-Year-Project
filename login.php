<?php
require_once __DIR__ . '/config/app.php';
start_app_session();
require_once __DIR__ . '/config/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginInput = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($loginInput === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $stmt = db()->prepare('
                SELECT * FROM users 
                WHERE TRIM(email) = ? OR username = ? 
                LIMIT 1
            ');
            $stmt->execute([$loginInput, $loginInput]);
            $user = $stmt->fetch();

            if ($user) {
                $storedPassword = (string)$user['password'];
                $passValid = password_verify($password, $storedPassword);
                $legacyPlaintext = !$passValid && hash_equals($storedPassword, $password);

                if ($passValid || $legacyPlaintext) {
                    if ($legacyPlaintext) {
                        $upgrade = db()->prepare('UPDATE users SET password=? WHERE userID=?');
                        $upgrade->execute([password_hash($password, PASSWORD_DEFAULT), (int)$user['userID']]);
                    }
                    session_regenerate_id(true);
                    $_SESSION['user_id']    = $user['userID'];
                    $_SESSION['user_name']  = $user['username'];
                    $_SESSION['user_email'] = trim($user['email']);
                    $_SESSION['user_role']  = $user['role'];
                    redirect('/dashboard.php');
                } else $error = 'Email or password is incorrect.';
            } else $error = 'Email or password is incorrect.';
        } catch (Exception $e) {
            error_log('Login failed: '.$e->getMessage());
            $error = 'Unable to connect to the account database.';
        }
    }
}

// Already logged in?
if (isset($_SESSION['user_id'])) {
    redirect('/dashboard.php');
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — BookHub OS</title>
    <link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>">
    <script>
        window.BASE_URL = "<?= BASE_URL ?>";
    </script>
</head>
<body class="login-body">
    <div class="login-card ruled-paper">
        <h1 class="login-header">BookHub OS</h1>

        <?php if ($error): ?>
            <div class="alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= url('/login.php') ?>">
            <div class="form-group">
                <label class="form-label">Email or Username</label>
                <input type="text" name="email" class="form-control"
                       value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Email or username" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" autocomplete="current-password" required>
            </div>
            <div style="margin-bottom:24px;display:flex;justify-content:space-between;font-size:12.5px;">
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%">Login</button>
        </form>
    </div>
    <div class="toast-container" id="toast-container"></div>
    <script src="<?= url('/assets/js/app.js') ?>"></script>
</body>
</html>
