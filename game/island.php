
<?php
session_start();
require_once "../config/database.php";

// Check player login
if (!isset($_SESSION["player_id"])) {
    header("Location: ../login.php");
    exit();
}

// Get player information
$stmt = $pdo->prepare(
    "SELECT username, coins, score, energy, current_location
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
$difficulty = $_SESSION["difficulty"] ?? "Easy";

$jungleUnlocked = $score >= 100;
$templeUnlocked = $score >= 250;

$jungleProgress = min(100, ($score / 100) * 100);
$templeProgress = min(100, ($score / 250) * 100);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose Your Island | Treasure Hunt</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --panel: rgba(15, 39, 57, 0.90);
            --card: rgba(20, 48, 66, 0.94);
            --text: #f3f7f5;
            --muted: #a8bdc5;
            --line: rgba(219, 239, 232, 0.13);
            --gold: #ffc629;
            --gold-dark: #e6a900;
            --button-text: #142b37;
            --shadow: 0 15px 40px rgba(0, 0, 0, 0.28);
        }

        body.light-mode {
            --panel: rgba(247, 250, 245, 0.94);
            --card: rgba(255, 255, 255, 0.96);
            --text: #173444;
            --muted: #637b83;
            --line: rgba(23, 52, 68, 0.14);
            --gold: #e3a900;
            --gold-dark: #c28b00;
            --button-text: #ffffff;
            --shadow: 0 15px 40px rgba(24, 48, 45, 0.16);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
            color: var(--text);
            background:
                linear-gradient(rgba(4, 17, 29, 0.78), rgba(4, 17, 29, 0.82)),
                url("../assets/images/login-background.png") center center / cover no-repeat fixed;
            transition: background 0.3s, color 0.3s;
        }

        body.light-mode {
            background:
                linear-gradient(rgba(235, 246, 239, 0.72), rgba(225, 239, 231, 0.78)),
                url("../assets/images/login-background.png") center center / cover no-repeat fixed;
        }

        .island-container {
            width: min(1200px, 92%);
            margin: auto;
            padding: 25px 0 45px;
        }

        .island-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 15px 22px;
            margin-bottom: 35px;
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(15px);
        }

        .brand {
            font-size: 21px;
            font-weight: 800;
            color: var(--gold);
            white-space: nowrap;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-btn,
        .theme-toggle {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            min-height: 42px;
            padding: 10px 16px;
            border: 1px solid var(--line);
            border-radius: 10px;
            color: var(--text);
            background: rgba(255, 255, 255, 0.06);
            text-decoration: none;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .nav-btn:hover,
        .theme-toggle:hover {
            border-color: var(--gold);
            color: var(--gold);
            transform: translateY(-2px);
        }

        .hero {
            text-align: center;
            margin-bottom: 28px;
        }

        .hero-tag {
            display: inline-block;
            padding: 7px 15px;
            margin-bottom: 13px;
            border: 1px solid rgba(255, 198, 41, 0.35);
            border-radius: 30px;
            color: var(--gold);
            background: rgba(255, 198, 41, 0.10);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .hero h1 {
            font-size: clamp(30px, 5vw, 45px);
            font-weight: 800;
            margin-bottom: 9px;
        }

        .hero p {
            color: var(--muted);
            font-size: 14px;
        }

        .player-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 35px;
        }

        .stat-card {
            padding: 19px;
            text-align: center;
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 16px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(12px);
        }

        .stat-icon {
            font-size: 25px;
            margin-bottom: 5px;
        }

        .stat-value {
            color: var(--gold);
            font-size: 25px;
            font-weight: 800;
        }

        .stat-label {
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 18px;
        }

        .section-heading h2 {
            font-size: 21px;
            font-weight: 700;
        }

        .difficulty-badge {
            padding: 7px 13px;
            border-radius: 20px;
            color: var(--gold);
            background: rgba(255, 198, 41, 0.12);
            border: 1px solid rgba(255, 198, 41, 0.25);
            font-size: 12px;
            font-weight: 700;
        }

        .island-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .island-card {
            display: flex;
            flex-direction: column;
            min-width: 0;
            padding: 22px;
            overflow: hidden;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 20px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(12px);
            transition: transform 0.25s ease, border-color 0.25s ease;
        }

        .island-card:hover {
            transform: translateY(-6px);
            border-color: rgba(255, 198, 41, 0.55);
        }

        .island-art {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 145px;
            margin-bottom: 18px;
            border-radius: 15px;
            font-size: 75px;
        }

        .beach-art {
            background: linear-gradient(135deg, #1c8791, #e6b85a);
        }

        .jungle-art {
            background: linear-gradient(135deg, #145c46, #82a94e);
        }

        .temple-art {
            background: linear-gradient(135deg, #493d70, #b27a42);
        }

        .island-card h3 {
            margin-bottom: 8px;
            font-size: 20px;
            font-weight: 700;
        }

        .island-description {
            min-height: 66px;
            margin-bottom: 18px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
        }

        .progress-section {
            margin-bottom: 18px;
        }

        .progress-info {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 8px;
            color: var(--muted);
            font-size: 11px;
        }

        .progress-track {
            height: 8px;
            overflow: hidden;
            border-radius: 20px;
            background: rgba(130, 150, 155, 0.22);
        }

        .progress-fill {
            height: 100%;
            border-radius: 20px;
            background: linear-gradient(90deg, #e9a900, #ffda58);
            transition: width 0.3s ease;
        }

        .island-button {
            display: block;
            width: 100%;
            margin-top: auto;
            padding: 13px 15px;
            border: none;
            border-radius: 11px;
            background: linear-gradient(135deg, var(--gold), #ffe07a);
            color: #142b37;
            text-align: center;
            text-decoration: none;
            font-family: inherit;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
            transition: 0.2s ease;
        }

        .island-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 18px rgba(255, 198, 41, 0.22);
        }

        .island-button.locked {
            color: var(--muted);
            background: rgba(130, 150, 155, 0.18);
            border: 1px solid var(--line);
            cursor: not-allowed;
            box-shadow: none;
            transform: none;
        }

        .lock-label {
            margin-top: 10px;
            color: var(--muted);
            text-align: center;
            font-size: 11px;
        }

        .footer {
            margin-top: 35px;
            color: var(--muted);
            text-align: center;
            font-size: 11px;
        }

        @media (max-width: 850px) {
            .island-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .island-card:last-child {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 600px) {
            .island-container {
                width: 92%;
                padding-top: 15px;
            }

            .island-nav {
                flex-direction: column;
                align-items: stretch;
                padding: 16px;
                gap: 14px;
            }

            .brand {
                text-align: center;
            }

            .nav-actions {
                display: flex;
                flex-direction: column;
                align-items: stretch;
                width: 100%;
                gap: 9px;
            }

            .nav-btn,
            .theme-toggle {
                width: 100%;
                min-height: 42px;
            }

            .player-stats {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .stat-card {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 12px;
                padding: 13px;
            }

            .stat-icon {
                margin: 0;
            }

            .island-grid {
                grid-template-columns: 1fr;
            }

            .island-card:last-child {
                grid-column: auto;
            }

            .island-card {
                padding: 18px;
            }

            .island-art {
                height: 125px;
                font-size: 65px;
            }

            .section-heading {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
<div class="island-container">

    <nav class="island-nav">
        <div class="brand">🏝️ TREASURE HUNT</div>

        <div class="nav-actions">
            <a href="../leaderboard.php" class="nav-btn">🏆 Leaderboard</a>
            <a href="../dashboard.php" class="nav-btn">⌂ Dashboard</a>
            <button type="button" class="theme-toggle" id="themeToggle">☀️ Light Mode</button>
        </div>
    </nav>

    <header class="hero">
        <span class="hero-tag">Your adventure continues</span>
        <h1>Choose Your Island</h1>
        <p>Explore mysterious locations, complete challenges and collect treasures.</p>
    </header>

    <section class="player-stats">
        <div class="stat-card">
            <div class="stat-icon">🪙</div>
            <div>
                <div class="stat-value"><?= (int)$player["coins"] ?></div>
                <div class="stat-label">Your Coins</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">⚡</div>
            <div>
                <div class="stat-value"><?= (int)$player["energy"] ?></div>
                <div class="stat-label">Energy</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon">⭐</div>
            <div>
                <div class="stat-value"><?= $score ?></div>
                <div class="stat-label">Total Score</div>
            </div>
        </div>
    </section>

    <div class="section-heading">
        <h2>🌴 Explore the Locations</h2>
        <span class="difficulty-badge">
            Difficulty: <?= htmlspecialchars($difficulty, ENT_QUOTES, "UTF-8") ?>
        </span>
    </div>

    <section class="island-grid">

        <article class="island-card">
            <div class="island-art beach-art">🏖️</div>
            <h3>Beach</h3>
            <p class="island-description">
                Begin your adventure on a beautiful tropical beach. Discover hidden clues and collect your first treasures.
            </p>

            <div class="progress-section">
                <div class="progress-info">
                    <span>Island unlocked</span>
                    <span>Available</span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" style="width: 100%;"></div>
                </div>
            </div>

            <a href="difficulty.php?location=Beach" class="island-button">
                Explore Beach →
            </a>
        </article>

        <article class="island-card">
            <div class="island-art jungle-art">🌳</div>
            <h3>Hidden Jungle</h3>
            <p class="island-description">
                Enter the mysterious jungle, solve challenging puzzles and uncover secrets hidden among the trees.
            </p>

            <div class="progress-section">
                <div class="progress-info">
                    <span>Unlock progress</span>
                    <span><?= $score ?> / 100 points</span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" style="width: <?= $jungleProgress ?>%;"></div>
                </div>
            </div>

            <?php if ($jungleUnlocked): ?>
                <a href="difficulty.php?location=HiddenJungle" class="island-button">
                    Explore Jungle →
                </a>
            <?php else: ?>
                <button type="button" class="island-button locked" disabled>
                    🔒 Island Locked
                </button>
                <p class="lock-label">Earn 100 points to unlock</p>
            <?php endif; ?>
        </article>

        <article class="island-card">
            <div class="island-art temple-art">🏛️</div>
            <h3>Lost Temple</h3>
            <p class="island-description">
                Discover the ancient Lost Temple. Face the ultimate challenges and search for legendary treasures.
            </p>

            <div class="progress-section">
                <div class="progress-info">
                    <span>Unlock progress</span>
                    <span><?= $score ?> / 250 points</span>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" style="width: <?= $templeProgress ?>%;"></div>
                </div>
            </div>

            <?php if ($templeUnlocked): ?>
                <a href="difficulty.php?location=LostTemple" class="island-button">
                    Explore Temple →
                </a>
            <?php else: ?>
                <button type="button" class="island-button locked" disabled>
                    🔒 Island Locked
                </button>
                <p class="lock-label">Earn 250 points to unlock</p>
            <?php endif; ?>
        </article>

    </section>

    <footer class="footer">
        Treasure Hunt: The Lost Island · Keep exploring and collecting treasures!
    </footer>

</div>

<script>
    // Apply the saved theme across all game pages
    const themeToggle = document.getElementById("themeToggle");

    function applyTheme(theme) {
        document.body.classList.toggle("light-mode", theme === "light");
        themeToggle.textContent = theme === "light" ? "🌙 Dark Mode" : "☀️ Light Mode";
        localStorage.setItem("treasureTheme", theme);
    }

    const savedTheme = localStorage.getItem("treasureTheme") || "dark";
    applyTheme(savedTheme);

    themeToggle.addEventListener("click", function () {
        const newTheme = document.body.classList.contains("light-mode")
            ? "dark"
            : "light";

        applyTheme(newTheme);
    });
</script>

</body>
</html>
