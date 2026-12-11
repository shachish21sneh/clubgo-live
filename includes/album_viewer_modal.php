<?php
/**
 * Shared Multi-Page Stacked Album Viewer Modal for Website (`venue_detail.php` & `event_detail.php`).
 */
if (defined('CG_ALBUM_VIEWER_INCLUDED')) {
    return;
}
define('CG_ALBUM_VIEWER_INCLUDED', true);
?>
<div class="modal-backdrop" id="cgAlbumViewerModal">
    <div class="cg-alb-modal">
        <div class="cg-alb-modal-head">
            <div style="min-width:0; flex:1;">
                <div class="cg-alb-modal-title" id="cgAlbModalTitle">Menu</div>
                <div class="cg-alb-modal-counter" id="cgAlbModalCounter">Page 1 of 1</div>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeModal('cgAlbumViewerModal')" aria-label="Close">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="cg-alb-cat-tabs" id="cgAlbCatTabs"></div>

        <div class="cg-alb-stage" id="cgAlbStage">
            <button type="button" class="cg-alb-nav cg-alb-prev" id="cgAlbPrevBtn" onclick="cgAlbStep(-1)" aria-label="Previous photo">
                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <img id="cgAlbMainImg" src="" alt="Album Photo">
            <button type="button" class="cg-alb-nav cg-alb-next" id="cgAlbNextBtn" onclick="cgAlbStep(1)" aria-label="Next photo">
                <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>

        <div class="cg-alb-thumbs" id="cgAlbThumbs"></div>
    </div>
</div>

<script>
(function () {
    var state = {
        albums: [],
        catIdx: 0,
        pageIdx: 0,
        unit: 'page',
        titlePrefix: 'Menu'
    };
    var touchStartX = null;

    function escA(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function renderAlbumViewer() {
        var album = state.albums[state.catIdx];
        if (!album || !album.images || !album.images.length) return;
        if (state.pageIdx < 0) state.pageIdx = 0;
        if (state.pageIdx >= album.images.length) state.pageIdx = album.images.length - 1;

        var total = album.images.length;
        var titleEl = document.getElementById('cgAlbModalTitle');
        var counterEl = document.getElementById('cgAlbModalCounter');
        var imgEl = document.getElementById('cgAlbMainImg');
        var prevBtn = document.getElementById('cgAlbPrevBtn');
        var nextBtn = document.getElementById('cgAlbNextBtn');
        var tabsEl = document.getElementById('cgAlbCatTabs');
        var thumbsEl = document.getElementById('cgAlbThumbs');

        if (titleEl) titleEl.textContent = (state.titlePrefix ? state.titlePrefix + ' — ' : '') + album.category;
        if (counterEl) {
            var uLabel = state.unit === 'photo' ? 'Photo' : 'Page';
            counterEl.textContent = uLabel + ' ' + (state.pageIdx + 1) + ' of ' + total;
        }
        if (imgEl) {
            imgEl.src = album.images[state.pageIdx];
            imgEl.alt = album.category + ' ' + (state.pageIdx + 1);
        }
        if (prevBtn) prevBtn.style.visibility = total > 1 ? 'visible' : 'hidden';
        if (nextBtn) nextBtn.style.visibility = total > 1 ? 'visible' : 'hidden';

        if (tabsEl) {
            if (state.albums.length > 1) {
                tabsEl.style.display = 'flex';
                tabsEl.innerHTML = state.albums.map(function (a, i) {
                    var cls = i === state.catIdx ? 'cg-alb-tab active' : 'cg-alb-tab';
                    return '<button type="button" class="' + cls + '" onclick="cgAlbSelectCat(' + i + ')">'
                        + escA(a.category) + ' <span>(' + a.images.length + ')</span></button>';
                }).join('');
            } else {
                tabsEl.style.display = 'none';
                tabsEl.innerHTML = '';
            }
        }

        if (thumbsEl) {
            if (total > 1) {
                thumbsEl.style.display = 'flex';
                thumbsEl.innerHTML = album.images.map(function (src, i) {
                    var cls = i === state.pageIdx ? 'cg-alb-thumb active' : 'cg-alb-thumb';
                    return '<img src="' + escA(src) + '" class="' + cls + '" alt="Page ' + (i + 1) + '" onclick="cgAlbSelectPage(' + i + ')">';
                }).join('');
                var activeThumb = thumbsEl.querySelector('.cg-alb-thumb.active');
                if (activeThumb && activeThumb.scrollIntoView) {
                    activeThumb.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                }
            } else {
                thumbsEl.style.display = 'none';
                thumbsEl.innerHTML = '';
            }
        }
    }

    window.cgOpenAlbumViewer = function (albums, startCatIdx, startPageIdx, titlePrefix, unit) {
        if (!Array.isArray(albums) || !albums.length) return;
        state.albums = albums;
        state.catIdx = Math.max(0, Math.min(startCatIdx || 0, albums.length - 1));
        state.pageIdx = Math.max(0, startPageIdx || 0);
        state.titlePrefix = titlePrefix || '';
        state.unit = unit || 'page';
        renderAlbumViewer();
        if (typeof openModal === 'function') {
            openModal('cgAlbumViewerModal');
        } else {
            var el = document.getElementById('cgAlbumViewerModal');
            if (el) el.classList.add('open');
        }
    };

    window.cgAlbSelectCat = function (idx) {
        if (idx < 0 || idx >= state.albums.length) return;
        state.catIdx = idx;
        state.pageIdx = 0;
        renderAlbumViewer();
    };

    window.cgAlbSelectPage = function (idx) {
        state.pageIdx = idx;
        renderAlbumViewer();
    };

    window.cgAlbStep = function (delta) {
        var album = state.albums[state.catIdx];
        if (!album || !album.images || album.images.length <= 1) return;
        state.pageIdx = (state.pageIdx + delta + album.images.length) % album.images.length;
        renderAlbumViewer();
    };

    document.addEventListener('keydown', function (e) {
        var modal = document.getElementById('cgAlbumViewerModal');
        if (!modal || (!modal.classList.contains('active') && !modal.classList.contains('open') && modal.style.display !== 'flex')) return;
        if (e.key === 'ArrowRight') { e.preventDefault(); window.cgAlbStep(1); }
        else if (e.key === 'ArrowLeft') { e.preventDefault(); window.cgAlbStep(-1); }
    });

    var stage = document.getElementById('cgAlbStage');
    if (stage) {
        stage.addEventListener('touchstart', function (e) {
            if (e.touches && e.touches.length === 1) touchStartX = e.touches[0].clientX;
        }, { passive: true });
        stage.addEventListener('touchend', function (e) {
            if (touchStartX === null || !e.changedTouches || !e.changedTouches.length) return;
            var dx = e.changedTouches[0].clientX - touchStartX;
            touchStartX = null;
            if (Math.abs(dx) > 40) window.cgAlbStep(dx < 0 ? 1 : -1);
        }, { passive: true });
    }
})();
</script>
