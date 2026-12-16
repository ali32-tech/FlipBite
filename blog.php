<?php
// Blog index, server-rendered so the post list is in the HTML crawlers receive.
// The inline script below still powers search and category filters.
require __DIR__ . '/posts-lib.php';

$posts = fb_all_posts();
// Featured posts first, then newest first (the sort is stable, so date order is kept within each group).
usort($posts, fn($a, $b) => !empty($b['featured']) <=> !empty($a['featured']));
$categories = [];
foreach ($posts as $p) {
    $c = $p['category'] !== '' ? $p['category'] : 'General';
    if (!in_array($c, $categories, true)) $categories[] = $c;
}

// One card template drives the whole page; the filter and search script only shows and hides these cards.
function fb_blog_card(array $post, int $index): string {
    $url = '/blog/' . rawurlencode($post['slug']);
    $cat = $post['category'] !== '' ? $post['category'] : 'General';
    $ts = strtotime($post['date']);
    $when = $ts ? date('M j, Y', $ts) : '';
    $search = mb_strtolower($post['title'] . ' ' . $post['excerpt'] . ' ' . $cat);
    ob_start(); ?>
          <a href="<?= fb_h($url) ?>" class="bl-card" data-category="<?= fb_h($cat) ?>" data-search="<?= fb_h($search) ?>">
            <div class="bl-card__cover">
<?php if ($post['image'] !== ''): ?>
              <img src="/<?= fb_h(ltrim($post['image'], '/')) ?>" alt="<?= fb_h($post['title']) ?>"<?= $index >= 3 ? ' loading="lazy"' : '' ?>>
<?php else: ?>
              <div class="bl-card__ph" aria-hidden="true">
                <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
              </div>
<?php endif; ?>
<?php if (!empty($post['featured'])): ?>
              <span class="bl-card__badge">Featured</span>
<?php endif; ?>
            </div>
            <div class="bl-card__body">
              <div class="bl-card__cat"><?= fb_h($cat) ?></div>
              <h2 class="bl-card__title"><?= fb_h($post['title']) ?></h2>
              <div class="bl-card__meta"><?= fb_h($when) ?> &middot; <?= (int) $post['read_time'] ?> min read</div>
            </div>
          </a>
<?php
    return ob_get_clean();
}

$blogItems = [];
foreach ($posts as $i => $p) {
    $blogItems[] = ['@type' => 'BlogPosting', '@id' => fb_post_url($p['slug']) . '#article', 'headline' => $p['title'], 'url' => fb_post_url($p['slug'])]
        + (fb_date_iso($p['date']) ? ['datePublished' => fb_date_iso($p['date'])] : []);
}
$graph = [
    [
        '@type' => 'Blog',
        '@id' => FB_BASE_URL . '/blog#blog',
        'url' => FB_BASE_URL . '/blog',
        'name' => 'FlipBite Blog',
        'description' => 'Technical teardowns, algorithmic research, and search architecture insights from the FlipBite engineering team.',
        'publisher' => ['@id' => FB_BASE_URL . '/#organization'],
        'isPartOf' => ['@id' => FB_BASE_URL . '/#website'],
        'blogPost' => $blogItems,
        'inLanguage' => 'en',
    ],
    fb_org_node(),
    [
        '@type' => 'BreadcrumbList',
        '@id' => FB_BASE_URL . '/blog#breadcrumb',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => FB_BASE_URL . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => FB_BASE_URL . '/blog'],
        ],
    ],
];
?>
<!DOCTYPE html>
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
    <title>FlipBite Blog: Technical Teardowns and Search Research</title>
    <meta name="description" content="Technical teardowns, algorithmic research, and search architecture insights from the FlipBite engineering team.">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
    <link rel="canonical" href="https://flipbite.com/blog">
    <link rel="alternate" type="application/rss+xml" title="FlipBite Blog" href="https://flipbite.com/feed.xml">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="FlipBite">
    <meta property="og:url" content="https://flipbite.com/blog">
    <meta property="og:title" content="FlipBite Blog: Technical Teardowns and Search Research">
    <meta property="og:description" content="Technical teardowns, algorithmic research, and search architecture insights from the FlipBite engineering team.">
    <meta property="og:image" content="https://flipbite.com/og/og-blog.png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="FlipBite Blog: Technical Teardowns and Search Research">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="FlipBite Blog: Technical Teardowns and Search Research">
    <meta name="twitter:description" content="Technical teardowns, algorithmic research, and search architecture insights from the FlipBite engineering team.">
    <meta name="twitter:image" content="https://flipbite.com/og/og-blog.png">

    <meta name="theme-color" content="#10B981">

    <script type="application/ld+json">
<?= json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_HEX_TAG) ?>

    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/assets/site.css?v=20261206">
  <style>
    [hidden] { display: none !important; }
    .bl-wrap { max-width: 72rem; margin: 0 auto; padding: 0 16px; }
    .bl-head { padding: 168px 0 40px; }
    .bl-eyebrow { font-size: 13px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; color: #64748B; margin-bottom: 20px; }
    .bl-title { font-size: clamp(36px, 5.4vw, 64px); font-weight: 800; line-height: 1.08; letter-spacing: -.025em; color: #0f172a; max-width: 15em; margin-bottom: 40px; }
    .bl-controls { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 20px; }
    .bl-pills { display: flex; flex-wrap: wrap; gap: 12px; }
    .bl-pill { appearance: none; cursor: pointer; background: #fff; color: #1e293b; border: 1px solid #e2e8f0; border-radius: 9999px; padding: 12px 22px; font: inherit; font-size: 15px; font-weight: 500; box-shadow: 0 1px 2px rgba(15, 23, 42, .05); transition: border-color .2s, box-shadow .2s, background .2s, color .2s; }
    .bl-pill:hover { border-color: rgba(16, 185, 129, .5); box-shadow: 0 4px 14px rgba(15, 23, 42, .06); }
    .bl-pill.is-active { background: #111827; border-color: #111827; color: #fff; }
    .bl-search { position: relative; display: block; width: 100%; max-width: 240px; }
    .bl-search svg { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); pointer-events: none; }
    .bl-search input { width: 100%; padding: 12px 16px 12px 44px; border-radius: 9999px; border: 1px solid #e2e8f0; background: #fff; font: inherit; font-size: 15px; box-shadow: 0 1px 2px rgba(15, 23, 42, .05); }
    .bl-search input:focus { outline: none; border-color: #10B981; box-shadow: 0 0 0 3px rgba(16, 185, 129, .12); }
    .bl-gridwrap { padding-bottom: 120px; }
    .bl-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 28px; }
    .bl-card { display: block; background: #fff; border: 1px solid #e2e8f0; border-radius: 24px; overflow: hidden; transition: transform .3s, box-shadow .3s, border-color .3s; }
    .bl-card:hover { transform: translateY(-4px); border-color: rgba(16, 185, 129, .35); box-shadow: 0 20px 50px rgba(15, 23, 42, .08); }
    .bl-card__cover { position: relative; aspect-ratio: 16 / 10; background: #F1F5F9; overflow: hidden; }
    .bl-card__cover img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .6s; }
    .bl-card:hover .bl-card__cover img { transform: scale(1.03); }
    .bl-card__ph { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: rgba(255, 255, 255, .35); background: linear-gradient(135deg, #0f172a 0%, #134e4a 55%, #10B981 130%); }
    .bl-card__badge { position: absolute; top: 14px; left: 14px; background: rgba(255, 255, 255, .95); color: #0f172a; font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; padding: 6px 12px; border-radius: 9999px; }
    .bl-card__body { padding: 24px 24px 26px; }
    .bl-card__cat { font-size: 12px; font-weight: 600; letter-spacing: .1em; text-transform: uppercase; color: #475569; margin-bottom: 12px; }
    .bl-card__title { font-size: 21px; font-weight: 700; line-height: 1.3; letter-spacing: -.01em; color: #0f172a; margin-bottom: 14px; transition: color .2s; }
    .bl-card:hover .bl-card__title { color: #047857; }
    .bl-card__meta { font-size: 14px; color: #64748B; }
    .bl-empty { text-align: center; color: #475569; font-size: 18px; padding: 40px 16px 160px; }
    @media (max-width: 960px) { .bl-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 620px) { .bl-grid { grid-template-columns: minmax(0, 1fr); } .bl-head { padding-top: 140px; } .bl-search { max-width: none; } .bl-pill { padding: 10px 20px; } }
  </style>
  <link rel="icon" type="image/png" href="/flipbite-logo.png">
</head>
<body class="bg-[#fafafa] font-sans antialiased text-[#0f172a] selection:bg-[#10B981] selection:text-white relative overflow-x-hidden">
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

    <!-- HEADER -->
    <header class="bl-head">
      <div class="bl-wrap">
        <p class="bl-eyebrow">Welcome to the blog</p>
        <h1 class="bl-title">Research, teardowns, and guides from FlipBite</h1>
<?php if ($posts): ?>
        <div class="bl-controls">
          <div id="category-filters" class="bl-pills" role="group" aria-label="Filter articles by category">
            <button type="button" class="bl-pill is-active" data-category="All" aria-pressed="true">All</button>
<?php foreach ($categories as $c): ?>
            <button type="button" class="bl-pill" data-category="<?= fb_h($c) ?>" aria-pressed="false"><?= fb_h($c) ?></button>
<?php endforeach; ?>
          </div>
          <label class="bl-search">
            <span class="sr-only" style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)">Search articles</span>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            <input id="search-input" type="search" placeholder="Search articles..." autocomplete="off">
          </label>
        </div>
<?php endif; ?>
      </div>
    </header>

    <!-- ARTICLES -->
    <section class="bl-wrap bl-gridwrap">
<?php if ($posts): ?>
      <div id="grid-slot" class="bl-grid">
<?php foreach ($posts as $i => $p) { echo fb_blog_card($p, $i); } ?>
      </div>
<?php endif; ?>
    </section>

    <!-- No-results state -->
    <p id="no-results-slot" class="bl-empty" hidden>No articles match your search.</p>

<?php if (!$posts): ?>
    <!-- Empty state (shown only if no posts exist) -->
    <p id="empty-slot" class="bl-empty">No posts yet. Check back soon.</p>
<?php endif; ?>

    <!-- Footer -->
    <footer class="bg-[#F8FAFC] py-[80px] border-t border-[#e2e8f0] z-30">
      <div class="max-w-6xl mx-auto px-4 grid grid-cols-1 md:grid-cols-4 gap-[48px]">
        <div class="md:col-span-2">
          <div class="flex items-center gap-[12px] mb-[20px]">
            <div class="w-[28px] h-[28px] flex items-center justify-center shrink-0">
               <svg viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-full drop-shadow-[0_4px_10px_rgba(16,185,129,0.2)]">
                 <path d="M20 4L36 20L20 36L4 20L20 4Z" fill="url(#brandGrad2)" fill-opacity="0.15" stroke="url(#brandGrad2)" stroke-width="3" stroke-linejoin="round" class="animate-pulse"/>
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
            </div>
            <h3 class="text-[#0f172a] text-[20px] font-bold tracking-tight">FlipBite</h3>
          </div>
          <p class="text-[#475569] text-[15px] leading-relaxed max-w-[320px]">Listicle and roundup placements that help your brand get cited in AI-generated answers.</p>
        </div>
        <div>
          <h4 class="text-[#0f172a] font-bold text-[13px] uppercase tracking-[0.1em] mb-[24px]">Capabilities</h4>
          <ul class="flex flex-col gap-[16px]">
            <li><a href="/listicles" class="text-[#475569] hover:text-[#10B981] transition-colors text-[15px] font-medium">Listicle Placements</a></li>
          <li><a href="/roundups" class="text-[#475569] hover:text-[#10B981] transition-colors text-[15px] font-medium">Roundup Placements</a></li>
          <li><a href="/link-building" class="text-[#475569] hover:text-[#10B981] transition-colors text-[15px] font-medium">Link Building</a></li>
            <li><a href="/influencer-marketing" class="text-[#475569] hover:text-[#10B981] transition-colors text-[15px] font-medium">Influencer Marketing</a></li>
          </ul>
        </div>
        <div>
          <h4 class="text-[#0f172a] font-bold text-[13px] uppercase tracking-[0.1em] mb-[24px]">Connect</h4>
          <ul class="flex flex-col gap-[16px]">
            <li><a href="/contact" class="text-[#475569] hover:text-[#10B981] transition-colors text-[15px] font-medium">Free Citation Audit</a></li>
            <li><a href="/blog" class="text-[#475569] hover:text-[#10B981] transition-colors text-[15px] font-medium">Blog</a></li>
          </ul>
        </div>
      </div>
      <div class="max-w-6xl mx-auto px-4 mt-[80px] pt-[32px] border-t border-[#E2E8F0] flex flex-col md:flex-row justify-between items-center gap-[16px]">
        <div class="text-[#475569] text-[14px] font-medium">&copy; 2026 FlipBite. All rights reserved.</div>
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
      // Smooth Navbar Hover Animation
      document.addEventListener('DOMContentLoaded', () => {
        const navContainer = document.getElementById('desktop-nav-links');
        const slider = document.getElementById('nav-hover-slider');

        if (navContainer && slider) {
          const navItems = navContainer.querySelectorAll('.nav-top-link');

          // Find the initially active item
          let activeItem = Array.from(navItems).find(item => item.classList.contains('text-[#0f172a]') && item.classList.contains('font-bold'));

          function updateSlider(element) {
            const containerRect = navContainer.getBoundingClientRect();
            const rect = element.getBoundingClientRect();

            // Calculate relative position
            const left = rect.left - containerRect.left;
            const width = rect.width;

            slider.style.left = `${left}px`;
            slider.style.width = `${width}px`;
          }

          if (activeItem) {
            // Set initial position without animation
            slider.style.transition = 'none';
            updateSlider(activeItem);
            slider.style.opacity = '1';

            // Re-enable animation
            setTimeout(() => {
              slider.style.transition = 'all 0.3s cubic-bezier(0.25, 1, 0.5, 1)';
            }, 50);
          } else {
             slider.style.transition = 'all 0.3s cubic-bezier(0.25, 1, 0.5, 1)';
          }

          navItems.forEach(item => {
            item.addEventListener('mouseenter', () => {
              updateSlider(item);
              slider.style.opacity = '1';
            });
          });

          navContainer.addEventListener('mouseleave', () => {
            if (activeItem) {
              updateSlider(activeItem);
            } else {
              slider.style.opacity = '0';
            }
          });

          // Handle window resize
          window.addEventListener('resize', () => {
             slider.style.transition = 'none';
             if (navContainer.matches(':hover')) {
                // If hovered, don't snap back to active, wait for mouseleave
             } else if (activeItem) {
                updateSlider(activeItem);
             }
             setTimeout(() => {
                slider.style.transition = 'all 0.3s cubic-bezier(0.25, 1, 0.5, 1)';
             }, 50);
          });
        }
      });
    </script>

    <!-- Category filter and search: shows and hides the server-rendered cards -->
    <script>
      (function () {
        var cards = Array.prototype.slice.call(document.querySelectorAll('#grid-slot .bl-card'));
        var pills = Array.prototype.slice.call(document.querySelectorAll('.bl-pill'));
        var input = document.getElementById('search-input');
        var none = document.getElementById('no-results-slot');
        if (!cards.length) return;
        var category = 'All';
        var query = '';

        function apply() {
          var shown = 0;
          cards.forEach(function (card) {
            var ok = (category === 'All' || card.dataset.category === category) &&
                     (!query || card.dataset.search.indexOf(query) !== -1);
            card.hidden = !ok;
            if (ok) shown++;
          });
          none.hidden = shown !== 0;
        }

        pills.forEach(function (pill) {
          pill.addEventListener('click', function () {
            category = pill.dataset.category;
            pills.forEach(function (p) {
              var on = p === pill;
              p.classList.toggle('is-active', on);
              p.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            apply();
          });
        });

        if (input) {
          input.addEventListener('input', function () {
            query = input.value.trim().toLowerCase();
            apply();
          });
        }
      })();
    </script>

</body>
</html>
