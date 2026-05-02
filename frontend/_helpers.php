<?php
// ============================================================
// frontend/_helpers.php — Shared helper functions for views
// ============================================================

function categoryBadge(string $cat): string {
    $map = [
        'Computer Science' => 'cs',
        'Mathematics'      => 'math',
        'Physics'          => 'phy',
        'Chemistry'        => 'chem',
        'Engineering'      => 'eng',
    ];
    $slug = $map[$cat] ?? 'other';
    return "<span class=\"note-badge badge-{$slug}\">" . htmlspecialchars($cat) . "</span>";
}

function fileIcon(string $type): string {
    $map = [
        'pdf'  => 'icon-pdf',
        'doc'  => 'icon-doc', 'docx' => 'icon-doc',
        'ppt'  => 'icon-ppt', 'pptx' => 'icon-ppt',
        'jpg'  => 'icon-img', 'jpeg' => 'icon-img', 'png' => 'icon-img',
        'txt'  => 'icon-txt',
    ];
    $cls  = $map[$type] ?? 'icon-txt';
    $label = strlen($type) <= 4 ? strtoupper($type) : strtoupper(substr($type,0,3));
    return "<span class=\"file-icon {$cls}\">{$label}</span>";
}

function formatBytes(int $bytes): string {
    if ($bytes < 1024)        return $bytes . ' B';
    if ($bytes < 1048576)     return round($bytes/1024, 1) . ' KB';
    return round($bytes/1048576, 2) . ' MB';
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff/60) . 'm ago';
    if ($diff < 86400)  return floor($diff/3600) . 'h ago';
    if ($diff < 604800) return floor($diff/86400) . 'd ago';
    return date('d M Y', strtotime($datetime));
}

// All available categories
function getCategories(): array {
    return [
        'Computer Science',
        'Mathematics',
        'Physics',
        'Chemistry',
        'Engineering',
        'Economics',
        'Biology',
        'Other',
    ];
}
