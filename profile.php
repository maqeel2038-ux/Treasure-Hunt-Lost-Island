
<?php
/**
 * Player profile and account statistics.
 */

require 'includes/bootstrap.php';
require 'includes/layout.php';
require 'includes/data.php';

$u = require_login();
$st = state();

// Get player activity statistics.
$q = fn($sql) => (function () use ($sql, $u) {
    $s = db()->prepare($sql);
    $s->execute([$u['id']]);
    return (int)$s->fetchColumn();
})();

$solved = $q('SELECT COUNT(*) FROM solved WHERE challenge_id <> "ultimate" AND user_id = ?');
$tot = $q('SELECT COUNT(*) FROM attempts WHERE user_id = ?');
$ok = $q('SELECT COUNT(*) FROM attempts WHERE correct = 1 AND user_id = ?');
$hints = $q('SELECT COUNT(*) FROM hints WHERE user_id = ?');

page_head('Profile', '', $u);
?>

<section class="profile-head parch">
    <div class="avatar">🧭</div>

    <div>
        <h1><?= e($u['username']) ?></h1>
        <p>✉️ <?= e($u['email']) ?></p>
        <small>🗓️ Explorer since <?= e(substr($u['created_at'], 0, 10)) ?></small>
    </div>
</section>

<section class="stats">
    <div class="parch">
        <b>⭐ <?= $st['score'] ?></b>
        Points
    </div>

    <div class="parch">
        <b>🪙 <?= $st['coins'] ?></b>
        Coins
    </div>

    <div class="parch">
        <b>🏆 #<?= $st['rank'] ?></b>
        Rank
    </div>

    <div class="parch">
        <b>🧰 <?= $solved ?>/<?= count(challenges()) ?></b>
        Treasures
    </div>

    <div class="parch">
        <b>🎯 <?= $tot ? round($ok / $tot * 100) : 0 ?>%</b>
        Accuracy
    </div>

    <div class="parch">
        <b>💡 <?= $hints ?></b>
        Hints earned
    </div>
</section>

<?php page_foot(); ?>
