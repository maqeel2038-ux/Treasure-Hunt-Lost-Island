
<?php
/**
 * Island gameplay page. Displays treasure chests and challenges.
 */

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/data.php';

$u = require_login();
$isl = $_GET['island'] ?? 'beach';

// Check whether the requested island exists and is unlocked.
if (!isset(ISLANDS[$isl]) || $u['score'] < ISLANDS[$isl]['unlock']) {
    header('Location: /TreasureHunt/game/island.php');
    exit;
}

$ch = array_filter(challenges(), fn($c) => $c['island'] === $isl);
$done = solved_ids($u['id']);

// Background illustrations for each island.
$sc = [
    'beach' => '<defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#2c8fd0"/><stop offset="1" stop-color="#bfe6f2"/></linearGradient></defs>
    <rect width="160" height="90" fill="url(#g)"/>
    <circle cx="130" cy="16" r="9" fill="#f2b632"/>
    <rect y="38" width="160" height="26" fill="#1d7fb8"/>
    <path d="M0 62Q40 50 80 60T160 56V90H0Z" fill="#ead9b0"/>
    <path d="M14 74Q20 52 12 34" stroke="#6b4a22" stroke-width="2.6" fill="none"/>
    <ellipse cx="6" cy="34" rx="11" ry="3.5" fill="#1f5a3a" transform="rotate(-20 6 34)"/>
    <ellipse cx="19" cy="32" rx="11" ry="3.5" fill="#2f7a4a" transform="rotate(20 19 32)"/>
    <path d="M146 76Q142 56 150 40" stroke="#6b4a22" stroke-width="2.6" fill="none"/>
    <ellipse cx="142" cy="40" rx="10" ry="3.5" fill="#2f7a4a" transform="rotate(-20 142 40)"/>
    <ellipse cx="154" cy="38" rx="10" ry="3.5" fill="#1f5a3a" transform="rotate(20 154 38)"/>
    <text x="70" y="14" fill="#fff" opacity=".4" font-size="6">✦</text>',

    'jungle' => '<defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#14482d"/><stop offset="1" stop-color="#07180f"/></linearGradient></defs>
    <rect width="160" height="90" fill="url(#g)"/>
    <g fill="#0d2a1b"><rect x="8" width="8" height="90"/><rect x="60" width="6" height="90"/><rect x="112" width="9" height="90"/></g>
    <g fill="#2f7a4a" opacity=".85"><circle cx="12" cy="14" r="20"/><circle cx="63" cy="8" r="22"/><circle cx="116" cy="12" r="22"/><circle cx="154" cy="20" r="18"/></g>
    <path d="M30 0Q36 30 28 56M90 0Q84 26 94 52M140 0Q134 34 142 60" stroke="#3f9a5a" stroke-width="1.6" fill="none"/>
    <path d="M0 90Q40 70 80 80T160 74V90Z" fill="#1f5a3a"/>
    <text x="78" y="20" fill="#f2b632" opacity=".4" font-size="6">◈</text>
    <text x="104" y="84" fill="#f2b632" opacity=".3" font-size="5">✧</text>',

    'temple' => '<defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0b1d3a"/><stop offset="1" stop-color="#3a3470"/></linearGradient></defs>
    <rect width="160" height="90" fill="url(#g)"/>
    <circle cx="130" cy="14" r="8" fill="#ead9b0"/>
    <path d="M30 80h100l-8-12H38zM42 68h76l-7-12H49zM54 56h52l-6-12H60zM66 44h28l-5-12H71z" fill="#59607a" stroke="#2c3350" stroke-width="1"/>
    <rect x="74" y="20" width="12" height="12" fill="#f2b632" opacity=".85"/>
    <rect y="80" width="160" height="10" fill="#1b2140"/>
    <g fill="#f2b632" opacity=".45" font-size="6"><text x="12" y="20">✦</text><text x="40" y="34">◈</text><text x="110" y="30">✧</text><text x="146" y="50">✦</text></g>'
];

page_head(ISLANDS[$isl]['name'], 'play', $u);
?>

<div class="row">
    <h1>🗺️ <?= e(ISLANDS[$isl]['name']) ?></h1>
    <a class="btn ghost sm" href="/TreasureHunt/game/island.php">Back to map</a>
</div>

<p class="lead">Click a chest to uncover its challenge. Ring colour shows difficulty: green easy, blue medium, red hard.</p>

<div class="scene">
    <svg class="bg" viewBox="0 0 160 90" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
        <?= $sc[$isl] ?>
    </svg>

    <?php foreach ($ch as $id => $c):
        $d = in_array($id, $done, true);
    ?>
        <button
            class="mk <?= e($c['d']) ?> <?= $d ? 'done' : '' ?>"
            data-id="<?= e((string)$id) ?>"
            style="left:<?= (int)$c['x'] ?>%;top:<?= (int)$c['y'] ?>%"
            aria-label="<?= e($c['type'] . ', ' . $c['d'] . ($d ? ', collected' : '')) ?>"
        >
            <svg><use href="#chest"/></svg>
        </button>
    <?php endforeach; ?>
</div>

<!-- Challenge and hint popup -->
<div class="modal" id="modal" role="dialog" aria-modal="true">
    <div class="parch card">
        <div class="row">
            <span class="tag" id="m-type"></span>
            <span class="tag" id="m-diff"></span>
            <span class="tag" id="m-pts"></span>
        </div>

        <div class="timer"><i id="m-bar"></i></div>
        <p class="tm"><span id="m-time"></span>s left</p>
        <p class="q" id="m-q"></p>

        <div class="inline">
            <input id="m-ans" autocomplete="off" placeholder="Your answer">
            <button class="btn" id="bAns">✨ Answer</button>
        </div>

        <p id="m-fb" class="fb"></p>

        <!-- Solve a Banana puzzle to unlock the challenge hint -->
        <div id="hintZone">
            <button class="btn ghost sm" id="bHint">💡 Get hint</button>
            <p class="note">Solve a Banana puzzle to unlock a hint. Using a hint reduces the points for this chest by 25%.</p>
        </div>

        <div id="hintBox" hidden>
            <img id="hImg" alt="Banana puzzle: find the missing number">

            <div class="inline">
                <input id="hAns" inputmode="numeric" placeholder="Missing number">
                <button class="btn sm" id="bHChk">Check</button>
                <button class="btn ghost sm" id="bHNew">New puzzle</button>
            </div>

            <p id="hFb" class="fb"></p>
        </div>

        <p id="hintText" class="hintText" hidden></p>
        <button class="btn ghost sm" id="bClose">Close</button>
    </div>
</div>

<div id="toast" class="toast" role="status"></div>

<?php page_foot('game.js'); ?>
