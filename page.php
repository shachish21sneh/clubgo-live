<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

$reqSlug = isset($_GET['slug']) ? trim((string)$_GET['slug']) : '';
$pid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pageData = null;

$allPages = [];
$pRes = $event->query("SELECT * FROM tbl_page WHERE status=1 ORDER BY id ASC");
if ($pRes) {
    while ($row = $pRes->fetch_assoc()) {
        $row['slug'] = cg_slugify($row['title'], 'page');
        $allPages[] = $row;
    }
}

if ($reqSlug !== '') {
    $normSlug = strtolower(cg_slugify($reqSlug, ''));
    foreach ($allPages as $p) {
        if ($p['slug'] === $normSlug) {
            $pageData = $p;
            break;
        }
    }
    // Helpful alias matching (e.g. help-and-faqs -> help, support -> contact-us)
    if (!$pageData) {
        foreach ($allPages as $p) {
            if (strpos($normSlug, $p['slug']) !== false || strpos($p['slug'], $normSlug) !== false) {
                $pageData = $p;
                break;
            }
        }
    }
} elseif ($pid > 0) {
    foreach ($allPages as $p) {
        if ((int)$p['id'] === $pid) {
            $pageData = $p;
            break;
        }
    }
}

if (!$pageData && !empty($allPages)) {
    $pageData = $allPages[0];
}

// 301 Permanent SEO Redirect from legacy page.php?id=... or page.php?slug=... -> /v2/page/<slug>
if ($pageData && cg_is_legacy_php_request('page.php')) {
    cg_redirect_301(cg_page_url($pageData));
}

$cleanTitle = trim((string)($pageData['title'] ?? 'Information'));
$plainDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string)($pageData['description'] ?? ''))));
$seoMeta = cg_build_seo_meta($pageData ?? [], [
    'title'       => $cleanTitle . ' - ' . ($set['webname'] ?? 'ClubGo'),
    'description' => $plainDesc !== '' ? mb_substr($plainDesc, 0, 155) : ($cleanTitle . ' on ' . ($set['webname'] ?? 'ClubGo')),
    'canonical'   => $pageData ? cg_absolute_url(cg_page_url($pageData)) : cg_absolute_url(''),
]);
require_once 'includes/header.php';
?>

<main style="padding: 36px 0 60px;">
    <div class="container" style="max-width:850px;">
        <div class="detail-info-card">
            <h1 style="font-size:26px; font-weight:800; margin-bottom:20px; border-bottom:1px solid var(--border-light); padding-bottom:16px;">
                <?php echo htmlspecialchars($cleanTitle); ?>
            </h1>

            <div class="cg-prose-content" style="font-size:15px; color:var(--text-secondary); line-height:1.8;">
                <?php if (!empty($pageData['description'])): ?>
                    <?php echo $pageData['description']; ?>
                <?php else: ?>
                    <p>For inquiries, support, or partnership opportunities, please contact our helpline at <strong>support@clubgo.in</strong> or call our party concierge.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
