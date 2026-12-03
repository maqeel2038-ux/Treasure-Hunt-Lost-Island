
<?php
/**
 * Application bootstrap: sessions, database, security and player helpers.
 */

// Start a secure session.
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

require __DIR__ . '/config.php';



// Create and reuse the database connection.
function db(): PDO {
    static $p;

    return $p ??= new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
}

// Safely display text in HTML.
function e($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Generate and validate CSRF tokens.
function csrf(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function check_csrf(): void {
    $token = $_POST['csrf'] ?? '';

    if (!hash_equals(csrf(), (string)$token)) {
        http_response_code(400);
        exit('Invalid request token.');
    }
}

// Get the currently logged-in player.
function me(): ?array {
    if (empty($_SESSION['uid'])) {
        return null;
    }

    $s = db()->prepare('SELECT * FROM users WHERE id = ?');
    $s->execute([$_SESSION['uid']]);
    $u = $s->fetch();

    if (!$u) {
        session_destroy();
        return null;
    }

    // Restore one energy point every minute.
    $u['energy'] = min(
        100,
        (int)$u['energy'] + intdiv(time() - (int)$u['energy_ts'], 60)
    );

    return $u;
}

// Require the player to be logged in.
function require_login(): array {
    $u = me();

    if (!$u) {
        header('Location: login.php');
        exit;
    }

    return $u;
}

// Increase or decrease player energy.
function change_energy(int $id, int $d): int {
    $s = db()->prepare('SELECT energy, energy_ts FROM users WHERE id = ?');
    $s->execute([$id]);
    $r = $s->fetch();

    if (!$r) {
        return 0;
    }

    $current = min(
        100,
        (int)$r['energy'] + intdiv(time() - (int)$r['energy_ts'], 60)
    );

    $new = max(0, min(100, $current + $d));

    db()->prepare('UPDATE users SET energy = ?, energy_ts = ? WHERE id = ?')
        ->execute([$new, time(), $id]);

    return $new;
}

// Get the player's current statistics and leaderboard rank.
function state(): array {
    $u = me();

    $s = db()->prepare('SELECT COUNT(*) + 1 FROM users WHERE score > ?');
    $s->execute([$u['score']]);

    return [
        'score' => (int)$u['score'],
        'coins' => (int)$u['coins'],
        'energy' => (int)$u['energy'],
        'rank' => (int)$s->fetchColumn()
    ];
}

// Get completed treasure challenges.
function solved_ids(int $uid): array {
    $s = db()->prepare('SELECT challenge_id FROM solved WHERE user_id = ?');
    $s->execute([$uid]);

    return $s->fetchAll(PDO::FETCH_COLUMN);
}

// Check whether a player has earned a hint.
function has_hint(int $uid, string $cid): bool {
    $s = db()->prepare('SELECT 1 FROM hints WHERE user_id = ? AND challenge_id = ?');
    $s->execute([$uid, $cid]);

    return (bool)$s->fetchColumn();
}

// Return a JSON response and stop execution.
function out(array $a): never {
    header('Content-Type: application/json');
    echo json_encode($a);
    exit;
}

// Authenticate API requests.
function api_user(): array {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit;
    }

    check_csrf();

    $u = me();

    if (!$u) {
        http_response_code(401);
        out(['ok' => false, 'error' => 'Please log in again.']);
    }

    return $u;
}

// Normalize answers before comparing them.
function norm(string $s): string {
    $s = strtolower($s);
    $s = preg_replace('/[^a-z0-9 ]+/', ' ', $s);
    $s = preg_replace('/\s+/', ' ', $s);

    return trim($s);
}
