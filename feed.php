<?php
// RSS 2.0 feed of the blog, generated on every request so new posts appear automatically.
require __DIR__ . '/posts-lib.php';
header('Content-Type: application/rss+xml; charset=UTF-8');

$posts = array_slice(fb_all_posts(), 0, 20);
$build = $posts ? date(DATE_RSS, strtotime(fb_post_modified($posts[0])) ?: time()) : date(DATE_RSS);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title>FlipBite Blog</title>
    <link><?= FB_BASE_URL ?>/blog</link>
    <description>Technical teardowns, algorithmic research, and search architecture insights from FlipBite.</description>
    <language>en</language>
    <lastBuildDate><?= $build ?></lastBuildDate>
    <atom:link href="<?= FB_BASE_URL ?>/feed.xml" rel="self" type="application/rss+xml" />
<?php foreach ($posts as $p): $ts = strtotime($p['date']); ?>
    <item>
      <title><?= htmlspecialchars($p['title'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></title>
      <link><?= htmlspecialchars(fb_post_url($p['slug']), ENT_XML1, 'UTF-8') ?></link>
      <guid isPermaLink="true"><?= htmlspecialchars(fb_post_url($p['slug']), ENT_XML1, 'UTF-8') ?></guid>
<?php if ($ts): ?>
      <pubDate><?= date(DATE_RSS, $ts) ?></pubDate>
<?php endif; ?>
      <description><?= htmlspecialchars($p['excerpt'], ENT_XML1 | ENT_QUOTES, 'UTF-8') ?></description>
    </item>
<?php endforeach; ?>
  </channel>
</rss>
