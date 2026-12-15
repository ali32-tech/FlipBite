<?php
// Shared helpers for server-rendering the blog index (blog.php), single posts
// (post.php) and the sitemap. Defines functions only; it outputs nothing.

const FB_BASE_URL = 'https://flipbite.com';

function fb_posts_dir(): string {
    return __DIR__ . '/posts';
}

function fb_valid_slug(string $slug): bool {
    return (bool) preg_match('/^[a-z0-9-]+$/', $slug);
}

// Splits "---\nfrontmatter\n---\nbody" into [data, body].
function fb_parse_post(string $raw, string $slug): array {
    $data = [
        'slug' => $slug,
        'title' => $slug,
        'date' => '',
        'category' => 'General',
        'excerpt' => '',
        'author' => 'FlipBite Team',
        'author_role' => '',
        'author_bio' => '',
        'author_image' => '',
        'author_url' => '',
        'key_points' => [],
        'toc' => null, // true/false when set in the admin, null (auto) for older posts
        'read_time' => 1,
        'updated' => '',
        'image' => '',
        'featured' => false,
    ];
    $body = $raw;
    if (preg_match('/^---\r?\n(.*?)\r?\n---\r?\n?/s', $raw, $m)) {
        $body = substr($raw, strlen($m[0]));
        foreach (preg_split('/\r?\n/', $m[1]) as $line) {
            if (!preg_match('/^([a-zA-Z0-9_]+):\s*(.*)$/', $line, $lm)) continue;
            $value = trim($lm[2]);
            if ($lm[1] === 'key_points') {
                // Stored as a one-line JSON array of strings.
                $data['key_points'] = fb_clean_points(json_decode($value, true));
                continue;
            }
            if (strlen($value) >= 2 && $value[0] === '"' && substr($value, -1) === '"') {
                // Written by the admin's save.php, which escapes \ and ".
                $value = preg_replace('/\\\\(["\\\\])/', '$1', substr($value, 1, -1));
            } elseif (strlen($value) >= 2 && $value[0] === "'" && substr($value, -1) === "'") {
                $value = substr($value, 1, -1);
            } elseif ($value === 'true') {
                $value = true;
            } elseif ($value === 'false') {
                $value = false;
            }
            $data[$lm[1]] = $value;
        }
    }
    $data['read_time'] = fb_read_minutes($body);
    return [$data, trim($body)];
}

// Key points are a list of short strings; drop anything else and blank entries.
function fb_clean_points($value): array {
    if (!is_array($value)) return [];
    $out = [];
    foreach ($value as $item) {
        if (is_string($item) && trim($item) !== '') $out[] = trim($item);
    }
    return $out;
}

// Estimated reading time in whole minutes (about 220 words per minute, never less than 1).
function fb_read_minutes(string $body): int {
    $words = preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}\'’-]*/u', $body);
    return max(1, (int) ceil(($words ?: 0) / 220));
}

function fb_get_post(string $slug): ?array {
    if (!fb_valid_slug($slug)) return null;
    $file = fb_posts_dir() . '/' . $slug . '.md';
    if (!is_file($file)) return null;
    [$data, $body] = fb_parse_post((string) file_get_contents($file), $slug);
    $data['body'] = $body;
    return $data;
}

// All posts, newest first.
function fb_all_posts(): array {
    $posts = [];
    $dir = fb_posts_dir();
    if (!is_dir($dir)) return $posts;
    foreach (scandir($dir) as $file) {
        if (substr($file, -3) !== '.md') continue;
        $slug = substr($file, 0, -3);
        if (!fb_valid_slug($slug)) continue;
        [$data] = fb_parse_post((string) file_get_contents($dir . '/' . $file), $slug);
        $posts[] = $data;
    }
    usort($posts, fn($a, $b) => (strtotime($b['date']) ?: 0) <=> (strtotime($a['date']) ?: 0));
    return $posts;
}

function fb_h($s): string {
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fb_date_long(string $iso): string {
    $t = strtotime($iso);
    return $t ? date('F j, Y', $t) : $iso;
}

function fb_date_iso(string $iso): string {
    $t = strtotime($iso);
    return $t ? date('Y-m-d', $t) : '';
}

// Organization node for the JSON-LD graph. Included on pages that reference it
// by @id so the entity resolves on that page too.
function fb_org_node(): array {
    return [
        '@type' => 'Organization',
        '@id' => FB_BASE_URL . '/#organization',
        'name' => 'FlipBite',
        'url' => FB_BASE_URL . '/',
        'logo' => FB_BASE_URL . '/flipbite-logo.png',
        'email' => 'adursh@flipbite.com',
    ];
}

// Last-modified date for a post: the "updated" frontmatter field if present, otherwise the publish date.
function fb_post_modified(array $post): string {
    $u = fb_date_iso((string) ($post['updated'] ?? ''));
    return $u !== '' ? $u : fb_date_iso((string) $post['date']);
}

// Only http(s) URLs are allowed for links stored in frontmatter; anything else becomes ''.
function fb_safe_url(string $url): string {
    $url = trim($url);
    return (filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $url)) ? $url : '';
}

function fb_post_url(string $slug): string {
    return FB_BASE_URL . '/blog/' . rawurlencode($slug);
}

function fb_abs_image(string $image): string {
    if ($image === '') return FB_BASE_URL . '/og/og-blog.png';
    if (preg_match('#^https?://#i', $image)) return $image;
    return FB_BASE_URL . '/' . ltrim($image, '/');
}

// ---- Minimal, safe Markdown renderer --------------------------------------
// Supports headings, paragraphs, bold/italic, inline code, code fences,
// links, images, bullet/numbered lists, blockquotes and horizontal rules.
// All raw HTML in the source is escaped. "#" headings render as <h2> because
// the page title is already the <h1>.

function fb_md_inline(string $text): string {
    $text = fb_h($text);
    $codes = [];
    $text = preg_replace_callback('/`([^`]+)`/', function ($m) use (&$codes) {
        $codes[] = '<code>' . $m[1] . '</code>';
        return "\x00C" . (count($codes) - 1) . "\x00";
    }, $text);
    $text = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function ($m) {
        $src = fb_md_url($m[2]);
        return $src === '' ? $m[1] : '<img src="' . $src . '" alt="' . $m[1] . '" loading="lazy" class="rounded-[16px] my-[24px] w-full h-auto">';
    }, $text);
    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
        $href = fb_md_url($m[2]);
        return $href === '' ? $m[1] : '<a href="' . $href . '">' . $m[1] . '</a>';
    }, $text);
    $text = preg_replace('/\*\*(.+?)\*\*|__(.+?)__/s', '<strong>$1$2</strong>', $text);
    $text = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])|(?<![\w_])_(?!\s)(.+?)(?<!\s)_(?![\w_])/s', '<em>$1$2</em>', $text);
    return preg_replace_callback('/\x00C(\d+)\x00/', fn($m) => $codes[(int) $m[1]], $text);
}

// Only allow http(s), mailto, site-relative and anchor URLs. Input is already HTML-escaped.
function fb_md_url(string $url): string {
    $url = trim($url);
    if (preg_match('#^(https?://|mailto:|/|\#)#i', $url)) return $url;
    if (preg_match('#^[a-z0-9._~/-]+$#i', $url)) return '/' . ltrim($url, '/');
    return '';
}

// Renders markdown to HTML. Every heading gets an id, and if $toc is passed it is filled with
// ['level' => 2|3, 'id' => ..., 'text' => ...] entries for h2/h3 headings (for a table of contents).
function fb_markdown(string $md, ?array &$toc = null): string {
    $toc = [];
    $usedIds = [];
    $lines = preg_split('/\r?\n/', str_replace("\t", '    ', $md));
    $html = '';
    $para = [];
    $list = null; // ['type' => 'ul'|'ol', 'items' => []]
    $quote = [];
    $flushPara = function () use (&$para, &$html) {
        if ($para) { $html .= '<p>' . fb_md_inline(implode(' ', $para)) . "</p>\n"; $para = []; }
    };
    $flushList = function () use (&$list, &$html) {
        if ($list) {
            $html .= '<' . $list['type'] . ">\n";
            foreach ($list['items'] as $item) $html .= '<li>' . fb_md_inline($item) . "</li>\n";
            $html .= '</' . $list['type'] . ">\n";
            $list = null;
        }
    };
    $flushQuote = function () use (&$quote, &$html) {
        if ($quote) { $html .= '<blockquote><p>' . fb_md_inline(implode(' ', $quote)) . "</p></blockquote>\n"; $quote = []; }
    };
    $flushAll = function () use ($flushPara, $flushList, $flushQuote) { $flushPara(); $flushList(); $flushQuote(); };

    $n = count($lines);
    for ($i = 0; $i < $n; $i++) {
        $line = rtrim($lines[$i]);
        if (preg_match('/^```/', $line)) {
            $flushAll();
            $code = [];
            for ($i++; $i < $n && !preg_match('/^```/', $lines[$i]); $i++) $code[] = $lines[$i];
            $html .= '<pre><code>' . fb_h(implode("\n", $code)) . "</code></pre>\n";
            continue;
        }
        if (trim($line) === '') { $flushAll(); continue; }
        if (preg_match('/^(#{1,6})\s+(.+?)\s*#*$/', $line, $m)) {
            $flushAll();
            $level = max(2, min(4, strlen($m[1]) + (strlen($m[1]) === 1 ? 1 : 0)));
            $plain = trim(html_entity_decode(strip_tags(fb_md_inline($m[2])), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $id = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $plain) ?: $plain)), '-') ?: 'section';
            $base = $id;
            for ($dup = 2; isset($usedIds[$id]); $dup++) $id = $base . '-' . $dup;
            $usedIds[$id] = true;
            if ($level <= 3) $toc[] = ['level' => $level, 'id' => $id, 'text' => $plain];
            $html .= "<h$level id=\"" . fb_h($id) . "\">" . fb_md_inline($m[2]) . "</h$level>\n";
            continue;
        }
        if (preg_match('/^(-{3,}|\*{3,}|_{3,})$/', trim($line))) { $flushAll(); $html .= "<hr>\n"; continue; }
        if (preg_match('/^>\s?(.*)$/', $line, $m)) { $flushPara(); $flushList(); $quote[] = $m[1]; continue; }
        if (preg_match('/^\s*[-*+]\s+(.+)$/', $line, $m)) {
            $flushPara(); $flushQuote();
            if (!$list || $list['type'] !== 'ul') { $flushList(); $list = ['type' => 'ul', 'items' => []]; }
            $list['items'][] = $m[1];
            continue;
        }
        if (preg_match('/^\s*\d+[.)]\s+(.+)$/', $line, $m)) {
            $flushPara(); $flushQuote();
            if (!$list || $list['type'] !== 'ol') { $flushList(); $list = ['type' => 'ol', 'items' => []]; }
            $list['items'][] = $m[1];
            continue;
        }
        $flushList(); $flushQuote();
        $para[] = trim($line);
    }
    $flushAll();
    return $html;
}

function fb_category_style(string $category): array {
    $styles = [
        'Research'   => ['text-[#10B981]', 'bg-[#F0FDF4]', 'border-[#bbf7d0]'],
        'Technical'  => ['text-[#3B82F6]', 'bg-[#EFF6FF]', 'border-[#bfdbfe]'],
        'Authority'  => ['text-[#8B5CF6]', 'bg-[#F5F3FF]', 'border-[#ddd6fe]'],
        'Influencer' => ['text-[#F43F5E]', 'bg-[#FFF1F2]', 'border-[#fecdd3]'],
    ];
    return $styles[$category] ?? ['text-[#64748B]', 'bg-[#F1F5F9]', 'border-[#E2E8F0]'];
}
