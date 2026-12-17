<?php
// Server-rendered blog post. Reached via /blog/<slug> (see .htaccess); the old
// /post?slug=<slug> URLs 301 to the new ones. Everything crawlers need (title,
// canonical, description, article body, schema) is in the HTML response.
require __DIR__ . '/posts-lib.php';

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? $_GET['slug'] : '';

// Legacy URL (/post?slug=X or /post.php?slug=X) that .htaccess could not map directly, e.g. a slug
// with capitals or underscores: clean it up and send a permanent redirect to /blog/<slug>.
$reqPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
if (strpos($reqPath, '/blog/') !== 0) {
    $clean = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($slug)), '-');
    header('Location: ' . ($clean !== '' ? '/blog/' . $clean : '/blog'), true, 301);
    exit;
}

$post = fb_get_post($slug);

if ($post === null) {
    http_response_code(404);
    header('X-Robots-Tag: noindex, nofollow');
}

if ($post !== null) {
    $pageTitle = $post['title'] . ' | FlipBite';
    $pageUrl = fb_post_url($post['slug']);
    $pageDesc = $post['excerpt'];
    $pageImage = fb_abs_image($post['image']);
    $dateIso = fb_date_iso($post['date']);
    $modIso = fb_post_modified($post);
    $style = fb_category_style($post['category']);
    $authorImg = preg_match('#^posts/images/[A-Za-z0-9._-]+$#', (string) $post['author_image']) ? $post['author_image'] : '';
    $authorUrl = fb_safe_url((string) $post['author_url']);
    $bodyHtml = fb_markdown($post['body'], $toc);
    // Table of contents: always when switched on in the admin (if there are 2+ headings); older posts
    // without the setting get one automatically once they have 3+ headings. Switched off hides it.
    $showToc = $post['toc'] === false ? false : count($toc) >= ($post['toc'] === true ? 2 : 3);
    $graph = [
        [
            '@type' => 'BlogPosting',
            '@id' => $pageUrl . '#article',
            'headline' => $post['title'],
            'description' => $pageDesc,
            'image' => $pageImage,
            'author' => ['@type' => 'Person', 'name' => $post['author'], 'worksFor' => ['@id' => FB_BASE_URL . '/#organization']] + ($post['author_role'] !== '' ? ['jobTitle' => $post['author_role']] : []) + ($post['author_bio'] !== '' ? ['description' => $post['author_bio']] : [])
                + ($authorImg !== '' ? ['image' => fb_abs_image($authorImg)] : [])
                + ($authorUrl !== '' ? ['url' => $authorUrl, 'sameAs' => [$authorUrl]] : []),
            'publisher' => ['@id' => FB_BASE_URL . '/#organization'],
            'mainEntityOfPage' => $pageUrl,
            'isPartOf' => ['@type' => 'Blog', '@id' => FB_BASE_URL . '/blog#blog'],
            'inLanguage' => 'en',
        ] + ($dateIso ? ['datePublished' => $dateIso, 'dateModified' => ($modIso ?: $dateIso)] : []),
        fb_org_node(),
        [
            '@type' => 'BreadcrumbList',
            '@id' => $pageUrl . '#breadcrumb',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => FB_BASE_URL . '/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => FB_BASE_URL . '/blog'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $post['title'], 'item' => $pageUrl],
            ],
        ],
    ];
} else {
    $pageTitle = 'Article not found | FlipBite';
}
?><!DOCTYPE html>
<html lang="en">
<head>
<!-- Google tag (GTM-T7QFBT7C) -->
<script async src="https://www.googletagmanager.com/gtm.js?id=GTM-T7QFBT7C"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= fb_h($pageTitle) ?></title>
<?php if ($post !== null): ?>
    <meta name="description" content="<?= fb_h($pageDesc) ?>">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
    <link rel="canonical" href="<?= fb_h($pageUrl) ?>">

    <meta property="og:type" content="article">
    <meta property="og:site_name" content="FlipBite">
    <meta property="og:url" content="<?= fb_h($pageUrl) ?>">
    <meta property="og:title" content="<?= fb_h($pageTitle) ?>">
    <meta property="og:description" content="<?= fb_h($pageDesc) ?>">
    <meta property="og:image" content="<?= fb_h($pageImage) ?>">
<?php if ($dateIso): ?>
    <meta property="article:published_time" content="<?= fb_h($dateIso) ?>">
<?php if ($modIso && $modIso !== $dateIso): ?>
    <meta property="article:modified_time" content="<?= fb_h($modIso) ?>">
<?php endif; ?>
<?php endif; ?>
    <link rel="alternate" type="application/rss+xml" title="FlipBite Blog" href="https://flipbite.com/feed.xml">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= fb_h($pageTitle) ?>">
    <meta name="twitter:description" content="<?= fb_h($pageDesc) ?>">
    <meta name="twitter:image" content="<?= fb_h($pageImage) ?>">

    <script type="application/ld+json">
<?= json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_HEX_TAG) ?>

    </script>
<?php else: ?>
    <meta name="robots" content="noindex, nofollow">
<?php endif; ?>
    <meta name="theme-color" content="#10B981">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/site.css?v=20261206">
  <link rel="stylesheet" href="/assets/footer.css?v=20261216">
  <link rel="icon" type="image/png" href="/flipbite-logo.png">
  <style>
    .author-box { margin-top: 48px; padding: 24px; border-radius: 20px; background: #fff; border: 1px solid #e2e8f0; display: flex; gap: 20px; align-items: flex-start; }
    .author-box__avatar { width: 72px; height: 72px; border-radius: 9999px; flex-shrink: 0; overflow: hidden; background: #E2E8F0; color: #475569; font-weight: 700; font-size: 26px; display: flex; align-items: center; justify-content: center; }
    .author-box__avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .author-box__label { font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #10B981; margin-bottom: 4px; }
    .author-box__name { font-size: 18px; font-weight: 700; color: #0f172a; }
    .author-box__role { font-size: 13px; color: #475569; margin-bottom: 8px; }
    .author-box__bio { font-size: 15px; line-height: 1.7; color: #475569; }
    .author-box__link { display: inline-block; margin-top: 10px; font-size: 14px; font-weight: 600; color: #0f172a; text-decoration: underline; text-decoration-color: #10B981; text-underline-offset: 3px; }
    .author-box__link:hover { color: #10B981; }
    @media (max-width: 520px) { .author-box { flex-direction: column; } }

    .post-wide { max-width: 1120px; margin: 0 auto; }
    .post-narrow { max-width: 768px; margin: 0 auto; }
    .post-hero { margin-top: 8px; margin-bottom: 56px; }
    .post-hero.has-cover { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 56px; align-items: center; }
    .post-hero:not(.has-cover) { max-width: 768px; margin-left: auto; margin-right: auto; }
    /* The cover is shown whole at its own shape (never cropped), so any size or ratio of image fits. */
    .post-hero__cover { border-radius: 20px; overflow: hidden; background: #F1F5F9; box-shadow: 0 20px 50px rgba(15, 23, 42, .10); }
    .post-hero__cover img { width: 100%; height: auto; max-height: 560px; object-fit: contain; display: block; }
    .post-hero__trail { display: flex; align-items: center; gap: 8px; margin-bottom: 14px; font-size: 13px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #475569; }
    .post-hero__trail a, .post-hero__trail span.pill { background: #F1F5F9; padding: 6px 14px; border-radius: 9999px; }
    .post-hero__trail a:hover { color: #0f172a; }
    .post-hero__meta { font-size: 14px; font-weight: 500; color: #475569; margin-bottom: 14px; }
    .post-hero__title { font-size: clamp(30px, 4vw, 46px); font-weight: 800; line-height: 1.12; letter-spacing: -.02em; color: #0f172a; margin-bottom: 18px; }
    .post-hero__excerpt { font-size: 17px; line-height: 1.65; color: #334155; margin-bottom: 24px; }
    .post-hero__author { display: flex; align-items: center; gap: 12px; }
    .post-hero__author img, .post-hero__author .initial { width: 44px; height: 44px; border-radius: 9999px; object-fit: cover; flex-shrink: 0; }
    .post-hero__author .initial { background: #E2E8F0; color: #475569; font-weight: 700; display: flex; align-items: center; justify-content: center; }
    .post-hero__by { font-size: 12px; color: #64748B; }
    .post-hero__name { font-size: 15px; font-weight: 700; color: #0f172a; }
    .post-hero__role { font-size: 12px; color: #64748B; }
    @media (max-width: 860px) { .post-hero.has-cover { grid-template-columns: minmax(0, 1fr); gap: 28px; } }

    .key-points { margin-bottom: 48px; padding: 32px; border-radius: 24px; background: #fff; border: 1px solid #e2e8f0; }
    .key-points__title { font-size: 22px; font-weight: 700; color: #0f172a; margin-bottom: 18px; }
    .key-points ul { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 14px; }
    .key-points li { position: relative; padding-left: 34px; font-size: 16px; line-height: 1.65; color: #1e293b; }
    .key-points li::before { content: ''; position: absolute; left: 0; top: 4px; width: 20px; height: 20px; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2314532D' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M20 6 9 17l-5-5'/%3E%3C/svg%3E") no-repeat center / contain; }
    .key-points a { color: #14532D; text-decoration: underline; }
    @media (max-width: 520px) { .key-points { padding: 24px; } }

    .cta-band { background: linear-gradient(135deg, #D1FAE5 0%, #DDEBFF 100%); }
    .cta-band__inner { max-width: 52rem; margin: 0 auto; padding: 96px 16px 104px; text-align: center; }
    .cta-band__title { font-size: clamp(30px, 4.4vw, 52px); font-weight: 800; line-height: 1.1; letter-spacing: -.025em; color: #0f172a; margin: 0 auto 20px; max-width: 16em; }
    .cta-band__text { font-size: 18px; line-height: 1.6; color: #1e293b; max-width: 36rem; margin: 0 auto 36px; }
    .cta-band__btn { display: inline-block; background: #111827; color: #fff; font-size: 16px; font-weight: 600; padding: 16px 32px; border-radius: 14px; text-decoration: none; transition: background .2s, transform .2s, box-shadow .2s; }
    .cta-band__btn:hover { background: #1E293B; transform: translateY(-2px); box-shadow: 0 12px 28px rgba(15, 23, 42, .18); }
    @media (max-width: 520px) { .cta-band__inner { padding: 72px 20px 80px; } .cta-band__text { font-size: 16px; } }

    .post-article { padding-bottom: 128px; }
    @media (max-width: 620px) { .post-article { padding-bottom: 88px; } }
    .rel { padding: 120px 0 128px; }
    .rel__inner { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
    .rel__title { font-size: clamp(34px, 5vw, 60px); font-weight: 800; line-height: 1.05; letter-spacing: -.03em; color: #0f172a; margin: 0 0 56px; }
    .rel__grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 28px; }
    .rel-card { display: block; background: #fff; border: 1px solid #e2e8f0; border-radius: 24px; overflow: hidden; transition: transform .3s, box-shadow .3s, border-color .3s; }
    .rel-card:hover { transform: translateY(-4px); border-color: rgba(16, 185, 129, .35); box-shadow: 0 20px 50px rgba(15, 23, 42, .08); }
    .rel-card__cover { position: relative; aspect-ratio: 16 / 10; background: #F1F5F9; overflow: hidden; }
    .rel-card__cover img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .6s; }
    .rel-card:hover .rel-card__cover img { transform: scale(1.03); }
    .rel-card__ph { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: rgba(255, 255, 255, .35); background: linear-gradient(135deg, #0f172a 0%, #134e4a 55%, #10B981 130%); }
    .rel-card__body { padding: 24px 24px 26px; }
    .rel-card__cat { font-size: 12px; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; color: #475569; margin-bottom: 12px; }
    .rel-card__title { font-size: 21px; font-weight: 700; line-height: 1.3; letter-spacing: -.01em; color: #0f172a; margin: 0 0 14px; transition: color .2s; }
    .rel-card:hover .rel-card__title { color: #047857; }
    .rel-card__meta { font-size: 14px; color: #64748B; }
    @media (max-width: 960px) { .rel__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 620px) { .rel { padding: 80px 0 96px; } .rel__title { margin-bottom: 36px; } .rel__grid { grid-template-columns: minmax(0, 1fr); } }

    html { scroll-behavior: smooth; }
    #article-body h2, #article-body h3, #article-body h4 { scroll-margin-top: 110px; }
    .post-layout { max-width: 768px; margin: 0 auto; }
    .post-layout.has-toc { max-width: 1064px; display: grid; grid-template-columns: 240px minmax(0, 768px); gap: 56px; justify-content: center; }
    .post-main { min-width: 0; }
    .toc-col { align-self: start; position: sticky; top: 110px; max-height: calc(100vh - 140px); overflow-y: auto; }
    .toc__title { font-size: 13px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: #3F6B4F; margin-bottom: 18px; }
    .toc__list, .toc__list ul { list-style: none; margin: 0; padding: 0; }
    .toc__list { display: flex; flex-direction: column; gap: 14px; }
    .toc__list ul { margin-top: 12px; padding-left: 14px; display: flex; flex-direction: column; gap: 10px; }
    .toc__list li { font-size: 15px; line-height: 1.45; }
    .toc__list ul li { font-size: 14px; }
    .toc a { color: #334155; text-decoration: none; display: block; }
    .toc a:hover { color: #0f172a; }
    .toc a.is-active { color: #0f172a; font-weight: 600; }
    @media (max-width: 1100px) {
      .post-layout.has-toc { display: block; max-width: 768px; }
      .toc-col { position: static; max-height: none; overflow: visible; margin-bottom: 40px; padding: 24px 28px; border-radius: 24px; background: #fff; border: 1px solid #e2e8f0; }
    }
  </style>
</head>
<body class="bg-[#fafafa] font-sans antialiased text-[#0f172a] selection:bg-[#10B981] selection:text-white relative">
    <!-- Navbar -->
    <div class="flex justify-center w-full fixed top-0 left-0 z-50">
      <nav class="fade-in-down mt-[28px] w-[86%] max-w-6xl h-[60px] bg-white/90 backdrop-blur-md border border-[#e2e8f0] rounded-[20px] shadow-[0_4px_20px_rgba(0,0,0,0.03)] px-[32px] flex items-center justify-between">
        <a href="/" class="flex flex-1 items-center gap-[12px]">
          <div class="w-[32px] h-[32px] flex items-center justify-center shrink-0">
             <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full drop-shadow-[0_4px_10px_rgba(16,185,129,0.2)]">
               <path d="M20 4L36 20L20 36L4 20L20 4Z" fill="url(#brandGrad1)" fill-opacity="0.15" stroke="url(#brandGrad1)" stroke-width="3" stroke-linejoin="round" class="animate-pulse"/>
               <path d="M12 20L20 12L28 20" stroke="#10B981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
               <path d="M16 24L20 20L24 24" stroke="#3B82F6" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
               <circle cx="20" cy="20" r="2" fill="#10B981"/>
               <defs>
                 <linearGradient id="brandGrad1" x1="4" y1="4" x2="36" y2="36" gradientUnits="userSpaceOnUse">
                   <stop stop-color="#10B981"/>
                   <stop offset="1" stop-color="#3B82F6"/>
                 </linearGradient>
               </defs>
             </svg>
          </div>
          <span class="text-[#0f172a] font-bold text-[18px] tracking-tight whitespace-nowrap">FlipBite</span>
      </a>
        <div id="desktop-nav-links" class="hidden md:flex flex-none items-center gap-[32px] relative">
          <div id="nav-hover-slider" class="absolute -bottom-[4px] left-0 h-[2px] bg-[#10B981] rounded-full pointer-events-none z-10" style="opacity: 0; width: 0;"></div>
          <a href="/" class="nav-top-link text-[#4B5563] text-[15px] font-medium hover:text-[#0f172a] transition-colors">Home</a>
          <div class="relative group">
            <span tabindex="0" class="nav-top-link flex items-center gap-[4px] text-[#4B5563] text-[15px] font-medium hover:text-[#0f172a] transition-colors cursor-default select-none">
              Services
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="group-hover:rotate-180 transition-transform duration-300"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </span>
            <div class="absolute top-full left-1/2 -translate-x-1/2 pt-[16px] opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 z-20">
              <div class="bg-white border border-[#e2e8f0] rounded-[16px] shadow-[0_20px_40px_rgba(0,0,0,0.08)] p-[8px] w-[220px] flex flex-col">
                <a href="/listicles" class="px-[16px] py-[10px] rounded-[10px] text-[#0f172a] text-[14px] font-medium hover:bg-[#F8FAFC] transition-colors">Listicle Placements</a>
              <a href="/roundups" class="px-[16px] py-[10px] rounded-[10px] text-[#0f172a] text-[14px] font-medium hover:bg-[#F8FAFC] transition-colors">Roundup Placements</a>
              <a href="/link-building" class="px-[16px] py-[10px] rounded-[10px] text-[#0f172a] text-[14px] font-medium hover:bg-[#F8FAFC] transition-colors">Link Building</a>
                <a href="/influencer-marketing" class="px-[16px] py-[10px] rounded-[10px] text-[#0f172a] text-[14px] font-medium hover:bg-[#F8FAFC] transition-colors">Influencer Marketing</a>
              </div>
            </div>
          </div>
          <a href="/blog" class="nav-top-link text-[#0f172a] text-[15px] font-bold transition-colors after:bg-[#10B981]">Blog</a>
          <a href="/contact" class="nav-top-link text-[#4B5563] text-[15px] font-medium hover:text-[#0f172a] transition-colors">Contact</a>
        </div>
        <div class="hidden md:flex flex-1 items-center justify-end">
          <a href="/contact" class="bg-[#111827] text-white px-[20px] py-[10px] rounded-[14px] font-medium text-[14px] hover:bg-[#1E293B] transition-all duration-300">Free Audit</a>
        </div>
        <!-- Mobile Toggle -->
        <div class="md:hidden flex flex-1 justify-end">
          <button id="mobile-menu-btn" class="text-[#0f172a] focus:outline-none">
            <svg id="menu-icon-open" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M4 6H20M4 12H20M4 18H20" />
            </svg>
            <svg id="menu-icon-close" class="hidden" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M6 18L18 6M6 6L18 18" />
            </svg>
          </button>
        </div>
      </nav>
      <!-- Mobile Menu -->
      <div id="mobile-menu"
        class="absolute top-[100px] w-[86%] max-w-6xl bg-white/95 backdrop-blur-md border border-[#e2e8f0] rounded-[20px] shadow-xl flex flex-col md:hidden overflow-hidden transition-all duration-300 origin-top opacity-0 scale-y-95 invisible">
        <div class="p-[24px] flex flex-col gap-[20px]">
          <a href="/" class="text-[#4B5563] text-[16px] font-medium hover:text-[#0f172a]">Home</a>
          <span class="text-[#4B5563] text-[16px] font-medium">Services</span>
          <div class="pl-[16px] flex flex-col gap-[16px] -mt-[4px]">
            <a href="/listicles" class="text-[#94A3B8] text-[14px] font-medium hover:text-[#0f172a]">Listicle Placements</a>
          <a href="/roundups" class="text-[#94A3B8] text-[14px] font-medium hover:text-[#0f172a]">Roundup Placements</a>
          <a href="/link-building" class="text-[#94A3B8] text-[14px] font-medium hover:text-[#0f172a]">Link Building</a>
            <a href="/influencer-marketing" class="text-[#94A3B8] text-[14px] font-medium hover:text-[#0f172a]">Influencer Marketing</a>
          </div>
          <a href="/blog" class="text-[#0f172a] text-[16px] font-bold">Blog</a>
          <a href="/contact" class="text-[#4B5563] text-[16px] font-medium hover:text-[#0f172a]">Contact</a>
          <a href="/contact"
            class="text-center bg-[#111827] text-white px-[20px] py-[12px] rounded-[14px] font-medium text-[15px]">Free
            Audit</a>
        </div>
      </div>
    </div>

    <!-- ARTICLE -->
    <article class="pt-[200px] <?= $post !== null ? 'post-article' : 'pb-[160px]' ?> px-4">
      <div class="post-wide">
      <nav aria-label="Breadcrumb" class="fade-in-up text-[#475569] text-[14px] font-medium mb-[32px]">
        <ol class="flex flex-wrap items-center gap-[8px]">
          <li><a href="/" class="hover:text-[#0f172a] transition-colors">Home</a></li>
          <li aria-hidden="true">/</li>
          <li><a href="/blog" class="hover:text-[#0f172a] transition-colors">Blog</a></li>
<?php if ($post !== null): ?>
          <li aria-hidden="true">/</li>
          <li aria-current="page" class="text-[#0f172a] truncate max-w-[260px] md:max-w-none"><?= fb_h($post['title']) ?></li>
<?php endif; ?>
        </ol>
      </nav>

<?php if ($post === null): ?>
      <div class="text-center py-[80px]">
        <h1 class="text-[32px] font-bold text-[#0f172a] mb-[12px]">Article not found</h1>
        <p class="text-[#475569] text-[16px] mb-[24px]">This post may have been moved or removed.</p>
        <a href="/blog" class="inline-flex items-center gap-[8px] bg-[#111827] text-white px-[24px] py-[12px] rounded-[14px] font-medium text-[14px] hover:bg-[#1E293B] transition-all duration-300">Back to Blog</a>
      </div>
      </div>
<?php else: ?>
<?php
    $hasUpdate = $modIso !== '' && $modIso !== $dateIso;
    $metaDate = $hasUpdate ? $modIso : $dateIso;
?>
        <header class="post-hero<?= $post['image'] !== '' ? ' has-cover' : '' ?>">
<?php if ($post['image'] !== ''): ?>
          <div class="post-hero__cover fade-in-up delay-100">
            <img src="/<?= fb_h(ltrim($post['image'], '/')) ?>" alt="<?= fb_h($post['title']) ?>" fetchpriority="high">
          </div>
<?php endif; ?>
          <div class="post-hero__text fade-in-up delay-100">
            <div class="post-hero__trail">
              <a href="/blog">Blog</a><span aria-hidden="true">&rsaquo;</span><span class="pill"><?= fb_h($post['category'] ?: 'General') ?></span>
            </div>
            <p class="post-hero__meta"><?= $hasUpdate ? 'Last updated' : 'Published' ?> <time datetime="<?= fb_h($metaDate) ?>"><?= fb_h(fb_date_long($metaDate)) ?></time> &middot; <?= (int) $post['read_time'] ?> min read</p>
            <h1 class="post-hero__title"><?= fb_h($post['title']) ?></h1>
<?php if ($post['excerpt'] !== ''): ?>
            <p class="post-hero__excerpt"><?= fb_h($post['excerpt']) ?></p>
<?php endif; ?>
            <div class="post-hero__author">
<?php if ($authorImg !== ''): ?>
              <img src="/<?= fb_h($authorImg) ?>" alt="<?= fb_h($post['author']) ?>" width="44" height="44">
<?php else: ?>
              <div class="initial"><?= fb_h(mb_substr($post['author'] ?: '?', 0, 1)) ?></div>
<?php endif; ?>
              <div>
                <div class="post-hero__by">Written by</div>
                <div class="post-hero__name"><?= fb_h($post['author'] ?: 'FlipBite Team') ?></div>
<?php if ($post['author_role'] !== ''): ?>
                <div class="post-hero__role"><?= fb_h($post['author_role']) ?></div>
<?php endif; ?>
              </div>
            </div>
          </div>
        </header>
      </div>

      <div class="post-layout<?= $showToc ? ' has-toc' : '' ?>">
<?php if ($showToc): ?>
        <aside class="toc-col">
        <nav class="toc" aria-label="Table of contents">
          <div class="toc__title">Table of contents</div>
          <ul class="toc__list">
<?php
    // Group each h3 under the h2 before it. An h3 with no h2 above it becomes a top-level entry.
    $tocGroups = [];
    foreach ($toc as $h) {
        if ($h['level'] === 3 && $tocGroups) { $tocGroups[count($tocGroups) - 1]['children'][] = $h; }
        else { $tocGroups[] = ['item' => $h, 'children' => []]; }
    }
    foreach ($tocGroups as $g):
?>
            <li><a href="#<?= fb_h($g['item']['id']) ?>"><?= fb_h($g['item']['text']) ?></a>
<?php if ($g['children']): ?>
              <ul>
<?php foreach ($g['children'] as $c): ?>
                <li><a href="#<?= fb_h($c['id']) ?>"><?= fb_h($c['text']) ?></a></li>
<?php endforeach; ?>
              </ul>
<?php endif; ?>
            </li>
<?php endforeach; ?>
          </ul>
        </nav>
        </aside>
<?php endif; ?>
        <div class="post-main">
<?php if ($post['key_points']): ?>
        <section class="key-points fade-in-up delay-200" aria-label="Key points">
          <h2 class="key-points__title">Key points</h2>
          <ul>
<?php foreach ($post['key_points'] as $point): ?>
            <li><?= fb_md_inline($point) ?></li>
<?php endforeach; ?>
          </ul>
        </section>
<?php endif; ?>
        <div id="article-body" class="fade-in-up delay-200">
<?= $bodyHtml ?>
        </div>
<?php if ($post['author_bio'] !== '' || $authorUrl !== ''): ?>
        <section class="author-box" aria-label="About the author">
          <div class="author-box__avatar">
<?php if ($authorImg !== ''): ?>
            <img src="/<?= fb_h($authorImg) ?>" alt="<?= fb_h($post['author']) ?>" width="72" height="72" loading="lazy">
<?php else: ?>
            <?= fb_h(mb_substr($post['author'] ?: '?', 0, 1)) ?>
<?php endif; ?>
          </div>
          <div>
            <div class="author-box__label">About the author</div>
            <div class="author-box__name"><?= fb_h($post['author'] ?: 'FlipBite Team') ?></div>
<?php if ($post['author_role'] !== ''): ?>
            <div class="author-box__role"><?= fb_h($post['author_role']) ?></div>
<?php endif; ?>
<?php if ($post['author_bio'] !== ''): ?>
            <p class="author-box__bio"><?= fb_h($post['author_bio']) ?></p>
<?php endif; ?>
<?php if ($authorUrl !== ''): ?>
            <a class="author-box__link" href="<?= fb_h($authorUrl) ?>" target="_blank" rel="me noopener">View profile &rarr;</a>
<?php endif; ?>
          </div>
        </section>
<?php endif; ?>
        </div>
      </div>
<?php endif; ?>
    </article>

<?php if ($post !== null): ?>
    <!-- CTA -->
    <section class="cta-band" aria-labelledby="cta-title">
      <div class="cta-band__inner">
        <h2 id="cta-title" class="cta-band__title">See where your brand stands in AI answers</h2>
        <p class="cta-band__text">Request a free citation audit to see how AI engines cite your brand today.</p>
        <a href="/contact" class="cta-band__btn">Request a free audit</a>
      </div>
    </section>

<?php
    $related = array_values(array_filter(fb_all_posts(), fn($p) => $p['slug'] !== $post['slug']));
    usort($related, fn($a, $b) => (($b['category'] === $post['category']) <=> ($a['category'] === $post['category'])));
    $related = array_slice($related, 0, 3);
    if ($related):
?>
    <!-- Other articles -->
    <section class="rel" aria-labelledby="rel-title">
      <div class="rel__inner">
        <h2 id="rel-title" class="rel__title">Other articles you may like</h2>
        <div class="rel__grid">
<?php foreach ($related as $r):
        $rts = strtotime($r['date']);
        $rwhen = $rts ? date('M j, Y', $rts) : '';
        $rcat = $r['category'] !== '' ? $r['category'] : 'General';
?>
          <a href="/blog/<?= fb_h(rawurlencode($r['slug'])) ?>" class="rel-card">
            <div class="rel-card__cover">
<?php if ($r['image'] !== ''): ?>
              <img src="/<?= fb_h(ltrim($r['image'], '/')) ?>" alt="<?= fb_h($r['title']) ?>" loading="lazy">
<?php else: ?>
              <div class="rel-card__ph" aria-hidden="true">
                <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
              </div>
<?php endif; ?>
            </div>
            <div class="rel-card__body">
              <div class="rel-card__cat"><?= fb_h($rcat) ?></div>
              <h3 class="rel-card__title"><?= fb_h($r['title']) ?></h3>
              <div class="rel-card__meta"><?= fb_h($rwhen) ?> &middot; <?= (int) $r['read_time'] ?> min read</div>
            </div>
          </a>
<?php endforeach; ?>
        </div>
      </div>
    </section>
<?php endif; ?>
<?php endif; ?>

    <!-- Footer -->
  <footer class="ft">
    <div class="ft__inner">
      <div class="ft__cols">
        <div class="ft__brand">
          <a href="/" class="ft__logo" aria-label="FlipBite home">
            <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <path d="M20 4L36 20L20 36L4 20L20 4Z" fill="url(#brandGrad2)" fill-opacity="0.15" stroke="url(#brandGrad2)" stroke-width="3" stroke-linejoin="round"/>
              <path d="M12 20L20 12L28 20" stroke="#10B981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M16 24L20 20L24 24" stroke="#3B82F6" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
              <circle cx="20" cy="20" r="2" fill="#10B981"/>
              <defs>
                <linearGradient id="brandGrad2" x1="4" y1="4" x2="36" y2="36" gradientUnits="userSpaceOnUse">
                  <stop stop-color="#10B981"/>
                  <stop offset="1" stop-color="#3B82F6"/>
                </linearGradient>
              </defs>
            </svg>
            <span>FlipBite</span>
          </a>
          <p>Listicle and roundup placements that help your brand get cited in AI-generated answers.</p>
        </div>
        <nav class="ft__col" aria-label="Services">
          <h4>Capabilities</h4>
          <ul>
            <li><a href="/listicles">Listicle Placements</a></li>
            <li><a href="/roundups">Roundup Placements</a></li>
            <li><a href="/link-building">Link Building</a></li>
            <li><a href="/influencer-marketing">Influencer Marketing</a></li>
          </ul>
        </nav>
        <nav class="ft__col" aria-label="Resources">
          <h4>Resources</h4>
          <ul>
            <li><a href="/blog">Blog</a></li>
          </ul>
        </nav>
        <nav class="ft__col" aria-label="Get started">
          <h4>Connect</h4>
          <ul>
            <li><a href="/contact">Free Citation Audit</a></li>
            <li><a href="/contact">Contact</a></li>
          </ul>
        </nav>
      </div>
      <div class="ft__mark" aria-hidden="true">
        <svg viewBox="0 0 1000 285" preserveAspectRatio="xMidYMax meet" xmlns="http://www.w3.org/2000/svg" focusable="false">
          <defs>
            <linearGradient id="ftMarkGrad" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#BFEBDD" stop-opacity=".75"/>
              <stop offset="1" stop-color="#8DB8FB" stop-opacity=".95"/>
            </linearGradient>
          </defs>
          <text x="0" y="228" textLength="1000" lengthAdjust="spacingAndGlyphs" fill="url(#ftMarkGrad)">flipbite</text>
        </svg>
      </div>
    </div>
    <div class="ft__bar">
      <div class="ft__barin">
        <span>&copy; 2026 FlipBite. All rights reserved.</span>
        <span><a href="/blog">Blog</a> &middot; <a href="/contact">Contact</a></span>
      </div>
    </div>
  </footer>

    <!-- Mobile menu toggle -->
    <script>
      const mobileBtn = document.getElementById('mobile-menu-btn');
      const mobileMenu = document.getElementById('mobile-menu');
      const menuIconOpen = document.getElementById('menu-icon-open');
      const menuIconClose = document.getElementById('menu-icon-close');
      if (mobileBtn && mobileMenu) {
        mobileBtn.addEventListener('click', () => {
          const isOpen = mobileMenu.classList.contains('opacity-100');
          if (isOpen) {
            mobileMenu.classList.remove('opacity-100', 'scale-y-100', 'visible');
            mobileMenu.classList.add('opacity-0', 'scale-y-95', 'invisible');
            menuIconOpen.classList.remove('hidden');
            menuIconClose.classList.add('hidden');
          } else {
            mobileMenu.classList.remove('opacity-0', 'scale-y-95', 'invisible');
            mobileMenu.classList.add('opacity-100', 'scale-y-100', 'visible');
            menuIconOpen.classList.add('hidden');
            menuIconClose.classList.remove('hidden');
          }
        });
      }
    </script>

    <script>
      // Smooth Navbar Hover Animation (same as other pages)
      document.addEventListener('DOMContentLoaded', () => {
        const navContainer = document.getElementById('desktop-nav-links');
        const slider = document.getElementById('nav-hover-slider');
        if (navContainer && slider) {
          const navItems = navContainer.querySelectorAll('.nav-top-link');
          let activeItem = Array.from(navItems).find(item => item.classList.contains('text-[#0f172a]') && item.classList.contains('font-bold'));
          function updateSlider(element) {
            const containerRect = navContainer.getBoundingClientRect();
            const rect = element.getBoundingClientRect();
            slider.style.left = `${rect.left - containerRect.left}px`;
            slider.style.width = `${rect.width}px`;
          }
          if (activeItem) {
            slider.style.transition = 'none';
            updateSlider(activeItem);
            slider.style.opacity = '1';
            setTimeout(() => { slider.style.transition = 'all 0.3s cubic-bezier(0.25, 1, 0.5, 1)'; }, 50);
          }
          navItems.forEach(item => {
            item.addEventListener('mouseenter', () => { updateSlider(item); slider.style.opacity = '1'; });
          });
          navContainer.addEventListener('mouseleave', () => {
            if (activeItem) updateSlider(activeItem); else slider.style.opacity = '0';
          });
        }
      });
    </script>
    <script>
      // Highlights the table of contents entry for the section being read.
      (function () {
        var links = document.querySelectorAll('.toc a[href^="#"]');
        if (!links.length || !('IntersectionObserver' in window)) return;
        var byId = {};
        links.forEach(function (a) { byId[decodeURIComponent(a.getAttribute('href').slice(1))] = a; });
        var heads = Object.keys(byId).map(function (id) { return document.getElementById(id); }).filter(Boolean);
        var current = null;
        function setActive(id) {
          if (current === id) return;
          current = id;
          links.forEach(function (a) { a.classList.remove('is-active'); });
          if (byId[id]) byId[id].classList.add('is-active');
        }
        var io = new IntersectionObserver(function (entries) {
          entries.forEach(function (e) { if (e.isIntersecting) setActive(e.target.id); });
        }, { rootMargin: '-110px 0px -65% 0px' });
        heads.forEach(function (h) { io.observe(h); });
      })();
    </script>
</body>
</html>
