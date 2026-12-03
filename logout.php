
<?php
/**
 * Logs out the current player securely.
 */

require 'includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $_SESSION = [];
    session_destroy();
}

header('Location: index.php');
exit;
