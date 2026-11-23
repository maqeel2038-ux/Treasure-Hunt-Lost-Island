
<?php
session_start();

if (!isset($_SESSION["player_id"])) {
    header("Location: ../login.php");
    exit();
}

$location = $_GET["location"] ?? $_POST["location"] ?? "";

$allowedLocations = ["Beach", "HiddenJungle", "LostTemple"];

if (!in_array($location, $allowedLocations, true)) {
    header("Location: island.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $difficulty = $_POST["difficulty"] ?? "";
    $allowedDifficulties = ["Easy", "Medium", "Hard"];

    if (in_array($difficulty, $allowedDifficulties, true)) {
        $_SESSION["difficulty"] = $difficulty;
        header("Location: challenge.php?location=" . urlencode($location));
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Select Difficulty | Treasure Hunt</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        :root {
            color-scheme: dark;
            --page-bg: #081729;
            --page-bg-2: #102b3b;
            --panel: rgba(15, 39, 57, 0.88);
            --card: rgba(20, 48, 66, 0.94);
            --card-hover: rgba(27, 60, 77, 0.98);
            --text: #f3f7f5;
            --muted: #a8bdc5;
            --line: rgba(219, 239, 232, 0.13);
            --gold: #ffc629;
            --gold-soft: rgba(255, 198, 41, 0.12);
            --shadow: 0 22px 55px rgba(0, 0, 0, 0.24);
        }

        body.light-mode {
            color-scheme: light;
            --page-bg: #eaf4ed;
            --page-bg-2: #d8e9df;
            --panel: rgba(255, 255, 255, 0.9);
            --card: rgba(255, 255, 255, 0.96);
            --card-hover: #f7fcf8;
            --text: #183344;
            --muted: #617985;
            --line: rgba(29, 67, 76, 0.15);
            --gold: #a96d00;
            --gold-soft: rgba(255, 198, 41, 0.17);
            --shadow: 0 20px 45px rgba(29, 67, 76, 0.12);
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            font-family: 'Outfit', sans-serif;
            color: var(--text);
            background:
                linear-gradient(rgba(4, 17, 29, 0.78), rgba(4, 17, 29, 0.82)),
                url("../assets/images/login-background.png") center center / cover no-repeat fixed;
            transition: color .25s ease;
        }

        .difficulty-container {
            width: min(1120px, 92%);
            margin: 0 auto;
            padding: 28px 0 48px;
        }

        .top-nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 17px 22px;
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 18px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(16px);
        }

        .brand h2 {
            margin: 0;
            color: var(--gold);
            font-size: 20px;
            font-weight: 900;
            letter-spacing: 2px;
        }

        .brand p {
            margin: 4px 0 0;
            color: var(--muted);
            font-size: 10px;
            letter-spacing: 3px;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            flex-shrink: 0;
        }

        body.light-mode {
            background:
                linear-gradient(rgba(235, 246, 239, 0.72), rgba(225, 239, 231, 0.78)),
                url("../assets/images/login-background.png") center center / cover no-repeat fixed;
        }

        .back-btn,
        .theme-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            min-height: 42px;
            padding: 10px 15px;
            border: 1px solid var(--line);
            border-radius: 11px;
            color: var(--text);
            background: transparent;
            text-decoration: none;
            font: 700 13px 'Outfit', sans-serif;
            cursor: pointer;
            transition: .2s ease;
        }

        .back-btn:hover,
        .theme-toggle:hover {
            border-color: var(--gold);
            color: var(--gold);
            transform: translateY(-2px);
        }

        .difficulty-hero {
            padding: 62px 15px 38px;
            text-align: center;
        }

        .hero-label {
            color: var(--gold);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 4px;
            text-transform: uppercase;
        }

        .difficulty-hero h1 {
            margin: 14px 0 12px;
            font-size: clamp(34px, 5vw, 53px);
            line-height: 1.12;
            font-weight: 900;
        }

        .difficulty-hero h1 span {
            color: var(--gold);
        }

        .difficulty-hero p {
            max-width: 610px;
            margin: auto;
            color: var(--muted);
            font-size: 15px;
            line-height: 1.75;
        }

        .difficulty-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .difficulty-card {
            position: relative;
            display: flex;
            flex-direction: column;
            min-width: 0;
            padding: 26px;
            border: 1px solid var(--line);
            border-radius: 21px;
            color: var(--text);
            background: var(--card);
            box-shadow: var(--shadow);
            text-align: left;
            font-family: inherit;
            cursor: pointer;
            transition: transform .25s ease, border-color .25s ease, background .25s ease;
        }

        .difficulty-card:hover {
            transform: translateY(-7px);
            background: var(--card-hover);
        }

        .difficulty-card:focus-visible {
            outline: 3px solid var(--gold);
            outline-offset: 4px;
        }

        .easy-card:hover {
            border-color: #55df9a;
        }

        .medium-card:hover {
            border-color: #ffb84d;
        }

        .hard-card:hover {
            border-color: #ff6868;
        }

        .difficulty-icon {
            display: grid;
            place-items: center;
            width: 62px;
            height: 62px;
            margin-bottom: 20px;
            border-radius: 18px;
            font-size: 31px;
        }

        .easy-card .difficulty-icon {
            background: rgba(85, 223, 154, .13);
        }

        .medium-card .difficulty-icon {
            background: rgba(255, 184, 77, .13);
        }

        .hard-card .difficulty-icon {
            background: rgba(255, 104, 104, .13);
        }

        .difficulty-name {
            margin-bottom: 8px;
            font-size: 25px;
            font-weight: 900;
        }

        .difficulty-description {
            min-height: 68px;
            margin-bottom: 20px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
        }

        .difficulty-tag {
            width: fit-content;
            margin-bottom: 22px;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 900;
            letter-spacing: 1px;
        }

        .easy-tag {
            color: #20a86b;
            background: rgba(85, 223, 154, .14);
        }

        .medium-tag {
            color: #c17a13;
            background: rgba(255, 184, 77, .16);
        }

        .hard-tag {
            color: #d84b4b;
            background: rgba(255, 104, 104, .14);
        }

        .difficulty-details {
            margin-top: auto;
            padding-top: 17px;
            border-top: 1px solid var(--line);
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 13px;
            font-size: 13px;
        }

        .detail-label {
            color: var(--muted);
        }

        .detail-value {
            color: var(--text);
            font-weight: 800;
        }

        .easy-card .detail-value.reward {
            color: #20a86b;
        }

        .medium-card .detail-value.reward {
            color: #c17a13;
        }

        .hard-card .detail-value.reward {
            color: #d84b4b;
        }

        .select-btn {
            margin-top: 18px;
            padding: 13px;
            border: 1px solid transparent;
            border-radius: 11px;
            text-align: center;
            font-size: 14px;
            font-weight: 900;
            transition: .2s ease;
        }

        .easy-card .select-btn {
            color: #20a86b;
            background: rgba(85, 223, 154, .13);
            border-color: rgba(85, 223, 154, .2);
        }

        .medium-card .select-btn {
            color: #c17a13;
            background: rgba(255, 184, 77, .15);
            border-color: rgba(255, 184, 77, .22);
        }

        .hard-card .select-btn {
            color: #d84b4b;
            background: rgba(255, 104, 104, .13);
            border-color: rgba(255, 104, 104, .2);
        }

        .easy-card:hover .select-btn {
            color: #102b25;
            background: #55df9a;
        }

        .medium-card:hover .select-btn {
            color: #38240a;
            background: #ffb84d;
        }

        .hard-card:hover .select-btn {
            color: #351010;
            background: #ff6868;
        }

        .info-panel {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 27px;
            padding: 19px 21px;
            border: 1px solid rgba(255, 198, 41, .25);
            border-radius: 16px;
            background: var(--gold-soft);
        }

        .info-icon {
            font-size: 25px;
        }

        .info-panel p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.7;
        }

        .info-panel strong {
            color: var(--gold);
        }

        .footer {
            margin-top: 38px;
            color: var(--muted);
            text-align: center;
            font-size: 12px;
        }

        @media (max-width: 850px) {
            .difficulty-grid {
                grid-template-columns: 1fr;
                max-width: 560px;
                margin: auto;
            }

            .difficulty-description {
                min-height: auto;
            }
        }

        @media (max-width: 520px) {
            .difficulty-container {
                width: 94%;
                padding-top: 15px;
            }

            .top-nav {
                padding: 13px;
                flex-wrap: wrap;
                row-gap: 12px;
            }

            .brand h2 {
                font-size: 16px;
            }

            .brand p {
                font-size: 9px;
                letter-spacing: 2px;
            }

            .nav-actions {
                width: 100%;
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .back-btn,
            .theme-toggle {
                width: 100%;
                min-width: 0;
                min-height: 40px;
                padding: 9px 8px;
                font-size: 12px;
            }

            .difficulty-hero {
                padding: 45px 5px 28px;
            }

            .difficulty-hero h1 {
                font-size: 34px;
            }

            .difficulty-card {
                padding: 22px;
            }

            .info-panel {
                align-items: flex-start;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                transition: none !important;
            }
        }

        /* Keep navigation controls separated from shared stylesheet overrides. */
        .top-nav {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            flex-wrap: wrap !important;
            gap: 14px !important;
        }

        .top-nav .brand {
            position: static !important;
            flex: 0 1 auto !important;
            min-width: 0 !important;
        }

        .top-nav .nav-actions {
            position: static !important;
            display: flex !important;
            align-items: center !important;
            justify-content: flex-end !important;
            flex: 0 0 auto !important;
            flex-wrap: nowrap !important;
            gap: 12px !important;
            width: auto !important;
            margin: 0 !important;
        }

        .top-nav .theme-toggle,
        .top-nav .back-btn {
            position: static !important;
            float: none !important;
            display: inline-flex !important;
            flex: 0 0 auto !important;
            width: auto !important;
            min-width: max-content !important;
            margin: 0 !important;
            transform: none;
            white-space: nowrap !important;
        }

        @media (max-width: 600px) {
            .top-nav {
                flex-direction: column !important;
                align-items: stretch !important;
            }

            .top-nav .brand {
                width: 100% !important;
                text-align: center !important;
            }

            .top-nav .nav-actions {
                display: flex !important;
                flex-direction: column !important;
                align-items: stretch !important;
                width: 100% !important;
                gap: 9px !important;
            }

            .top-nav .theme-toggle,
            .top-nav .back-btn {
                width: 100% !important;
                min-width: 0 !important;
                min-height: 42px !important;
                justify-content: center !important;
            }
        }
    </style>
</head>

<body>

<div class="difficulty-container">

    <header class="top-nav">
        <div class="brand">
            <h2>TREASURE HUNT</h2>
            <p>THE LOST ISLAND</p>
        </div>

        <div class="nav-actions">
            <button type="button" class="theme-toggle" id="themeToggle" aria-label="Switch colour theme">
                ☀️ Light
            </button>

            <a href="../dashboard.php" class="back-btn">← Dashboard</a>
        </div>
    </header>

    <section class="difficulty-hero">
        <div class="hero-label">Prepare Your Adventure</div>

        <h1>Choose Your <span>Challenge</span></h1>

        <p>
            Choose your difficulty wisely. The harder the challenge,
            the greater your treasure rewards!
        </p>
    </section>

    <form method="POST">

        <input
            type="hidden"
            name="location"
            value="<?php echo htmlspecialchars($location); ?>"
        >

        <div class="difficulty-grid">

            <button type="submit" name="difficulty" value="Easy" class="difficulty-card easy-card">

                <div class="difficulty-icon">🧭</div>

                <div class="difficulty-name">Easy</div>

                <div class="difficulty-description">
                    A relaxed adventure for beginners. Take your time and enjoy discovering the island.
                </div>

                <span class="difficulty-tag easy-tag">BEGINNER FRIENDLY</span>

                <div class="difficulty-details">

                    <div class="detail-row">
                        <span class="detail-label">⏱️ Time Limit</span>
                        <span class="detail-value">60 Seconds</span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">🪙 Coin Multiplier</span>
                        <span class="detail-value reward">1×</span>
                    </div>

                </div>

                <div class="select-btn">Select Easy →</div>

            </button>

            <button type="submit" name="difficulty" value="Medium" class="difficulty-card medium-card">

                <div class="difficulty-icon">⚔️</div>

                <div class="difficulty-name">Medium</div>

                <div class="difficulty-description">
                    A balanced challenge for experienced explorers. Think quickly and earn bigger rewards.
                </div>

                <span class="difficulty-tag medium-tag">EXPERIENCED EXPLORER</span>

                <div class="difficulty-details">

                    <div class="detail-row">
                        <span class="detail-label">⏱️ Time Limit</span>
                        <span class="detail-value">45 Seconds</span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">🪙 Coin Multiplier</span>
                        <span class="detail-value reward">2×</span>
                    </div>

                </div>

                <div class="select-btn">Select Medium →</div>

            </button>

            <button type="submit" name="difficulty" value="Hard" class="difficulty-card hard-card">

                <div class="difficulty-icon">🔥</div>

                <div class="difficulty-name">Hard</div>

                <div class="difficulty-description">
                    The ultimate test. Limited time, intense puzzles and maximum rewards for skilled adventurers.
                </div>

                <span class="difficulty-tag hard-tag">EXPERT CHALLENGE</span>

                <div class="difficulty-details">

                    <div class="detail-row">
                        <span class="detail-label">⏱️ Time Limit</span>
                        <span class="detail-value">30 Seconds</span>
                    </div>

                    <div class="detail-row">
                        <span class="detail-label">🪙 Coin Multiplier</span>
                        <span class="detail-value reward">3×</span>
                    </div>

                </div>

                <div class="select-btn">Select Hard →</div>

            </button>

        </div>
    </form>

    <div class="info-panel">
        <div class="info-icon">💡</div>

        <p>
            <strong>Pro Tip:</strong> Higher difficulties give you more coins for correct answers,
            but you have less time to solve each puzzle. Choose a difficulty that matches your skills!
        </p>
    </div>

    <footer class="footer">
        Treasure Hunt: The Lost Island &nbsp;•&nbsp; Explore. Solve. Discover.
    </footer>

</div>

<script>
    const themeToggle = document.getElementById("themeToggle");

    function applyTheme(theme) {
        document.body.classList.toggle("light-mode", theme === "light");

        themeToggle.textContent = theme === "light" ? "🌙 Dark" : "☀️ Light";

        themeToggle.setAttribute(
            "aria-label",
            theme === "light" ? "Switch to dark mode" : "Switch to light mode"
        );
    }

    const savedTheme = localStorage.getItem("treasureTheme") || "dark";

    applyTheme(savedTheme);

    themeToggle.addEventListener("click", function () {
        const nextTheme = document.body.classList.contains("light-mode") ? "dark" : "light";

        localStorage.setItem("treasureTheme", nextTheme);

        applyTheme(nextTheme);
    });
</script>

</body>
</html>
