<?php
// ============================================================
// frontend/dashboard.php — User Dashboard
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_helpers.php';
requireLogin();

$pageTitle = 'Dashboard';
$userId    = $_SESSION['user_id'];
$db        = getDB();

// Fetch user's notes
$stmt = $db->prepare("
    SELECT n.*,
           (SELECT COUNT(*) FROM likes   l WHERE l.note_id = n.id) AS like_count,
           (SELECT COUNT(*) FROM comments c WHERE c.note_id = n.id) AS comment_count
    FROM notes n WHERE n.user_id = ?
    ORDER BY n.created_at DESC
");
$stmt->execute([$userId]);
$notes = $stmt->fetchAll();

// Stats
$totalUploads   = count($notes);
$totalDownloads = array_sum(array_column($notes, 'downloads'));
$totalLikes     = array_sum(array_column($notes, 'like_count'));
$totalComments  = array_sum(array_column($notes, 'comment_count'));

$user = currentUser();
include '_header.php';
?>

<div class="container">
    <?php renderFlash(); ?>

    <div class="page-header">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:1rem;">
            <div>
                <h1>Welcome, <?= clean($user['name']) ?> 👋</h1>
                <p>Manage your shared notes and see how they're performing.</p>
            </div>
            <a href="<?= SITE_URL ?>/frontend/upload.php" class="btn btn-primary">+ Upload New Note</a>
        </div>
    </div>

    <!-- Stats -->
    <div class="dashboard-stats">
        <div class="stat-card">
            <div class="stat-number"><?= $totalUploads ?></div>
            <div class="stat-label">Notes Shared</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $totalDownloads ?></div>
            <div class="stat-label">Total Downloads</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $totalLikes ?></div>
            <div class="stat-label">Likes Received</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $totalComments ?></div>
            <div class="stat-label">Comments</div>
        </div>
    </div>

    <?php if (empty($notes)): ?>
        <div class="empty-state">
            <div class="icon">📝</div>
            <h3>No notes uploaded yet</h3>
            <p>Start contributing to the community by uploading your first note!</p>
            <a href="<?= SITE_URL ?>/frontend/upload.php" class="btn btn-primary mt-2">Upload Your First Note</a>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>File</th>
                        <th>⬇</th>
                        <th>❤</th>
                        <th>Uploaded</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notes as $note): ?>
                    <tr>
                        <td>
                            <a href="<?= SITE_URL ?>/frontend/note.php?id=<?= $note['id'] ?>"
                               style="font-weight:600;color:var(--accent);">
                                <?= clean($note['title']) ?>
                            </a>
                        </td>
                        <td><?= categoryBadge($note['category']) ?></td>
                        <td>
                            <?= fileIcon($note['file_type']) ?>
                            <small style="color:var(--ink-muted);"><?= formatBytes($note['file_size']) ?></small>
                        </td>
                        <td><?= $note['downloads'] ?></td>
                        <td><?= $note['like_count'] ?></td>
                        <td style="color:var(--ink-muted);font-size:0.82rem;"><?= timeAgo($note['created_at']) ?></td>
                        <td>
                            <div class="actions">
                                <a href="<?= SITE_URL ?>/frontend/edit.php?id=<?= $note['id'] ?>"
                                   class="btn btn-outline btn-sm">Edit</a>
                                <a href="<?= SITE_URL ?>/backend/notes.php?action=download&id=<?= $note['id'] ?>"
                                   class="btn btn-success btn-sm">⬇</a>
                                <form class="delete-form" method="POST"
                                      action="<?= SITE_URL ?>/backend/notes.php?action=delete">
                                    <input type="hidden" name="note_id" value="<?= $note['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include '_footer.php'; ?>
