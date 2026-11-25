<?php
session_start();
require_once 'config/db.php';

$errors = [];
$full_name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';

    // Criterion 1: Required fields check
    if ($full_name === '') {
        $errors[] = 'Full name is required.';
    }

    // Criterion 2: Validate email format and check if already registered
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'This email address is already registered.';
        }
    }

    // Criterion 3: Enforce password strength (minimum 8 characters + letter & number)
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one letter and one number.';
    }

    // Criterion 4: Save user to database and redirect to login page
    if (empty($errors)) {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $default_role_id = 1; // Default: Student Commuter

        $insert = $pdo->prepare(
            'INSERT INTO users (role_id, full_name, email, password_hash, created_at) 
             VALUES (?, ?, ?, ?, NOW())'
        );
        $insert->execute([$default_role_id, $full_name, $email, $password_hash]);

        $_SESSION['flash_success'] = 'Account created successfully! Please sign in.';
        header('Location: login.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account — DetourDash</title>
    <style>
        :root {
            --bg-dark: #163828;
            --bg-dark-accent: #1F4A36;
            --accent-orange: #D96B27;
            --text-main: #111827;
            --text-muted: #6B7280;
            --border-color: #E5E7EB;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
        body { display: flex; min-height: 100vh; background: #FFFFFF; color: var(--text-main); }

        /* Left Brand Panel (Matches Figma UI/UX) */
        .brand-panel {
            flex: 1;
            background-color: var(--bg-dark);
            background-image:
                linear-gradient(15deg, transparent 42%, var(--bg-dark-accent) 42%, var(--bg-dark-accent) 48%, transparent 48%),
                linear-gradient(105deg, transparent 58%, var(--bg-dark-accent) 58%, var(--bg-dark-accent) 64%, transparent 64%);
            color: #FFFFFF;
            padding: 3rem 4rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .logo { display: flex; align-items: center; gap: 0.65rem; font-weight: 700; font-size: 1.25rem; }
        .logo-badge {
            width: 34px; height: 34px; background: #FFFFFF; color: var(--bg-dark);
            border-radius: 8px; display: grid; place-items: center; font-weight: 800;
        }
        .logo span { color: var(--accent-orange); }
        .hero-copy { max-width: 440px; margin: auto 0; }
        .eyebrow { font-size: 0.75rem; letter-spacing: 0.12em; text-transform: uppercase; color: #9CA3AF; margin-bottom: 1rem; }
        .hero-copy h1 { font-size: 2.75rem; line-height: 1.15; margin-bottom: 1.25rem; font-weight: 700; }
        .hero-copy p { font-size: 1rem; line-height: 1.6; color: #D1D5DB; }

        /* Right Form Panel */
        .form-panel {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2.5rem;
        }
        .form-container { width: 100%; max-width: 400px; }
        .form-eyebrow { font-size: 0.72rem; font-weight: 700; letter-spacing: 0.1em; color: var(--accent-orange); text-transform: uppercase; margin-bottom: 0.5rem; }
        .form-container h2 { font-size: 1.85rem; font-weight: 700; margin-bottom: 0.4rem; }
        .subtitle { font-size: 0.92rem; color: var(--text-muted); margin-bottom: 1.75rem; }

        .alert-error {
            background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B;
            padding: 0.85rem 1rem; border-radius: 8px; font-size: 0.85rem; margin-bottom: 1.25rem;
        }
        .alert-error ul { margin-left: 1.1rem; }

        .form-group { margin-bottom: 1.15rem; }
        label { display: block; font-size: 0.82rem; font-weight: 600; margin-bottom: 0.4rem; color: #374151; }
        input {
            width: 100%; padding: 0.75rem 0.9rem; border: 1px solid var(--border-color);
            border-radius: 8px; font-size: 0.92rem; outline: none; transition: border-color 0.2s;
        }
        input:focus { border-color: var(--bg-dark); }
        .hint { font-size: 0.76rem; color: var(--text-muted); margin-top: 0.35rem; }

        .btn-submit {
            width: 100%; padding: 0.85rem; margin-top: 0.5rem; background: var(--bg-dark);
            color: #FFFFFF; border: none; border-radius: 8px; font-size: 0.95rem;
            font-weight: 600; cursor: pointer; transition: background 0.2s;
        }
        .btn-submit:hover { background: var(--bg-dark-accent); }
        .auth-footer { text-align: center; margin-top: 1.5rem; font-size: 0.85rem; color: var(--text-muted); }
        .auth-footer a { color: var(--text-main); font-weight: 600; text-decoration: none; }
        .auth-footer a:hover { text-decoration: underline; }

        @media (max-width: 860px) {
            body { flex-direction: column; }
            .brand-panel { padding: 2rem; }
            .hero-copy { margin: 2rem 0 0; }
            .hero-copy h1 { font-size: 2rem; }
        }
    </style>
</head>
<body>

<section class="brand-panel">
    <div class="logo">
        <div class="logo-badge">D</div>
        <div>Detour<span>Dash</span></div>
    </div>
    <div class="hero-copy">
        <div class="eyebrow">Navigate Smarter</div>
        <h1>Move through the city with confidence.</h1>
        <p>Real-time roadwork alerts, dependable detours, and accurate delay estimates for every commute.</p>
    </div>
    <div style="font-size: 0.78rem; color: #9CA3AF;">City of Dasmariñas, Cavite</div>
</section>

<section class="form-panel">
    <div class="form-container">
        <div class="form-eyebrow">Get Started</div>
        <h2>Create your account</h2>
        <p class="subtitle">Join commuters navigating Dasmariñas better.</p>

        <?php if (!empty($errors)): ?>
            <div class="alert-error" role="alert">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" id="registerForm" novalidate>
            <div class="form-group">
                <label for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name" placeholder="Juan Dela Cruz"
                       value="<?= htmlspecialchars($full_name) ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" placeholder="you@example.com"
                       value="<?= htmlspecialchars($email) ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="At least 8 characters"
                       minlength="8" required>
                <div class="hint" id="pwHint">Must be at least 8 characters with letters and numbers.</div>
            </div>

            <button type="submit" class="btn-submit">Create account &rarr;</button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="login.php">Sign in</a>
        </div>
    </div>
</section>

<script>
document.getElementById('registerForm').addEventListener('submit', function (e) {
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!emailRegex.test(email)) {
        e.preventDefault();
        alert('Please enter a valid email address.');
        return;
    }
    if (password.length < 8 || !/[A-Za-z]/.test(password) || !/[0-9]/.test(password)) {
        e.preventDefault();
        alert('Password must be at least 8 characters long and include both letters and numbers.');
    }
});
</script>

</body>
</html>