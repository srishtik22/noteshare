<?php
// ============================================================
// backend/notes.php — Notes CRUD, Upload, Download, Like
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';

$action = $_GET['action'] ?? '';

// ---- UPLOAD NOTE -----------------------------------------
if ($action === 'upload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();

    $title       = post('title');
    $description = post('description');
    $category    = post('category');
    $tags        = post('tags');
    $userId      = $_SESSION['user_id'];

    // Validate text fields
    $errors = [];
    if (strlen($title) < 3)    $errors[] = 'Title must be at least 3 characters.';
    if (empty($category))      $errors[] = 'Please select a category.';
    if (!isset($_FILES['note_file']) || $_FILES['note_file']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Please select a valid file to upload.';
    }

    if (empty($errors)) {
        $file      = $_FILES['note_file'];
        $origName  = basename($file['name']);
        $ext       = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $size      = $file['size'];

        // Validate extension & size
        if (!in_array($ext, ALLOWED_TYPES)) {
            $errors[] = 'File type not allowed. Allowed: ' . implode(', ', ALLOWED_TYPES);
        } elseif ($size > MAX_FILE_SIZE) {
            $errors[] = 'File too large. Maximum size is 10 MB.';
        } else {
            // Generate unique filename
            $safeName = uniqid('note_', true) . '.' . $ext;
            $destPath = UPLOAD_DIR . $safeName;

            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }

            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                $db   = getDB();
                $stmt = $db->prepare('
                    INSERT INTO notes (user_id, title, description, file_path, file_name, file_type, file_size, category, tags)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([
                    $userId,
                    $title,
                    $description,
                    'uploads/' . $safeName,
                    $origName,
                    $ext,
                    $size,
                    $category,
                    $tags
                ]);
                setFlash('success', 'Note uploaded successfully!');
                header('Location: ' . SITE_URL . '/frontend/dashboard.php');
                exit;
            } else {
                $errors[] = 'Failed to move uploaded file. Check folder permissions.';
            }
        }
    }

    if (!empty($errors)) {
        setFlash('error', implode(' ', $errors));
        header('Location: ' . SITE_URL . '/frontend/upload.php');
        exit;
    }
}

// ---- DELETE NOTE -----------------------------------------
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();

    $noteId = (int)($_POST['note_id'] ?? 0);
    $userId = $_SESSION['user_id'];
    $db     = getDB();

    $stmt = $db->prepare('SELECT * FROM notes WHERE id = ? AND user_id = ?');
    $stmt->execute([$noteId, $userId]);
    $note = $stmt->fetch();

    if ($note) {
        // Delete file from disk
        $filePath = __DIR__ . '/../' . $note['file_path'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        $db->prepare('DELETE FROM notes WHERE id = ?')->execute([$noteId]);
        setFlash('success', 'Note deleted successfully.');
    } else {
        setFlash('error', 'Note not found or permission denied.');
    }

    header('Location: ' . SITE_URL . '/frontend/dashboard.php');
    exit;
}

// ---- EDIT NOTE -------------------------------------------
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();

    $noteId      = (int)post('note_id');
    $title       = post('title');
    $description = post('description');
    $category    = post('category');
    $tags        = post('tags');
    $userId      = $_SESSION['user_id'];

    $errors = [];
    if (strlen($title) < 3) $errors[] = 'Title must be at least 3 characters.';
    if (empty($category))   $errors[] = 'Please select a category.';

    if (empty($errors)) {
        $db   = getDB();
        $stmt = $db->prepare('
            UPDATE notes SET title=?, description=?, category=?, tags=?
            WHERE id=? AND user_id=?
        ');
        $stmt->execute([$title, $description, $category, $tags, $noteId, $userId]);
        setFlash('success', 'Note updated successfully.');
        header('Location: ' . SITE_URL . '/frontend/dashboard.php');
        exit;
    }

    setFlash('error', implode(' ', $errors));
    header('Location: ' . SITE_URL . '/frontend/edit.php?id=' . $noteId);
    exit;
}

// ---- DOWNLOAD NOTE ---------------------------------------
if ($action === 'download') {
    $noteId = (int)($_GET['id'] ?? 0);
    $db     = getDB();

    $stmt = $db->prepare('SELECT * FROM notes WHERE id = ? AND is_public = 1');
    $stmt->execute([$noteId]);
    $note = $stmt->fetch();

    if (!$note) {
        die('File not found.');
    }

    $filePath = __DIR__ . '/../' . $note['file_path'];
    if (!file_exists($filePath)) {
        die('File does not exist on server.');
    }

    // Increment download counter
    $db->prepare('UPDATE notes SET downloads = downloads + 1 WHERE id = ?')->execute([$noteId]);

    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $note['file_name'] . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: must-revalidate');
    ob_clean();
    flush();
    readfile($filePath);
    exit;
}

// ---- TOGGLE LIKE -----------------------------------------
if ($action === 'like' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();

    $noteId = (int)($_POST['note_id'] ?? 0);
    $userId = $_SESSION['user_id'];
    $db     = getDB();

    // Check existing like
    $stmt = $db->prepare('SELECT id FROM likes WHERE note_id=? AND user_id=?');
    $stmt->execute([$noteId, $userId]);
    if ($stmt->fetch()) {
        $db->prepare('DELETE FROM likes WHERE note_id=? AND user_id=?')->execute([$noteId, $userId]);
        $liked = false;
    } else {
        $db->prepare('INSERT INTO likes (note_id, user_id) VALUES (?,?)')->execute([$noteId, $userId]);
        $liked = true;
    }

    $count = $db->prepare('SELECT COUNT(*) FROM likes WHERE note_id=?');
    $count->execute([$noteId]);
    $total = $count->fetchColumn();

    header('Content-Type: application/json');
    echo json_encode(['liked' => $liked, 'count' => $total]);
    exit;
}

// ---- ADD COMMENT -----------------------------------------
if ($action === 'comment' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireLogin();

    $noteId  = (int)post('note_id');
    $content = trim(post('content'));
    $userId  = $_SESSION['user_id'];

    if (strlen($content) < 2) {
        setFlash('error', 'Comment too short.');
    } else {
        $db = getDB();
        $db->prepare('INSERT INTO comments (note_id, user_id, content) VALUES (?,?,?)')
           ->execute([$noteId, $userId, $content]);
        setFlash('success', 'Comment added!');
    }

    header('Location: ' . SITE_URL . '/frontend/note.php?id=' . $noteId);
    exit;
}
