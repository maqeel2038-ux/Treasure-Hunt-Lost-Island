<?php
// Start the session so this page can access the temporary 2FA setup details.
session_start();

// Load the database connection and Google2FA library.
require_once "config/database.php";
require_once "vendor/autoload.php";

// Allow only players who have successfully entered their password.
if (empty($_SESSION["pending_setup_player_id"])) {
    header("Location: login.php");
    exit;
}

// Get the player ID stored during the password-login step.
$playerId = $_SESSION["pending_setup_player_id"];

// Retrieve the player's username and current 2FA status.
$stmt = $pdo->prepare(
    "SELECT username, two_factor_enabled
     FROM players
     WHERE player_id = ?"
);
$stmt->execute([$playerId]);
$player = $stmt->fetch(PDO::FETCH_ASSOC);

// If the player record no longer exists, clear the session and return to login.
if (!$player) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// If 2FA is already enabled, skip setup and continue to the normal 2FA login.
if ((int)$player["two_factor_enabled"] === 1) {
    unset(
        $_SESSION["pending_setup_player_id"],
        $_SESSION["pending_setup_username"],
        $_SESSION["pending_2fa_secret"]
    );

    $_SESSION["pending_2fa_player_id"] = $playerId;
    $_SESSION["pending_2fa_username"] = $player["username"];

    header("Location: two_factor_login.php");
    exit;
}

// Create a temporary secret only if one has not already been generated
// for this setup session. This keeps the same secret if the page is refreshed.
if (empty($_SESSION["pending_2fa_secret"])) {
    $google2fa = new \PragmaRX\Google2FA\Google2FA();
    $_SESSION["pending_2fa_secret"] = $google2fa->generateSecretKey();
}

// Read the temporary secret from the session.
$secret = $_SESSION["pending_2fa_secret"];

// Create the Google Authenticator QR-code URL using the player's details.
$google2fa = new \PragmaRX\Google2FA\Google2FA();
$qrCodeUrl = $google2fa->getQRCodeUrl(
    "Treasure Hunt",
    $player["username"],
    $secret
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Up 2FA | Treasure Hunt</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        /* Page-specific theme variables. The theme class is changed by JavaScript. */
        body.login-page {
            --page-bg: #071a2d;
            --panel-bg: rgba(12, 35, 57, 0.88);
            --panel-border: rgba(255, 198, 41, 0.35);
            --main-text: #f4f7fb;
            --muted-text: #a9bbcc;
            --field-bg: rgba(255, 255, 255, 0.07);
            --field-border: rgba(255, 255, 255, 0.16);
            --gold: #ffc629;
            --shadow: 0 22px 60px rgba(0, 0, 0, 0.38);
            min-height: 100vh;
            margin: 0;
            color: var(--main-text);
            background:
                linear-gradient(rgba(3, 17, 31, 0.72), rgba(3, 17, 31, 0.86)),
                url("assets/images/login-background.png") center / cover fixed,
                var(--page-bg);
            transition: background-color 0.25s ease, color 0.25s ease;
        }

        /* Light theme colours are applied when body has the light-mode class. */
        body.login-page.light-mode {
            --page-bg: #eaf3f5;
            --panel-bg: rgba(255, 255, 255, 0.92);
            --panel-border: rgba(173, 125, 0, 0.35);
            --main-text: #173047;
            --muted-text: #536a7d;
            --field-bg: rgba(15, 45, 68, 0.06);
            --field-border: rgba(15, 45, 68, 0.18);
            --gold: #a96f00;
            --shadow: 0 22px 60px rgba(25, 55, 75, 0.18);
            background:
                linear-gradient(rgba(232, 245, 247, 0.78), rgba(232, 245, 247, 0.88)),
                url("assets/images/login-background.png") center / cover fixed,
                var(--page-bg);
        }

        /* Keep the content centered and leave room for the theme button. */
        .login-container {
            min-height: 100vh;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 90px 20px 35px;
        }

        /* Glass-style card to match the other Treasure Hunt authentication pages. */
        .login-card {
            width: min(100%, 540px);
            box-sizing: border-box;
            padding: 38px;
            color: var(--main-text);
            background: var(--panel-bg);
            border: 1px solid var(--panel-border);
            border-radius: 24px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .login-icon {
            width: 68px;
            height: 68px;
            display: grid;
            place-items: center;
            margin: 0 auto 18px;
            border-radius: 20px;
            background: rgba(255, 198, 41, 0.14);
            font-size: 34px;
        }

        .login-card h1 {
            margin: 0 0 12px;
            color: var(--gold);
            text-align: center;
            font-size: clamp(25px, 5vw, 34px);
            line-height: 1.2;
        }

        .login-subtitle,
        .login-card p {
            color: var(--muted-text);
            line-height: 1.65;
        }

        .login-subtitle {
            margin: 0 0 24px;
            text-align: center;
        }

        .setup-step {
            margin: 16px 0;
            padding: 15px 17px;
            border: 1px solid var(--field-border);
            border-radius: 14px;
            background: var(--field-bg);
        }

        .setup-step strong {
            color: var(--main-text);
        }

        .setup-key {
            margin: 10px 0;
            padding: 16px;
            border: 1px dashed var(--panel-border);
            border-radius: 12px;
            background: var(--field-bg);
            color: var(--gold);
            font-family: Consolas, monospace;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 1px;
            line-height: 1.7;
            overflow-wrap: anywhere;
            text-align: center;
        }

        .security-note {
            margin: 8px 0 18px;
            color: var(--muted-text);
            font-size: 13px;
        }

        .qr-link {
            display: inline-block;
            margin: 2px 0 8px;
            color: var(--gold);
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .qr-link:hover {
            opacity: 0.8;
        }

        .login-button {
            display: block;
            width: 100%;
            box-sizing: border-box;
            margin-top: 22px;
            padding: 15px 20px;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, #ffc629, #e99b13);
            color: #172333;
            font-size: 16px;
            font-weight: 800;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 9px 22px rgba(233, 155, 19, 0.25);
        }

        /* Fixed theme switch stays accessible without changing the page layout. */
        .theme-toggle {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10;
            padding: 10px 15px;
            border: 1px solid var(--panel-border);
            border-radius: 999px;
            background: var(--panel-bg);
            color: var(--main-text);
            font-weight: 700;
            cursor: pointer;
            backdrop-filter: blur(12px);
        }

        @media (max-width: 600px) {
            .login-container {
                padding: 82px 14px 24px;
            }

            .login-card {
                padding: 27px 21px;
                border-radius: 19px;
            }

            .theme-toggle {
                top: 12px;
                right: 12px;
                padding: 9px 12px;
                font-size: 13px;
            }
        }
    </style>
</head>

<body class="login-page">

    <!-- Button for switching between the saved dark and light themes. -->
    <button type="button" class="theme-toggle" id="themeToggle" aria-label="Switch colour theme">
        ☀️ Light Mode
    </button>

    <main class="login-container">
        <section class="login-card" aria-labelledby="pageTitle">

            <div class="login-icon" aria-hidden="true">🔐</div>

            <h1 id="pageTitle">Set Up Two-Factor Authentication</h1>

            <p class="login-subtitle">
                Add an extra layer of security before entering the Lost Island.
            </p>

            <!-- Explain how to add the Treasure Hunt account to Google Authenticator. -->
            <div class="setup-step">
                <p>
                    Open Google Authenticator and choose
                    <strong>Enter a setup key</strong>.
                </p>

                <p>
                    <strong>Account:</strong>
                    <?php echo htmlspecialchars($player["username"], ENT_QUOTES, "UTF-8"); ?>
                </p>
            </div>

            <!-- Display the temporary secret needed to configure the authenticator app. -->
            <p><strong>Your setup key:</strong></p>

            <div class="setup-key">
                <?php echo htmlspecialchars($secret, ENT_QUOTES, "UTF-8"); ?>
            </div>

            <p class="security-note">
                Keep this key private. Anyone with this key may be able to generate
                your authentication codes.
            </p>

            <!-- Open the generated QR-code URL in a separate browser tab. -->
            <a
                class="qr-link"
                href="<?php echo htmlspecialchars($qrCodeUrl, ENT_QUOTES, "UTF-8"); ?>"
                target="_blank"
                rel="noopener noreferrer"
            >
                Open QR code
            </a>

            <p>
                After adding the account to Google Authenticator, continue to
                verification to complete your setup.
            </p>

            <!-- Continue to the existing verification page. -->
            <a href="two_factor_verify.php" class="login-button">
                Continue to Verification →
            </a>

        </section>
    </main>

    <script>
        // Get the theme button and the page body.
        const themeToggle = document.getElementById("themeToggle");

        // Apply the selected theme and update the button label.
        function applyTheme(theme) {
            document.body.classList.toggle("light-mode", theme === "light");
            themeToggle.textContent =
                theme === "light" ? "🌙 Dark Mode" : "☀️ Light Mode";
        }

        // Restore the user's saved theme; use dark mode the first time.
        const savedTheme = localStorage.getItem("treasureTheme") || "dark";
        applyTheme(savedTheme);

        // Switch themes when the user clicks the button and save the choice.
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
