<?php
// ============================================================
// frontend/upload.php — Upload a Note
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_helpers.php';
requireLogin();

$pageTitle = 'Upload Note';
include '_header.php';
?>

<div class="container" style="max-width: 700px;">
    <div class="page-header">
        <h1>Upload a Note 📤</h1>
        <p>Share your knowledge with fellow students. Accepted formats: PDF, DOC, DOCX, PPT, PPTX, JPG, PNG, TXT (max 10 MB).</p>
    </div>

    <?php renderFlash(); ?>

    <div style="background:#fff;border-radius:18px;border:1px solid var(--border);padding:2rem;">
        <form id="uploadForm" method="POST"
              action="<?= SITE_URL ?>/backend/notes.php?action=upload"
              enctype="multipart/form-data" novalidate>

            <!-- File Upload Zone -->
            <div class="form-group">
                <label class="form-label">Note File *</label>
                <div class="upload-zone" id="uploadZone">
                    <div class="upload-zone-icon">📎</div>
                    <p><strong>Click to browse</strong> or drag & drop your file here</p>
                    <p style="font-size:0.8rem;margin-top:0.4rem;">PDF, DOC, DOCX, PPT, PPTX, JPG, PNG, TXT — max 10 MB</p>
                    <div id="filePreview"></div>
                </div>
                <input type="file" id="fileInput" name="note_file"
                       accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.txt">
            </div>

            <!-- Title -->
            <div class="form-group">
                <label class="form-label" for="title">Title *</label>
                <input class="form-control" type="text" id="title" name="title"
                       placeholder="e.g. Machine Learning Lecture 3 — Decision Trees" required>
            </div>

            <!-- Description -->
            <div class="form-group">
                <label class="form-label" for="description">Description</label>
                <textarea class="form-control" id="description" name="description"
                          placeholder="Brief description of what this note covers…"></textarea>
            </div>

            <!-- Category -->
            <div class="form-group">
                <label class="form-label" for="category">Category *</label>
                <select class="form-control" id="category" name="category" required>
                    <option value="">— Select a category —</option>
                    <?php foreach (getCategories() as $cat): ?>
                        <option value="<?= clean($cat) ?>"><?= clean($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Tags -->
            <div class="form-group">
                <label class="form-label" for="tags">Tags</label>
                <input class="form-control" type="text" id="tags" name="tags"
                       placeholder="e.g. ML, AI, GATE, Python (comma-separated)">
                <p class="form-hint">Comma-separated keywords help others discover your note.</p>
            </div>

            <div style="display:flex;gap:1rem;justify-content:flex-end;margin-top:1.5rem;">
                <a href="<?= SITE_URL ?>/frontend/dashboard.php" class="btn btn-outline">Cancel</a>
                <button type="submit" class="btn btn-primary">Upload Note 🚀</button>
            </div>
        </form>
    </div>
</div>

<?php include '_footer.php'; ?>
