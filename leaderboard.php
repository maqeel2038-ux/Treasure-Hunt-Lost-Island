
<?php
/**
 * Displays the top 20 players ranked by score and coins.
 */

require 'includes/bootstrap.php';
require 'includes/layout.php';

$u = require_login();

// Get the highest-ranking players and their completed treasures.
$rows = db()->query('
    SELECT u.username, u.score, u.coins,
    (SELECT COUNT(*) FROM solved s
     WHERE s.user_id = u.id AND s.challenge_id <> "ultimate") AS n
    FROM users u
    ORDER BY u.score DESC, u.coins DESC, u.id
    LIMIT 20
')->fetchAll();

page_head('Leaderboard', '', $u);
?>

<h1>🏆 Top treasure hunters</h1>

<div class="parch">
    <table>
        <tr>
            <th>Rank</th>
            <th>Hunter</th>
            <th>Score</th>
            <th>Coins</th>
            <th>Treasures</th>
        </tr>

        <?php foreach ($rows as $i => $r): ?>
            <tr <?= $r['username'] === $u['username'] ? 'class="me"' : '' ?>>
                <td><?= $i + 1 ?></td>
                <td><?= e($r['username']) ?></td>
                <td><?= (int)$r['score'] ?></td>
                <td><?= (int)$r['coins'] ?></td>
                <td><?= (int)$r['n'] ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php page_foot(); ?>
