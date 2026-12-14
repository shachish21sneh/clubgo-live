<?php
/**
 * Reusable Admin SEO & Social Meta Fields Section
 * Usage:
 *   $seoRow = $data ?? [];
 *   $seoConfig = ['show_slug' => true, 'url_prefix' => 'https://www.clubgo.in/event/', 'default_title' => ..., 'default_desc' => ...];
 *   include 'include/seo_form_fields.php';
 */
$seoRow    = isset($seoRow) && is_array($seoRow) ? $seoRow : [];
$seoConfig = isset($seoConfig) && is_array($seoConfig) ? $seoConfig : [];

$_seoShowSlug  = !empty($seoConfig['show_slug']);
$_seoUrlPrefix = (string)($seoConfig['url_prefix'] ?? (function_exists('cg_absolute_url') ? cg_absolute_url('') : 'https://www.clubgo.in/'));
$_seoDefTitle  = (string)($seoConfig['default_title'] ?? 'ClubGo — Nightlife, Events & Clubs');
$_seoDefDesc   = (string)($seoConfig['default_desc'] ?? 'Discover and book top parties, club guestlists, and nightlife experiences on ClubGo.');

$_mTitle    = (string)($seoRow['meta_title'] ?? '');
$_mDesc     = (string)($seoRow['meta_description'] ?? '');
$_mKeywords = (string)($seoRow['meta_keywords'] ?? '');
$_ogTitle   = (string)($seoRow['og_title'] ?? '');
$_ogDesc    = (string)($seoRow['og_description'] ?? '');
$_ogImg     = (string)($seoRow['og_image'] ?? '');
$_canon     = (string)($seoRow['canonical_url'] ?? '');
$_robots    = (string)($seoRow['meta_robots'] ?? 'index, follow');
$_slugVal   = (string)($seoRow['slug'] ?? '');
$_hasCustomSeo = ($_mTitle !== '' || $_mDesc !== '' || $_mKeywords !== '' || $_ogTitle !== '' || $_ogDesc !== '' || $_ogImg !== '' || $_canon !== '');
?>

<details class="adm-form-section adm-seo-box adm-seo-collapse" data-url-prefix="<?php echo htmlspecialchars($_seoUrlPrefix, ENT_QUOTES); ?>" data-default-title="<?php echo htmlspecialchars($_seoDefTitle, ENT_QUOTES); ?>" data-default-desc="<?php echo htmlspecialchars($_seoDefDesc, ENT_QUOTES); ?>">
    <summary class="adm-seo-collapse-summary">
        <span class="d-inline-flex align-items-center gap-2">
            <i class="fas fa-search text-primary"></i>
            <span class="fw-bold" style="font-size:13.5px; color:#0f172a;">SEO &amp; Search Engine Settings</span>
            <span class="badge <?php echo $_hasCustomSeo ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-secondary border'; ?>" style="font-size:10.5px; font-weight:600;">
                <?php echo $_hasCustomSeo ? 'Customized' : 'Auto-filled'; ?>
            </span>
        </span>
        <span class="adm-seo-toggle-hint">
            <span class="d-none d-sm-inline">Optional — click to customize</span>
            <i class="fas fa-chevron-down adm-seo-chev ms-1"></i>
        </span>
    </summary>
    <div class="adm-seo-collapse-body">

    <!-- Live Google Search Snippet Preview -->
    <div class="adm-serp-preview">
        <div class="adm-serp-label"><i class="fab fa-google me-1"></i>Live Search Preview</div>
        <div class="adm-serp-url"><?php echo htmlspecialchars($_seoUrlPrefix . ($_slugVal !== '' ? $_slugVal : 'your-seo-slug')); ?></div>
        <div class="adm-serp-title"><?php echo htmlspecialchars($_mTitle !== '' ? $_mTitle : $_seoDefTitle); ?></div>
        <div class="adm-serp-desc"><?php echo htmlspecialchars($_mDesc !== '' ? $_mDesc : $_seoDefDesc); ?></div>
    </div>

    <div class="row g-3">
        <div class="<?php echo $_seoShowSlug ? 'col-md-5' : 'col-md-8'; ?>">
            <div class="form-group mb-3">
                <label class="d-flex justify-content-between align-items-center w-100">
                    <span>Meta Title</span>
                    <span class="adm-seo-cnt" data-for="meta_title" data-max="60"><?php echo mb_strlen($_mTitle); ?> / 60</span>
                </label>
                <input type="text" class="form-control adm-seo-input" name="meta_title" maxlength="255"
                       placeholder="Optimal: 50–60 characters (e.g., Saturday Bollywood Night at M Houz | ClubGo)"
                       value="<?php echo htmlspecialchars($_mTitle, ENT_QUOTES); ?>">
            </div>
        </div>

        <?php if ($_seoShowSlug): ?>
        <div class="col-md-4">
            <div class="form-group mb-3">
                <label>Custom URL Slug <small class="text-muted">(auto if blank)</small></label>
                <input type="text" class="form-control adm-seo-input" name="seo_slug" maxlength="200"
                       placeholder="e.g., saturday-bollywood-night"
                       value="<?php echo htmlspecialchars($_slugVal, ENT_QUOTES); ?>">
            </div>
        </div>
        <?php endif; ?>

        <div class="<?php echo $_seoShowSlug ? 'col-md-3' : 'col-md-4'; ?>">
            <div class="form-group mb-3">
                <label>Meta Robots (Indexing)</label>
                <select name="meta_robots" class="form-control">
                    <option value="index, follow" <?php echo ($_robots === 'index, follow') ? 'selected' : ''; ?>>index, follow (Recommended)</option>
                    <option value="noindex, follow" <?php echo ($_robots === 'noindex, follow') ? 'selected' : ''; ?>>noindex, follow (Hide from Google)</option>
                    <option value="index, nofollow" <?php echo ($_robots === 'index, nofollow') ? 'selected' : ''; ?>>index, nofollow</option>
                    <option value="noindex, nofollow" <?php echo ($_robots === 'noindex, nofollow') ? 'selected' : ''; ?>>noindex, nofollow</option>
                </select>
            </div>
        </div>

        <div class="col-md-7">
            <div class="form-group mb-3">
                <label class="d-flex justify-content-between align-items-center w-100">
                    <span>Meta Description</span>
                    <span class="adm-seo-cnt" data-for="meta_description" data-max="160"><?php echo mb_strlen($_mDesc); ?> / 160</span>
                </label>
                <textarea class="form-control adm-seo-input" name="meta_description" rows="2" maxlength="400"
                          placeholder="Optimal: 140–160 characters summarizing the event, club, offers & location..."><?php echo htmlspecialchars($_mDesc); ?></textarea>
            </div>
        </div>

        <div class="col-md-5">
            <div class="form-group mb-3">
                <label>Meta Keywords <small class="text-muted">(comma-separated)</small></label>
                <textarea class="form-control" name="meta_keywords" rows="2"
                          placeholder="e.g., Delhi clubs, Bollywood night, free guestlist, VIP tables"><?php echo htmlspecialchars($_mKeywords); ?></textarea>
            </div>
        </div>
    </div>

    <!-- Advanced Open Graph (Social Share) & Canonical URL -->
    <details class="adm-seo-advanced" <?php echo ($_ogTitle !== '' || $_ogDesc !== '' || $_ogImg !== '' || $_canon !== '') ? 'open' : ''; ?>>
        <summary><i class="fas fa-share-alt me-1"></i> Social Share (Open Graph / Twitter Card) &amp; Canonical URL</summary>
        <div class="row g-3 mt-1">
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label>OG / Social Share Title <small class="text-muted">(defaults to Meta Title)</small></label>
                    <input type="text" class="form-control" name="og_title" maxlength="255"
                           placeholder="Custom title shown on WhatsApp, Facebook & X/Twitter"
                           value="<?php echo htmlspecialchars($_ogTitle, ENT_QUOTES); ?>">
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group mb-3">
                    <label>Canonical URL Override <small class="text-muted">(optional)</small></label>
                    <input type="text" class="form-control" name="canonical_url" maxlength="500"
                           placeholder="Leave blank for automatic clean canonical URL"
                           value="<?php echo htmlspecialchars($_canon, ENT_QUOTES); ?>">
                </div>
            </div>
            <div class="col-md-7">
                <div class="form-group mb-3">
                    <label>OG / Social Share Description <small class="text-muted">(defaults to Meta Description)</small></label>
                    <textarea class="form-control" name="og_description" rows="2" maxlength="400"
                              placeholder="Custom description shown when link is shared on social media..."><?php echo htmlspecialchars($_ogDesc); ?></textarea>
                </div>
            </div>
            <div class="col-md-5">
                <div class="form-group mb-3">
                    <label>Custom OG Share Image <small class="text-muted">(1200×630 recommended)</small></label>
                    <input type="hidden" name="existing_og_image" value="<?php echo htmlspecialchars($_ogImg, ENT_QUOTES); ?>">
                    <input type="file" name="og_image_file" accept="image/*">
                    <?php if ($_ogImg !== ''): ?>
                        <div class="d-flex align-items-center gap-2 mt-2">
                            <img src="<?php echo htmlspecialchars(get_image_url($_ogImg)); ?>" alt="OG Image" style="width:68px; height:38px; object-fit:cover; border-radius:6px; border:1px solid #cbd5e1;">
                            <label class="mb-0" style="font-size:11.5px; cursor:pointer;">
                                <input type="checkbox" name="remove_og_image" value="1"> Remove custom OG image
                            </label>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </details>
    </div>
</details>

<script>
if (!window._cgSeoPreviewInit) {
    window._cgSeoPreviewInit = true;
    document.addEventListener('input', function (e) {
        var box = e.target.closest && e.target.closest('.adm-seo-box');
        if (!box) return;
        var name = e.target.getAttribute('name');
        if (!name) return;

        var cnt = box.querySelector('.adm-seo-cnt[data-for="' + name + '"]');
        if (cnt) {
            var len = e.target.value.length;
            var max = parseInt(cnt.getAttribute('data-max') || '60', 10);
            cnt.textContent = len + ' / ' + max;
            cnt.classList.toggle('over', len > max);
            cnt.classList.toggle('good', len > 0 && len <= max);
        }

        var defTitle = box.getAttribute('data-default-title') || '';
        var defDesc  = box.getAttribute('data-default-desc') || '';
        var prefix   = box.getAttribute('data-url-prefix') || '';

        if (name === 'meta_title') {
            var tEl = box.querySelector('.adm-serp-title');
            if (tEl) tEl.textContent = e.target.value.trim() || defTitle;
        } else if (name === 'meta_description') {
            var dEl = box.querySelector('.adm-serp-desc');
            if (dEl) dEl.textContent = e.target.value.trim() || defDesc;
        } else if (name === 'seo_slug') {
            var uEl = box.querySelector('.adm-serp-url');
            if (uEl) uEl.textContent = prefix + (e.target.value.trim() || 'your-seo-slug');
        }
    });
}
</script>
