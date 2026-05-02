<?php
// ============================================================
// frontend/edit.php — Edit a Note
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_helpers.php';
requireLogin();

$noteId = (int)($_GET['id'] ?? 0);
$userId = $_SESSION['user_id'];
$db     = getDB();

// Fetch note and verify ownership
$stmt = $db->prepare('SELECT * FROM notes WHERE id = ? AND user_id = ?');
$stmt->execute([$noteId, $userId]);
$note = $stmt->fetch();

if (!$note) {
    setFlash('error', 'Note not found or you do not have permission to edit it.');
    header('Location: ' . SITE_URL . '/frontend/dashboard.php');
    exit;
}

$pageTitle = 'Edit Note';
include '_header.php';
?>

<div class="container" style="max-width:700px;">
    <div class="page-header">
        <h1>Edit Note ✏️</h1>
        <p>Update the details of your note. The file cannot be replaced — delete and re-upload if needed.</p>
    </div>

    <?php renderFlash(); ?>

    <div style="background:#fff;border-radius:18px;border:1px solid var(--border);padding:2rem;">
        <form method="POST" action="<?= SITE_URL ?>/backend/notes.php?action=edit">
            <input type="hidden" name="note_id" value="<?= $note['id'] ?>">

            <div class="form-group">
                <label class="form-label">Current File</label>
                <div style="display:flex;align-items:center;gap:0.5rem;padding:0.7rem 1rem;background:var(--paper);border-radius:var(--radius);border:1px solid var(--border);">
                    <?= fileIcon($note['file_type']) ?>
                    <span style="font-size:0.88rem;"><?= clean($note['file_name']) ?></span>
                    <span style="font-size:0.78rem;color:var(--ink-muted);margin-left:auto;"><?= formatBytes($note['file_size']) ?></span>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="title">Title *</label>
                <input class="form-control" type="text" id="title" name="title"
                       value="<?= clean($note['title']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Description</label>
                <textarea class="form-control" id="description" name="description"><?= clean($note['description']) ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label" for="category">Category *</label>
                <select class="form-control" id="category" name="category" required>
                    <?php foreach (getCategories() as $cat): ?>
                        <option value="<?= clean($cat) ?>"
                                <?= $note['category'] === $cat ? 'selected' : '' ?>>
                            <?= clean($cat) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="tags">Tags</label>
                <input class="form-control" type="text" id="tags" name="tags"
                       value="<?= clean($note['tags'] ?? '') ?>"
                       placeholder="Comma-separated keywords">
            </div>

            <div style="display:flex;gap:1rem;justify-content:flex-end;margin-top:1.5rem;">
                <a href="<?= SITE_URL ?>/frontend/dashboard.php" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<?php include '_footer.php'; ?>
