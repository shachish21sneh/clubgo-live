<?php
/**
 * Reusable Hero Image Slider for Event Details & Venue Details pages.
 *
 * Expected `$cgHeroSliderConfig`:
 * - id          (string) unique DOM id (e.g. 'eventHeroSlider' or 'venueHeroSlider')
 * - images      (array)  list of resolved image URLs
 * - alt_prefix  (string) alt-text prefix (Event or Venue title)
 * - viewer_fn   (string) JS function name called as `fn(index)` to open fullscreen viewer
 * - autoplay_ms (int)    auto-slide interval in ms (default 4500)
 */
$__hsCfg      = isset($cgHeroSliderConfig) && is_array($cgHeroSliderConfig) ? $cgHeroSliderConfig : [];
$__hsId       = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($__hsCfg['id'] ?? 'cgHeroSlider'));
if ($__hsId === '') $__hsId = 'cgHeroSlider';
$__hsRawImgs  = is_array($__hsCfg['images'] ?? null) ? $__hsCfg['images'] : [];
$__hsImages   = [];
foreach ($__hsRawImgs as $__u) {
    $__u = trim((string)$__u);
    if ($__u !== '' && !in_array($__u, $__hsImages, true)) {
        $__hsImages[] = $__u;
    }
}
$__hsCount    = count($__hsImages);
$__hsAlt      = (string)($__hsCfg['alt_prefix'] ?? 'ClubGo Photo');
$__hsViewerFn = preg_replace('/[^a-zA-Z0-9_$.]/', '', (string)($__hsCfg['viewer_fn'] ?? ''));
$__hsAutoMs   = max(2000, (int)($__hsCfg['autoplay_ms'] ?? 4500));
?>
<?php if ($__hsCount > 0): ?>
<div class="cg-hs-wrap" id="<?php echo $__hsId; ?>Wrap">
    <div class="detail-gallery cg-hs-viewport <?php echo $__hsCount > 1 ? 'is-multi' : 'is-single'; ?>"
         id="<?php echo $__hsId; ?>"
         tabindex="0"
         role="region"
         aria-roledescription="carousel"
         aria-label="<?php echo htmlspecialchars($__hsAlt); ?> photos"
         data-count="<?php echo $__hsCount; ?>"
         data-autoplay="<?php echo $__hsAutoMs; ?>"
         data-viewer-fn="<?php echo htmlspecialchars($__hsViewerFn); ?>"
         data-active-idx="0">

        <div class="cg-hs-track" id="<?php echo $__hsId; ?>Track">
            <?php foreach ($__hsImages as $__idx => $__url): ?>
            <div class="cg-hs-slide" data-slide-idx="<?php echo $__idx; ?>">
                <img src="<?php echo htmlspecialchars($__url); ?>"
                     alt="<?php echo htmlspecialchars($__hsAlt . ($__hsCount > 1 ? (' — Photo ' . ($__idx + 1)) : '')); ?>"
                     <?php echo $__idx === 0 ? 'id="' . $__hsId . 'MainImg" fetchpriority="high"' : 'loading="lazy"'; ?>
                     draggable="false">
            </div>
            <?php endforeach; ?>
        </div>

        <?php if ($__hsCount > 1): ?>
        <div class="cg-hs-scrim" aria-hidden="true"></div>

        <button type="button" class="cg-hs-nav cg-hs-prev" aria-label="Previous photo" data-hs-dir="-1">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M15 19l-7-7 7-7"/></svg>
        </button>
        <button type="button" class="cg-hs-nav cg-hs-next" aria-label="Next photo" data-hs-dir="1">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M9 5l7 7-7 7"/></svg>
        </button>

        <div class="cg-hs-dots" role="tablist" aria-label="Photo slides">
            <?php for ($__d = 0; $__d < $__hsCount; $__d++): ?>
            <button type="button"
                    class="cg-hs-dot <?php echo $__d === 0 ? 'active' : ''; ?>"
                    role="tab"
                    aria-selected="<?php echo $__d === 0 ? 'true' : 'false'; ?>"
                    aria-label="Go to photo <?php echo $__d + 1; ?>"
                    data-hs-dot="<?php echo $__d; ?>"></button>
            <?php endfor; ?>
        </div>

        <button type="button" class="cg-hs-counter" data-hs-open-viewer="1" aria-label="View all <?php echo $__hsCount; ?> photos">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            <span class="cg-hs-counter-txt">1 / <?php echo $__hsCount; ?></span>
        </button>
        <?php else: ?>
        <button type="button" class="cg-hs-counter" data-hs-open-viewer="1" aria-label="View full photo">
            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg>
            <span class="cg-hs-counter-txt">View Photo</span>
        </button>
        <?php endif; ?>
    </div>

    <?php if ($__hsCount > 1): ?>
    <div class="cg-thumb-strip cg-hs-thumbs" id="<?php echo $__hsId; ?>Thumbs" role="list" aria-label="Photo thumbnails">
        <?php foreach ($__hsImages as $__tIdx => $__tUrl): ?>
        <button type="button"
                class="cg-hs-thumb-btn <?php echo $__tIdx === 0 ? 'active' : ''; ?>"
                data-hs-thumb="<?php echo $__tIdx; ?>"
                aria-label="Show photo <?php echo $__tIdx + 1; ?>">
            <img src="<?php echo htmlspecialchars($__tUrl); ?>"
                 alt="<?php echo htmlspecialchars($__hsAlt . ' thumbnail ' . ($__tIdx + 1)); ?>"
                 class="cg-thumb-item"
                 loading="lazy"
                 draggable="false">
        </button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php if (!defined('CG_HERO_SLIDER_SCRIPT_EMITTED')): define('CG_HERO_SLIDER_SCRIPT_EMITTED', true); ?>
<script>
(function () {
    if (window.__cgHeroSliderBooted) return;
    window.__cgHeroSliderBooted = true;
    window.__cgHeroSliders = window.__cgHeroSliders || {};

    function initHeroSlider(root) {
        if (!root || root.dataset.hsReady === '1') return;
        root.dataset.hsReady = '1';

        var id = root.id || ('hs_' + Math.random().toString(36).slice(2, 8));
        var count = parseInt(root.getAttribute('data-count') || '0', 10) || 0;
        if (count <= 0) return;

        var track = root.querySelector('.cg-hs-track');
        var dots = Array.prototype.slice.call(root.querySelectorAll('.cg-hs-dot'));
        var counterTxt = root.querySelector('.cg-hs-counter-txt');
        var thumbsWrap = document.getElementById(id + 'Thumbs');
        var thumbs = thumbsWrap ? Array.prototype.slice.call(thumbsWrap.querySelectorAll('.cg-hs-thumb-btn')) : [];
        var viewerFnName = root.getAttribute('data-viewer-fn') || '';
        var autoplayMs = parseInt(root.getAttribute('data-autoplay') || '4500', 10) || 4500;

        var current = 0;
        var timer = null;
        var isPaused = false;
        var touchStartX = 0;
        var touchStartY = 0;
        var touchMoved = false;

        function openViewerAt(idx) {
            var fn = viewerFnName && typeof window[viewerFnName] === 'function' ? window[viewerFnName] : null;
            if (fn) {
                fn(typeof idx === 'number' ? idx : current);
            }
        }

        function goTo(nextIdx, fromUser) {
            if (count <= 1) return;
            current = ((nextIdx % count) + count) % count;
            root.setAttribute('data-active-idx', String(current));
            if (track) {
                track.style.transform = 'translate3d(' + (-current * 100) + '%, 0, 0)';
            }
            if (counterTxt) {
                counterTxt.textContent = (current + 1) + ' / ' + count;
            }
            dots.forEach(function (d, i) {
                var active = (i === current);
                d.classList.toggle('active', active);
                d.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            thumbs.forEach(function (t, i) {
                var active = (i === current);
                t.classList.toggle('active', active);
                if (active && fromUser === true && typeof t.scrollIntoView === 'function') {
                    try { t.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' }); } catch (e) {}
                } else if (active && thumbsWrap) {
                    // Gently keep active thumb inside horizontal thumb strip without vertical page jump
                    var left = t.offsetLeft;
                    var right = left + t.offsetWidth;
                    var viewLeft = thumbsWrap.scrollLeft;
                    var viewRight = viewLeft + thumbsWrap.clientWidth;
                    if (left < viewLeft) {
                        thumbsWrap.scrollTo({ left: Math.max(0, left - 12), behavior: 'smooth' });
                    } else if (right > viewRight) {
                        thumbsWrap.scrollTo({ left: right - thumbsWrap.clientWidth + 12, behavior: 'smooth' });
                    }
                }
            });
            if (fromUser) restartAuto();
        }

        function stopAuto() {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
        }

        function startAuto() {
            stopAuto();
            if (count <= 1 || isPaused || document.hidden) return;
            timer = setInterval(function () {
                if (!isPaused && !document.hidden) {
                    goTo(current + 1, false);
                }
            }, autoplayMs);
        }

        function restartAuto() {
            stopAuto();
            startAuto();
        }

        // Prev / Next buttons
        root.querySelectorAll('[data-hs-dir]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var dir = parseInt(btn.getAttribute('data-hs-dir') || '1', 10);
                goTo(current + dir, true);
            });
        });

        // Dot buttons
        dots.forEach(function (dot) {
            dot.addEventListener('click', function (e) {
                e.stopPropagation();
                var idx = parseInt(dot.getAttribute('data-hs-dot') || '0', 10);
                goTo(idx, true);
            });
        });

        // Thumbnail strip clicks
        thumbs.forEach(function (th) {
            th.addEventListener('click', function () {
                var idx = parseInt(th.getAttribute('data-hs-thumb') || '0', 10);
                goTo(idx, true);
            });
        });

        // Counter pill opens fullscreen viewer
        root.querySelectorAll('[data-hs-open-viewer]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                openViewerAt(current);
            });
        });

        // Clicking slide image opens fullscreen viewer (ignore if swipe happened)
        if (track) {
            track.addEventListener('click', function () {
                if (touchMoved) {
                    touchMoved = false;
                    return;
                }
                openViewerAt(current);
            });
        }

        // Touch swipe support (horizontal swipe only)
        if (count > 1) {
            root.addEventListener('touchstart', function (e) {
                if (!e.touches || !e.touches.length) return;
                touchStartX = e.touches[0].clientX;
                touchStartY = e.touches[0].clientY;
                touchMoved = false;
                isPaused = true;
                stopAuto();
            }, { passive: true });

            root.addEventListener('touchend', function (e) {
                isPaused = false;
                if (e.changedTouches && e.changedTouches.length) {
                    var dx = e.changedTouches[0].clientX - touchStartX;
                    var dy = e.changedTouches[0].clientY - touchStartY;
                    if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.2) {
                        touchMoved = true;
                        goTo(dx < 0 ? current + 1 : current - 1, true);
                        return;
                    }
                }
                startAuto();
            }, { passive: true });

            // Pause auto-slide on hover
            root.addEventListener('mouseenter', function () { isPaused = true; stopAuto(); });
            root.addEventListener('mouseleave', function () { isPaused = false; startAuto(); });

            // Keyboard left/right when focused
            root.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowLeft') { e.preventDefault(); goTo(current - 1, true); }
                else if (e.key === 'ArrowRight') { e.preventDefault(); goTo(current + 1, true); }
            });

            document.addEventListener('visibilitychange', function () {
                if (document.hidden) stopAuto();
                else startAuto();
            });

            startAuto();
        }

        window.__cgHeroSliders[id] = {
            goTo: function (i) { goTo(i, true); },
            getIndex: function () { return current; }
        };
    }

    function bootAll() {
        document.querySelectorAll('.cg-hs-viewport').forEach(initHeroSlider);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootAll);
    } else {
        bootAll();
    }
})();
</script>
<?php endif; ?>
<?php endif; ?>
