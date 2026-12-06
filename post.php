<?php
// Server-rendered blog post. Reached via /blog/<slug> (see .htaccess); the old
// /post?slug=<slug> URLs 301 to the new ones. Everything crawlers need (title,
// canonical, description, article body, schema) is in the HTML response.
require __DIR__ . '/posts-lib.php';

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? $_GET['slug'] : '';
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
    $style = fb_category_style($post['category']);
    $graph = [
        [
            '@type' => 'BlogPosting',
            '@id' => $pageUrl . '#article',
            'headline' => $post['title'],
            'description' => $pageDesc,
            'image' => $pageImage,
            'author' => ['@type' => 'Person', 'name' => $post['author']] + ($post['author_role'] !== '' ? ['jobTitle' => $post['author_role']] : []),
            'publisher' => ['@id' => FB_BASE_URL . '/#organization'],
            'mainEntityOfPage' => $pageUrl,
            'isPartOf' => ['@type' => 'Blog', '@id' => FB_BASE_URL . '/blog#blog'],
            'inLanguage' => 'en',
        ] + ($dateIso ? ['datePublished' => $dateIso, 'dateModified' => $dateIso] : []),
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
<?php endif; ?>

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
    <!-- Tailwind v4 CDN -->
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style type="text/tailwindcss">
      @theme { --font-sans: 'Inter', sans-serif; }
      .fade-in-up { animation: fadeInUp 1s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; transform: translateY(30px); }
      .fade-in-down { animation: fadeInDown 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards; opacity: 0; transform: translateY(-20px); }
      .delay-100 { animation-delay: 100ms; }
      .delay-200 { animation-delay: 200ms; }
      @keyframes fadeInUp { to { opacity: 1; transform: translateY(0); } }
      @keyframes fadeInDown { to { opacity: 1; transform: translateY(0); } }

      #article-body h2 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 40px 0 16px; letter-spacing: -0.01em; }
      #article-body h3 { font-size: 22px; font-weight: 700; color: #0f172a; margin: 32px 0 12px; }
      #article-body p { font-size: 18px; line-height: 1.8; color: #475569; margin-bottom: 20px; }
      #article-body ul { list-style: disc; padding-left: 24px; margin-bottom: 20px; }
      #article-body li { font-size: 18px; line-height: 1.8; color: #475569; margin-bottom: 8px; }
      #article-body strong { color: #0f172a; font-weight: 700; }
      #article-body a { color: #10B981; text-decoration: underline; }
      #article-body h4 { font-size: 18px; font-weight: 700; color: #0f172a; margin: 24px 0 8px; }
      #article-body ol { list-style: decimal; padding-left: 24px; margin-bottom: 20px; }
      #article-body em { font-style: italic; }
      #article-body blockquote { border-left: 4px solid #10B981; padding: 4px 0 4px 20px; margin: 24px 0; }
      #article-body blockquote p { margin-bottom: 0; }
      #article-body code { background: #F1F5F9; border-radius: 6px; padding: 2px 6px; font-size: 0.9em; }
      #article-body pre { background: #0f172a; color: #e2e8f0; border-radius: 16px; padding: 20px; overflow-x: auto; margin-bottom: 20px; }
      #article-body pre code { background: transparent; padding: 0; color: inherit; }
      #article-body hr { border: 0; border-top: 1px solid #e2e8f0; margin: 32px 0; }
    </style>
  <link rel="icon" type="image/png" href="/flipbite-logo.png">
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
    <article class="pt-[200px] pb-[160px] max-w-3xl mx-auto px-4">
      <a href="/blog" class="fade-in-up inline-flex items-center gap-[8px] text-[#475569] text-[14px] font-medium hover:text-[#0f172a] transition-colors mb-[32px]">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        Back to Blog
      </a>

<?php if ($post === null): ?>
      <div class="text-center py-[80px]">
        <h1 class="text-[32px] font-bold text-[#0f172a] mb-[12px]">Article not found</h1>
        <p class="text-[#475569] text-[16px] mb-[24px]">This post may have been moved or removed.</p>
        <a href="/blog" class="inline-flex items-center gap-[8px] bg-[#111827] text-white px-[24px] py-[12px] rounded-[14px] font-medium text-[14px] hover:bg-[#1E293B] transition-all duration-300">Back to Blog</a>
      </div>
<?php else: ?>
      <div>
        <div class="fade-in-up delay-100 flex items-center gap-[12px] mb-[24px]">
          <span class="font-bold text-[13px] uppercase tracking-wider px-[12px] py-[6px] rounded-full border <?= fb_h(implode(' ', $style)) ?>"><?= fb_h($post['category'] ?: 'General') ?></span>
          <time datetime="<?= fb_h($dateIso) ?>" class="text-[#475569] text-[14px] font-medium"><?= fb_h(fb_date_long($post['date'])) ?></time>
        </div>
        <h1 class="fade-in-up delay-100 text-[40px] md:text-[56px] font-extrabold text-[#0f172a] leading-[1.1] tracking-tight mb-[32px]"><?= fb_h($post['title']) ?></h1>
        <div class="fade-in-up delay-200 flex items-center gap-[16px] mb-[40px] pb-[40px] border-b border-[#e2e8f0]">
          <div class="w-[48px] h-[48px] rounded-full bg-[#E2E8F0] flex items-center justify-center text-[#475569] font-bold text-[16px]"><?= fb_h(mb_substr($post['author'] ?: '?', 0, 1)) ?></div>
          <div>
            <div class="text-[#0f172a] font-bold text-[15px]"><?= fb_h($post['author'] ?: 'FlipBite Team') ?></div>
            <div class="text-[#475569] text-[13px]"><?= fb_h($post['author_role']) ?></div>
          </div>
        </div>
<?php if ($post['image'] !== ''): ?>
        <img src="/<?= fb_h(ltrim($post['image'], '/')) ?>" alt="<?= fb_h($post['title']) ?>" class="fade-in-up delay-200 w-full h-auto max-h-[420px] object-cover rounded-[24px] mb-[48px]">
<?php endif; ?>
        <div id="article-body" class="fade-in-up delay-200">
<?= fb_markdown($post['body']) ?>
        </div>
        <aside class="mt-[64px] pt-[32px] border-t border-[#e2e8f0]" aria-label="Related services">
          <h2 class="text-[#0f172a] text-[22px] font-bold mb-[12px]">Explore FlipBite services</h2>
          <p class="text-[#475569] text-[16px] leading-[1.8]">
            <a href="/listicles" class="text-[#10B981] font-medium hover:underline">Listicle placements</a>,
            <a href="/roundups" class="text-[#10B981] font-medium hover:underline">roundup placements</a>,
            <a href="/link-building" class="text-[#10B981] font-medium hover:underline">link building</a> and
            <a href="/influencer-marketing" class="text-[#10B981] font-medium hover:underline">influencer marketing</a>.
            Want to see where your brand stands? <a href="/contact" class="text-[#10B981] font-medium hover:underline">Request a free citation audit</a>.
          </p>
        </aside>
      </div>
<?php endif; ?>
    </article>

    <!-- Footer -->
    <footer class="bg-[#F8FAFC] py-[80px] border-t border-[#e2e8f0]">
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
</body>
</html>
