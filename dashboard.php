
<?php
/**
 * Player dashboard showing progress and island access.
 */

require 'includes/bootstrap.php';
require 'includes/layout.php';
require 'includes/data.php';

$u = require_login();
$st = state();
$done = solved_ids($u['id']);

// Find the next island the player needs to unlock.
$next = null;

foreach (ISLANDS as $island) {
    if ($u['score'] < $island['unlock']) {
        $next = $island;
        break;
    }
}

page_head('Dashboard', 'dash', $u);
?>

<section class="hero dashboard-hero">
    <p class="eyebrow">✦ YOUR ADVENTURE CONTINUES ✦</p>

    <h1>Welcome back, <?= e($u['username']) ?>!</h1>

    <p>Every treasure brings you closer to the Lost Temple. Ready for your next challenge?</p>

<a href="/TreasureHunt/game/island.php">Explore Map</a></section>

<!-- Player progress statistics -->
<section class="stats">
    <div class="parch"><b>⭐ <?= $st['score'] ?></b>Points earned</div>
    <div class="parch"><b>🪙 <?= $st['coins'] ?></b>Coins collected</div>
    <div class="parch"><b>⚡ <?= $st['energy'] ?>/100</b>Energy</div>
    <div class="parch"><b>🏆 #<?= $st['rank'] ?></b>Leaderboard rank</div>
    <div class="parch"><b>🧰 <?= count($done) ?></b>Treasures found</div>
</section>

<!-- Overview of the three islands -->
<section class="three">
    <div class="parch">
        <h3>🏝️ Explorer's Beach</h3>
        <p>Your journey begins on the shore.</p>
    </div>

    <div class="parch">
        <h3>🌿 Hidden Jungle</h3>
        <p>Unlock at 100 points.</p>
    </div>

    <div class="parch">
        <h3>🏛️ Lost Temple</h3>
        <p>Unlock at 250 points.</p>
    </div>
</section>

<?php if ($next): ?>
    <p class="lead">
        🎯 Earn <?= max(0, $next['unlock'] - $u['score']) ?>
        more points to unlock <?= e($next['name']) ?>.
    </p>
<?php else: ?>
    <p class="ok">🌟 All islands unlocked. Find the ultimate treasure!</p>
<?php endif; ?>

<?php page_foot(); ?>
