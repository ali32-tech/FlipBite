<?php
// Blog index, server-rendered so the post list is in the HTML crawlers receive.
// The inline script below still powers search and category filters.
require __DIR__ . '/posts-lib.php';

$posts = fb_all_posts();
$featured = null;
foreach ($posts as $p) { if (!empty($p['featured'])) { $featured = $p; break; } }
if ($featured === null && $posts) $featured = $posts[0];
$rest = array_values(array_filter($posts, fn($p) => !$featured || $p['slug'] !== $featured['slug']));

function fb_featured_card(array $post): string {
    [$t, $bg, $bd] = fb_category_style($post['category']);
    $url = '/blog/' . rawurlencode($post['slug']);
    $cover = $post['image'] !== ''
        ? '<img src="/' . fb_h(ltrim($post['image'], '/')) . '" alt="' . fb_h($post['title']) . '" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-1000">'
        : '<div class="absolute inset-0 bg-gradient-to-br from-[#0f172a] via-[#1E293B] to-[#10B981]/40"></div>
             <div class="absolute inset-0 flex items-center justify-center opacity-20 group-hover:scale-110 transition-transform duration-700">
               <svg width="90" height="90" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
             </div>';
    ob_start(); ?>
          <a href="<?= fb_h($url) ?>" class="relative rounded-[32px] overflow-hidden group cursor-pointer flex items-end min-h-[420px] md:min-h-[480px] shadow-[0_20px_60px_rgba(15,23,42,0.12)]">
            <?= $cover ?>
            <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent"></div>
            <div class="absolute top-[24px] left-[24px] flex items-center gap-[10px]">
              <span class="bg-white/95 backdrop-blur-sm text-[#0f172a] font-bold text-[11px] uppercase tracking-wider px-[12px] py-[6px] rounded-full">Featured</span>
              <span class="<?= $t ?> font-bold text-[11px] uppercase tracking-wider <?= $bg ?> px-[12px] py-[6px] rounded-full border <?= $bd ?>"><?= fb_h($post['category']) ?></span>
            </div>
            <div class="relative z-10 p-[32px] md:p-[48px] w-full md:max-w-[720px]">
              <span class="text-white/70 text-[13px] font-medium"><?= fb_h(fb_date_long($post['date'])) ?></span>
              <h2 class="text-[28px] md:text-[42px] font-bold text-white leading-[1.1] mt-[8px] mb-[16px] group-hover:text-[#A7F3D0] transition-colors duration-300"><?= fb_h($post['title']) ?></h2>
              <p class="text-white/80 text-[15px] md:text-[17px] leading-relaxed mb-[24px] max-w-[560px]"><?= fb_h($post['excerpt']) ?></p>
              <div class="flex items-center gap-[12px]">
                <div class="w-[36px] h-[36px] rounded-full bg-white/15 border border-white/30 flex items-center justify-center text-white font-bold text-[14px] shrink-0"><?= fb_h(mb_substr($post['author'] ?: '?', 0, 1)) ?></div>
                <div>
                  <div class="text-white font-bold text-[14px]"><?= fb_h($post['author']) ?></div>
                  <div class="text-white/60 text-[12px]"><?= fb_h($post['author_role']) ?></div>
                </div>
              </div>
            </div>
          </a>
<?php
    return ob_get_clean();
}

function fb_grid_card(array $post, string $delayClass): string {
    [$t, $bg, $bd] = fb_category_style($post['category']);
    $url = '/blog/' . rawurlencode($post['slug']);
    $cover = $post['image'] !== ''
        ? '<img src="/' . fb_h(ltrim($post['image'], '/')) . '" alt="' . fb_h($post['title']) . '" class="w-full h-full object-cover group-hover:scale-110 transition-all duration-500">'
        : '<div class="w-full h-full flex items-center justify-center"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg></div>';
    ob_start(); ?>
          <a href="<?= fb_h($url) ?>" class="bg-white rounded-[24px] overflow-hidden group cursor-pointer fade-in-up <?= $delayClass ?> border border-[#e2e8f0] hover:border-[#10B981]/30 hover:shadow-[0_20px_50px_rgba(15,23,42,0.08)] hover:-translate-y-1 transition-all duration-300">
            <div class="relative h-[190px] bg-[#F1F5F9] overflow-hidden">
              <?= $cover ?>
              <span class="absolute top-[14px] left-[14px] <?= $t ?> font-bold text-[11px] uppercase tracking-wider <?= $bg ?> px-[10px] py-[4px] rounded-full border <?= $bd ?>"><?= fb_h($post['category']) ?></span>
            </div>
            <div class="p-[24px]">
              <span class="text-[#94A3B8] text-[12px] font-medium"><?= fb_h(fb_date_long($post['date'])) ?></span>
              <h3 class="text-[19px] font-bold text-[#0f172a] mt-[6px] mb-[10px] leading-[1.3] group-hover:text-[#10B981] transition-colors"><?= fb_h($post['title']) ?></h3>
              <p class="text-[#475569] text-[14px] leading-relaxed mb-[16px] line-clamp-3"><?= fb_h($post['excerpt']) ?></p>
              <span class="inline-flex items-center gap-[6px] text-[#0f172a] text-[13px] font-bold group-hover:gap-[10px] transition-all">
                Read Article
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
              </span>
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
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FlipBite Blog: Technical Teardowns and Search Research</title>
    <meta name="description" content="Technical teardowns, algorithmic research, and search architecture insights from the FlipBite engineering team.">
    <meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
    <link rel="canonical" href="https://flipbite.com/blog">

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
    <!-- Tailwind v4 CDN -->
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style type="text/tailwindcss">
      @theme { --font-sans: 'Inter', sans-serif; }
      .fade-in-up { animation: fadeInUp 1s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; transform: translateY(30px); }
      .fade-in-down { animation: fadeInDown 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; transform: translateY(-20px); }
      .float-slow { animation: float 6s ease-in-out infinite; }
      .float-fast { animation: float 4s ease-in-out infinite; }
      .pulse-glow { animation: pulseGlow 4s ease-in-out infinite alternate; }
      .delay-100 { animation-delay: 100ms; }
      .delay-200 { animation-delay: 200ms; }
      .delay-300 { animation-delay: 300ms; }
      .delay-400 { animation-delay: 400ms; }
      @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
      @keyframes fadeInDown { to { opacity: 1; transform: translateY(0); } }
      @keyframes float { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-15px); } }
      @keyframes pulseGlow { 0% { opacity: 0.3; transform: scale(1); } 100% { opacity: 0.6; transform: scale(1.1); } }
      .glass-card { background: rgba(255, 255, 255, 0.85); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid rgba(16, 185, 129, 0.15); }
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
    <header class="relative pt-[180px] pb-[64px] overflow-hidden">
      <div class="absolute top-[-10%] left-1/2 -translate-x-1/2 w-[700px] h-[500px] bg-[#A7F3D0] rounded-full blur-[150px] pulse-glow pointer-events-none -z-10 opacity-60"></div>
      <div class="absolute top-[25%] left-[8%] w-[10px] h-[10px] rounded-full bg-[#3B82F6]/40 float-slow pointer-events-none"></div>
      <div class="absolute top-[15%] right-[10%] w-[14px] h-[14px] rounded-full bg-[#10B981]/30 float-fast pointer-events-none"></div>

      <div class="max-w-6xl mx-auto px-4 text-center fade-in-up relative z-10">
        <div class="inline-flex items-center gap-[8px] bg-white px-[16px] py-[8px] rounded-full border border-[#e2e8f0] shadow-sm mb-[24px]">
          <div class="w-[8px] h-[8px] rounded-full bg-[#3B82F6] animate-pulse"></div>
          <span class="text-[#0f172a] font-medium text-[13px] tracking-wide uppercase">Intelligence</span>
        </div>
        <h1 class="text-[48px] md:text-[72px] font-extrabold tracking-tight mb-[20px] leading-[1.05]">Engineering Logs.</h1>
        <p class="text-[#475569] text-[18px] md:text-[22px] max-w-2xl mx-auto leading-relaxed mb-[40px]">Technical teardowns, algorithmic research, and search architecture insights.</p>

        <!-- Search -->
        <div class="relative max-w-[440px] mx-auto mb-[28px]">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="absolute left-[18px] top-1/2 -translate-y-1/2 pointer-events-none"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
          <input id="search-input" type="text" placeholder="Search articles..."
            class="w-full pl-[48px] pr-[16px] py-[14px] rounded-full border border-[#e2e8f0] bg-white text-[15px] shadow-sm focus:outline-none focus:border-[#10B981] focus:ring-[3px] focus:ring-[#10B981]/10 transition-all">
        </div>

        <!-- Category filter -->
        <div id="category-filters" class="flex flex-wrap items-center justify-center gap-[10px]"></div>
      </div>
    </header>

    <!-- FEATURED ARTICLE -->
    <section id="featured-slot" class="max-w-6xl mx-auto px-4 mb-[64px] fade-in-up delay-100"><?= $featured ? fb_featured_card($featured) : '' ?></section>

    <!-- GRID -->
    <section id="grid-slot" class="max-w-6xl mx-auto px-4 pb-[100px] grid grid-cols-1 md:grid-cols-3 gap-[28px]"><?php foreach ($rest as $i => $p) { echo fb_grid_card($p, 'delay-' . min(($i + 2) * 100, 400)); } ?></section>

    <!-- No-results state -->
    <section id="no-results-slot" class="hidden max-w-2xl mx-auto px-4 pb-[160px] text-center">
      <p class="text-[#475569] text-[18px]">No articles match your search.</p>
    </section>

    <!-- Empty state (shown only if no posts exist) -->
    <section id="empty-slot" class="<?= $posts ? 'hidden ' : '' ?>max-w-2xl mx-auto px-4 pb-[160px] text-center">
      <p class="text-[#475569] text-[18px]">No posts yet — check back soon.</p>
    </section>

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

    <!-- Dynamic post rendering -->
    <script>
      const CATEGORY_STYLES = {
        Research: { text: 'text-[#10B981]', bg: 'bg-[#F0FDF4]', border: 'border-[#bbf7d0]' },
        Technical: { text: 'text-[#3B82F6]', bg: 'bg-[#EFF6FF]', border: 'border-[#bfdbfe]' },
        Authority: { text: 'text-[#8B5CF6]', bg: 'bg-[#F5F3FF]', border: 'border-[#ddd6fe]' },
        Influencer: { text: 'text-[#F43F5E]', bg: 'bg-[#FFF1F2]', border: 'border-[#fecdd3]' },
      };
      const DEFAULT_STYLE = { text: 'text-[#64748B]', bg: 'bg-[#F1F5F9]', border: 'border-[#E2E8F0]' };

      let ALL_POSTS = [];
      let activeCategory = 'All';
      let searchQuery = '';

      function formatDate(iso) {
        if (!iso) return '';
        const d = new Date(iso);
        if (isNaN(d)) return iso;
        return d.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
      }

      function placeholderIcon() {
        return `<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>`;
      }

      function featuredCardHTML(post) {
        const style = CATEGORY_STYLES[post.category] || DEFAULT_STYLE;
        const cover = post.image
          ? `<img src="${post.image}" alt="${post.title}" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-1000">`
          : `<div class="absolute inset-0 bg-gradient-to-br from-[#0f172a] via-[#1E293B] to-[#10B981]/40"></div>
             <div class="absolute inset-0 flex items-center justify-center opacity-20 group-hover:scale-110 transition-transform duration-700">
               <svg width="90" height="90" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path></svg>
             </div>`;
        return `
          <a href="/blog/${encodeURIComponent(post.slug)}" class="relative rounded-[32px] overflow-hidden group cursor-pointer flex items-end min-h-[420px] md:min-h-[480px] shadow-[0_20px_60px_rgba(15,23,42,0.12)]">
            ${cover}
            <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/30 to-transparent"></div>
            <div class="absolute top-[24px] left-[24px] flex items-center gap-[10px]">
              <span class="bg-white/95 backdrop-blur-sm text-[#0f172a] font-bold text-[11px] uppercase tracking-wider px-[12px] py-[6px] rounded-full">Featured</span>
              <span class="${style.text} font-bold text-[11px] uppercase tracking-wider ${style.bg} px-[12px] py-[6px] rounded-full border ${style.border}">${post.category}</span>
            </div>
            <div class="relative z-10 p-[32px] md:p-[48px] w-full md:max-w-[720px]">
              <span class="text-white/70 text-[13px] font-medium">${formatDate(post.date)}</span>
              <h2 class="text-[28px] md:text-[42px] font-bold text-white leading-[1.1] mt-[8px] mb-[16px] group-hover:text-[#A7F3D0] transition-colors duration-300">${post.title}</h2>
              <p class="text-white/80 text-[15px] md:text-[17px] leading-relaxed mb-[24px] max-w-[560px]">${post.excerpt}</p>
              <div class="flex items-center gap-[12px]">
                <div class="w-[36px] h-[36px] rounded-full bg-white/15 border border-white/30 flex items-center justify-center text-white font-bold text-[14px] shrink-0">${(post.author || '?').charAt(0)}</div>
                <div>
                  <div class="text-white font-bold text-[14px]">${post.author}</div>
                  <div class="text-white/60 text-[12px]">${post.author_role || ''}</div>
                </div>
              </div>
            </div>
          </a>`;
      }

      function gridCardHTML(post, delayClass) {
        const style = CATEGORY_STYLES[post.category] || DEFAULT_STYLE;
        const cover = post.image
          ? `<img src="${post.image}" alt="${post.title}" class="w-full h-full object-cover group-hover:scale-110 transition-all duration-500">`
          : `<div class="w-full h-full flex items-center justify-center">${placeholderIcon()}</div>`;
        return `
          <a href="/blog/${encodeURIComponent(post.slug)}" class="bg-white rounded-[24px] overflow-hidden group cursor-pointer fade-in-up ${delayClass} border border-[#e2e8f0] hover:border-[#10B981]/30 hover:shadow-[0_20px_50px_rgba(15,23,42,0.08)] hover:-translate-y-1 transition-all duration-300">
            <div class="relative h-[190px] bg-[#F1F5F9] overflow-hidden">
              ${cover}
              <span class="absolute top-[14px] left-[14px] ${style.text} font-bold text-[11px] uppercase tracking-wider ${style.bg} px-[10px] py-[4px] rounded-full border ${style.border}">${post.category}</span>
            </div>
            <div class="p-[24px]">
              <span class="text-[#94A3B8] text-[12px] font-medium">${formatDate(post.date)}</span>
              <h3 class="text-[19px] font-bold text-[#0f172a] mt-[6px] mb-[10px] leading-[1.3] group-hover:text-[#10B981] transition-colors">${post.title}</h3>
              <p class="text-[#475569] text-[14px] leading-relaxed mb-[16px] line-clamp-3">${post.excerpt}</p>
              <span class="inline-flex items-center gap-[6px] text-[#0f172a] text-[13px] font-bold group-hover:gap-[10px] transition-all">
                Read Article
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
              </span>
            </div>
          </a>`;
      }

      function renderFilters() {
        const categories = ['All', ...new Set(ALL_POSTS.map((p) => p.category))];
        const container = document.getElementById('category-filters');
        container.innerHTML = categories
          .map((cat) => {
            const isActive = cat === activeCategory;
            return `<button data-category="${cat}" class="filter-pill px-[16px] py-[8px] rounded-full text-[13px] font-bold transition-all ${isActive ? 'bg-[#111827] text-white' : 'bg-white text-[#475569] border border-[#e2e8f0] hover:border-[#10B981]/40'}">${cat}</button>`;
          })
          .join('');
        container.querySelectorAll('.filter-pill').forEach((btn) => {
          btn.addEventListener('click', () => {
            activeCategory = btn.dataset.category;
            render();
          });
        });
      }

      function render() {
        const featuredSlot = document.getElementById('featured-slot');
        const gridSlot = document.getElementById('grid-slot');
        const noResultsSlot = document.getElementById('no-results-slot');

        const q = searchQuery.trim().toLowerCase();
        let filtered = ALL_POSTS.filter((p) => {
          const matchesCategory = activeCategory === 'All' || p.category === activeCategory;
          const matchesSearch = !q || p.title.toLowerCase().includes(q) || p.excerpt.toLowerCase().includes(q);
          return matchesCategory && matchesSearch;
        });

        if (filtered.length === 0) {
          featuredSlot.innerHTML = '';
          gridSlot.innerHTML = '';
          noResultsSlot.classList.remove('hidden');
          return;
        }
        noResultsSlot.classList.add('hidden');

        const showFeatured = activeCategory === 'All' && !q;
        let featured = null;
        let rest = filtered;
        if (showFeatured) {
          featured = filtered.find((p) => p.featured) || filtered[0];
          rest = filtered.filter((p) => p.slug !== featured.slug);
        }

        featuredSlot.innerHTML = featured ? featuredCardHTML(featured) : '';
        gridSlot.innerHTML = rest.map((p, i) => gridCardHTML(p, `delay-${Math.min((i + 2) * 100, 400)}`)).join('');
      }

      document.getElementById('search-input').addEventListener('input', (e) => {
        searchQuery = e.target.value;
        render();
      });

      fetch('posts.php')
        .then((res) => (res.ok ? res.json() : []))
        .then((posts) => {
          if (!posts || posts.length === 0) {
            document.getElementById('featured-slot').remove();
            document.getElementById('grid-slot').remove();
            document.getElementById('category-filters').remove();
            document.getElementById('search-input').closest('div').remove();
            document.getElementById('empty-slot').classList.remove('hidden');
            return;
          }
          ALL_POSTS = posts;
          renderFilters();
          render();
        })
        .catch(() => {
          document.getElementById('featured-slot').remove();
          document.getElementById('grid-slot').remove();
          document.getElementById('empty-slot').classList.remove('hidden');
        });
    </script>

</body>
</html>
