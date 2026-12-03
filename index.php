
<?php
/**
 * Public landing page introducing the Treasure Hunt game.
 */

require 'includes/bootstrap.php';
require 'includes/layout.php';

if (me()) {
    header('Location: dashboard.php');
    exit;
}

page_head('Welcome', 'landing');
?>

<section class="hero">
    <p class="eyebrow">✦ YOUR ADVENTURE BEGINS HERE ✦</p>

    <h1>The map is torn.<br>Three islands hold the pieces.</h1>

    <p>
        Dig up chests on Explorer's Beach, push through the Hidden Jungle
        and open the Lost Temple. Solve riddles, number puzzles and logic
        traps. Every correct answer earns points and coins.
    </p>

    <p>
        <a class="btn" href="register.php">🧭 Start your expedition</a>
        <a class="btn ghost" href="login.php">🔑 I have an account</a>
    </p>

    <p class="hero-note">
        🗝️ Solve clues · 💰 Collect rewards · 🏆 Become a legend
    </p>
</section>

<section class="three">
    <div class="parch">
        <h3>🏝️ Explorer's Beach</h3>
        <p>Easy riddles and hidden clues. Open from the start.</p>
    </div>

    <div class="parch">
        <h3>🌿 Hidden Jungle</h3>
        <p>Harder logic. Unlocks at 100 points.</p>
    </div>

    <div class="parch">
        <h3>🏛️ Lost Temple</h3>
        <p>The ultimate treasure. Unlocks at 250 points.</p>
    </div>
</section>

<?php page_foot(); ?>
