<?php
/**
 * Island Exploration Map*/

// 1. Load required files
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/layout.php';
require __DIR__ . '/../includes/data.php';

// 2. Check logged-in player
$u = require_login();

// 3. Get player information
$st = state();
$done = solved_ids($u['id']);
$all = challenges();

// 4. Find the next island to unlock
$next = null;

foreach (ISLANDS as $island) {
    if ($island['unlock'] > $u['score']) {
        $next = $island;
        break;
    }
}

// 5. Set island positions on the map
$pos = [
    'beach'  => [16, 60],
    'jungle' => [50, 35],
    'temple' => [84, 60]
];

// 6. Display page header
page_head('Island exploration', 'dash', $u);
?>

<!-- Welcome Section -->
<h1>🧭 Welcome, <?= e($u['username']) ?></h1>

<p class="lead">
    <?php if ($next): ?>
        Earn <?= max(0, $next['unlock'] - $u['score']) ?>
        more points to reach <?= e($next['name']) ?>.
    <?php else: ?>
        Every island is open. The ultimate treasure awaits
        in the Lost Temple.
    <?php endif; ?>
</p>

<!-- Adventure Map -->
<section class="map parch" id="adventureMap">

    <!-- Connecting Path Between Islands -->
    <svg class="path" viewBox="0 0 100 100"
         preserveAspectRatio="none">

        <path
            d="M16 60 C27 88 38 88 50 35 C62 5 73 35 84 60"
            fill="none"
            stroke="#7a5a2a"
            stroke-width="2.5"
            stroke-dasharray="4 5"
            vector-effect="non-scaling-stroke"
        />
    </svg>

    <!-- Compass -->
    <svg class="compass" viewBox="0 0 60 60">
        <circle cx="30" cy="30" r="26"
                fill="none" stroke="#7a5a2a" stroke-width="2"/>

        <path d="M30 6l6 24-6 24-6-24z" fill="#1d7fb8"/>
        <path d="M6 30l24-6 24 6-24 6z"
              fill="#7a5a2a" opacity=".5"/>

        <text x="26" y="5" font-size="9" fill="#2b1e0e">N</text>
    </svg>

    <!-- Display All Three Islands -->
    <?php foreach (ISLANDS as $k => $island): ?>

        <?php
        // Get challenges belonging to this island
        $ids = array_keys(array_filter(
            $all,
            fn($challenge) => $challenge['island'] === $k
        ));

        // Calculate completed challenges
        $completed = count(array_intersect($ids, $done));

        // Check whether the island is locked
        $locked = $u['score'] < $island['unlock'];

        // Get island position
        [$x, $y] = $pos[$k];
        ?>

        <!-- Island Card -->
        <a
            class="isle <?= e($k) ?> <?= $locked ? 'locked' : '' ?>"
            style="left:<?= $x ?>%; top:<?= $y ?>%;"

            <?php if ($locked): ?>
                aria-disabled="true"
                tabindex="-1"
            <?php else: ?>
href="/TreasureHunt/game/challenge.php?island=<?= e($k) ?>"            <?php endif; ?>
        >

            <!-- Island Illustration -->
            <svg viewBox="0 0 120 80">

                <ellipse cx="60" cy="62" rx="56" ry="14"
                         fill="#1d7fb8" opacity=".45"/>

                <?php if ($k === 'beach'): ?>

                    <!-- Explorer's Beach -->
                    <ellipse cx="60" cy="52" rx="46" ry="14"
                             fill="#ead9b0"
                             stroke="#b8975a" stroke-width="2"/>

                    <path d="M60 52q-2-18 4-30"
                          stroke="#6b4a22" stroke-width="3" fill="none"/>

                    <ellipse cx="52" cy="22" rx="12" ry="4"
                             fill="#1f5a3a"/>

                    <ellipse cx="68" cy="22" rx="12" ry="4"
                             fill="#2f7a4a"/>

                <?php elseif ($k === 'jungle'): ?>

                    <!-- Hidden Jungle -->
                    <ellipse cx="60" cy="50" rx="46" ry="16"
                             fill="#1f5a3a"
                             stroke="#123a24" stroke-width="2"/>

                    <circle cx="42" cy="34" r="14" fill="#2f7a4a"/>

                    <circle cx="64" cy="28" r="16"
                            fill="#1f5a3a" stroke="#123a24"/>

                    <circle cx="82" cy="38" r="11" fill="#2f7a4a"/>

                <?php else: ?>

                    <!-- Lost Temple -->
                    <ellipse cx="60" cy="52" rx="44" ry="13"
                             fill="#6d7686"
                             stroke="#3b4252" stroke-width="2"/>

                    <path d="M34 50h52l-6-10H40z
                             M42 40h36l-5-10H47z
                             M50 30h20l-4-12H54z"
                          fill="#9aa3b3" stroke="#3b4252"
                          stroke-width="2"/>

                    <circle cx="60" cy="14" r="4" fill="#f2b632"/>

                <?php endif; ?>

            </svg>

            <!-- Island Name -->
            <b><?= e($island['name']) ?></b>

            <!-- Island Progress -->
            <small>
                <?php if ($locked): ?>
                    🔒 Locked: needs <?= $island['unlock'] ?> points
                <?php else: ?>
                    <?= $completed ?>/<?= count($ids) ?> treasures
                <?php endif; ?>
            </small>

        </a>

    <?php endforeach; ?>

    <!-- Explorer Character Controlled by Mouse -->
    <span class="map-player" id="mapPlayer" aria-hidden="true">
        🧭
    </span>

</section>

<!-- Map Mouse Interaction -->
<script>
const map = document.getElementById("adventureMap");
const player = document.getElementById("mapPlayer");

// Show explorer when mouse enters map
map.addEventListener("pointerenter", () => {
    player.classList.add("show");
});

// Make explorer follow mouse movement
map.addEventListener("pointermove", event => {
    const rect = map.getBoundingClientRect();

    player.style.left = (event.clientX - rect.left) + "px";
    player.style.top = (event.clientY - rect.top) + "px";
});

// Hide explorer when mouse leaves map
map.addEventListener("pointerleave", () => {
    player.classList.remove("show");
});
</script>

<!-- Player Statistics -->
<section class="stats">

    <div class="parch">
        <b>⭐ <?= $st['score'] ?></b>
        points
    </div>

    <div class="parch">
        <b>🪙 <?= $st['coins'] ?></b>
        coins
    </div>

    <div class="parch">
        <b>⚡ <?= $st['energy'] ?>/100</b>
        energy
    </div>

    <div class="parch">
        <b>🏆 #<?= $st['rank'] ?></b>
        leaderboard rank
    </div>

</section>

<!-- Ultimate Treasure Completion Message -->
<?php if (in_array('ultimate', $done, true)): ?>

    <p class="ok">
        🎉 You found the ultimate treasure of the Lost Temple!
    </p>

<?php endif; ?>

<?php
// 7. Display page footer
page_foot();
?>
