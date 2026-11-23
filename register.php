<?php
require_once "config/database.php";

$message = "";
$username = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $email === "" || $password === "") {
        $message = "Please fill in all fields.";
    } elseif (strlen($username) < 3 || strlen($username) > 20) {
        $message = "Username must be between 3 and 20 characters.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {
        $check = $pdo->prepare(
            "SELECT player_id FROM players WHERE username = ? OR email = ?"
        );
        $check->execute([$username, $email]);

        if ($check->fetch()) {
            $message = "Username or email already exists.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO players (username, email, password)
                 VALUES (?, ?, ?)"
            );
            $stmt->execute([$username, $email, $hashedPassword]);

            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Treasure Hunt</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Registration page: tropical island glass theme */
        body.register-page {
            min-height: 100vh;
            margin: 0;
            color: #f4f7fb;
            background:
                linear-gradient(135deg, rgba(5, 18, 37, 0.88), rgba(7, 35, 52, 0.76)),
                url("assets/images/login-background.png") center / cover fixed no-repeat;
            font-family: "Poppins", Arial, sans-serif;
        }

        .register-page .auth-container {
            min-height: 100vh;
            box-sizing: border-box;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 36px 18px;
        }

        .register-page .auth-card {
            width: 100%;
            max-width: 460px;
            box-sizing: border-box;
            padding: 38px 36px;
            border: 1px solid rgba(255, 198, 41, 0.38);
            border-radius: 22px;
            background: rgba(12, 31, 53, 0.82);
            -webkit-backdrop-filter: blur(16px);
            backdrop-filter: blur(16px);
            box-shadow: 0 22px 60px rgba(0, 0, 0, 0.42);
        }

        .register-page .auth-card h1 {
            margin: 0 0 10px;
            color: #ffc629;
            font-size: clamp(1.8rem, 5vw, 2.2rem);
            line-height: 1.2;
            text-align: center;
        }

        .register-page .auth-card > p:not(.error-message):not(.auth-link) {
            margin: 0 0 28px;
            color: #d2deeb;
            line-height: 1.6;
            text-align: center;
        }

        .register-page .auth-card form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .register-page .auth-card label {
            margin-top: 7px;
            color: #edf3fa;
            font-size: 0.92rem;
            font-weight: 600;
        }

        .register-page .auth-card input {
            width: 100%;
            min-height: 48px;
            box-sizing: border-box;
            padding: 12px 14px;
            border: 1px solid rgba(205, 221, 238, 0.25);
            border-radius: 10px;
            outline: none;
            background: rgba(3, 17, 33, 0.72);
            color: #fff;
            font: inherit;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .register-page .auth-card input::placeholder {
            color: #9eafc2;
        }

        .register-page .auth-card input:focus {
            border-color: #ffc629;
            box-shadow: 0 0 0 3px rgba(255, 198, 41, 0.15);
        }

        .register-page .auth-card button[type="submit"] {
            width: 100%;
            min-height: 49px;
            margin-top: 18px;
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

        .register-page .auth-card button[type="submit"]:hover {
            transform: translateY(-2px);
            filter: brightness(1.06);
        }

        .register-page .error-message {
            margin: 0 0 18px;
            padding: 11px 13px;
            border: 1px solid rgba(255, 110, 110, 0.45);
            border-radius: 9px;
            background: rgba(145, 34, 45, 0.25);
            color: #ffb8b8;
            text-align: center;
        }

        .register-page .auth-link {
            margin: 24px 0 0;
            color: #d2deeb;
            text-align: center;
            font-size: 0.92rem;
        }

        .register-page .auth-link a {
            color: #ffc629;
            font-weight: 700;
            text-decoration: none;
        }

        .register-page .auth-link a:hover {
            color: #ffe18a;
            text-decoration: underline;
        }

        @media (max-width: 520px) {
            .register-page .auth-container {
                padding: 20px 14px;
            }
            .register-page .auth-card {
                padding: 30px 22px;
                border-radius: 18px;
            }
        }
    </style>
</head>
<body class="register-page">
    <main class="auth-container">
        <div class="auth-card">
            <h1>Create Your Account</h1>
            <p>Join the adventure and discover the Lost Island!</p>

            <?php if ($message !== ""): ?>
                <p class="error-message">
                    <?php echo htmlspecialchars($message); ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Choose a username"
                    value="<?php echo htmlspecialchars($username); ?>"
                    minlength="3"
                    maxlength="20"
                    required
                >

                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your email"
                    value="<?php echo htmlspecialchars($email); ?>"
                    required
                >

                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="At least 8 characters"
                    minlength="8"
                    required
                >

                <button type="submit">Create Account</button>
            </form>

            <p class="auth-link">
                Already have an account?
                <a href="login.php">Login here</a>
            </p>
        </div>
    </main>
</body>
</html>
