<?php
// Generates sitemap.xml on every request — static pages plus every
// published blog post, so new posts are indexed automatically.
header('Content-Type: application/xml; charset=UTF-8');

$baseUrl = 'https://flipbite.com';

// lastmod values are the dates each page's content last meaningfully changed.
// Update the date here when you edit a page (the blog index follows the newest post).
$staticPages = [
    ['path' => '/', 'priority' => '1.0', 'lastmod' => '2026-12-06'],
    ['path' => '/blog', 'priority' => '0.8', 'lastmod' => null],
    ['path' => '/listicles', 'priority' => '0.9', 'lastmod' => '2026-12-06'],
    ['path' => '/roundups', 'priority' => '0.9', 'lastmod' => '2026-12-06'],
    ['path' => '/link-building', 'priority' => '0.7', 'lastmod' => '2026-12-06'],
    ['path' => '/influencer-marketing', 'priority' => '0.7', 'lastmod' => '2026-12-06'],
    ['path' => '/contact', 'priority' => '0.6', 'lastmod' => '2026-12-06'],
];

$posts = [];
$postsDir = __DIR__ . '/posts';
if (is_dir($postsDir)) {
    foreach (scandir($postsDir) as $file) {
        if (substr($file, -3) !== '.md') continue;
        $slug = substr($file, 0, -3);
        $date = '';
        $raw = file_get_contents($postsDir . '/' . $file);
        if (preg_match('/^date:\s*"?([^"\r\n]*)"?\s*$/m', $raw, $m)) {
            $date = trim($m[1]);
        }
        $mod = '';
        if (preg_match('/^updated:\s*"?([^"\r\n]*)"?\s*$/m', $raw, $mm)) {
            $mod = trim($mm[1]);
        }
        $posts[] = ['slug' => $slug, 'date' => $date, 'mod' => $mod ?: $date];
    }
}

// The blog index changes whenever a post is added or updated.
$newestPost = '';
foreach ($posts as $p) {
    $t = strtotime($p['mod']);
    if ($t && $t > (strtotime($newestPost) ?: 0)) $newestPost = date('Y-m-d', $t);
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($staticPages as $page) {
    echo "  <url>\n";
    echo "    <loc>{$baseUrl}{$page['path']}</loc>\n";
    $lm = $page['lastmod'] ?? $newestPost;
    if ($lm) echo "    <lastmod>{$lm}</lastmod>\n";
    echo "    <priority>{$page['priority']}</priority>\n";
    echo "  </url>\n";
}

foreach ($posts as $post) {
    echo "  <url>\n";
    echo "    <loc>{$baseUrl}/blog/" . rawurlencode($post['slug']) . "</loc>\n";
    if ($post['mod']) {
        $timestamp = strtotime($post['mod']);
        if ($timestamp) {
            echo "    <lastmod>" . date('Y-m-d', $timestamp) . "</lastmod>\n";
        }
    }
    echo "    <priority>0.6</priority>\n";
    echo "  </url>\n";
}

echo '</urlset>' . "\n";
