
<?php
/**
 * Registers new players and requires two-factor authentication setup.
 */

require 'includes/bootstrap.php';
require 'includes/layout.php';
require 'includes/totp.php';

if (!empty($_SESSION['pre2fa'])) {
    header('Location: verify_2fa.php');
    exit;
}

if (me()) {
    header('Location: dashboard.php');
    exit;
}

$err = [];
$v = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $v['username'] = trim($_POST['username'] ?? '');
    $v['email'] = trim($_POST['email'] ?? '');
    $p = $_POST['password'] ?? '';

    // Validate account details.
    if (!preg_match('/^[A-Za-z0-9_]{3,24}$/', $v['username'])) {
        $err[] = 'Username: 3-24 letters, numbers or underscores.';
    }

    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $err[] = 'Enter a valid email address.';
    }

    if (
        strlen($p) < 8 ||
        !preg_match('/[A-Z]/', $p) ||
        !preg_match('/[a-z]/', $p) ||
        !preg_match('/\d/', $p) ||
        !preg_match('/[^A-Za-z0-9]/', $p)
    ) {
        $err[] = 'Password must have at least 8 characters, an uppercase letter, a lowercase letter, a number and a special character.';
    }

    if (!$err) {
        $s = db()->prepare(
            'SELECT 1 FROM users WHERE username = ? OR email = ?'
        );
        $s->execute([$v['username'], $v['email']]);

        if ($s->fetchColumn()) {
            $err[] = 'That username or email is already registered.';
        } else {
            // Generate a secret for mandatory two-factor authentication.
            $secret = totp_secret();

            $s = db()->prepare(
                'INSERT INTO users(username, email, password_hash, energy_ts, totp_secret, totp_enabled)
                 VALUES(?, ?, ?, ?, ?, 0)'
            );

            $s->execute([
                $v['username'],
                $v['email'],
                password_hash($p, PASSWORD_DEFAULT),
                time(),
                $secret
            ]);

            $uid = (int)db()->lastInsertId();

            session_regenerate_id(true);

            $_SESSION['pre2fa'] = $uid;
            $_SESSION['setup2fa'] = true;

            header('Location: verify_2fa.php');
            exit;
        }
    }
}

page_head('Register', 'auth');
?>

<form class="parch auth" method="post">
    <h2>Join the expedition</h2>

    <?php foreach ($err as $m): ?>
        <p class="err"><?= e($m) ?></p>
    <?php endforeach; ?>

    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

    <label>
        Username
        <input name="username" value="<?= e($v['username']) ?>" required>
    </label>

    <label>
        Email
        <input type="email" name="email" value="<?= e($v['email']) ?>" required>
    </label>

    <label>
        Password
        <input type="password" id="registerPassword" name="password" minlength="8" required>
        <button class="btn ghost sm" type="button" id="togglePassword">Show password</button>
        <small>At least 8 characters, uppercase, lowercase, number and special character.</small>
    </label>

    <button class="btn" type="submit">Create account</button>

    <p>Already exploring? <a href="login.php">Log in</a></p>
</form>

<script>
const password = document.getElementById('registerPassword');
const toggle = document.getElementById('togglePassword');

toggle.addEventListener('click', () => {
    const visible = password.type === 'password';

    password.type = visible ? 'text' : 'password';
    toggle.textContent = visible ? 'Hide password' : 'Show password';
});
</script>

<?php page_foot(); ?>
