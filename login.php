<?php
require_once __DIR__ . '/auth.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } elseif (login($username, $password)) {
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid credentials.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | HRMIS</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <header class="login-header">
        <div class="login-header__inner">
            <div class="login-header__brand">
                <span class="login-header__brand-mark">CHRMIS</span>
                <span class="login-header__text">Schools Division of Sulu</span>
            </div>
            <div class="login-header__meta">Division Personnel Portal</div>
        </div>
    </header>
    <div class="login-shell">
        <div class="login-hero">
            <div class="login-hero__content">
                <div class="login-hero__intro">
                    <div class="login-hero__logos">
                        <img src="assets/img/logo-left.png" alt="Left logo">
                        <img src="assets/img/logo-right.png" alt="Right logo">
                    </div>
                    <div class="login-hero__eyebrow">Official Personnel Portal</div>
                    <h1 class="login-hero__title">Comprehensive Human Resource Management Information System</h1>
                    <p class="login-hero__text">
                        A secured workspace for employee records, service information, reports, and division-wide administrative activity.
                    </p>
                </div>
            </div>
        </div>
        <div class="login-card">
            <div class="login-card__header">
                <div class="login-card__header-top">
                    <p class="login-card__eyebrow">Secure Login</p>
                    <span class="login-card__seal">Authorized Use</span>
                </div>
                <h1 class="login-card__title">Sign in to CHRMIS</h1>
                <p class="login-card__subtitle">Use your registered credentials to continue to the personnel management dashboard.</p>
            </div>
            <?php if ($error): ?>
                <div class="alert alert--error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="post" data-validate="basic">
                <?php echo csrf_input(); ?>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="email" autocapitalize="off" autocorrect="off" spellcheck="false" data-no-uppercase="1" data-required placeholder="name@domain.com">
                </div>
                <div class="field field--password login-card__field">
                    <label for="password">Password</label>
                    <div class="password-field">
                        <input id="password" name="password" type="password" autocomplete="current-password" autocapitalize="off" autocorrect="off" spellcheck="false" data-no-uppercase="1" data-required placeholder="••••••••">
                        <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password">
                            Show
                        </button>
                    </div>
                </div>
                <div class="login-card__note">
                    <span class="login-card__note-icon" aria-hidden="true">i</span>
                    <p class="login-card__note-text">Use your official email account and current password to access the system.</p>
                </div>
                <div class="login-card__actions">
                    <button type="submit" class="btn login-card__submit">Sign In</button>
                </div>
            </form>
        </div>
    </div>
    <?php include __DIR__ . '/includes/footer.php'; ?>
