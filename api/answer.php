
<?php
/**
 * Checks challenge answers, records attempts and awards rewards.
 */

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/data.php';

$u = api_user();
$id = $_POST['id'] ?? '';
$a = $_SESSION['active'] ?? null;
$c = challenges()[$id] ?? null;

// Check whether the challenge is active.
if (!$c || !$a || $a['id'] !== $id) {
    out([
        'ok' => false,
        'error' => 'Open the chest again to start the challenge.'
    ]);
}

$uid = (int)$u['id'];
$elapsed = time() - $a['t'];
$limit = TIMES[$c['d']];

// Record each challenge attempt.
$log = fn($correct) => db()->prepare(
    'INSERT INTO attempts(user_id, challenge_id, correct) VALUES(?, ?, ?)'
)->execute([$uid, $id, $correct]);

// Handle expired challenges.
if (!empty($_POST['timeout']) || $elapsed > $limit + 2) {
    if ($elapsed < $limit - 2) {
        out(['ok' => false, 'error' => 'Timer is not finished.']);
    }

    unset($_SESSION['active']);

    $log(0);
    change_energy($uid, -10);

    out([
        'ok' => true,
        'result' => 'timeout',
        'over' => true,
        'state' => state()
    ]);
}

// Check whether the submitted answer is correct.
$answer = norm((string)($_POST['answer'] ?? ''));

if (in_array($answer, $c['a'], true)) {
    $log(1);
    unset($_SESSION['active']);

    // Reduce the reward by 25% if a hint was used.
    $pts = $c['p'];
    $hint = has_hint($uid, $id);

    if ($hint) {
        $pts = (int)round($pts * .75);
    }

    // Award extra coins for answering quickly.
    $coins = intdiv($pts, 2) + ($elapsed < $limit / 2 ? 5 : 0);
    $bonus = 0;

    $pdo = db();
    $pdo->beginTransaction();

    // Save the completed challenge and update player rewards.
    $pdo->prepare(
        'INSERT IGNORE INTO solved(user_id, challenge_id, points, coins) VALUES(?, ?, ?, ?)'
    )->execute([$uid, $id, $pts, $coins]);

    $pdo->prepare(
        'UPDATE users SET score = score + ?, coins = coins + ? WHERE id = ?'
    )->execute([$pts, $coins, $uid]);

    // Check whether all Lost Temple challenges are completed.
    $done = solved_ids($uid);

    $all = array_keys(array_filter(
        challenges(),
        fn($challenge) => $challenge['island'] === 'temple'
    ));

    if (
        $c['island'] === 'temple' &&
        !array_diff($all, $done) &&
        !in_array('ultimate', $done, true)
    ) {
        // Award the ultimate treasure bonus.
        $pdo->prepare(
            'INSERT INTO solved(user_id, challenge_id, points, coins) VALUES(?, ?, 100, 200)'
        )->execute([$uid, 'ultimate']);

        $pdo->prepare(
            'UPDATE users SET score = score + 100, coins = coins + 200 WHERE id = ?'
        )->execute([$uid]);

        $bonus = 1;
    }

    $pdo->commit();

    out([
        'ok' => true,
        'result' => 'correct',
        'points' => $pts,
        'coins' => $coins,
        'hint_used' => $hint,
        'ultimate' => $bonus,
        'state' => state()
    ]);
}

// Deduct energy for an incorrect answer.
$log(0);

$energy = change_energy($uid, -10);
$over = $energy <= 0;

if ($over) {
    unset($_SESSION['active']);
}

out([
    'ok' => true,
    'result' => 'wrong',
    'over' => $over,
    'state' => state()
]);
