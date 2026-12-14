<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

// Load published blog categories for slug matching & filter pills
$blogCats = [];
$catBySlug = [];
$cRes = $event->query("SELECT category, COUNT(id) AS cnt FROM tbl_blog WHERE status = 1 GROUP BY category ORDER BY cnt DESC, category ASC");
if ($cRes) {
    while ($cr = $cRes->fetch_assoc()) {
        $cSlug = cg_slugify($cr['category'], 'guide');
        $cr['slug'] = $cSlug;
        $blogCats[] = $cr;
        $catBySlug[$cSlug] = $cr['category'];
    }
}

$searchQ = trim((string)($_GET['q'] ?? ''));
$catSlug = strtolower(trim((string)($_GET['cat_slug'] ?? '')));
$selectedCat = ($catSlug !== '' && isset($catBySlug[$catSlug])) ? $catBySlug[$catSlug] : '';
if ($selectedCat === '') {
    $catSlug = '';
}

// 301 SEO Redirect from legacy blog.php or /blog -> /v2/news
if (cg_is_legacy_php_request('blog.php') || cg_is_legacy_path_prefix('blog')) {
    cg_redirect_301(cg_blogs_url($catSlug, $searchQ));
}

$webName = $set['webname'] ?? 'ClubGo';
$blogSeoRow = ($selectedCat === '') ? cg_load_page_seo($event, 'blog') : [];
$seoMeta = cg_build_seo_meta($blogSeoRow, [
    'title'       => ($selectedCat !== '' ? ($selectedCat . ' - ') : '') . 'Nightlife Blog, Party Guides & Club Stories - ' . $webName,
    'description' => 'Read insider guides to Delhi NCR, Gurugram, Noida & Mumbai nightlife, free club guestlists, Bollywood & techno nights, VIP tables, and party tips on ' . $webName . '.',
    'keywords'    => 'nightlife blog, clubbing guide, free guestlist, VIP tables, Delhi clubs, party tips',
    'canonical'   => cg_absolute_url(cg_blogs_url($catSlug, '')),
]);
require_once 'includes/header.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

$where = ["status = 1"];
if ($selectedCat !== '') {
    $where[] = "category = '" . $event->real_escape_string($selectedCat) . "'";
}
if ($searchQ !== '') {
    $esc = $event->real_escape_string($searchQ);
    $where[] = "(title LIKE '%$esc%' OR excerpt LIKE '%$esc%' OR tags LIKE '%$esc%' OR category LIKE '%$esc%')";
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

// Featured spotlight on unfiltered view (excluded consistently across all pages so Page 2 never shifts/duplicates)
$featuredPost = null;
$excludeFeaturedSql = '';
if ($selectedCat === '' && $searchQ === '') {
    $fRes = $event->query("SELECT * FROM tbl_blog WHERE status = 1 ORDER BY is_featured DESC, published_at DESC, id DESC LIMIT 1");
    if ($fRes && $fRes->num_rows > 0) {
        $featuredRow = $fRes->fetch_assoc();
        $excludeFeaturedSql = " AND id != " . (int)$featuredRow['id'];
        if ($page === 1) {
            $featuredPost = $featuredRow;
        }
    }
}

$totalPosts = (int)$event->query("SELECT COUNT(id) FROM tbl_blog $whereSql $excludeFeaturedSql")->fetch_row()[0];
$totalPages = ($totalPosts > 0) ? (int)ceil($totalPosts / $perPage) : 1;

$posts = [];
$listSql = "SELECT * FROM tbl_blog $whereSql $excludeFeaturedSql ORDER BY published_at DESC, id DESC LIMIT $perPage OFFSET $offset";
$pRes = $event->query($listSql);
if ($pRes) {
    while ($pr = $pRes->fetch_assoc()) {
        $posts[] = $pr;
    }
}
?>

<main class="cg-blog-page">
    <!-- Hero Header -->
    <section class="cg-blog-hero">
        <div class="container">
            <div class="cg-blog-hero-inner">
                <span class="cg-blog-kicker">ClubGo Journal</span>
                <h1 class="cg-blog-hero-title">Nightlife Guides, Club Spotlights &amp; Party Tips</h1>
                <p class="cg-blog-hero-sub">Insider tips on the hottest DJ nights, complimentary club guestlists, VIP table hacks, and weekend party guides across India.</p>

                <form method="GET" action="<?php echo htmlspecialchars(cg_blogs_url($catSlug)); ?>" class="cg-blog-search-form">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" name="q" placeholder="Search nightlife guides, clubs, dress code, VIP tables..." value="<?php echo htmlspecialchars($searchQ); ?>">
                    <button type="submit" class="btn btn-primary btn-sm btn-pill">Search</button>
                </form>

                <!-- Category Filter Chips -->
                <div class="cg-blog-cat-pills">
                    <a href="<?php echo htmlspecialchars(cg_blogs_url('', $searchQ)); ?>" class="cg-blog-cat-pill <?php echo ($selectedCat === '') ? 'active' : ''; ?>">
                        All Stories
                    </a>
                    <?php foreach ($blogCats as $bc): ?>
                    <a href="<?php echo htmlspecialchars(cg_blogs_url($bc['slug'], $searchQ)); ?>" class="cg-blog-cat-pill <?php echo ($selectedCat === $bc['category']) ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($bc['category']); ?>
                        <span><?php echo (int)$bc['cnt']; ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="cg-blog-content">
        <div class="container">
            <?php if ($featuredPost): ?>
            <!-- Featured Article Banner -->
            <article class="cg-blog-featured">
                <a href="<?php echo htmlspecialchars(cg_blog_url($featuredPost)); ?>" class="cg-blog-featured-media">
                    <img src="<?php echo htmlspecialchars(get_image_url($featuredPost['cover_img'])); ?>" alt="<?php echo htmlspecialchars($featuredPost['title']); ?>">
                    <span class="cg-blog-feat-badge">Featured Guide</span>
                </a>
                <div class="cg-blog-featured-body">
                    <div class="cg-blog-meta">
                        <?php if (trim((string)($featuredPost['category'] ?? '')) !== ''): ?>
                        <a href="<?php echo htmlspecialchars(cg_blogs_url(cg_slugify($featuredPost['category']))); ?>" class="cg-blog-cat-tag"><?php echo htmlspecialchars($featuredPost['category']); ?></a>
                        <span>•</span>
                        <?php endif; ?>
                        <span><?php echo date('d M Y', strtotime($featuredPost['published_at'])); ?></span>
                        <?php if (trim((string)($featuredPost['read_time'] ?? '')) !== ''): ?>
                        <span>•</span>
                        <span><?php echo htmlspecialchars($featuredPost['read_time']); ?></span>
                        <?php endif; ?>
                    </div>
                    <h2 class="cg-blog-featured-title">
                        <a href="<?php echo htmlspecialchars(cg_blog_url($featuredPost)); ?>"><?php echo htmlspecialchars($featuredPost['title']); ?></a>
                    </h2>
                    <?php if (cg_has_rich_text($featuredPost['excerpt'] ?? '')): ?>
                    <p class="cg-blog-featured-excerpt"><?php echo htmlspecialchars(trim((string)$featuredPost['excerpt'])); ?></p>
                    <?php endif; ?>
                    <div class="cg-blog-featured-foot">
                        <?php if (trim((string)($featuredPost['author'] ?? '')) !== ''): ?>
                        <span class="cg-blog-author">By <?php echo htmlspecialchars(trim((string)$featuredPost['author'])); ?></span>
                        <?php endif; ?>
                        <a href="<?php echo htmlspecialchars(cg_blog_url($featuredPost)); ?>" class="btn btn-primary btn-sm btn-pill">
                            Read Full Article
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>
            </article>
            <?php endif; ?>

            <?php if (!empty($posts)): ?>
            <div class="cg-blog-grid">
                <?php foreach ($posts as $post): ?>
                <article class="cg-blog-card">
                    <a href="<?php echo htmlspecialchars(cg_blog_url($post)); ?>" class="cg-blog-card-media">
                        <img src="<?php echo htmlspecialchars(get_image_url($post['cover_img'])); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>" loading="lazy">
                        <?php if (trim((string)($post['category'] ?? '')) !== ''): ?>
                        <span class="cg-blog-card-cat"><?php echo htmlspecialchars($post['category']); ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="cg-blog-card-body">
                        <div class="cg-blog-meta">
                            <span><?php echo date('d M Y', strtotime($post['published_at'])); ?></span>
                            <?php if (trim((string)($post['read_time'] ?? '')) !== ''): ?>
                            <span>•</span>
                            <span><?php echo htmlspecialchars($post['read_time']); ?></span>
                            <?php endif; ?>
                        </div>
                        <h3 class="cg-blog-card-title">
                            <a href="<?php echo htmlspecialchars(cg_blog_url($post)); ?>"><?php echo htmlspecialchars($post['title']); ?></a>
                        </h3>
                        <?php if (cg_has_rich_text($post['excerpt'] ?? '')): ?>
                        <p class="cg-blog-card-excerpt"><?php echo htmlspecialchars(trim((string)$post['excerpt'])); ?></p>
                        <?php endif; ?>
                        <div class="cg-blog-card-foot">
                            <?php if (trim((string)($post['author'] ?? '')) !== ''): ?>
                            <span class="cg-blog-author"><?php echo htmlspecialchars(trim((string)$post['author'])); ?></span>
                            <?php endif; ?>
                            <a href="<?php echo htmlspecialchars(cg_blog_url($post)); ?>" class="cg-blog-readmore">
                                Read Story →
                            </a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
            <div class="cg-blog-pagination">
                <?php for ($p = 1; $p <= $totalPages; $p++):
                    $pUrl = cg_blogs_url($catSlug, $searchQ);
                    $pUrl .= (strpos($pUrl, '?') !== false ? '&' : '?') . 'page=' . $p;
                ?>
                    <a href="<?php echo htmlspecialchars($pUrl); ?>" class="cg-blog-page-btn <?php echo ($p === $page) ? 'active' : ''; ?>"><?php echo $p; ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>

            <?php elseif (!$featuredPost): ?>
            <div style="text-align:center; padding:64px 20px; background:var(--surface); border-radius:var(--radius-lg); border:1px solid var(--border);">
                <h3 style="font-size:20px; margin-bottom:8px;">No articles found</h3>
                <p style="color:var(--text-muted); font-size:14px; margin-bottom:20px;">Try clearing your search filter or browse all ClubGo nightlife stories.</p>
                <a href="news" class="btn btn-primary btn-pill">View All Articles</a>
            </div>
            <?php endif; ?>

            <!-- Bottom Discovery Banner -->
            <div class="cg-blog-cta-box">
                <div>
                    <h3>Ready for Your Next Night Out?</h3>
                    <p>Explore tonight's DJ lineups, complimentary guestlists, and top-rated clubs across your city on ClubGo.</p>
                </div>
                <div class="cg-blog-cta-btns">
                    <a href="events" class="btn btn-primary btn-pill">Explore Events</a>
                    <a href="venues" class="btn btn-secondary btn-pill">Browse Clubs</a>
                </div>
            </div>
        </div>
    </section>
</main>

<?php require_once 'includes/footer.php'; ?>
