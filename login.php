
<?php
/**
 * Authenticates players and requires two-factor authentication.
 */

require 'includes/bootstrap.php';
require 'includes/layout.php';
require 'includes/totp.php';

if (me()) {
    header('Location: dashboard.php');
    exit;
}

if (!empty($_SESSION['pre2fa'])) {
    header('Location: verify_2fa.php');
    exit;
}

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // Prevent repeated login attempts for one minute.
    if (($_SESSION['lock'] ?? 0) > time()) {
        $err = 'Too many attempts. Wait a minute and try again.';
    } else {
        $id = trim($_POST['id'] ?? '');

        $s = db()->prepare(
            'SELECT * FROM users WHERE username = ? OR email = ?'
        );
        $s->execute([$id, $id]);
        $u = $s->fetch();

        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            $_SESSION['fails'] = 0;
            unset($_SESSION['lock']);

            session_regenerate_id(true);

            $_SESSION['pre2fa'] = (int)$u['id'];

            // Existing accounts without 2FA must set it up first.
            if (empty($u['totp_enabled']) || empty($u['totp_secret'])) {
                if (empty($u['totp_secret'])) {
                    $secret = totp_secret();

                    db()->prepare(
                        'UPDATE users SET totp_secret = ? WHERE id = ?'
                    )->execute([$secret, $u['id']]);
                }

                $_SESSION['setup2fa'] = true;
            } else {
                unset($_SESSION['setup2fa']);
            }

            header('Location: verify_2fa.php');
            exit;
        }

        // Lock login after five incorrect attempts.
        $_SESSION['fails'] = ($_SESSION['fails'] ?? 0) + 1;

        if ($_SESSION['fails'] >= 5) {
            $_SESSION['lock'] = time() + 60;
            $_SESSION['fails'] = 0;
        }

        $err = 'Username or password is incorrect.';
    }
}

page_head('Log in', 'auth');
?>

<form class="parch auth" method="post">
    <h2>Welcome back, explorer</h2>

    <?php if ($err): ?>
        <p class="err"><?= e($err) ?></p>
    <?php endif; ?>

    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">

    <label>
        Username or email
        <input name="id" autocomplete="username" required>
    </label>

    <label>
        Password
        <input type="password" name="password" autocomplete="current-password" required>
    </label>

    <button class="btn" type="submit">Log in</button>

    <p>New here? <a href="register.php">Create an account</a></p>
</form>

<?php page_foot(); ?>
