
<?php
/**
 * Shared layout for the page header, navigation and footer.
 */

function page_head(string $title, string $cls = '', ?array $u = null): void {
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | Treasure Hunt: The Lost Island</title>
    <meta name="csrf" content="<?= e(csrf()) ?>">

    <link href="https://fonts.googleapis.com/css2?family=Alegreya+Sans:wght@400;700&family=Cinzel:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/TreasureHunt/assets/css/style.css">
</head>
<body class="<?= e($cls) ?>">

<svg width="0" height="0" style="position:absolute">
    <symbol id="chest" viewBox="0 0 64 64">
        <path d="M8 28a24 20 0 0 1 48 0z" fill="#8a5a24" stroke="#3b2410" stroke-width="3"/>
        <rect x="8" y="28" width="48" height="26" rx="3" fill="#6f4519" stroke="#3b2410" stroke-width="3"/>
        <rect x="8" y="28" width="48" height="6" fill="#f2b632"/>
        <rect x="27" y="26" width="10" height="14" rx="2" fill="#f2b632" stroke="#3b2410" stroke-width="2"/>
    </symbol>
</svg>

<nav class="top">
    <a class="brand" href="/TreasureHunt/dashboard.php">🧭 Treasure Hunt</a>

    <?php if ($u): ?>
        <a href="/TreasureHunt/dashboard.php">🏠 Dashboard</a>
        <a href="/TreasureHunt/game/island.php">🗺️ Island map</a>
        <a href="/TreasureHunt/leaderboard.php">🏆 Leaderboard</a>
        <a href="/TreasureHunt/profile.php">👤 <?= e($u['username']) ?></a>

        <div class="hud">
            <span title="Score">⭐ <b id="h-score"><?= $u['score'] ?></b></span>
            <span title="Coins">🪙 <b id="h-coins"><?= $u['coins'] ?></b></span>
            <span title="Energy refills 1 per minute">
                ⚡ <i class="bar"><i id="h-en" style="width:<?= $u['energy'] ?>%"></i></i>
                <b id="h-ent"><?= $u['energy'] ?></b>
            </span>
        </div>

        <form method="post" action="/TreasureHunt/logout.php">
            <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
            <button class="btn ghost sm" type="submit">↪ Log out</button>
        </form>
    <?php else: ?>
        <a href="/TreasureHunt/login.php">Login</a>
        <a href="/TreasureHunt/register.php">Register</a>
    <?php endif; ?>
</nav>

<main class="wrap">
<?php
}

function page_foot(string $js = ''): void {
    echo '</main>';

    if ($js !== '') {
        echo '<script src="/TreasureHunt/assets/js/' . e($js) . '"></script>';
    }

    echo '</body></html>';
}
