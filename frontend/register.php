<?php
// ============================================================
// frontend/register.php — Registration Page
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_helpers.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/frontend/dashboard.php');
    exit;
}

$pageTitle = 'Create Account';
include '_header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1 class="auth-title">Join NoteShare 📚</h1>
        <p class="auth-subtitle">Create your free account and start sharing notes.</p>

        <?php renderFlash(); ?>

        <form id="registerForm" method="POST"
              action="<?= SITE_URL ?>/backend/auth.php?action=register" novalidate>

            <div class="form-group">
                <label class="form-label" for="name">Full Name</label>
                <input class="form-control" type="text" id="name" name="name"
                       placeholder="e.g. Anjali Sharma" required autocomplete="name">
            </div>

            <div class="form-group">
                <label class="form-label" for="email">Email Address</label>
                <input class="form-control" type="email" id="email" name="email"
                       placeholder="you@example.com" required autocomplete="email">
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input class="form-control" type="password" id="password" name="password"
                       placeholder="At least 6 characters" required autocomplete="new-password">
            </div>

            <div class="form-group">
                <label class="form-label" for="confirm_password">Confirm Password</label>
                <input class="form-control" type="password" id="confirm_password" name="confirm_password"
                       placeholder="Repeat your password" required autocomplete="new-password">
            </div>

            <div class="mt-2">
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                    Create Account →
                </button>
            </div>
        </form>

        <p class="text-center mt-2" style="font-size:0.88rem;color:var(--ink-muted);">
            Already have an account?
            <a href="<?= SITE_URL ?>/frontend/login.php" style="color:var(--accent);font-weight:600;">Sign in</a>
        </p>
    </div>
</div>

<?php include '_footer.php'; ?>
