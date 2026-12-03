
<?php
/**
 * Starts challenges and handles energy recovery.
 */

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/data.php';

$u = api_user();
$action = $_POST['action'] ?? 'start';

// Recover energy for 50 coins.
if ($action === 'recover') {

    if ($u['energy'] >= 100) {
        out(['ok' => false, 'error' => 'Your energy is already full.']);
    }

    if ($u['coins'] < 50) {
        out(['ok' => false, 'error' => 'Not enough coins. You need 50 coins.']);
    }

    db()->prepare(
        'UPDATE users SET coins = coins - 50, energy = 100 WHERE id = ?'
    )->execute([$u['id']]);

    out([
        'ok' => true,
        'message' => 'Energy recovered to 100!',
        'state' => state()
    ]);
}

// Start a challenge.
$id = $_POST['id'] ?? '';
$c = challenges()[$id] ?? null;

if (!$c) {
    out(['ok' => false, 'error' => 'Unknown challenge.']);
}

if ($u['score'] < ISLANDS[$c['island']]['unlock']) {
    out(['ok' => false, 'error' => 'This island is still locked.']);
}

if (in_array($id, solved_ids($u['id']), true)) {
    out(['ok' => false, 'error' => 'You already collected this treasure.']);
}

$lim = TIMES[$c['d']];
$a = $_SESSION['active'] ?? null;

if (!($a && $a['id'] === $id && time() - $a['t'] < $lim)) {

    if ($u['energy'] < 5) {
        out([
            'ok' => false,
            'error' => 'Not enough energy. Recover 100 energy for 50 coins.'
        ]);
    }

    change_energy($u['id'], -5);

    $a = $_SESSION['active'] = [
        'id' => $id,
        't' => time()
    ];
}

out([
    'ok' => true,
    'type' => $c['type'],
    'diff' => $c['d'],
    'pts' => $c['p'],
    'q' => $c['q'],
    'seconds' => $lim - (time() - $a['t']),
    'limit' => $lim,
    'hint' => has_hint($u['id'], $id) ? $c['h'] : null,
    'state' => state()
]);
