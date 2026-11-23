<?php
session_start();
require_once "config/database.php";

// Protect the profile page from visitors who are not logged in.
if (!isset($_SESSION["player_id"])) {
    header("Location: login.php");
    exit;
}

$playerId = $_SESSION["player_id"];
$message = "";
$messageType = "";

// Update the player's username.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_username"])) {

    $newUsername = trim($_POST["username"] ?? "");

    if (strlen($newUsername) < 3 || strlen($newUsername) > 30) {
        $message = "Username must be between 3 and 30 characters.";
        $messageType = "error";
    } else {

        $stmt = $pdo->prepare("
            SELECT player_id FROM players
            WHERE username = ? AND player_id != ?
        ");
        $stmt->execute([$newUsername, $playerId]);

        if ($stmt->fetch()) {
            $message = "This username is already taken.";
            $messageType = "error";
        } else {

            $stmt = $pdo->prepare("
                UPDATE players
                SET username = ?
                WHERE player_id = ?
            ");
            $stmt->execute([$newUsername, $playerId]);

            $_SESSION["username"] = $newUsername;

            $message = "Username updated successfully!";
            $messageType = "success";
        }
    }
}

// Change the player's password after checking the current password.
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["change_password"])) {

    $currentPassword = $_POST["current_password"] ?? "";
    $newPassword = $_POST["new_password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    $stmt = $pdo->prepare("
        SELECT password FROM players
        WHERE player_id = ?
    ");
    $stmt->execute([$playerId]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account || !password_verify($currentPassword, $account["password"])) {

        $message = "Current password is incorrect.";
        $messageType = "error";

    } elseif (strlen($newPassword) < 8) {

        $message = "New password must contain at least 8 characters.";
        $messageType = "error";

    } elseif ($newPassword !== $confirmPassword) {

        $message = "New passwords do not match.";
        $messageType = "error";

    } else {

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            UPDATE players
            SET password = ?
            WHERE player_id = ?
        ");
        $stmt->execute([$hashedPassword, $playerId]);

        $message = "Password changed successfully!";
        $messageType = "success";
    }
}

// Load the latest player details and game statistics.
$stmt = $pdo->prepare("
    SELECT
        player_id,
        username,
        email,
        coins,
        score,
        energy,
        current_location,
        created_at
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Player Profile | Treasure Hunt</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <style>
        /* Shared tropical colours with dark and light theme variables. */
        body.profile-page {
            --page-text: #f4f7fb;
            --muted-text: #a9bbcc;
            --panel-bg: rgba(12, 35, 57, 0.88);
            --panel-border: rgba(255, 198, 41, 0.30);
            --inner-bg: rgba(4, 22, 39, 0.58);
            --inner-border: rgba(255, 255, 255, 0.11);
            --gold: #ffc629;
            --field-text: #ffffff;
            --shadow: 0 18px 45px rgba(0, 0, 0, 0.28);
            min-height: 100vh;
            margin: 0;
            color: var(--page-text);
            font-family: 'Outfit', sans-serif;
            background:
                linear-gradient(rgba(3, 17, 31, 0.78), rgba(3, 17, 31, 0.88)),
                url("assets/images/login-background.png") center / cover fixed,
                #071a2d;
            transition: color 0.25s ease, background-color 0.25s ease;
        }

        body.profile-page.light-mode {
            --page-text: #173047;
            --muted-text: #536a7d;
            --panel-bg: rgba(255, 255, 255, 0.91);
            --panel-border: rgba(173, 125, 0, 0.28);
            --inner-bg: rgba(230, 241, 244, 0.85);
            --inner-border: rgba(23, 48, 71, 0.12);
            --gold: #9a6500;
            --field-text: #173047;
            --shadow: 0 18px 45px rgba(25, 55, 75, 0.14);
            background:
                linear-gradient(rgba(232, 245, 247, 0.78), rgba(232, 245, 247, 0.88)),
                url("assets/images/login-background.png") center / cover fixed,
                #eaf3f5;
        }

        .profile-container {
            width: min(100% - 32px, 1000px);
            margin: 0 auto;
            padding: 86px 0 28px;
        }

        .profile-back {
            display: inline-block;
            margin-bottom: 22px;
            color: var(--muted-text);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .profile-back:hover {
            color: var(--gold);
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 22px;
            padding: 30px;
            margin-bottom: 24px;
            border: 1px solid var(--panel-border);
            border-radius: 22px;
            background: var(--panel-bg);
            box-shadow: var(--shadow);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
        }

        .profile-avatar {
            width: 90px;
            height: 90px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--gold);
            border-radius: 50%;
            background: rgba(255, 198, 41, 0.13);
            font-size: 42px;
        }

        .profile-header-text h1 {
            margin: 0 0 8px;
            color: var(--gold);
            font-size: 30px;
            font-weight: 900;
            overflow-wrap: anywhere;
        }

        .profile-header-text p {
            margin: 0;
            color: var(--muted-text);
        }

        .player-tag {
            display: inline-block;
            margin-top: 12px;
            padding: 6px 12px;
            border: 1px solid var(--panel-border);
            border-radius: 30px;
            background: rgba(255, 198, 41, 0.10);
            color: var(--gold);
            font-size: 12px;
            font-weight: 800;
        }

        .profile-message {
            padding: 15px 18px;
            margin-bottom: 22px;
            border-radius: 12px;
            font-weight: 600;
        }

        .profile-message.success {
            border: 1px solid rgba(40, 167, 69, 0.35);
            background: rgba(40, 167, 69, 0.13);
            color: #42c96d;
        }

        .profile-message.error {
            border: 1px solid rgba(220, 53, 69, 0.35);
            background: rgba(220, 53, 69, 0.13);
            color: #ef666f;
        }

        .profile-card {
            padding: 25px;
            margin-bottom: 24px;
            border: 1px solid var(--panel-border);
            border-radius: 20px;
            background: var(--panel-bg);
            box-shadow: var(--shadow);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
        }

        .profile-card-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 22px;
        }

        .section-icon {
            width: 43px;
            height: 43px;
            display: flex;
            flex-shrink: 0;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--panel-border);
            border-radius: 12px;
            background: rgba(255, 198, 41, 0.10);
            font-size: 20px;
        }

        .profile-card-header h2 {
            margin: 0;
            color: var(--gold);
            font-size: 21px;
            font-weight: 800;
        }

        .profile-info {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .info-item {
            min-width: 0;
            padding: 18px;
            border: 1px solid var(--inner-border);
            border-radius: 13px;
            background: var(--inner-bg);
        }

        .info-item span {
            display: block;
            margin-bottom: 10px;
            color: var(--muted-text);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .info-item strong {
            display: block;
            color: var(--page-text);
            font-size: 16px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .stat-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
        }

        .stat-card {
            min-width: 0;
            padding: 20px 12px;
            border: 1px solid var(--inner-border);
            border-radius: 15px;
            background: var(--inner-bg);
            text-align: center;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            border-color: var(--panel-border);
        }

        .stat-icon {
            margin-bottom: 12px;
            font-size: 27px;
        }

        .stat-label {
            margin-bottom: 8px;
            color: var(--muted-text);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.8px;
        }

        .stat-value {
            color: var(--gold);
            font-size: 23px;
            font-weight: 900;
            overflow-wrap: anywhere;
        }

        .stat-card.location .stat-value {
            color: #36b982;
            font-size: 15px;
        }

        .profile-form {
            display: flex;
            max-width: 550px;
            flex-direction: column;
            gap: 13px;
        }

        .profile-form label {
            color: var(--page-text);
            font-size: 14px;
            font-weight: 700;
        }

        .profile-form input {
            width: 100%;
            box-sizing: border-box;
            padding: 14px 16px;
            border: 1px solid var(--inner-border);
            border-radius: 11px;
            outline: none;
            background: var(--inner-bg);
            color: var(--field-text);
            font-family: 'Outfit', sans-serif;
            font-size: 15px;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .profile-form input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(255, 198, 41, 0.12);
        }

        .profile-form input::placeholder {
            color: var(--muted-text);
        }

        .profile-form button {
            padding: 14px 18px;
            margin-top: 8px;
            border: none;
            border-radius: 11px;
            background: linear-gradient(135deg, #ffc629, #e99b13);
            color: #172333;
            font-family: 'Outfit', sans-serif;
            font-size: 15px;
            font-weight: 800;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .profile-form button:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(233, 155, 19, 0.22);
        }

        .form-description {
            margin: -5px 0 5px;
            color: var(--muted-text);
            font-size: 13px;
            line-height: 1.5;
        }

        .profile-footer {
            margin: 30px 0 10px;
            color: var(--muted-text);
            font-size: 13px;
            text-align: center;
        }

        .theme-toggle {
            position: fixed;
            top: 18px;
            right: 20px;
            z-index: 20;
            padding: 10px 15px;
            border: 1px solid var(--panel-border);
            border-radius: 999px;
            background: var(--panel-bg);
            color: var(--page-text);
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            cursor: pointer;
            box-shadow: var(--shadow);
            backdrop-filter: blur(12px);
        }

        @media (max-width: 800px) {
            .stat-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .profile-container {
                width: min(100% - 24px, 1000px);
                padding-top: 78px;
            }

            .profile-header {
                padding: 22px;
                gap: 15px;
            }

            .profile-avatar {
                width: 65px;
                height: 65px;
                font-size: 30px;
            }

            .profile-header-text h1 {
                font-size: 23px;
            }

            .profile-card {
                padding: 18px;
                border-radius: 16px;
            }

            .profile-card-header h2 {
                font-size: 18px;
            }

            .profile-info {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .stat-grid {
                gap: 10px;
            }

            .stat-card {
                padding: 15px 10px;
            }

            .stat-value {
                font-size: 20px;
            }

            .stat-icon {
                font-size: 23px;
            }

            .theme-toggle {
                top: 10px;
                right: 12px;
                padding: 9px 12px;
                font-size: 13px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                transition: none !important;
            }
        }
    </style>
</head>

<body class="profile-page">

<!-- Theme preference is shared with the other redesigned pages. -->
<button type="button" class="theme-toggle" id="themeToggle">
    ☀️ Light Mode
</button>

<div class="profile-container">

    <a href="dashboard.php" class="profile-back">
        ← Back to Dashboard
    </a>

    <header class="profile-header">
        <div class="profile-avatar">👤</div>

        <div class="profile-header-text">
            <h1><?php echo htmlspecialchars($player["username"], ENT_QUOTES, "UTF-8"); ?></h1>
            <p>Manage your explorer account and personal information.</p>
            <span class="player-tag">🏝️ ISLAND EXPLORER</span>
        </div>
    </header>

    <?php if ($message !== ""): ?>
        <div class="profile-message <?php echo htmlspecialchars($messageType, ENT_QUOTES, "UTF-8"); ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
        </div>
    <?php endif; ?>

    <section class="profile-card">
        <div class="profile-card-header">
            <div class="section-icon">👤</div>
            <h2>Account Information</h2>
        </div>

        <div class="profile-info">
            <div class="info-item">
                <span>PLAYER ID</span>
                <strong>#<?php echo (int)$player["player_id"]; ?></strong>
            </div>

            <div class="info-item">
                <span>USERNAME</span>
                <strong><?php echo htmlspecialchars($player["username"], ENT_QUOTES, "UTF-8"); ?></strong>
            </div>

            <div class="info-item">
                <span>EMAIL ADDRESS</span>
                <strong><?php echo htmlspecialchars($player["email"], ENT_QUOTES, "UTF-8"); ?></strong>
            </div>

            <div class="info-item">
                <span>REGISTRATION DATE</span>
                <strong><?php echo date("d M Y", strtotime($player["created_at"])); ?></strong>
            </div>
        </div>
    </section>

    <section class="profile-card">
        <div class="profile-card-header">
            <div class="section-icon">🏆</div>
            <h2>Explorer Statistics</h2>
        </div>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon">🪙</div>
                <div class="stat-label">GOLD COINS</div>
                <div class="stat-value"><?php echo (int)$player["coins"]; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">🏆</div>
                <div class="stat-label">TOTAL SCORE</div>
                <div class="stat-value"><?php echo (int)$player["score"]; ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">⚡</div>
                <div class="stat-label">ENERGY</div>
                <div class="stat-value"><?php echo (int)$player["energy"]; ?>%</div>
            </div>

            <div class="stat-card location">
                <div class="stat-icon">🏝️</div>
                <div class="stat-label">CURRENT LOCATION</div>
                <div class="stat-value"><?php echo htmlspecialchars($player["current_location"], ENT_QUOTES, "UTF-8"); ?></div>
            </div>
        </div>
    </section>

    <section class="profile-card">
        <div class="profile-card-header">
            <div class="section-icon">✏️</div>
            <h2>Update Username</h2>
        </div>

        <form method="POST" class="profile-form">
            <p class="form-description">
                Choose a unique username between 3 and 30 characters.
            </p>

            <label for="username">New Username</label>
            <input
                type="text"
                id="username"
                name="username"
                value="<?php echo htmlspecialchars($player["username"], ENT_QUOTES, "UTF-8"); ?>"
                minlength="3"
                maxlength="30"
                required
            >

            <button type="submit" name="update_username">
                ✏️ Update Username
            </button>
        </form>
    </section>

    <section class="profile-card">
        <div class="profile-card-header">
            <div class="section-icon">🔐</div>
            <h2>Change Password</h2>
        </div>

        <form method="POST" class="profile-form">
            <p class="form-description">
                Your new password must contain at least 8 characters.
            </p>

            <label for="current_password">Current Password</label>
            <input
                type="password"
                id="current_password"
                name="current_password"
                placeholder="Enter current password"
                required
            >

            <label for="new_password">New Password</label>
            <input
                type="password"
                id="new_password"
                name="new_password"
                placeholder="Enter new password"
                minlength="8"
                required
            >

            <label for="confirm_password">Confirm New Password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                placeholder="Confirm new password"
                minlength="8"
                required
            >

            <button type="submit" name="change_password">
                🔐 Change Password
            </button>
        </form>
    </section>

    <p class="profile-footer">
        Treasure Hunt: The Lost Island · Keep exploring! 🏝️
    </p>

</div>

<script>
    // Load the saved theme and keep the choice consistent across pages.
    const themeToggle = document.getElementById("themeToggle");

    function applyTheme(theme) {
        document.body.classList.toggle("light-mode", theme === "light");
        themeToggle.textContent =
            theme === "light" ? "🌙 Dark Mode" : "☀️ Light Mode";
    }

    const savedTheme = localStorage.getItem("treasureTheme") || "dark";
    applyTheme(savedTheme);

    themeToggle.addEventListener("click", function () {
        const newTheme = document.body.classList.contains("light-mode")
            ? "dark"
            : "light";

        localStorage.setItem("treasureTheme", newTheme);
        applyTheme(newTheme);
    });
</script>

</body>
</html>
