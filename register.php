<?php
session_start();
require "pdo.php";

if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username  = trim($_POST['username']);
    $password  = trim($_POST['password']);
    $password2 = trim($_POST['password2']);

    if (empty($username) || empty($password) || empty($password2)) {
        $error = "Please fill in all fields.";
    } elseif (strlen($username) < 3) {
        $error = "Username must be at least 3 characters.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $password2) {
        $error = "Passwords do not match.";
    } else {
        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        if ($stmt->fetch()) {
            $error = "Username is already taken. Please choose another.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (:username, :password)");
            $stmt->execute(['username' => $username, 'password' => $hashed]);
            $success = "Account created! You can now log in.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Profile Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Barlow:wght@300;400;500;600;700&family=Barlow+Condensed:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:       #0d1117;
            --surface:  #161b22;
            --surface2: #1c2330;
            --border:   #30363d;
            --accent:   #e8a020;
            --accent2:  #f0c040;
            --blue:     #1f6feb;
            --red:      #da3633;
            --text:     #e6edf3;
            --muted:    #7d8590;
            --adult:    #3fb950;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Barlow', sans-serif;
            background-color: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background-image:
                radial-gradient(ellipse at 20% 20%, rgba(31,111,235,0.1) 0%, transparent 50%),
                radial-gradient(ellipse at 80% 80%, rgba(232,160,32,0.08) 0%, transparent 50%);
        }

        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(232,160,32,0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(232,160,32,0.03) 1px, transparent 1px);
            background-size: 48px 48px;
            pointer-events: none;
        }

        .login-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            max-width: 900px;
            width: 100%;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 32px 80px rgba(0,0,0,0.5);
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* LEFT PANEL */
        .left-panel {
            background: linear-gradient(160deg, #0f1923 0%, #141e2e 50%, #0d1117 100%);
            border-right: 1px solid var(--border);
            padding: 48px 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
        }

        .left-panel::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 280px; height: 280px;
            border: 40px solid rgba(232,160,32,0.06);
            border-radius: 50%;
        }

        .left-panel::after {
            content: '';
            position: absolute;
            bottom: -60px; left: -60px;
            width: 200px; height: 200px;
            border: 30px solid rgba(31,111,235,0.06);
            border-radius: 50%;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
        }

        .brand-hex {
            width: 44px; height: 44px;
            background: var(--accent);
            clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .brand-name {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 26px;
            letter-spacing: 4px;
        }
        .brand-name span { color: var(--accent); }

        .left-content { position: relative; }

        .left-tagline {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 48px;
            letter-spacing: 2px;
            line-height: 1.05;
            margin-bottom: 16px;
        }
        .left-tagline em { font-style: normal; color: var(--accent); }

        .left-desc {
            font-size: 14px;
            color: var(--muted);
            line-height: 1.7;
        }

        .left-features {
            position: relative;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 13px;
            color: var(--muted);
        }

        .feature-dot {
            width: 6px; height: 6px;
            background: var(--adult);
            border-radius: 50%;
            flex-shrink: 0;
        }

        /* RIGHT PANEL */
        .right-panel {
            padding: 48px 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-header { margin-bottom: 28px; }

        .login-eyebrow {
            font-size: 11px;
            color: var(--adult);
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .login-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 36px;
            letter-spacing: 4px;
        }

        .login-sub {
            font-size: 13px;
            color: var(--muted);
            margin-top: 4px;
        }

        /* TAB SWITCHER */
        .tab-switcher {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 4px;
            margin-bottom: 24px;
            gap: 4px;
        }

        .tab-btn {
            padding: 9px;
            border-radius: 6px;
            text-align: center;
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            text-decoration: none;
            transition: all 0.2s;
            color: var(--muted);
        }

        .tab-btn:hover { color: var(--text); }

        .tab-btn.active {
            background: var(--accent);
            color: var(--bg);
        }

        /* ALERTS */
        .alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 20px;
        }

        .alert-error {
            background: rgba(218,54,51,0.1);
            border: 1px solid rgba(218,54,51,0.3);
            color: #f85149;
        }

        .alert-success {
            background: rgba(63,185,80,0.1);
            border: 1px solid rgba(63,185,80,0.3);
            color: var(--adult);
        }

        .form-group { margin-bottom: 16px; }

        label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px 16px;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 6px;
            color: var(--text);
            font-family: 'Barlow', sans-serif;
            font-size: 15px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            -webkit-appearance: none;
        }

        input:focus {
            border-color: var(--adult);
            box-shadow: 0 0 0 3px rgba(63,185,80,0.12);
        }

        input::placeholder { color: #484f58; }

        .password-hint {
            font-size: 11px;
            color: #484f58;
            margin-top: 5px;
        }

        .btn-register {
            width: 100%;
            padding: 14px;
            background: var(--adult);
            color: var(--bg);
            border: none;
            border-radius: 8px;
            font-family: 'Bebas Neue', sans-serif;
            font-size: 22px;
            letter-spacing: 4px;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 8px;
        }

        .btn-register:hover {
            background: #52d467;
            transform: translateY(-2px);
            box-shadow: 0 6px 24px rgba(63,185,80,0.3);
        }

        .login-footer {
            margin-top: 20px;
            font-size: 12px;
            color: #484f58;
            text-align: center;
        }

        @media (max-width: 640px) {
            .login-wrapper { grid-template-columns: 1fr; }
            .left-panel { display: none; }
        }
    </style>
</head>
<body>

<div class="login-wrapper">

    <!-- LEFT PANEL -->
    <div class="left-panel">
        <div class="brand">
            <div class="brand-hex">⬡</div>
            <div class="brand-name">PROFILE<span>GEN</span></div>
        </div>
        <div class="left-content">
            <div class="left-tagline">Join the <em>Student</em> Directory</div>
            <p class="left-desc">Create your account and start building and managing student profiles in seconds.</p>
        </div>
        <div class="left-features">
            <div class="feature-item"><div class="feature-dot"></div>Free to create an account</div>
            <div class="feature-item"><div class="feature-dot"></div>Your profiles are private</div>
            <div class="feature-item"><div class="feature-dot"></div>Upload photos & bios</div>
            <div class="feature-item"><div class="feature-dot"></div>Access from any browser</div>
        </div>
    </div>

    <!-- RIGHT PANEL -->
    <div class="right-panel">
        <div class="login-header">
            <div class="login-eyebrow">Create Account</div>
            <div class="login-title">Register</div>
            <div class="login-sub">Fill in the details to get started.</div>
        </div>

        <!-- TAB SWITCHER -->
        <div class="tab-switcher">
            <a href="login.php" class="tab-btn">Login</a>
            <a href="register.php" class="tab-btn active">Register</a>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">⚠ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">✓ <?php echo htmlspecialchars($success); ?> <a href="login.php" style="color:inherit;font-weight:700;margin-left:4px;">Login now →</a></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" placeholder="Choose a username" required autocomplete="username"
                    value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                <div class="password-hint">Minimum 3 characters</div>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Create a password" required autocomplete="new-password">
                <div class="password-hint">Minimum 6 characters</div>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="password2" placeholder="Repeat your password" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn-register">Create Account →</button>
        </form>

        <div class="login-footer">Profile Generator &nbsp;·&nbsp; <?php echo date('Y'); ?></div>
    </div>

</div>

</body>
</html>