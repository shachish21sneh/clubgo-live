<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

$reqSlug = trim((string)($_GET['slug'] ?? ''));
$reqId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$post = null;

if ($reqSlug !== '') {
    $escSlug = $event->real_escape_string($reqSlug);
    $q = $event->query("SELECT * FROM tbl_blog WHERE slug = '$escSlug' AND status = 1 LIMIT 1");
    if ($q && $q->num_rows > 0) {
        $post = $q->fetch_assoc();
    }
} elseif ($reqId > 0) {
    $q = $event->query("SELECT * FROM tbl_blog WHERE id = $reqId AND status = 1 LIMIT 1");
    if ($q && $q->num_rows > 0) {
        $post = $q->fetch_assoc();
        cg_redirect_301(cg_blog_url($post));
    }
}

if (!$post) {
    header('Location: ' . cg_base_path() . 'news');
    exit;
}

// 301 SEO Redirect from legacy blog_detail.php or /blog/<slug> -> /v2/news/<slug>
if (cg_is_legacy_php_request('blog_detail.php') || cg_is_legacy_path_prefix('blog')) {
    cg_redirect_301(cg_blog_url($post));
}

$blogId = (int)$post['id'];

// Increment view counter once per session per article
if (empty($_SESSION['_cg_blog_viewed'][$blogId])) {
    $event->query("UPDATE tbl_blog SET views = views + 1 WHERE id = $blogId");
    $_SESSION['_cg_blog_viewed'][$blogId] = 1;
    $post['views'] = (int)$post['views'] + 1;
}

$webName = $set['webname'] ?? 'ClubGo';
$plainExcerpt = trim(preg_replace('/\s+/', ' ', strip_tags((string)($post['excerpt'] ?: $post['content']))));
$ogImage = !empty($post['cover_img']) ? get_image_url($post['cover_img']) : '';
$seoMeta = cg_build_seo_meta($post, [
    'title'       => $post['title'] . ' - ' . $webName . ' Blog',
    'description' => mb_substr($plainExcerpt, 0, 160),
    'keywords'    => (string)($post['tags'] ?? ''),
    'canonical'   => cg_absolute_url(cg_blog_url($post)),
    'image'       => $ogImage,
    'type'        => 'article',
]);
$canonicalUrl = $seoMeta['canonical'];
$pageDescription = $seoMeta['description'];
$ogImage = $seoMeta['og_image'] ?: $ogImage;
require_once 'includes/header.php';

// Related posts (same category first, then latest)
$relatedPosts = [];
$escCat = $event->real_escape_string($post['category']);
$rRes = $event->query("SELECT id, title, slug, category, excerpt, cover_img, author, read_time, published_at
                       FROM tbl_blog
                       WHERE status = 1 AND id != $blogId
                       ORDER BY (category = '$escCat') DESC, published_at DESC, id DESC
                       LIMIT 3");
if ($rRes) {
    while ($rr = $rRes->fetch_assoc()) $relatedPosts[] = $rr;
}

// Top clubs for discovery sidebar
$topClubs = [];
$vRes = $event->query("SELECT v.loc_id, v.loc_title, v.slug, v.loc_image, c.name AS city_name
                       FROM tbl_veneu v
                       LEFT JOIN tbl_city c ON v.loc_city_id = c.id
                       WHERE v.loc_status = 'A'
                       ORDER BY CASE WHEN v.priority > 0 THEN 0 ELSE 1 END ASC, v.priority ASC, v.loc_updated_on DESC, v.loc_id DESC
                       LIMIT 4");
if ($vRes) {
    while ($vr = $vRes->fetch_assoc()) $topClubs[] = $vr;
}

$tagsList = array_filter(array_map('trim', explode(',', (string)($post['tags'] ?? ''))));
$shareUrl = urlencode($canonicalUrl);
$shareText = urlencode($post['title'] . ' — ' . $canonicalUrl);
?>

<script type="application/ld+json">
<?php echo json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $post['title'],
    'description' => $pageDescription,
    'image' => $ogImage,
    'datePublished' => $post['published_at'],
    'dateModified' => !empty($post['updated_at']) ? date('Y-m-d', strtotime($post['updated_at'])) : $post['published_at'],
    'author' => ['@type' => 'Person', 'name' => $post['author'] ?: 'ClubGo Editorial'],
    'publisher' => ['@type' => 'Organization', 'name' => $webName],
    'mainEntityOfPage' => $canonicalUrl
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>
</script>

<main class="cg-blog-detail-page">
    <div class="container">
        <!-- Breadcrumb -->
        <nav class="cg-blog-crumb" aria-label="Breadcrumb">
            <a href="./">Home</a>
            <span>/</span>
            <a href="news">News</a>
            <span>/</span>
            <a href="<?php echo htmlspecialchars(cg_blogs_url(cg_slugify($post['category']))); ?>"><?php echo htmlspecialchars($post['category']); ?></a>
        </nav>

        <div class="cg-article-layout">
            <!-- Left: Main Article -->
            <article class="cg-article-main">
                <header class="cg-article-header">
                    <?php if (trim((string)($post['category'] ?? '')) !== ''): ?>
                    <a href="<?php echo htmlspecialchars(cg_blogs_url(cg_slugify($post['category']))); ?>" class="cg-blog-cat-tag">
                        <?php echo htmlspecialchars($post['category']); ?>
                    </a>
                    <?php endif; ?>
                    <h1 class="cg-article-title"><?php echo htmlspecialchars($post['title']); ?></h1>
                    <?php if (cg_has_rich_text($post['excerpt'] ?? '')): ?>
                    <p class="cg-article-lead"><?php echo htmlspecialchars(trim((string)$post['excerpt'])); ?></p>
                    <?php endif; ?>

                    <div class="cg-article-meta-bar">
                        <div class="cg-article-meta-left">
                            <?php if (trim((string)($post['author'] ?? '')) !== ''): ?>
                            <strong><?php echo htmlspecialchars(trim((string)$post['author'])); ?></strong>
                            <span>•</span>
                            <?php endif; ?>
                            <span><?php echo date('d F Y', strtotime($post['published_at'])); ?></span>
                            <?php if (trim((string)($post['read_time'] ?? '')) !== ''): ?>
                            <span>•</span>
                            <span><?php echo htmlspecialchars(trim((string)$post['read_time'])); ?></span>
                            <?php endif; ?>
                            <span>•</span>
                            <span><?php echo number_format((int)$post['views']); ?> views</span>
                        </div>
                        <div class="cg-article-share">
                            <a href="https://wa.me/?text=<?php echo $shareText; ?>" target="_blank" rel="noopener noreferrer" class="cg-share-btn" title="Share on WhatsApp">WhatsApp</a>
                            <button type="button" class="cg-share-btn" onclick="navigator.clipboard && navigator.clipboard.writeText(window.location.href).then(()=>{this.textContent='Copied!'; setTimeout(()=>this.textContent='Copy Link',1800);})">Copy Link</button>
                        </div>
                    </div>
                </header>

                <?php if (!empty($post['cover_img'])): ?>
                <div class="cg-article-cover">
                    <img src="<?php echo htmlspecialchars(get_image_url($post['cover_img'])); ?>" alt="<?php echo htmlspecialchars($post['title']); ?>">
                </div>
                <?php endif; ?>

                <?php
                $articleHtml = trim((string)($post['content'] ?? ''));
                if (preg_match('/^<ol\b[^>]*>\s*<li\b[^>]*>(.*)<\/li>\s*<\/ol>$/is', $articleHtml, $mOl)
                    && substr_count(strtolower($mOl[1]), '<li') === 0) {
                    $articleHtml = $mOl[1];
                }
                if (cg_has_rich_text($articleHtml)):
                ?>
                <div class="cg-article-prose">
                    <?php echo $articleHtml; ?>
                </div>
                <?php endif; ?>

                <?php if (!empty($tagsList)): ?>
                <div class="cg-article-tags">
                    <span class="cg-tags-label">Tags:</span>
                    <?php foreach ($tagsList as $tg): ?>
                        <a href="<?php echo htmlspecialchars(cg_blogs_url('', $tg)); ?>" class="cg-tag-chip">#<?php echo htmlspecialchars($tg); ?></a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </article>

            <!-- Right: Sticky Discovery Sidebar -->
            <aside class="cg-article-sidebar">
                <div class="cg-side-card cg-side-promo">
                    <span class="cg-blog-kicker" style="margin-bottom:8px;">Party Tonight</span>
                    <h3>Book Free Guestlist &amp; VIP Tables</h3>
                    <p>Skip the door queues and unlock instant club passes, ladies night perks, and verified DJ events across your city.</p>
                    <a href="events" class="btn btn-primary btn-block w-100 btn-pill" style="margin-bottom:8px;">Explore Upcoming Events</a>
                    <a href="offers" class="btn btn-secondary btn-block w-100 btn-pill">Free Guestlist Offers</a>
                </div>

                <?php if (!empty($topClubs)): ?>
                <div class="cg-side-card">
                    <h4 class="cg-side-title">Top Clubs on ClubGo</h4>
                    <div class="cg-side-clubs">
                        <?php foreach ($topClubs as $cl): ?>
                        <a href="<?php echo htmlspecialchars(cg_venue_url($cl)); ?>" class="cg-side-club-item">
                            <img src="<?php echo htmlspecialchars(get_image_url($cl['loc_image'])); ?>" alt="<?php echo htmlspecialchars($cl['loc_title']); ?>" loading="lazy">
                            <div>
                                <div class="cg-side-club-name"><?php echo htmlspecialchars($cl['loc_title']); ?></div>
                                <div class="cg-side-club-city"><?php echo htmlspecialchars($cl['city_name'] ?? 'Nightclub & Lounge'); ?></div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <a href="venues" class="cg-blog-readmore" style="display:inline-block; margin-top:12px;">Explore All Clubs →</a>
                </div>
                <?php endif; ?>
            </aside>
        </div>

        <?php if (!empty($relatedPosts)): ?>
        <!-- Related Stories -->
        <section class="cg-related-section">
            <div class="section-header">
                <div class="section-title-wrap">
                    <span class="section-tag">Keep Reading</span>
                    <h2 class="section-title">More from ClubGo Journal</h2>
                </div>
                <a href="news" class="section-link">
                    <span>All Articles</span>
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
            <div class="cg-blog-grid">
                <?php foreach ($relatedPosts as $rp): ?>
                <article class="cg-blog-card">
                        <a href="<?php echo htmlspecialchars(cg_blog_url($rp)); ?>" class="cg-blog-card-media">
                            <img src="<?php echo htmlspecialchars(get_image_url($rp['cover_img'])); ?>" alt="<?php echo htmlspecialchars($rp['title']); ?>" loading="lazy">
                            <?php if (trim((string)($rp['category'] ?? '')) !== ''): ?>
                            <span class="cg-blog-card-cat"><?php echo htmlspecialchars($rp['category']); ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="cg-blog-card-body">
                            <div class="cg-blog-meta">
                                <span><?php echo date('d M Y', strtotime($rp['published_at'])); ?></span>
                                <?php if (trim((string)($rp['read_time'] ?? '')) !== ''): ?>
                                <span>•</span>
                                <span><?php echo htmlspecialchars($rp['read_time']); ?></span>
                                <?php endif; ?>
                            </div>
                            <h3 class="cg-blog-card-title">
                                <a href="<?php echo htmlspecialchars(cg_blog_url($rp)); ?>"><?php echo htmlspecialchars($rp['title']); ?></a>
                            </h3>
                            <?php if (cg_has_rich_text($rp['excerpt'] ?? '')): ?>
                            <p class="cg-blog-card-excerpt"><?php echo htmlspecialchars(trim((string)$rp['excerpt'])); ?></p>
                            <?php endif; ?>
                            <div class="cg-blog-card-foot">
                                <?php if (trim((string)($rp['author'] ?? '')) !== ''): ?>
                                <span class="cg-blog-author"><?php echo htmlspecialchars(trim((string)$rp['author'])); ?></span>
                                <?php endif; ?>
                            <a href="<?php echo htmlspecialchars(cg_blog_url($rp)); ?>" class="cg-blog-readmore">Read Story →</a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
