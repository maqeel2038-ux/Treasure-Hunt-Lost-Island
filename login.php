<?php
// Start the session so login and two-factor authentication data can be stored.
session_start();

// Connect to the Treasure Hunt database.
require_once "config/database.php";

// Variables used to display validation and login messages.
$message = "";
$username = "";

// Process the login form only when it is submitted using POST.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Read and clean the submitted username/email and password.
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    // Make sure both login fields have been completed.
    if ($username === "" || $password === "") {

        $message = "Please enter your username and password.";

    } else {

        // Find the player using either their username or email address.
        $stmt = $pdo->prepare(
            "SELECT player_id, username, password,
                    two_factor_enabled, two_factor_secret
             FROM players
             WHERE username = ? OR email = ?"
        );

        $stmt->execute([$username, $username]);

        // Retrieve the matching player record from the database.
        $player = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify the submitted password against the securely hashed password.
        if ($player && password_verify($password, $player["password"])) {

            // Regenerate the session ID to help prevent session fixation.
            session_regenerate_id(true);

            // Remove any previous authenticated session information.
            unset($_SESSION["player_id"], $_SESSION["username"]);

            // Check whether this account already has two-factor authentication enabled.
            if (
                (int)$player["two_factor_enabled"] === 1 &&
                !empty($player["two_factor_secret"])
            ) {

                // Store temporary player details while the player completes 2FA login.
                $_SESSION["pending_2fa_player_id"] = $player["player_id"];
                $_SESSION["pending_2fa_username"] = $player["username"];

                // Redirect the player to the two-factor verification page.
                header("Location: two_factor_login.php");
                exit;

            } else {

                // Store temporary player details while the player sets up 2FA.
                $_SESSION["pending_setup_player_id"] = $player["player_id"];
                $_SESSION["pending_setup_username"] = $player["username"];

                // Redirect the player to the mandatory two-factor setup page.
                header("Location: two_factor_setup.php");
                exit;
            }

        } else {

            // Display a general error if the username/email or password is incorrect.
            $message = "Invalid username/email or password.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Treasure Hunt</title>

    <!-- Load the main stylesheet used by the Treasure Hunt project. -->
    <link rel="stylesheet" href="assets/css/style.css">

    <!-- Login page styling: tropical island background and glass-style card. -->
    <style>
        /* Set the scenic tropical background and the default login page appearance. */
        body.login-page {
            min-height: 100vh;
            margin: 0;
            color: #f4f7fb;
            background:
                linear-gradient(135deg, rgba(5, 18, 37, 0.78), rgba(7, 35, 52, 0.62)),
                url("assets/images/login-background.png") center / cover fixed no-repeat;
            font-family: "Poppins", Arial, sans-serif;
        }

        /* Position the light/dark theme button in the top-right corner. */
        .login-page .theme-toggle {
            position: fixed;
            top: 20px;
            right: 22px;
            z-index: 5;
            padding: 10px 15px;
            border: 1px solid rgba(255, 198, 41, 0.45);
            border-radius: 999px;
            background: rgba(9, 29, 49, 0.78);
            color: #ffc629;
            font: inherit;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            -webkit-backdrop-filter: blur(10px);
            backdrop-filter: blur(10px);
        }

        /* Centre the login card vertically and horizontally on the page. */
        .login-page .login-container {
            min-height: 100vh;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 78px 18px 34px;
        }

        /* Create the dark glass-style login panel with a gold border. */
        .login-page .login-card {
            width: 100%;
            max-width: 460px;
            box-sizing: border-box;
            padding: 36px;
            border: 1px solid rgba(255, 198, 41, 0.4);
            border-radius: 23px;
            background: rgba(12, 31, 53, 0.84);
            -webkit-backdrop-filter: blur(16px);
            backdrop-filter: blur(16px);
            box-shadow: 0 22px 60px rgba(0, 0, 0, 0.45);
            text-align: center;
        }

        /* Style the island emoji displayed above the welcome heading. */
        .login-page .login-icon {
            margin-bottom: 12px;
            font-size: 2.7rem;
        }

        /* Highlight the main welcome heading using the project's gold accent. */
        .login-page .login-card h1 {
            margin: 0 0 10px;
            color: #ffc629;
            font-size: clamp(1.65rem, 5vw, 2.1rem);
            line-height: 1.25;
        }

        /* Style the short message below the welcome heading. */
        .login-page .login-subtitle {
            margin: 0 0 25px;
            color: #d2deeb;
            line-height: 1.6;
        }

        /* Arrange the form fields in a clear vertical layout. */
        .login-page .login-card form {
            display: flex;
            flex-direction: column;
            gap: 10px;
            text-align: left;
        }

        /* Make the username and password labels clear and readable. */
        .login-page .login-card label {
            margin-top: 7px;
            color: #edf3fa;
            font-size: 0.92rem;
            font-weight: 600;
        }

        /* Give the login inputs a dark background and rounded glass-style edges. */
        .login-page .login-card input {
            width: 100%;
            min-height: 48px;
            box-sizing: border-box;
            padding: 12px 14px;
            border: 1px solid rgba(205, 221, 238, 0.25);
            border-radius: 10px;
            outline: none;
            background: rgba(3, 17, 33, 0.74);
            color: #fff;
            font: inherit;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        /* Use a softer text colour for input placeholder text. */
        .login-page .login-card input::placeholder {
            color: #9eafc2;
        }

        /* Highlight the input currently selected by the player. */
        .login-page .login-card input:focus {
            border-color: #ffc629;
            box-shadow: 0 0 0 3px rgba(255, 198, 41, 0.15);
        }

        /* Keep the password field and Show/Hide control in one row. */
        .login-page .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        /* Leave space inside the password field for the Show/Hide control. */
        .login-page .password-wrapper input {
            padding-right: 68px;
        }

        /* Position and style the password visibility control. */
        .login-page .password-toggle {
            position: absolute;
            right: 10px;
            padding: 6px 8px;
            border: 0;
            background: transparent;
            color: #ffc629;
            font: inherit;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
        }

        /* Style the main login button with a gold gradient. */
        .login-page .login-button {
            width: 100%;
            min-height: 50px;
            margin-top: 17px;
            padding: 12px 18px;
            border: 0;
            border-radius: 10px;
            background: linear-gradient(135deg, #ffd34f, #f4ad16);
            color: #17263b;
            font: inherit;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 8px 22px rgba(244, 173, 22, 0.2);
            transition: transform 0.2s ease, filter 0.2s ease;
        }

        /* Add a small hover effect to the login button. */
        .login-page .login-button:hover {
            transform: translateY(-2px);
            filter: brightness(1.06);
        }

        /* Style the success message shown after successful registration. */
        .login-page .success-message {
            margin: 0 0 18px;
            padding: 11px 13px;
            border: 1px solid rgba(91, 220, 151, 0.4);
            border-radius: 9px;
            background: rgba(24, 119, 75, 0.24);
            color: #a9f0c8;
            line-height: 1.5;
        }

        /* Style login validation and authentication error messages. */
        .login-page .error-message {
            margin: 0 0 18px;
            padding: 11px 13px;
            border: 1px solid rgba(255, 110, 110, 0.45);
            border-radius: 9px;
            background: rgba(145, 34, 45, 0.25);
            color: #ffb8b8;
            line-height: 1.5;
        }

        /* Separate the registration link from the login form. */
        .login-page .login-footer {
            margin-top: 25px;
            color: #d2deeb;
        }

        .login-page .login-footer p {
            margin: 0 0 6px;
        }

        /* Highlight the link to the registration page. */
        .login-page .login-footer a {
            color: #ffc629;
            font-weight: 700;
            text-decoration: none;
        }

        .login-page .login-footer a:hover {
            color: #ffe18a;
            text-decoration: underline;
        }

        /* Display the game name at the bottom of the login card. */
        .login-page .login-bottom {
            margin-top: 27px;
            padding-top: 16px;
            border-top: 1px solid rgba(205, 221, 238, 0.16);
            color: #9eafc2;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 2px;
        }

        /* Light mode keeps the same layout but changes the card and text colours. */
        .login-page.light-mode {
            background:
                linear-gradient(135deg, rgba(8, 28, 46, 0.42), rgba(12, 54, 67, 0.30)),
                url("assets/images/login-background.png") center / cover fixed no-repeat;
            color: #17263b;
        }

        .login-page.light-mode .login-card {
            border-color: rgba(255, 198, 41, 0.75);
            background: rgba(245, 249, 252, 0.91);
        }

        .login-page.light-mode .login-card h1 {
            color: #9a6500;
        }

        .login-page.light-mode .login-subtitle,
        .login-page.light-mode .login-footer {
            color: #40546a;
        }

        .login-page.light-mode .login-card label {
            color: #263b50;
        }

        .login-page.light-mode .login-card input {
            border-color: rgba(35, 62, 87, 0.2);
            background: rgba(255, 255, 255, 0.88);
            color: #17263b;
        }

        .login-page.light-mode .login-card input::placeholder {
            color: #718196;
        }

        .login-page.light-mode .login-bottom {
            border-top-color: rgba(35, 62, 87, 0.15);
            color: #687b8e;
        }

        .login-page.light-mode .theme-toggle {
            background: rgba(245, 249, 252, 0.9);
            color: #805500;
        }

        /* Adjust spacing and button position for smaller mobile screens. */
        @media (max-width: 520px) {
            .login-page .theme-toggle {
                top: 12px;
                right: 12px;
            }

            .login-page .login-container {
                padding: 68px 14px 22px;
            }

            .login-page .login-card {
                padding: 30px 22px;
                border-radius: 18px;
            }
        }
    </style>
</head>
<body class="login-page">

    <!-- Button that allows the player to switch between dark and light themes. -->
    <button type="button" class="theme-toggle" id="themeToggle">
        ☀️ Light Mode
    </button>

    <!-- Main login area containing the login card. -->
    <main class="login-container">

        <div class="login-card">

            <!-- Island icon used as a visual part of the game branding. -->
            <div class="login-icon">🏝️</div>

            <h1>Welcome Back, Explorer!</h1>

            <p class="login-subtitle">
                Your adventure is waiting. Continue your journey!
            </p>

            <!-- Show a confirmation message when the player arrives after registration. -->
            <?php if (isset($_GET["registered"])): ?>
                <div class="success-message">
                    Account created successfully! Please login.
                </div>
            <?php endif; ?>

            <!-- Show a login error when the submitted details are invalid. -->
            <?php if ($message !== ""): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Login form: accepts either the player's username or email address. -->
            <form method="POST" action="login.php">

                <label for="username">Username or Email</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Enter your username or email"
                    value="<?php echo htmlspecialchars($username); ?>"
                    autocomplete="username"
                    required
                >

                <label for="password">Password</label>

                <!-- Password wrapper contains the password input and its visibility button. -->
                <div class="password-wrapper">

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        id="passwordToggle"
                    >
                        Show
                    </button>

                </div>

                <!-- Submit the login details for server-side verification. -->
                <button type="submit" class="login-button">
                    Explore the Island →
                </button>

            </form>

            <!-- Link new players to the registration page. -->
            <div class="login-footer">
                <p>New explorer?</p>
                <a href="register.php">Create your account</a>
            </div>

            <!-- Game title displayed at the bottom of the login card. -->
            <div class="login-bottom">
                TREASURE HUNT: THE LOST ISLAND
            </div>

        </div>

    </main>

    <!-- JavaScript controls for theme switching and password visibility. -->
    <script>
        // Get the theme button, password button, and password input from the page.
        const themeToggle = document.getElementById("themeToggle");
        const passwordToggle = document.getElementById("passwordToggle");
        const passwordInput = document.getElementById("password");

        // Apply the selected theme to the login page.
        function applyTheme(theme) {
            document.body.classList.toggle("light-mode", theme === "light");

            // Update the button text to show the theme the player can switch to.
            themeToggle.textContent =
                theme === "light" ? "🌙 Dark Mode" : "☀️ Light Mode";
        }

        // Load the player's saved theme, or use dark mode when no preference exists.
        const savedTheme = localStorage.getItem("treasureTheme") || "dark";
        applyTheme(savedTheme);

        // Switch themes when the player clicks the theme button.
        themeToggle.addEventListener("click", function () {
            const newTheme = document.body.classList.contains("light-mode")
                ? "dark"
                : "light";

            // Save the selected theme so it is remembered on the next visit.
            localStorage.setItem("treasureTheme", newTheme);
            applyTheme(newTheme);
        });

        // Show or hide the password when the player clicks the password button.
        passwordToggle.addEventListener("click", function () {
            const isHidden = passwordInput.type === "password";

            passwordInput.type = isHidden ? "text" : "password";
            passwordToggle.textContent = isHidden ? "Hide" : "Show";
        });
    </script>

</body>
</html>
