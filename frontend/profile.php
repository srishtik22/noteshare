<?php
// ============================================================
// frontend/profile.php — User Profile (Bonus)
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_helpers.php';
requireLogin();

$userId = $_SESSION['user_id'];
$db     = getDB();

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(post('name'));
    $bio  = trim(post('bio'));
    $errors = [];

    if (strlen($name) < 2) $errors[] = 'Name must be at least 2 characters.';

    // Password change (optional)
    $currentPass = post('current_password');
    $newPass     = post('new_password');
    $confirmPass = post('confirm_password');

    if (!empty($newPass)) {
        $userRow = $db->prepare('SELECT password FROM users WHERE id=?');
        $userRow->execute([$userId]);
        $pw = $userRow->fetchColumn();
        if (!password_verify($currentPass, $pw)) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($newPass) < 6) {
            $errors[] = 'New password must be at least 6 characters.';
        } elseif ($newPass !== $confirmPass) {
            $errors[] = 'New passwords do not match.';
        }
    }

    if (empty($errors)) {
        if (!empty($newPass)) {
            $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
            $db->prepare('UPDATE users SET name=?, bio=?, password=? WHERE id=?')
               ->execute([$name, $bio, $hash, $userId]);
        } else {
            $db->prepare('UPDATE users SET name=?, bio=? WHERE id=?')
               ->execute([$name, $bio, $userId]);
        }
        // Update session
        $_SESSION['user']['name'] = $name;
        setFlash('success', 'Profile updated successfully!');
        header('Location: ' . SITE_URL . '/frontend/profile.php');
        exit;
    } else {
        setFlash('error', implode(' ', $errors));
    }
}

// Fetch profile
$userStmt = $db->prepare('SELECT * FROM users WHERE id=?');
$userStmt->execute([$userId]);
$profile = $userStmt->fetch();

// Stats
$stats = $db->prepare("
    SELECT
        COUNT(*)                              AS total_notes,
        COALESCE(SUM(n.downloads), 0)        AS total_downloads,
        (SELECT COUNT(*) FROM likes l
         JOIN notes n2 ON n2.id = l.note_id
         WHERE n2.user_id = ?)               AS total_likes
    FROM notes n WHERE n.user_id = ?
");
$stats->execute([$userId, $userId]);
$s = $stats->fetch();

$pageTitle = 'My Profile';
include '_header.php';
?>

<div class="container" style="max-width:700px;">
    <div class="page-header">
        <h1>My Profile 👤</h1>
        <p>Manage your account details and password.</p>
    </div>

    <?php renderFlash(); ?>

    <!-- Stats -->
    <div class="dashboard-stats" style="margin-bottom:2rem;">
        <div class="stat-card">
            <div class="stat-number"><?= $s['total_notes'] ?></div>
            <div class="stat-label">Notes Shared</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $s['total_downloads'] ?></div>
            <div class="stat-label">Total Downloads</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $s['total_likes'] ?></div>
            <div class="stat-label">Likes Received</div>
        </div>
    </div>

    <div style="background:#fff;border-radius:18px;border:1px solid var(--border);padding:2rem;">
        <form method="POST">
            <h2 style="font-family:var(--font-display);font-size:1.2rem;margin-bottom:1.5rem;">Account Info</h2>

            <div class="form-group">
                <label class="form-label" for="name">Full Name</label>
                <input class="form-control" type="text" id="name" name="name"
                       value="<?= clean($profile['name']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Email</label>
                <input class="form-control" type="email" value="<?= clean($profile['email']) ?>"
                       disabled style="opacity:0.6;cursor:not-allowed;">
                <p class="form-hint">Email cannot be changed.</p>
            </div>

            <div class="form-group">
                <label class="form-label" for="bio">Bio</label>
                <textarea class="form-control" id="bio" name="bio"
                          placeholder="Tell the community a bit about yourself…"><?= clean($profile['bio'] ?? '') ?></textarea>
            </div>

            <hr style="border:none;border-top:1px solid var(--border);margin:1.5rem 0;">
            <h2 style="font-family:var(--font-display);font-size:1.2rem;margin-bottom:1.5rem;">Change Password <small style="font-size:0.8rem;font-weight:400;color:var(--ink-muted)">(optional)</small></h2>

            <div class="form-group">
                <label class="form-label" for="current_password">Current Password</label>
                <input class="form-control" type="password" id="current_password" name="current_password"
                       autocomplete="current-password">
            </div>
            <div class="form-group">
                <label class="form-label" for="new_password">New Password</label>
                <input class="form-control" type="password" id="new_password" name="new_password"
                       autocomplete="new-password">
            </div>
            <div class="form-group">
                <label class="form-label" for="confirm_password">Confirm New Password</label>
                <input class="form-control" type="password" id="confirm_password" name="confirm_password"
                       autocomplete="new-password">
            </div>

            <div style="display:flex;gap:1rem;justify-content:flex-end;margin-top:1.5rem;">
                <a href="<?= SITE_URL ?>/frontend/dashboard.php" class="btn btn-outline">Back to Dashboard</a>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>

    <div style="margin-top:1rem;text-align:center;">
        <p style="font-size:0.82rem;color:var(--ink-muted);">
            Member since <?= date('F Y', strtotime($profile['created_at'])) ?>
        </p>
        <a href="<?= SITE_URL ?>/backend/auth.php?action=logout"
           style="color:var(--error);font-size:0.85rem;font-weight:500;">Sign out of account</a>
    </div>
</div>

<?php include '_footer.php'; ?>
