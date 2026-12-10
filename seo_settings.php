<?php
include 'include/top.php';
include 'include/sidebar.php';

// Load all global SEO page records
$seoPages = [];
$res = $event->query("SELECT * FROM tbl_seo_pages ORDER BY id ASC");
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $seoPages[$r['page_key']] = $r;
    }
}

$activeKey = isset($_GET['page']) && isset($seoPages[$_GET['page']]) ? $_GET['page'] : (array_key_first($seoPages) ?? 'home');
$activePage = $seoPages[$activeKey] ?? [
    'page_key' => 'home',
    'page_label' => 'Home Page (/)',
    'meta_title' => '',
    'meta_description' => '',
    'meta_keywords' => '',
    'og_title' => '',
    'og_description' => '',
    'og_image' => '',
    'canonical_url' => '',
    'meta_robots' => 'index, follow',
];

$urlMap = [
    'home'   => 'https://www.clubgo.in/v2/',
    'events' => 'https://www.clubgo.in/v2/events',
    'offers' => 'https://www.clubgo.in/v2/offers',
    'venues' => 'https://www.clubgo.in/v2/venues',
    'blog'   => 'https://www.clubgo.in/v2/news',
];

// Quick SEO coverage stats
$evSeoCnt  = (int)$event->query("SELECT COUNT(*) FROM tbl_event WHERE status=1")->fetch_row()[0];
$venSeoCnt = (int)$event->query("SELECT COUNT(*) FROM tbl_veneu WHERE loc_status='A'")->fetch_row()[0];
$blgSeoCnt = (int)$event->query("SELECT COUNT(*) FROM tbl_blog WHERE status=1")->fetch_row()[0];
$pgSeoCnt  = (int)$event->query("SELECT COUNT(*) FROM tbl_page WHERE status=1")->fetch_row()[0];
?>

<div class="content-body">
    <div class="container-fluid">
        <div class="form-head mb-4 d-flex flex-wrap align-items-center">
            <div class="me-auto">
                <h2 class="font-w600 mb-0">SEO Manager</h2>
            </div>
            <div class="d-flex gap-2">
                <a href="sitemap.xml" target="_blank" class="btn btn-outline-primary btn-sm adm-add-btn">
                    <i class="fas fa-sitemap"></i> View Sitemap.xml
                </a>
                <a href="robots.txt" target="_blank" class="btn btn-outline-secondary btn-sm adm-add-btn">
                    <i class="fas fa-robot"></i> View Robots.txt
                </a>
            </div>
        </div>

        <!-- SEO Coverage Summary Cards -->
        <div class="row g-3 mb-3">
            <div class="col-md-3 col-6">
                <a href="list_events.php" class="dash-mini-card">
                    <span class="dash-mini-icon dash-ic-indigo"><i class="fas fa-calendar-alt"></i></span>
                    <div>
                        <div class="dash-mini-val"><?php echo $evSeoCnt; ?></div>
                        <div class="dash-mini-lbl">Published Events SEO</div>
                    </div>
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="list_venue.php" class="dash-mini-card">
                    <span class="dash-mini-icon dash-ic-emerald"><i class="fas fa-glass-cheers"></i></span>
                    <div>
                        <div class="dash-mini-val"><?php echo $venSeoCnt; ?></div>
                        <div class="dash-mini-lbl">Active Venues SEO</div>
                    </div>
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="list_blog.php" class="dash-mini-card">
                    <span class="dash-mini-icon dash-ic-amber"><i class="fas fa-newspaper"></i></span>
                    <div>
                        <div class="dash-mini-val"><?php echo $blgSeoCnt; ?></div>
                        <div class="dash-mini-lbl">Published Blogs SEO</div>
                    </div>
                </a>
            </div>
            <div class="col-md-3 col-6">
                <a href="list_pages.php" class="dash-mini-card">
                    <span class="dash-mini-icon dash-ic-sky"><i class="fas fa-file-alt"></i></span>
                    <div>
                        <div class="dash-mini-val"><?php echo $pgSeoCnt; ?></div>
                        <div class="dash-mini-lbl">CMS Pages SEO</div>
                    </div>
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Global Website Pages SEO</h4>
                        <span class="text-muted" style="font-size:12.5px;">Individual Event, Venue, Blog, Category &amp; CMS Page SEO can also be edited directly inside each Add/Edit form.</span>
                    </div>
                    <div class="card-body">
                        <!-- Page Selector Pills -->
                        <div class="adm-filter-bar mb-3">
                            <div class="adm-filter-pills">
                                <?php foreach ($seoPages as $k => $sp): ?>
                                    <a href="seo_settings.php?page=<?php echo urlencode($k); ?>" class="adm-filter-pill <?php echo ($k === $activeKey) ? 'active' : ''; ?>">
                                        <?php echo htmlspecialchars($sp['page_label']); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                            <a href="<?php echo htmlspecialchars($urlMap[$activeKey] ?? 'https://www.clubgo.in/v2/'); ?>" target="_blank" class="btn btn-outline-primary btn-sm adm-filter-apply">
                                <i class="fas fa-external-link-alt"></i> Open Page
                            </a>
                        </div>

                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="type" value="save_seo_page">
                            <input type="hidden" name="page_key" value="<?php echo htmlspecialchars($activeKey); ?>">

                            <?php
                            $seoRow = $activePage;
                            $seoConfig = [
                                'show_slug'     => false,
                                'url_prefix'    => $urlMap[$activeKey] ?? 'https://www.clubgo.in/v2/',
                                'default_title' => $activePage['meta_title'] ?: ($activePage['page_label'] . ' - ClubGo'),
                                'default_desc'  => $activePage['meta_description'] ?: 'Discover top nightlife events and venues on ClubGo.',
                            ];
                            include 'include/seo_form_fields.php';
                            ?>

                            <div class="adm-form-footer">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save <?php echo htmlspecialchars($activePage['page_label']); ?> SEO
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'include/footer.php'; ?>
</body>
</html>
