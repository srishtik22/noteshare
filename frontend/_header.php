<?php
// ============================================================
// frontend/_header.php — Shared HTML Head + Navbar
// Include at top of every page AFTER requiring config files
// ============================================================

$currentFile = basename($_SERVER['PHP_SELF']);
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? clean($pageTitle) . ' — ' : '' ?><?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/frontend/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
</head>
<body>

<nav class="navbar">
    <a href="<?= SITE_URL ?>/frontend/index.php" class="navbar-brand">
        Note<span>Share</span>
    </a>
    <div class="navbar-links" id="navLinks">
        <a href="<?= SITE_URL ?>/frontend/index.php" <?= $currentFile==='index.php' ? 'style="color:#fff"' : '' ?>>Browse</a>
        <?php if (isLoggedIn()): ?>
            <a href="<?= SITE_URL ?>/frontend/dashboard.php" <?= $currentFile==='dashboard.php' ? 'style="color:#fff"' : '' ?>>Dashboard</a>
            <a href="<?= SITE_URL ?>/frontend/upload.php" class="btn-nav">+ Upload</a>
            <a href="<?= SITE_URL ?>/backend/auth.php?action=logout" style="opacity:0.6">Logout</a>
        <?php else: ?>
            <a href="<?= SITE_URL ?>/frontend/login.php">Login</a>
            <a href="<?= SITE_URL ?>/frontend/register.php" class="btn-nav">Sign Up</a>
        <?php endif; ?>
    </div>
    <button class="hamburger" id="hamburger" aria-label="Menu">
        <span></span><span></span><span></span>
    </button>
</nav>
