
<?php
/**
 * Handles Banana puzzles and unlocks challenge hints.
 */

// The Banana API is called only when the player requests a hint.
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/data.php';

$u = api_user();
$id = $_POST['id'] ?? '';
$act = $_POST['act'] ?? 'get';

$c = challenges()[$id] ?? null;
$a = $_SESSION['active'] ?? null;

// Ensure the challenge has been started.
if (!$c || !$a || $a['id'] !== $id) {
    out([
        'ok' => false,
        'error' => 'Start the challenge before asking for a hint.'
    ]);
}

// Check the player's Banana puzzle answer.
if ($act === 'check') {
    $b = $_SESSION['banana'] ?? null;

    if (!$b || $b['id'] !== $id) {
        out(['ok' => false, 'error' => 'Get a Banana puzzle first.']);
    }

    $answer = trim((string)($_POST['answer'] ?? ''));

    if ($answer === '' || (string)(int)$answer !== (string)$b['sol']) {
        out(['ok' => true, 'correct' => false]);
    }

    // Save the unlocked hint.
    db()->prepare('INSERT IGNORE INTO hints(user_id, challenge_id) VALUES(?, ?)')
        ->execute([$u['id'], $id]);

    unset($_SESSION['banana']);

    out([
        'ok' => true,
        'correct' => true,
        'hint' => $c['h']
    ]);
}

// Return an already unlocked hint.
if ($act === 'get' && has_hint($u['id'], $id)) {
    out([
        'ok' => true,
        'unlocked' => true,
        'hint' => $c['h']
    ]);
}

// Request a new Banana puzzle.
$ch = curl_init('https://marcconrad.com/uob/banana/api.php?out=json');

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 8,
    CURLOPT_FOLLOWLOCATION => true
]);

$response = curl_exec($ch);
curl_close($ch);

$j = json_decode((string)$response, true);

// Check whether the Banana API returned a valid puzzle.
if (!is_array($j) || !isset($j['question'], $j['solution'])) {
    out([
        'ok' => false,
        'error' => 'The Banana puzzle could not be loaded. Try again.'
    ]);
}

// Prepare the puzzle image.
$img = (string)$j['question'];

if (!preg_match('#^https?://#i', $img)) {
    $img = 'data:image/png;base64,' .
        preg_replace('/[^A-Za-z0-9+\/=]/', '', $img);
}

// Keep the solution on the server.
$_SESSION['banana'] = [
    'id' => $id,
    'sol' => (int)$j['solution']
];

out([
    'ok' => true,
    'unlocked' => false,
    'img' => $img
]);
