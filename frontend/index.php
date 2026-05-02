<?php
// ============================================================
// frontend/index.php — Home / Browse All Notes
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_helpers.php';

$pageTitle = 'Browse Notes';

// ---- Pagination & Filters ----------------------------------
$perPage  = 9;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $perPage;
$search   = trim($_GET['q']   ?? '');
$category = trim($_GET['cat'] ?? '');

$db     = getDB();
$params = [];
$where  = ['n.is_public = 1'];

if ($search !== '') {
    $where[]  = '(n.title LIKE ? OR n.description LIKE ? OR n.tags LIKE ?)';
    $like     = "%{$search}%";
    $params   = array_merge($params, [$like, $like, $like]);
}
if ($category !== '') {
    $where[]  = 'n.category = ?';
    $params[] = $category;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

// Total count
$cntStmt = $db->prepare("SELECT COUNT(*) FROM notes n $whereSql");
$cntStmt->execute($params);
$totalNotes = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalNotes / $perPage));

// Fetch notes
$params[] = $perPage;
$params[] = $offset;
$stmt = $db->prepare("
    SELECT n.*, u.name AS author_name,
           (SELECT COUNT(*) FROM likes l WHERE l.note_id = n.id) AS like_count
    FROM notes n
    JOIN users u ON u.id = n.user_id
    $whereSql
    ORDER BY n.created_at DESC
    LIMIT ? OFFSET ?
");
$stmt->execute($params);
$notes = $stmt->fetchAll();

// Categories for filter
$cats = getDB()->query("SELECT DISTINCT category FROM notes WHERE is_public=1 ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

include '_header.php';
?>

<?php if (!isLoggedIn()): ?>
<!-- Hero (shown only to guests) -->
<section class="hero">
    <p class="hero-eyebrow">📚 Your Study Companion</p>
    <h1>Share & Discover<br><em>Great Notes</em></h1>
    <p>Upload your notes, discover what others share, and ace your exams together.</p>
    <div class="hero-actions">
        <a href="<?= SITE_URL ?>/frontend/register.php" class="btn btn-primary">Get Started Free</a>
        <a href="#notes-section" class="btn btn-secondary">Browse Notes ↓</a>
    </div>
</section>
<?php endif; ?>

<!-- Search -->
<div class="search-section">
    <form class="search-form" method="GET" action="">
        <div class="search-input-wrap">
            <span class="icon">🔍</span>
            <input type="text" name="q" id="liveSearch"
                   placeholder="Search by title, keyword, or tag…"
                   value="<?= clean($search) ?>">
        </div>
        <select name="cat">
            <option value="">All Categories</option>
            <?php foreach ($cats as $cat): ?>
                <option value="<?= clean($cat) ?>" <?= $category===$cat ? 'selected' : '' ?>>
                    <?= clean($cat) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($search || $category): ?>
            <a href="<?= SITE_URL ?>/frontend/index.php" class="btn btn-outline">Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="container section" id="notes-section">
    <?php renderFlash(); ?>

    <!-- Results summary -->
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.5rem;flex-wrap:wrap;gap:0.5rem;">
        <p class="text-muted" style="font-size:0.88rem;">
            <?php if ($search || $category): ?>
                Found <strong><?= $totalNotes ?></strong> result<?= $totalNotes !== 1 ? 's' : '' ?>
                <?= $search ? "for \"" . clean($search) . "\"" : '' ?>
                <?= $category ? "in <em>" . clean($category) . "</em>" : '' ?>
            <?php else: ?>
                <strong><?= $totalNotes ?></strong> notes shared by the community
            <?php endif; ?>
        </p>
        <?php if (isLoggedIn()): ?>
            <a href="<?= SITE_URL ?>/frontend/upload.php" class="btn btn-primary btn-sm">+ Upload Note</a>
        <?php endif; ?>
    </div>

    <?php if (empty($notes)): ?>
        <div class="empty-state">
            <div class="icon">📂</div>
            <h3>No notes found</h3>
            <p>Try a different search term or category.</p>
            <?php if (isLoggedIn()): ?>
                <a href="<?= SITE_URL ?>/frontend/upload.php" class="btn btn-primary mt-2">Be the first to upload!</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="notes-grid">
            <?php foreach ($notes as $note): ?>
            <div class="note-col">
                <div class="note-card">
                    <div class="note-card-header">
                        <?= categoryBadge($note['category']) ?>
                        <div style="display:flex;align-items:flex-start;gap:0.5rem;">
                            <?= fileIcon($note['file_type']) ?>
                            <h3 class="note-card-title">
                                <a href="<?= SITE_URL ?>/frontend/note.php?id=<?= $note['id'] ?>">
                                    <?= clean($note['title']) ?>
                                </a>
                            </h3>
                        </div>
                        <?php if ($note['description']): ?>
                            <p class="note-card-desc"><?= clean($note['description']) ?></p>
                        <?php endif; ?>
                        <?php if ($note['tags']): ?>
                            <div class="tags">
                                <?php foreach (explode(',', $note['tags']) as $tag): ?>
                                    <?php $t = trim($tag); if($t): ?>
                                    <a href="?q=<?= urlencode($t) ?>" class="tag"><?= clean($t) ?></a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="note-card-meta">
                        <span>👤 <?= clean($note['author_name']) ?></span>
                        <span>⬇️ <?= $note['downloads'] ?></span>
                        <span>❤️ <?= $note['like_count'] ?></span>
                        <span>🕒 <?= timeAgo($note['created_at']) ?></span>
                    </div>
                    <div class="note-card-actions">
                        <a href="<?= SITE_URL ?>/frontend/note.php?id=<?= $note['id'] ?>"
                           class="btn btn-outline btn-sm">View</a>
                        <a href="<?= SITE_URL ?>/backend/notes.php?action=download&id=<?= $note['id'] ?>"
                           class="btn btn-success btn-sm">⬇ Download</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php
                    $qs = http_build_query(['q' => $search, 'cat' => $category, 'page' => $p]);
                ?>
                <a href="?<?= $qs ?>" class="page-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php include '_footer.php'; ?>
