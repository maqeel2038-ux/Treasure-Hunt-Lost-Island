
<?php
session_start();
require_once "../config/database.php";

// Check login
if (empty($_SESSION["player_id"])) {
    header("Location: ../login.php");
    exit();
}

// Get complete player information
$stmt = $pdo->prepare(
    "SELECT username, coins, score, energy
     FROM players
     WHERE player_id = ?"
);

$stmt->execute([$_SESSION["player_id"]]);
$player = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$player) {
    session_destroy();
    header("Location: ../login.php");
    exit();
}

$score = (int)$player["score"];

// Get selected island
$location = $_GET["location"] ?? $_POST["location"] ?? "";

$challenges = [
    "Beach" => [
        "name" => "The Explorer's Beach",
        "difficulty" => "Beginner"
    ],
    "HiddenJungle" => [
        "name" => "The Hidden Jungle",
        "difficulty" => "Intermediate"
    ],
    "LostTemple" => [
        "name" => "The Lost Temple",
        "difficulty" => "Advanced"
    ]
];

// Validate island
if (!isset($challenges[$location])) {
    header("Location: island.php");
    exit();
}

$challenge = $challenges[$location];

// Check island unlocking requirements
if ($location === "HiddenJungle" && $score < 100) {
    header("Location: island.php");
    exit();
}

if ($location === "LostTemple" && $score < 250) {
    header("Location: island.php");
    exit();
}

// Calculate next island progress
if ($location === "Beach") {
    $nextIslandScore = 100;
} elseif ($location === "HiddenJungle") {
    $nextIslandScore = 250;
} else {
    $nextIslandScore = 0;
}

$progressPercentage = $nextIslandScore > 0
    ? min(100, ($score / $nextIslandScore) * 100)
    : 100;

// Selected difficulty
$selectedDifficulty = $_SESSION["difficulty"] ?? "Easy";

$difficultyTimes = [
    "Easy" => 60,
    "Medium" => 45,
    "Hard" => 30
];

if (!isset($difficultyTimes[$selectedDifficulty])) {
    $selectedDifficulty = "Easy";
}

$gameTime = $difficultyTimes[$selectedDifficulty];

// Game progress
$alreadyCompleted = false;

$currentStreak = (int)($_SESSION["game_streak"] ?? 0);

// Save selected difficulty if submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $difficulty = $_POST["difficulty"] ?? "";

    if (isset($difficultyTimes[$difficulty])) {

        $_SESSION["difficulty"] = $difficulty;

        header(
            "Location: challenge.php?location=" .
            urlencode($location)
        );

        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($challenge["name"]); ?>
        | Treasure Hunt
    </title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap"
      rel="stylesheet">

    
<link rel="stylesheet" href="../assets/css/challenge.css">

</head>

<body>

<div class="challenge-container">

    <div class="game-brand">
        🏝️ TREASURE HUNT: THE LOST ISLAND
    </div>

    <h1><?php echo htmlspecialchars($challenge["name"]); ?></h1>

    <p class="subtitle">
        Welcome back,
        <?php echo htmlspecialchars($player["username"]); ?>!
        Your next adventure awaits.
    </p>

    <div class="stats">

    <div class="stat">
        🪙 Coins
        <strong id="coinsValue"><?php echo (int)$player["coins"]; ?></strong>
    </div>

    <div class="stat">
        ⭐ Score
        <strong id="scoreValue"><?php echo (int)$player["score"]; ?></strong>
    </div>

    <div class="stat">
        ⚡ Energy
        <strong id="energyValue"><?php echo (int)$player["energy"]; ?></strong>
    </div>

</div>

    <div class="progress-section">
    <h3>🏝️ Next Island Progress</h3>

    <p>
        <?php echo htmlspecialchars($player['score']); ?>
        / <?php echo $nextIslandScore; ?> points
    </p>

    <div class="progress-bar">
        <div class="progress-fill"
             style="width: <?php echo $progressPercentage; ?>%;">
        </div>
    </div>

    <?php if ($nextIslandScore > 0 && $progressPercentage >= 100): ?>
        <p>🎉 Next island unlocked!</p>
    <?php elseif ($nextIslandScore > 0): ?>
        <p>Keep solving puzzles to unlock the next island!</p>
    <?php else: ?>
        <p>🏆 You have unlocked all islands!</p>
    <?php endif; ?>
</div>

    <div class="game-info">

        <div class="info-badge">
            Difficulty:
            <strong><?php echo htmlspecialchars($selectedDifficulty); ?></strong>
        </div>

        <div class="info-badge">
            Challenge:
            <strong><?php echo htmlspecialchars($challenge["difficulty"]); ?></strong>
        </div>

        <div class="info-badge">
            Time:
            <strong><?php echo $gameTime; ?> seconds</strong>
        </div>

    </div>


    <!-- GAME NAVIGATION -->
<div class="game-navigation">

    <a href="island.php" class="game-button">
        ← Back to Island
    </a>

    <a href="../dashboard.php" class="game-button">
        🏠 Dashboard
    </a>

    <button
        type="button"
        class="game-button retry-button"
        onclick="if(confirm('Are you sure you want to finish this game and return to the dashboard?')) { window.location.href='../dashboard.php'; }"
    >
        🏁 Finish Game
    </button>

</div>

    <?php if ($alreadyCompleted): ?>

        <div class="message success">
            🏆 You have already completed this challenge!
            No additional rewards are available.
        </div>

        <div class="links">
            <a href="island.php">← Back to Island</a>
            <a href="../dashboard.php">Dashboard</a>
        </div>

    <?php else: ?>

        <div class="game-card">

    <div class="mode-selector">

        <button
            type="button"
            id="bananaModeBtn"
            class="mode-button active"
        >
            🍌 Banana Puzzle
        </button>

        <button
            type="button"
            id="triviaModeBtn"
            class="mode-button"
        >
            🧠 Trivia Challenge
        </button>

    </div>

    <h2 id="gameTitle">🧩 Solve the Banana Puzzle</h2>

            <p id="gameDescription">
    Look carefully at the picture and enter the correct answer.
</p>

            <!-- Streak system -->
            <div class="streak-panel">

                <div>
                    🔥 Winning Streak
                    <strong id="streakCount">
                        <?php echo $currentStreak; ?>
                    </strong>
                </div>

                <div>
                    🎁 Streak Bonus
                    <strong id="streakBonus">
                        <?php echo min($currentStreak * 5, 25); ?> coins
                    </strong>
                </div>

            </div>

            <div class="timer-heading">
                <span>TIME REMAINING</span>
                <span id="timerStatus">Ready</span>
            </div>

            <div id="timer">
                <?php echo $gameTime; ?>s
            </div>

            <div class="timer-track">
                <div class="timer-progress" id="timerProgress"></div>
            </div>

            <div class="question" id="question">
                <p class="loading-text">
                    Loading your Banana puzzle...
                </p>
            </div>

            <!-- Hint system -->
            <div class="hint-section">

                <button
                    type="button"
                    id="hintBtn"
                    class="game-button hint-button"
                    disabled
                >
                    💡 Get a Hint
                </button>

                <p id="hintMessage"></p>

            </div>

            <form id="challengeForm">

                <input
                    type="text"
                    id="answer"
                    class="answer-input"
                    placeholder="Enter your answer..."
                    autocomplete="off"
                    required
                    disabled
                >

                <button
                    type="submit"
                    id="submitBtn"
                    class="game-button"
                    disabled
                >
                    Submit Answer →
                </button>

            </form>

            <button
    type="button"
    id="retryBtn"
    class="game-button retry-button"
    style="display:none;"
>
    🔄 Try Another Puzzle
</button>

<button
    type="button"
    id="recoverEnergyBtn"
    class="game-button"
    style="display:none; margin-top:12px;"
>
    ⚡ Recover Energy (30 Coins)
</button>

            <div id="message" class="message"></div>

            <p class="game-instructions">
                💡 Tip: Check the picture carefully before submitting.
                Your time starts when the puzzle image has loaded.
            </p>

        </div>


<div class="dictionary-panel">

    <h3>📖 Treasure Dictionary</h3>

    <p style="color:#91a4bd; text-align:center; font-size:13px;">
        Discover the meaning of unfamiliar words during your adventure.
    </p>

    <input
        type="text"
        id="dictionaryWord"
        class="dictionary-input"
        placeholder="Enter a word (e.g. treasure)"
        maxlength="50"
    >

    <button
        type="button"
        id="dictionarySearchBtn"
        class="game-button"
        style="width:100%;"
    >
        🔍 Search Meaning
    </button>

    <div id="dictionaryResult" class="dictionary-result"></div>

</div>


        <div class="links" id="links" style="display:none;">
            <a href="island.php">← Back to Island</a>
            <a href="../dashboard.php">Dashboard</a>
        </div>

    <?php endif; ?>

</div>

<?php if (!$alreadyCompleted): ?>

<script>
window.gameConfig = {
    locationName: <?php echo json_encode($location); ?>,
    difficulty: <?php echo json_encode($selectedDifficulty); ?>,
    gameTime: <?php echo (int)$gameTime; ?>
};
</script>
<script src="../assets/js/challenge.js" defer></script>

<?php endif; ?>

</body>
</html>
