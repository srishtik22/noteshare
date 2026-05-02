<?php
// ============================================================
// frontend/login.php — Login Page
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_helpers.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/frontend/dashboard.php');
    exit;
}

$pageTitle = 'Login';
include '_header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1 class="auth-title">Welcome back 👋</h1>
        <p class="auth-subtitle">Sign in to access your notes and dashboard.</p>

        <?php renderFlash(); ?>

        <form id="loginForm" method="POST" action="<?= SITE_URL ?>/backend/auth.php?action=login" novalidate>
            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input class="form-control" type="email" id="email" name="email"
                       placeholder="you@example.com" required autocomplete="email">
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password"
                       placeholder="Your password" required autocomplete="current-password">
            </div>
            <div class="mt-2">
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                    Sign In →
                </button>
            </div>
        </form>

        <p class="text-center mt-2" style="font-size:0.88rem;color:var(--ink-muted);">
            Don't have an account?
            <a href="<?= SITE_URL ?>/frontend/register.php" style="color:var(--accent);font-weight:600;">Register free</a>
        </p>

        <p class="text-center mt-1" style="font-size:0.8rem;color:var(--ink-muted);">
            Demo: <code>anjali@example.com</code> / <code>Password123</code>
        </p>
    </div>
</div>

<?php include '_footer.php'; ?>
