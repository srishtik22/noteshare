<?php
// ============================================================
// frontend/note.php — Note Detail Page
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_helpers.php';

$noteId = (int)($_GET['id'] ?? 0);
$db     = getDB();

// Fetch note
$stmt = $db->prepare("
    SELECT n.*, u.name AS author_name, u.email AS author_email
    FROM notes n
    JOIN users u ON u.id = n.user_id
    WHERE n.id = ? AND n.is_public = 1
");
$stmt->execute([$noteId]);
$note = $stmt->fetch();

if (!$note) {
    header('Location: ' . SITE_URL . '/frontend/index.php');
    exit;
}

// Like count & user like status
$likeStmt = $db->prepare('SELECT COUNT(*) FROM likes WHERE note_id = ?');
$likeStmt->execute([$noteId]);
$likeCount = (int)$likeStmt->fetchColumn();

$userLiked = false;
if (isLoggedIn()) {
    $chk = $db->prepare('SELECT id FROM likes WHERE note_id=? AND user_id=?');
    $chk->execute([$noteId, $_SESSION['user_id']]);
    $userLiked = (bool)$chk->fetch();
}

// Comments
$cmtStmt = $db->prepare("
    SELECT c.*, u.name AS author_name
    FROM comments c JOIN users u ON u.id = c.user_id
    WHERE c.note_id = ?
    ORDER BY c.created_at DESC
");
$cmtStmt->execute([$noteId]);
$comments = $cmtStmt->fetchAll();

// Related notes (same category, exclude self)
$relStmt = $db->prepare("
    SELECT n.id, n.title, n.file_type, u.name AS author_name
    FROM notes n JOIN users u ON u.id = n.user_id
    WHERE n.category = ? AND n.id != ? AND n.is_public = 1
    ORDER BY n.downloads DESC LIMIT 5
");
$relStmt->execute([$note['category'], $noteId]);
$related = $relStmt->fetchAll();

$isOwner = isLoggedIn() && $_SESSION['user_id'] === $note['user_id'];
$pageTitle = $note['title'];
include '_header.php';
?>

<div class="container">
    <?php renderFlash(); ?>

    <div class="note-detail">
        <!-- Main Content -->
        <div>
            <div class="note-detail-main">
                <?= categoryBadge($note['category']) ?>
                <h1 class="note-title"><?= clean($note['title']) ?></h1>

                <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1.5rem;font-size:0.85rem;color:var(--ink-muted);">
                    <span>👤 <strong><?= clean($note['author_name']) ?></strong></span>
                    <span>⬇️ <?= $note['downloads'] ?> downloads</span>
                    <span>🕒 <?= timeAgo($note['created_at']) ?></span>
                    <?= fileIcon($note['file_type']) ?>
                    <span><?= formatBytes($note['file_size']) ?></span>
                </div>

                <?php if ($note['description']): ?>
                <p class="note-description"><?= nl2br(clean($note['description'])) ?></p>
                <?php endif; ?>

                <?php if ($note['tags']): ?>
                <div class="tags" style="margin-top:1.2rem;">
                    <?php foreach (explode(',', $note['tags']) as $tag): ?>
                        <?php $t = trim($tag); if($t): ?>
                        <a href="<?= SITE_URL ?>/frontend/index.php?q=<?= urlencode($t) ?>" class="tag"><?= clean($t) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Actions -->
                <div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-top:2rem;padding-top:1.5rem;border-top:1px solid var(--paper-2);">
                    <a href="<?= SITE_URL ?>/backend/notes.php?action=download&id=<?= $noteId ?>"
                       class="btn btn-primary">⬇ Download Note</a>

                    <?php if (isLoggedIn()): ?>
                    <button class="like-btn <?= $userLiked ? 'liked' : '' ?>"
                            id="likeBtn"
                            data-note-id="<?= $noteId ?>"
                            data-site-url="<?= SITE_URL ?>">
                        <span class="heart"><?= $userLiked ? '❤️' : '🤍' ?></span>
                        <span id="likeCount"><?= $likeCount ?></span> Likes
                    </button>
                    <?php else: ?>
                    <span style="font-size:0.85rem;color:var(--ink-muted);align-self:center;">
                        <a href="<?= SITE_URL ?>/frontend/login.php" style="color:var(--accent);">Log in</a> to like
                    </span>
                    <?php endif; ?>

                    <?php if ($isOwner): ?>
                    <a href="<?= SITE_URL ?>/frontend/edit.php?id=<?= $noteId ?>"
                       class="btn btn-outline">✏️ Edit</a>
                    <form class="delete-form" method="POST"
                          action="<?= SITE_URL ?>/backend/notes.php?action=delete">
                        <input type="hidden" name="note_id" value="<?= $noteId ?>">
                        <button type="submit" class="btn btn-danger">🗑 Delete</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Comments Section -->
            <div class="note-detail-main" style="margin-top:1.5rem;">
                <h2 style="font-family:var(--font-display);font-size:1.2rem;margin-bottom:1rem;">
                    💬 Comments (<?= count($comments) ?>)
                </h2>

                <?php if (isLoggedIn()): ?>
                <form method="POST" action="<?= SITE_URL ?>/backend/notes.php?action=comment">
                    <input type="hidden" name="note_id" value="<?= $noteId ?>">
                    <div class="form-group">
                        <textarea class="form-control" name="content" rows="2"
                                  placeholder="Add a comment…" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-outline btn-sm">Post Comment</button>
                </form>
                <?php else: ?>
                <p style="font-size:0.88rem;color:var(--ink-muted);">
                    <a href="<?= SITE_URL ?>/frontend/login.php" style="color:var(--accent);">Log in</a> to comment.
                </p>
                <?php endif; ?>

                <?php if (!empty($comments)): ?>
                <div class="comments-list" style="margin-top:1.2rem;">
                    <?php foreach ($comments as $c): ?>
                    <div class="comment">
                        <div style="display:flex;justify-content:space-between;margin-bottom:0.3rem;">
                            <span class="comment-author">👤 <?= clean($c['author_name']) ?></span>
                            <span class="comment-date"><?= timeAgo($c['created_at']) ?></span>
                        </div>
                        <p><?= nl2br(clean($c['content'])) ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="note-detail-sidebar">
            <div class="sidebar-card">
                <h3>📋 File Details</h3>
                <div class="detail-meta">
                    <div class="detail-meta-item">
                        <span>Type</span>
                        <span><?= strtoupper(clean($note['file_type'])) ?></span>
                    </div>
                    <div class="detail-meta-item">
                        <span>Size</span>
                        <span><?= formatBytes($note['file_size']) ?></span>
                    </div>
                    <div class="detail-meta-item">
                        <span>Downloads</span>
                        <span><?= $note['downloads'] ?></span>
                    </div>
                    <div class="detail-meta-item">
                        <span>Likes</span>
                        <span id="likeCount2"><?= $likeCount ?></span>
                    </div>
                    <div class="detail-meta-item">
                        <span>Uploaded</span>
                        <span><?= date('d M Y', strtotime($note['created_at'])) ?></span>
                    </div>
                </div>
                <div style="margin-top:1.2rem;">
                    <a href="<?= SITE_URL ?>/backend/notes.php?action=download&id=<?= $noteId ?>"
                       class="btn btn-primary" style="width:100%;justify-content:center;">
                        ⬇ Download
                    </a>
                </div>
            </div>

            <?php if (!empty($related)): ?>
            <div class="sidebar-card">
                <h3>📚 Related Notes</h3>
                <div style="display:flex;flex-direction:column;gap:0.7rem;">
                    <?php foreach ($related as $r): ?>
                    <a href="<?= SITE_URL ?>/frontend/note.php?id=<?= $r['id'] ?>"
                       style="display:flex;align-items:center;gap:0.5rem;font-size:0.88rem;color:var(--ink);padding:0.5rem;border-radius:8px;transition:background var(--transition);"
                       onmouseover="this.style.background='var(--paper)'"
                       onmouseout="this.style.background=''">
                        <?= fileIcon($r['file_type']) ?>
                        <div>
                            <div style="font-weight:500;line-height:1.3;"><?= clean($r['title']) ?></div>
                            <div style="font-size:0.75rem;color:var(--ink-muted);"><?= clean($r['author_name']) ?></div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '_footer.php'; ?>
