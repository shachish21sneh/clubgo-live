<?php
require_once 'include/eventconfig.php';
require_once 'include/eventmania.php';

$seoMeta = cg_build_seo_meta([], [
    'title'       => 'Frequently Asked Questions (FAQ) - ' . ($set['webname'] ?? 'ClubGo'),
    'description' => 'Answers to common questions about club guestlists, event tickets, couple ratio entry policies, refunds, and bookings on ClubGo.',
    'canonical'   => cg_absolute_url('faq'),
]);
require_once 'includes/header.php';

// Batched load of active FAQ categories & published FAQs (zero N+1 queries)
$faqGroups = [];
$catRes = $event->query("SELECT id, title FROM faq_cat WHERE status = 1 ORDER BY id ASC");
if ($catRes) {
    while ($c = $catRes->fetch_assoc()) {
        $faqGroups[(int)$c['id']] = [
            'title' => trim((string)$c['title']),
            'items' => [],
        ];
    }
}

$faqRes = $event->query("SELECT id, fid, question, answer FROM tbl_faq WHERE status = 1 ORDER BY fid ASC, id ASC");
$uncatItems = [];
if ($faqRes) {
    while ($f = $faqRes->fetch_assoc()) {
        $fid = (int)$f['fid'];
        if (isset($faqGroups[$fid])) {
            $faqGroups[$fid]['items'][] = $f;
        } else {
            $uncatItems[] = $f;
        }
    }
}
if (!empty($uncatItems)) {
    $faqGroups[0] = ['title' => 'General Questions', 'items' => $uncatItems];
}
$faqGroups = array_filter($faqGroups, function ($g) { return !empty($g['items']); });
?>

<main style="padding: 32px 0 44px;">
    <div class="container" style="max-width: 880px;">
        <div style="text-align:center; margin-bottom:32px;">
            <span class="section-tag">Help Center</span>
            <h1 style="font-size:32px; font-weight:800; margin-bottom:8px;">Frequently Asked Questions</h1>
            <p style="color:var(--text-muted); font-size:15px; max-width:560px; margin:0 auto;">Everything you need to know about booking club passes, free guestlists, couple entry ratios, and VIP tables on ClubGo.</p>
        </div>

        <?php if (!empty($faqGroups)): ?>
            <div style="display:flex; flex-direction:column; gap:24px;">
                <?php foreach ($faqGroups as $grp): ?>
                <section class="detail-info-card" style="padding:22px 24px;">
                    <h2 style="font-size:18px; font-weight:800; margin-bottom:14px; color:var(--text-main);">
                        <?php echo htmlspecialchars($grp['title']); ?>
                    </h2>
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <?php foreach ($grp['items'] as $idx => $item): ?>
                        <details class="cg-faq-item" <?php echo $idx === 0 ? 'open' : ''; ?>>
                            <summary class="cg-faq-q">
                                <span><?php echo htmlspecialchars($item['question']); ?></span>
                                <svg class="cg-faq-chev" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M19 9l-7 7-7-7"/></svg>
                            </summary>
                            <div class="cg-faq-a">
                                <?php echo nl2br(htmlspecialchars(trim((string)$item['answer']))); ?>
                            </div>
                        </details>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="detail-info-card" style="text-align:center; padding:44px 24px;">
                <p style="color:var(--text-muted); margin-bottom:16px;">No FAQs have been published yet.</p>
                <a href="events" class="btn btn-primary btn-pill">Explore Upcoming Events</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
