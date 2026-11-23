<?php
session_start();

require_once "config/database.php";
require_once "vendor/autoload.php";

// Allow only players who are completing the initial 2FA setup.
if (empty($_SESSION["pending_setup_player_id"])) {
    header("Location: login.php");
    exit;
}

if (empty($_SESSION["pending_2fa_secret"])) {
    header("Location: two_factor_setup.php");
    exit;
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $code = trim($_POST["code"] ?? "");
    $secret = $_SESSION["pending_2fa_secret"];
    $playerId = $_SESSION["pending_setup_player_id"];

    // A valid authenticator code must contain exactly six digits.
    if (!preg_match('/^\d{6}$/', $code)) {

        $message = "Please enter a valid 6-digit code.";

    } else {

        $google2fa = new \PragmaRX\Google2FA\Google2FA();

        if ($google2fa->verifyKey($secret, $code, 1)) {

            // Save the verified secret and enable 2FA for this player.
            $stmt = $pdo->prepare(
                "UPDATE players
                 SET two_factor_secret = ?,
                     two_factor_enabled = 1
                 WHERE player_id = ?"
            );

            $stmt->execute([$secret, $playerId]);

            // Create the authenticated session after successful verification.
            session_regenerate_id(true);

            $_SESSION["player_id"] = $playerId;
            $_SESSION["username"] = $_SESSION["pending_setup_username"];

            // Remove temporary setup data now that authentication is complete.
            unset(
                $_SESSION["pending_setup_player_id"],
                $_SESSION["pending_setup_username"],
                $_SESSION["pending_2fa_secret"]
            );

            header("Location: dashboard.php?2fa=enabled");
            exit;

        } else {

            $message = "Incorrect code. Please try again.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify 2FA | Treasure Hunt</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        /* Theme colours for this page. */
        body.login-page {
            --panel-bg: rgba(12, 35, 57, 0.90);
            --panel-border: rgba(255, 198, 41, 0.35);
            --main-text: #f4f7fb;
            --muted-text: #a9bbcc;
            --field-bg: rgba(255, 255, 255, 0.08);
            --gold: #ffc629;
            --shadow: 0 22px 60px rgba(0, 0, 0, 0.38);
            min-height: 100vh;
            margin: 0;
            color: var(--main-text);
            background:
                linear-gradient(rgba(3, 17, 31, 0.72), rgba(3, 17, 31, 0.86)),
                url("assets/images/login-background.png") center / cover fixed,
                #071a2d;
        }

        body.login-page.light-mode {
            --panel-bg: rgba(255, 255, 255, 0.93);
            --panel-border: rgba(173, 125, 0, 0.35);
            --main-text: #173047;
            --muted-text: #536a7d;
            --field-bg: rgba(15, 45, 68, 0.06);
            --gold: #a96f00;
            --shadow: 0 22px 60px rgba(25, 55, 75, 0.18);
            background:
                linear-gradient(rgba(232, 245, 247, 0.78), rgba(232, 245, 247, 0.88)),
                url("assets/images/login-background.png") center / cover fixed,
                #eaf3f5;
        }

        .login-container {
            min-height: 100vh;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 90px 20px 35px;
        }

        .login-card {
            width: min(100%, 470px);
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
            font-size: clamp(25px, 5vw, 33px);
            line-height: 1.2;
        }

        .login-subtitle {
            margin: 0 0 25px;
            color: var(--muted-text);
            line-height: 1.6;
            text-align: center;
        }

        .login-card label {
            display: block;
            margin-bottom: 9px;
            color: var(--main-text);
            font-weight: 700;
        }

        .login-card input {
            width: 100%;
            box-sizing: border-box;
            padding: 16px;
            border: 1px solid var(--panel-border);
            border-radius: 12px;
            outline: none;
            background: var(--field-bg);
            color: var(--main-text);
            font-size: 22px;
            letter-spacing: 8px;
            text-align: center;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .login-card input::placeholder {
            color: var(--muted-text);
            font-size: 14px;
            letter-spacing: 1px;
        }

        .login-card input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 3px rgba(255, 198, 41, 0.14);
        }

        .login-button {
            width: 100%;
            margin-top: 22px;
            padding: 15px 20px;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, #ffc629, #e99b13);
            color: #172333;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 9px 22px rgba(233, 155, 19, 0.25);
        }

        .error-message {
            margin-bottom: 18px;
            padding: 12px 14px;
            border: 1px solid rgba(239, 89, 89, 0.4);
            border-radius: 10px;
            background: rgba(239, 89, 89, 0.12);
            color: #ff8585;
            text-align: center;
        }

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
                padding: 28px 21px;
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

    <!-- Theme switch uses the same saved preference as the other pages. -->
    <button type="button" class="theme-toggle" id="themeToggle">
        ☀️ Light Mode
    </button>

    <main class="login-container">
        <section class="login-card">

            <div class="login-icon">🔐</div>

            <h1>Verify Your Authenticator</h1>

            <p class="login-subtitle">
                Enter the six-digit code displayed in Google Authenticator.
            </p>

            <?php if ($message !== ""): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, "UTF-8"); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="two_factor_verify.php">
                <label for="code">Authentication Code</label>

                <input
                    type="text"
                    id="code"
                    name="code"
                    placeholder="Enter 6-digit code"
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    autocomplete="one-time-code"
                    required
                >

                <button type="submit" class="login-button">
                    Verify and Enable 2FA →
                </button>
            </form>

        </section>
    </main>

    <script>
        // Load and save the selected theme for this page and other themed pages.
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
