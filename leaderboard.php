<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION["player_id"])) {
    header("Location: login.php");
    exit();
}

$stmt = $pdo->query("
    SELECT username, score, coins
    FROM players
    ORDER BY score DESC, coins DESC
    LIMIT 10
");

$players = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#071b2d">
    <title>Leaderboard | Treasure Hunt</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            color-scheme: dark;
            --page-bg: #071b2d;
            --panel: rgba(13, 39, 58, .88);
            --panel-soft: rgba(22, 55, 73, .72);
            --text: #f5f7ed;
            --muted: #a9c0c2;
            --gold: #ffc629;
            --green: #75dfa9;
            --line: rgba(190, 220, 214, .13);
            --shadow: 0 22px 60px rgba(0, 0, 0, .28);
        }

        body.light-theme {
            color-scheme: light;
            --page-bg: #e9f2e9;
            --panel: rgba(255, 255, 249, .94);
            --panel-soft: rgba(233, 244, 235, .9);
            --text: #183346;
            --muted: #627b7d;
            --gold: #a66b00;
            --green: #168653;
            --line: rgba(24, 51, 70, .13);
            --shadow: 0 22px 55px rgba(27, 61, 55, .13);
        }

        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            margin: 0;
            padding: 24px 16px;
            font-family: 'Outfit', sans-serif;
            color: var(--text);
            background:
                radial-gradient(ellipse at 15% 8%, rgba(30, 125, 112, .27), transparent 34%),
                radial-gradient(ellipse at 88% 78%, rgba(194, 137, 36, .13), transparent 30%),
                linear-gradient(145deg, var(--page-bg), #0b3040);
            background-attachment: fixed;
            transition: background .25s ease, color .25s ease;
        }

        body.light-theme {
            background:
                radial-gradient(ellipse at 15% 8%, rgba(78, 157, 124, .18), transparent 34%),
                radial-gradient(ellipse at 88% 78%, rgba(231, 183, 77, .18), transparent 30%),
                linear-gradient(145deg, #eaf4e9, #d9e9e5);
            background-attachment: fixed;
        }

        .leaderboard-container { width: min(100%, 1000px); margin: 0 auto; }

        .top-bar {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 18px;
        }

        .theme-toggle {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            border: 1px solid var(--line);
            border-radius: 999px;
            background: var(--panel);
            color: var(--text);
            font: 700 13px 'Outfit', sans-serif;
            cursor: pointer;
            box-shadow: 0 8px 24px rgba(0,0,0,.12);
            transition: transform .2s ease, border-color .2s ease;
        }

        .theme-toggle:hover { transform: translateY(-2px); border-color: var(--gold); }

        .leaderboard-header { text-align: center; margin: 14px 0 34px; }
        .trophy {
            display: inline-grid;
            place-items: center;
            width: 88px;
            height: 88px;
            margin-bottom: 12px;
            border: 1px solid rgba(255,198,41,.35);
            border-radius: 28px;
            background: linear-gradient(145deg, rgba(255,198,41,.19), rgba(255,198,41,.04));
            box-shadow: 0 12px 35px rgba(0,0,0,.16);
            font-size: 46px;
        }

        .leaderboard-header h1 {
            margin: 0 0 8px;
            color: var(--gold);
            font-size: clamp(30px, 5vw, 44px);
            line-height: 1.1;
            font-weight: 900;
            letter-spacing: -.8px;
        }

        .leaderboard-header p { margin: 0; color: var(--muted); font-size: 16px; }

        .leaderboard-card {
            overflow: hidden;
            padding: clamp(18px, 4vw, 30px);
            border: 1px solid var(--line);
            border-radius: 26px;
            background: var(--panel);
            box-shadow: var(--shadow);
            backdrop-filter: blur(16px);
        }

        .leaderboard-title {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 22px;
        }

        .leaderboard-title h2 { margin: 0; font-size: 22px; font-weight: 800; }
        .top-badge {
            flex-shrink: 0;
            padding: 8px 13px;
            border: 1px solid rgba(255,198,41,.35);
            border-radius: 999px;
            background: rgba(255,198,41,.11);
            color: var(--gold);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .8px;
        }

        .table-wrapper { overflow-x: auto; border: 1px solid var(--line); border-radius: 17px; }
        .leaderboard-table { width: 100%; border-collapse: collapse; text-align: left; min-width: 520px; }
        .leaderboard-table th {
            padding: 16px 18px;
            background: var(--panel-soft);
            color: var(--muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.1px;
            font-weight: 800;
        }

        .leaderboard-table td {
            padding: 17px 18px;
            border-top: 1px solid var(--line);
            font-size: 15px;
        }

        .leaderboard-table tbody tr { transition: background .2s ease; }
        .leaderboard-table tbody tr:hover { background: rgba(118, 190, 164, .09); }
        .leaderboard-table tbody tr:first-child td { border-top: 0; }
        .first-place { background: rgba(255,198,41,.075); }

        .rank { display: inline-block; min-width: 32px; color: var(--muted); font-size: 16px; font-weight: 900; }
        .rank-1 { font-size: 23px; }
        .rank-2, .rank-3 { font-size: 21px; }
        .explorer-name { color: var(--text); font-weight: 750; }
        .score-value { color: var(--gold); font-weight: 850; white-space: nowrap; }
        .coins-value { color: var(--green); font-weight: 750; white-space: nowrap; }
        .rank-label {
            display: inline-block;
            margin-left: 8px;
            padding: 4px 8px;
            border-radius: 999px;
            background: rgba(255,198,41,.13);
            color: var(--gold);
            font-size: 9px;
            font-weight: 900;
            letter-spacing: .7px;
            vertical-align: middle;
        }

        .empty-state { padding: 42px 18px; color: var(--muted); text-align: center; }
        .empty-state .icon { margin-bottom: 12px; font-size: 44px; }
        .empty-state h3 { margin: 0 0 7px; color: var(--text); font-size: 21px; }
        .empty-state p { margin: 0; }

        .actions { margin-top: 26px; text-align: center; }
        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 22px;
            border: 1px solid rgba(255,198,41,.38);
            border-radius: 13px;
            background: linear-gradient(135deg, #e6a91b, #ffc629);
            color: #182b32;
            text-decoration: none;
            font-size: 14px;
            font-weight: 850;
            box-shadow: 0 10px 25px rgba(197, 143, 28, .2);
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .back-button:hover { transform: translateY(-3px); box-shadow: 0 14px 30px rgba(197,143,28,.28); }
        .footer-text { margin: 24px 0 0; color: var(--muted); text-align: center; font-size: 13px; }

        @media (max-width: 600px) {
            body { padding: 15px 11px 25px; }
            .leaderboard-header { margin: 8px 0 25px; }
            .trophy { width: 72px; height: 72px; border-radius: 23px; font-size: 38px; }
            .leaderboard-header p { font-size: 14px; }
            .leaderboard-card { padding: 15px 12px; border-radius: 20px; }
            .leaderboard-title { align-items: flex-start; }
            .leaderboard-title h2 { font-size: 18px; }
            .top-badge { padding: 7px 9px; font-size: 9px; }
            .leaderboard-table th, .leaderboard-table td { padding: 14px 12px; }
            .rank-label { display: none; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition-duration: .01ms !important; }
        }
    </style>
</head>

<body>
<div class="leaderboard-container">
    <div class="top-bar">
        <button type="button" class="theme-toggle" id="themeToggle" aria-label="Switch colour theme">
            <span id="themeIcon">☀️</span>
            <span id="themeText">Light Mode</span>
        </button>
    </div>

    <header class="leaderboard-header">
        <div class="trophy">🏆</div>
        <h1>Island Leaderboard</h1>
        <p>Who will become the ultimate treasure hunter?</p>
    </header>

    <section class="leaderboard-card">
        <div class="leaderboard-title">
            <h2>🏅 Top Explorers</h2>
            <span class="top-badge">TOP 10 PLAYERS</span>
        </div>

        <div class="table-wrapper">
            <table class="leaderboard-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Explorer</th>
                        <th>Score</th>
                        <th>Coins</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($players) > 0): ?>
                        <?php foreach ($players as $index => $player): ?>
                            <?php
                            $rank = $index + 1;
                            $rankClass = "";

                            if ($rank === 1) {
                                $rankClass = "rank-1";
                            } elseif ($rank === 2) {
                                $rankClass = "rank-2";
                            } elseif ($rank === 3) {
                                $rankClass = "rank-3";
                            }
                            ?>
                            <tr class="<?php echo $rank === 1 ? 'first-place' : ''; ?>">
                                <td>
                                    <span class="rank <?php echo $rankClass; ?>">
                                        <?php
                                        if ($rank === 1) {
                                            echo "🥇";
                                        } elseif ($rank === 2) {
                                            echo "🥈";
                                        } elseif ($rank === 3) {
                                            echo "🥉";
                                        } else {
                                            echo "#" . $rank;
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="explorer-name"><?php echo htmlspecialchars($player["username"]); ?></span>
                                    <?php if ($rank === 1): ?>
                                        <span class="rank-label">CHAMPION</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="score-value"><?php echo (int)$player["score"]; ?> ⭐</span></td>
                                <td><span class="coins-value"><?php echo (int)$player["coins"]; ?> 🪙</span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <div class="icon">🏝️</div>
                                    <h3>No explorers yet</h3>
                                    <p>Be the first to start your treasure hunt!</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <div class="actions">
        <a href="dashboard.php" class="back-button">← Back to Dashboard</a>
    </div>

    <p class="footer-text">Keep exploring, solving puzzles and collecting treasures!</p>
</div>

<script>
    const themeToggle = document.getElementById("themeToggle");
    const themeIcon = document.getElementById("themeIcon");
    const themeText = document.getElementById("themeText");

    function applyTheme(theme) {
        document.body.classList.toggle("light-theme", theme === "light");
        themeIcon.textContent = theme === "light" ? "🌙" : "☀️";
        themeText.textContent = theme === "light" ? "Dark Mode" : "Light Mode";
    }

    const savedTheme = localStorage.getItem("treasureTheme") || "dark";
    applyTheme(savedTheme);

    themeToggle.addEventListener("click", function () {
        const nextTheme = document.body.classList.contains("light-theme") ? "dark" : "light";
        localStorage.setItem("treasureTheme", nextTheme);
        applyTheme(nextTheme);
    });
</script>
</body>
</html>
