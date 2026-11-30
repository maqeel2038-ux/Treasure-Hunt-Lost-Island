
<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["player_id"])) {
    header("Location: login.php");
    exit;
}

$playerId = (int)$_SESSION["player_id"];

// Daily reward information
$stmt = $pdo->prepare("
    SELECT last_claim_date, login_streak
    FROM daily_rewards
    WHERE player_id = ?
");
$stmt->execute([$playerId]);
$dailyReward = $stmt->fetch(PDO::FETCH_ASSOC);

$today = date("Y-m-d");

$claimedToday = (
    $dailyReward &&
    $dailyReward["last_claim_date"] === $today
);

$currentStreak = $dailyReward
    ? (int)$dailyReward["login_streak"]
    : 0;

// Player information
$stmt = $pdo->prepare("
    SELECT username, coins, score, energy, current_location
    FROM players
    WHERE player_id = ?
");
$stmt->execute([$playerId]);
$player = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$player) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Achievements
$stmt = $pdo->prepare("
    SELECT
        a.achievement_id,
        a.achievement_name,
        a.description,
        a.badge_icon,
        a.requirement_type,
        a.requirement_value,
        pa.earned_at
    FROM achievements a
    LEFT JOIN player_achievements pa
        ON a.achievement_id = pa.achievement_id
        AND pa.player_id = ?
    ORDER BY a.achievement_id ASC
");
$stmt->execute([$playerId]);
$achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$earnedAchievements = 0;

foreach ($achievements as $achievement) {
    if ($achievement["earned_at"] !== null) {
        $earnedAchievements++;
    }
}

$totalAchievements = count($achievements);

$achievementPercentage = $totalAchievements > 0
    ? round(($earnedAchievements / $totalAchievements) * 100)
    : 0;

$energy = max(0, min(100, (int)$player["energy"]));
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Explorer Dashboard | Treasure Hunt</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

   <link rel="stylesheet" href="assets/css/dashboard.css">       

</head>

<body class="dashboard-page" style="--energy: <?php echo $energy; ?>%; --achievement-progress: <?php echo $achievementPercentage; ?>%;">

<div class="dashboard-container">

    <!-- Navigation -->
    <header class="dashboard-header">

        <div class="brand">
            <h2>🏝️ TREASURE HUNT</h2>
            <p>THE LOST ISLAND</p>
        </div>

        <nav class="dashboard-nav">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="game/island.php">Islands</a>
            <a href="leaderboard.php">Leaderboard</a>
            <a href="profile.php">My Profile</a>
            <a href="logout.php" class="logout-button">Logout</a>
        </nav>

    </header>

    <!-- Welcome -->
    <section class="welcome-banner">

        <div class="welcome-content">

            <span class="welcome-label">
                YOUR ADVENTURE CONTINUES
            </span>

            <h1>
                Welcome back,<br>
                <span><?php echo htmlspecialchars($player["username"]); ?>!</span>
            </h1>

            <p>
                Explore mysterious islands, solve challenging puzzles
                and discover hidden treasures.
                Your next adventure awaits!
            </p>

            <a href="game/island.php" class="explore-button">
    🗺️ START EXPLORING
</a>

        </div>

        <div class="welcome-icon">🗺️</div>

    </section>

    <!-- Stats -->
    <section class="dashboard-section">

        <div class="section-heading">
            <h2>📊 Your Adventure Statistics</h2>
            <p>Track your progress as an explorer.</p>
        </div>

        <div class="dashboard-stats">

            <div class="dashboard-stat">
                <span class="stat-icon">🪙</span>
                <p>GOLD COINS</p>
                <h2><?php echo number_format((int)$player["coins"]); ?></h2>
                <span>Treasure collected</span>
            </div>

            <div class="dashboard-stat">
                <span class="stat-icon">🏆</span>
                <p>TOTAL SCORE</p>
                <h2><?php echo number_format((int)$player["score"]); ?></h2>
                <span>Your achievements</span>
            </div>

            <div class="dashboard-stat">
                <span class="stat-icon">⚡</span>
                <p>ENERGY</p>
                <h2><?php echo $energy; ?>%</h2>

                <div class="energy-track">
                    <div class="energy-fill"></div>
                </div>

                <span>Available energy</span>
            </div>

            <div class="dashboard-stat">
                <span class="stat-icon">📍</span>
                <p>CURRENT LOCATION</p>
                <h2 class="location-value">
                    <?php echo htmlspecialchars($player["current_location"]); ?>
                </h2>
                <span>Your current island</span>
            </div>

        </div>

    </section>

    <!-- Achievements -->
    <section class="dashboard-section">

        <div class="section-heading">
            <h2>🏅 Explorer Achievements</h2>
            <p>Collect badges by completing challenges and exploring the islands.</p>
        </div>

        <div class="achievement-progress">

            <div class="achievement-progress-top">
                <span>Achievement Progress</span>
                <strong>
                    <?php echo $earnedAchievements; ?>/<?php echo $totalAchievements; ?>
                    (<?php echo $achievementPercentage; ?>%)
                </strong>
            </div>

            <div class="achievement-track">
                <div class="achievement-fill"></div>
            </div>

        </div>

        <div class="achievement-grid">

            <?php foreach ($achievements as $achievement): ?>

                <?php $isEarned = $achievement["earned_at"] !== null; ?>

                <div class="dashboard-stat achievement-card
                    <?php echo $isEarned ? 'unlocked' : 'locked'; ?>">

                    <span class="stat-icon">
                        <?php echo htmlspecialchars($achievement["badge_icon"]); ?>
                    </span>

                    <h3>
                        <?php echo htmlspecialchars($achievement["achievement_name"]); ?>
                    </h3>

                    <span class="achievement-description">
                        <?php echo htmlspecialchars($achievement["description"]); ?>
                    </span>

                    <div class="achievement-status">
                        <?php echo $isEarned
                            ? '✓ ACHIEVEMENT UNLOCKED'
                            : '🔒 LOCKED'; ?>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </section>

    <!-- Daily Rewards -->
    <section class="dashboard-section">

        <div class="section-heading">
            <h2>🎁 Daily Explorer Rewards</h2>
            <p>Return every day to collect coins and build your login streak!</p>
        </div>

        <div class="daily-reward-card">

            <div class="daily-reward-icon">🎁</div>

            <div class="daily-reward-content">

                <h2>Claim Your Daily Reward</h2>

                <p>
                    Collect 50 free coins every day.
                    Keep your streak going to unlock extra rewards!
                </p>

                <div class="reward-details">

                    <div class="reward-amount">
                        🪙 DAILY REWARD
                        <strong>+50</strong>
                        coins
                    </div>

                    <div class="reward-bonus">
                        🔥 7-DAY BONUS
                        <strong>+50</strong>
                        extra coins
                    </div>

                </div>

                <p class="reward-streak" id="streakDisplay">
                    🔥 Login streak:
                    <strong><?php echo $currentStreak; ?> days</strong>
                </p>

            </div>

            <div class="reward-action">

                <button
                    type="button"
                    id="claimRewardBtn"
                    class="explore-button"
                    <?php echo $claimedToday ? 'disabled' : ''; ?>
                >
                    <?php echo $claimedToday
                        ? '✓ REWARD CLAIMED TODAY'
                        : '🎁 CLAIM DAILY REWARD'; ?>
                </button>

                <p id="rewardMessage">
                    <?php echo $claimedToday
                        ? 'Come back tomorrow for another reward!'
                        : 'Your daily treasure is waiting!'; ?>
                </p>

            </div>

        </div>

    </section>

    <!-- Quick links -->
    <section class="dashboard-bottom">

        <div class="dashboard-feature">
            <span class="feature-icon">🌴</span>
            <h2>Explore the Islands</h2>
            <p>
                Discover new locations, face challenges
                and unlock mysterious destinations.
            </p>
            <a href="game/island.php">Explore Islands →</a>
        </div>

        <div class="dashboard-feature">
            <span class="feature-icon">🏅</span>
            <h2>Global Leaderboard</h2>
            <p>
                Compare your score with other players
                and become the top explorer.
            </p>
            <a href="leaderboard.php">View Rankings →</a>
        </div>

    </section>

    <footer class="dashboard-footer">
        TREASURE HUNT: THE LOST ISLAND
        <p>Every explorer has a story. Make yours legendary.</p>
    </footer>

</div>

<script src="assets/js/dashboard.js" defer></script>

</body>
</html>
