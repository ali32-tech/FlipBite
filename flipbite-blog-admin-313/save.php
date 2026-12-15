<?php
require_once __DIR__ . '/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$postsDir = __DIR__ . '/../posts';
$originalSlug = trim($_POST['original_slug'] ?? '');
$title = trim($_POST['title'] ?? '');
$date = trim($_POST['date'] ?? date('Y-m-d'));
$category = trim($_POST['category'] ?? 'General');
$excerpt = trim($_POST['excerpt'] ?? '');
$author = trim($_POST['author'] ?? 'FlipBite Team');
$authorRole = trim($_POST['author_role'] ?? '');
// Frontmatter is one line per field, so collapse any line breaks in the bio and cap its length.
$authorBio = trim(preg_replace('/\s+/u', ' ', $_POST['author_bio'] ?? ''));
$authorBio = mb_substr($authorBio, 0, 600);
$existingAuthorImage = trim($_POST['existing_author_image'] ?? '');
$removeAuthorImage = isset($_POST['remove_author_image']);
$authorUrl = trim($_POST['author_url'] ?? '');
if ($authorUrl !== '' && !preg_match('#^[a-z][a-z0-9+.-]*:#i', $authorUrl)) {
    $authorUrl = 'https://' . $authorUrl; // allow "linkedin.com/in/name"
}
if (strlen($authorUrl) > 300 || !filter_var($authorUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $authorUrl)) {
    $authorUrl = '';
}
// Key points: one per line, stored as a one-line JSON array. Capped so the box stays scannable.
$keyPoints = [];
foreach (preg_split('/\r?\n/', (string) ($_POST['key_points'] ?? '')) as $line) {
    $line = trim(preg_replace('/^\s*(?:[-*•✓✔]\s+)/u', '', trim($line)));
    if ($line !== '') $keyPoints[] = mb_substr($line, 0, 300);
}
$keyPoints = array_slice($keyPoints, 0, 8);
$featured = isset($_POST['featured']) ? 'true' : 'false';
$body = trim($_POST['body'] ?? '');
$existingImage = trim($_POST['existing_image'] ?? '');
$removeImage = isset($_POST['remove_image']);

if ($title === '') {
    die('Title is required.');
}

// Determine the slug: keep it stable on edit, generate fresh (and unique) on create.
if ($originalSlug !== '' && preg_match('/^[a-z0-9-]+$/', $originalSlug) && file_exists($postsDir . '/' . $originalSlug . '.md')) {
    $slug = $originalSlug;
} else {
    $slug = slugify($title);
    $base = $slug;
    $i = 2;
    while (file_exists($postsDir . '/' . $slug . '.md')) {
        $slug = $base . '-' . $i;
        $i++;
    }
}

// Image: keep the existing one unless removed, or replace it with a new upload.
$imagesDir = $postsDir . '/images';
if (!is_dir($imagesDir)) {
    mkdir($imagesDir, 0755, true);
}

$image = $existingImage;

if ($removeImage && $image !== '') {
    $oldPath = __DIR__ . '/../' . $image;
    if (file_exists($oldPath)) unlink($oldPath);
    $image = '';
}

if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $imageInfo = @getimagesize($_FILES['image']['tmp_name']);
    $mime = $imageInfo['mime'] ?? '';
    if (isset($allowed[$mime])) {
        // Drop any previous image for this post first, in case the extension changed.
        if ($image !== '') {
            $oldPath = __DIR__ . '/../' . $image;
            if (file_exists($oldPath)) unlink($oldPath);
        }
        $ext = $allowed[$mime];
        $filename = $slug . '-' . time() . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], $imagesDir . '/' . $filename);
        $image = 'posts/images/' . $filename;
    }
}

// Author photo: keep the current one unless removed or replaced. The file is never deleted
// because the same author photo is reused by other posts.
$authorImage = preg_match('#^posts/images/[A-Za-z0-9._-]+$#', $existingAuthorImage) ? $existingAuthorImage : '';
if ($removeAuthorImage) {
    $authorImage = '';
}
if (!empty($_FILES['author_image']['name']) && $_FILES['author_image']['error'] === UPLOAD_ERR_OK) {
    $allowedAuthor = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $authorInfo = @getimagesize($_FILES['author_image']['tmp_name']);
    $authorMime = $authorInfo['mime'] ?? '';
    if (isset($allowedAuthor[$authorMime])) {
        $authorFile = 'author-' . (slugify($author) ?: 'author') . '-' . time() . '.' . $allowedAuthor[$authorMime];
        if (move_uploaded_file($_FILES['author_image']['tmp_name'], $imagesDir . '/' . $authorFile)) {
            $authorImage = 'posts/images/' . $authorFile;
        }
    }
}

function yamlEscape($value) {
    $value = str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
    return '"' . $value . '"';
}

// "Last updated" date: use the form value if the field was sent (empty clears it); otherwise keep
// whatever the post already has, so a stale form can't wipe it.
$updated = '';
if (array_key_exists('updated', $_POST)) {
    $postedUpdated = trim((string) $_POST['updated']);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $postedUpdated) && strtotime($postedUpdated) !== false) {
        $updated = $postedUpdated;
    }
} elseif (is_file($postsDir . '/' . $slug . '.md')) {
    $existing = (string) file_get_contents($postsDir . '/' . $slug . '.md');
    if (preg_match('/^updated:\s*"?([^"\r\n]*)"?\s*$/m', $existing, $um)) {
        $updated = trim($um[1]);
    }
}

$frontmatter = "---\n";
$frontmatter .= "title: " . yamlEscape($title) . "\n";
$frontmatter .= "date: " . yamlEscape($date) . "\n";
if ($updated !== '') $frontmatter .= "updated: " . yamlEscape($updated) . "\n";
$frontmatter .= "category: " . yamlEscape($category) . "\n";
$frontmatter .= "excerpt: " . yamlEscape($excerpt) . "\n";
$frontmatter .= "author: " . yamlEscape($author) . "\n";
$frontmatter .= "author_role: " . yamlEscape($authorRole) . "\n";
$frontmatter .= "author_bio: " . yamlEscape($authorBio) . "\n";
$frontmatter .= "author_image: " . yamlEscape($authorImage) . "\n";
$frontmatter .= "author_url: " . yamlEscape($authorUrl) . "\n";
// Only written when the form sent the checkbox, so an old open form leaves the "auto" setting alone.
if (isset($_POST['toc_present'])) $frontmatter .= "toc: " . (isset($_POST['toc']) ? 'true' : 'false') . "\n";
if ($keyPoints) $frontmatter .= "key_points: " . json_encode($keyPoints, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
$frontmatter .= "featured: " . $featured . "\n";
$frontmatter .= "image: " . yamlEscape($image) . "\n";
$frontmatter .= "---\n\n";

file_put_contents($postsDir . '/' . $slug . '.md', $frontmatter . $body . "\n");

header('Location: index.php');
exit;
