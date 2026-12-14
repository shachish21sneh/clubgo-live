<?php
/**
 * Reusable Categorized Multi-Photo Album Uploader Widget (Admin Panel)
 *
 * Expected `$albumWidgetConfig`:
 *   - widget_id        (string) unique DOM ID e.g. 'venueMenuAlbums'
 *   - field_prefix     (string) POST/FILES prefix e.g. 'menu_album' or 'dress_album'
 *   - entity_type      (string) 'venue_menu' | 'event_menu' | 'event_dress' | 'venue_dress'
 *   - entity_id        (int)    0 on Add, >0 on Edit
 *   - title            (string) Section title e.g. 'Menu Photos by Category (Food, Bar, Drinks, etc.)'
 *   - subtitle         (string) Helper caption
 *   - icon             (string) FontAwesome icon class e.g. 'fa-cutlery' or 'fa-black-tie'
 *   - default_cats     (array)  Starter category boxes e.g. ['Food', 'Bar'] or ['Men', 'Women']
 *   - quick_cats       (array)  1-click preset category pills e.g. ['Food', 'Bar', 'Drinks', 'Desserts', 'Shisha']
 *   - existing_albums  (array)  Output of cg_fetch_*_albums()['albums']
 *   - item_unit        (string) 'page' or 'photo'
 */

$cfg = $albumWidgetConfig ?? [];
$wId          = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($cfg['widget_id'] ?? 'cgAlbumWidget'));
$fieldPrefix  = preg_replace('/[^a-zA-Z0-9_]/', '', (string)($cfg['field_prefix'] ?? 'menu_album'));
$entityType   = (string)($cfg['entity_type'] ?? 'venue_menu');
$entityId     = (int)($cfg['entity_id'] ?? 0);
$wTitle       = (string)($cfg['title'] ?? 'Categorized Photos');
$wSubtitle    = (string)($cfg['subtitle'] ?? 'Upload multiple photos per category. Users will browse them as stacked albums.');
$wIcon        = (string)($cfg['icon'] ?? 'fa-images');
$defaultCats  = is_array($cfg['default_cats'] ?? null) ? $cfg['default_cats'] : ['Food', 'Bar'];
$quickCats    = is_array($cfg['quick_cats'] ?? null) ? $cfg['quick_cats'] : ['Food', 'Bar', 'Drinks', 'Desserts'];
$existingAlbs = is_array($cfg['existing_albums'] ?? null) ? $cfg['existing_albums'] : [];
$itemUnit     = (string)($cfg['item_unit'] ?? 'photo');
?>

<?php if (!defined('CG_ALBUM_WIDGET_ASSETS_PRINTED')): define('CG_ALBUM_WIDGET_ASSETS_PRINTED', true); ?>
<style>
.cg-adm-album-wrap {
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    padding: 16px;
    margin-bottom: 18px;
}
.cg-adm-album-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 12px;
}
.cg-adm-album-title {
    font-size: 14.5px;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 8px;
}
.cg-adm-album-sub {
    font-size: 12px;
    color: #475569;
    margin-top: 2px;
}
.cg-adm-quick-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 12px;
    align-items: center;
}
.cg-adm-pill-btn {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #0f172a;
    border-radius: 999px;
    padding: 4px 11px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
}
.cg-adm-pill-btn:hover {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
}
.cg-adm-cat-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px;
    margin-bottom: 10px;
}
.cg-adm-cat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 10px;
}
.cg-adm-cat-name-input {
    max-width: 240px;
    font-weight: 700;
    font-size: 13px;
    height: 36px;
    color: #0f172a;
}
.cg-adm-thumb-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 8px;
}
.cg-adm-thumb-tile {
    position: relative;
    width: 78px;
    height: 96px;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #cbd5e1;
    background: #f1f5f9;
}
.cg-adm-thumb-tile img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    cursor: pointer;
    display: block;
}
.cg-adm-thumb-del {
    position: absolute;
    top: 3px;
    right: 3px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    border: none;
    background: rgba(220, 38, 38, 0.92);
    color: #fff;
    font-size: 11px;
    line-height: 20px;
    text-align: center;
    padding: 0;
    cursor: pointer;
}
.cg-adm-thumb-del:hover {
    background: #b91c1c;
}
.cg-adm-existing-box {
    background: #ffffff;
    border: 1px dashed #94a3b8;
    border-radius: 10px;
    padding: 12px;
    margin-bottom: 12px;
}
.cg-adm-existing-cat {
    margin-bottom: 10px;
}
.cg-adm-existing-cat:last-child {
    margin-bottom: 0;
}
.cg-adm-existing-cat-title {
    font-size: 12.5px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 8px;
}
</style>

<!-- Shared Admin Album Photo Preview Modal -->
<div class="modal fade" id="cgAdminAlbumPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cgAdminAlbumPreviewTitle">Photo Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center" style="background:#0f172a;">
                <img id="cgAdminAlbumPreviewImg" src="" alt="Preview" style="max-width:100%; max-height:72vh; object-fit:contain; border-radius:6px;">
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.cgAlbumUploaderInit) return;

    var MAX_IMG_BYTES = 10 * 1024 * 1024;
    var ALLOWED_IMG_EXTS = ['jpg', 'jpeg', 'png', 'webp'];

    function esc(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    window.cgPreviewAlbumImage = function (src, title) {
        var img = document.getElementById('cgAdminAlbumPreviewImg');
        var tEl = document.getElementById('cgAdminAlbumPreviewTitle');
        if (img) img.src = src;
        if (tEl) tEl.textContent = title || 'Photo Preview';
        var modalEl = document.getElementById('cgAdminAlbumPreviewModal');
        if (window.bootstrap && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        } else if (window.$ && $.fn && $.fn.modal) {
            $(modalEl).modal('show');
        } else {
            window.open(src, '_blank');
        }
    };

    window.cgDeleteExistingAlbumPhoto = function (btn, entityType, itemId, entityId) {
        if (!confirm('Delete this photo?')) return;
        btn.disabled = true;
        $.ajax({
            type: 'POST',
            url: 'include/event.php',
            data: {
                type: 'delete_album_photo',
                entity_type: entityType,
                item_id: itemId,
                entity_id: entityId
            },
            success: function (data) {
                var res = (typeof data === 'object' && data !== null) ? data : (function () { try { return JSON.parse(data); } catch (e) { return null; } })();
                if (res && res.Result === 'true') {
                    var tile = btn.closest('.cg-adm-thumb-tile') || btn.closest('.cg-em-tile') || btn.closest('.cg-ven-img-tile');
                    var catGroup = btn.closest('.cg-adm-existing-cat');
                    var widgetWrap = btn.closest('.cg-adm-album-wrap');
                    var multiGrid = btn.closest('.cg-em-multi-grid');
                    var venGrid = btn.closest('.cg-ven-img-grid');

                    function syncCatGroup(cg) {
                        if (!cg) return;
                        var rem = cg.querySelectorAll('.cg-adm-thumb-tile').length;
                        var badge = cg.querySelector('.cg-existing-cnt-badge');
                        if (rem === 0) {
                            var parentBox = cg.closest('.cg-adm-existing-box');
                            cg.remove();
                            if (parentBox && parentBox.querySelectorAll('.cg-adm-existing-cat').length === 0) {
                                parentBox.remove();
                            }
                        } else if (badge) {
                            var unit = badge.getAttribute('data-unit') || 'photo';
                            badge.textContent = rem + ' ' + unit + (rem === 1 ? '' : 's');
                        }
                    }

                    function refreshGridState(gridEl, isVenue) {
                        if (!gridEl) return;
                        var selector = isVenue ? '.cg-ven-img-tile' : '.cg-em-tile';
                        var remaining = gridEl.querySelectorAll(selector).length;
                        var emptyCls = isVenue ? 'cg-ven-img-empty' : 'cg-em-empty';
                        var emptyEl = gridEl.querySelector('.' + emptyCls);
                        if (remaining === 0) {
                            if (!emptyEl) {
                                var d = document.createElement('div');
                                d.className = emptyCls;
                                d.textContent = gridEl.getAttribute('data-empty-text') || 'Select 1 or multiple photos';
                                gridEl.appendChild(d);
                            } else {
                                emptyEl.style.display = 'flex';
                            }
                        }
                        if (isVenue) {
                            var card = gridEl.closest('.cg-ven-img-card');
                            var vBadge = card ? card.querySelector('.cg-ven-img-badge') : null;
                            if (vBadge && !gridEl.querySelector('.cg-ven-new-tile')) {
                                var totalEx = gridEl.querySelectorAll('.cg-ven-img-existing').length;
                                vBadge.textContent = totalEx > 0 ? (totalEx + ' photo' + (totalEx === 1 ? '' : 's')) : 'Multi-photo';
                                vBadge.className = 'badge bg-secondary cg-ven-img-badge';
                            }
                        }
                    }

                    var promotedId = parseInt(res.promoted_id || '0', 10) || 0;
                    var promotedSrc = res.promoted_url || res.promoted_img || '';

                    if (promotedId > 0 && promotedSrc && tile) {
                        // Main photo was deleted and next gallery/cover photo was auto-promoted to Main
                        var mainImg = tile.querySelector('img');
                        if (mainImg) {
                            mainImg.src = promotedSrc;
                            mainImg.onclick = function () { cgPreviewAlbumImage(promotedSrc, 'Main Image'); };
                        }
                        btn.disabled = false;
                        var parentGrid = venGrid || multiGrid || tile.parentElement;
                        if (parentGrid) {
                            var promotedTile = parentGrid.querySelector('[data-item-id="' + promotedId + '"], [data-gal-id="' + promotedId + '"]');
                            if (promotedTile) promotedTile.remove();
                        }
                    } else {
                        if (tile) tile.remove();
                    }

                    // Keep Dress Code top card and Dress Code Albums section in sync when deleting
                    if (entityType === 'event_dress') {
                        document.querySelectorAll('[data-dress-id="' + itemId + '"]').forEach(function (mirrorTile) {
                            var mCat = mirrorTile.closest('.cg-adm-existing-cat');
                            var mGrid = mirrorTile.closest('.cg-em-multi-grid');
                            mirrorTile.remove();
                            syncCatGroup(mCat);
                            refreshGridState(mGrid, false);
                        });
                    }

                    syncCatGroup(catGroup);
                    refreshGridState(multiGrid, false);
                    refreshGridState(venGrid, true);

                    if (widgetWrap) {
                        widgetWrap.dispatchEvent(new CustomEvent('cg:album-updated', { bubbles: true }));
                    }
                    if (window.notifyAdmin) {
                        window.notifyAdmin('success', 'Photo Removed', res.message || 'Deleted successfully.');
                    }
                } else {
                    btn.disabled = false;
                    if (window.notifyAdmin) {
                        window.notifyAdmin('error', 'Error', (res && res.message) || 'Could not delete photo.');
                    }
                }
            },
            error: function () {
                btn.disabled = false;
                if (window.notifyAdmin) {
                    window.notifyAdmin('error', 'Request Failed', 'Could not delete photo. Please retry.');
                }
            }
        });
    };

    window.cgAlbumUploaderInit = function (config) {
        var root = document.getElementById(config.widgetId);
        if (!root) return;
        var rowsHost = root.querySelector('.cg-adm-album-rows');
        var nextKey = 0;

        function notifyWidgetChanged() {
            root.dispatchEvent(new CustomEvent('cg:album-updated', { bubbles: true }));
        }

        root._cgGetPendingCount = function () {
            var total = 0;
            root.querySelectorAll('.cg-adm-cat-card input[type="file"]').forEach(function (inp) {
                if (inp.files && inp.files.length) total += inp.files.length;
            });
            return total;
        };

        root._cgResetPending = function () {
            root.querySelectorAll('.cg-adm-cat-card').forEach(function (card) {
                if (typeof card._cgClearFiles === 'function') {
                    card._cgClearFiles();
                }
            });
            notifyWidgetChanged();
        };

        function addCategoryRow(catName, focusInput) {
            var key = String(nextKey++);
            var card = document.createElement('div');
            card.className = 'cg-adm-cat-card';
            card.setAttribute('data-key', key);

            var unit = config.itemUnit || 'photo';
            var inputId = config.widgetId + '_file_' + key;

            card.innerHTML = ''
                + '<input type="hidden" name="' + esc(config.fieldPrefix) + '_keys[]" value="' + esc(key) + '">'
                + '<div class="cg-adm-cat-top">'
                + '  <div class="d-flex align-items-center gap-2 flex-wrap" style="flex:1; min-width:200px;">'
                + '    <input type="text" class="form-control cg-adm-cat-name-input" name="' + esc(config.fieldPrefix) + '_cat[' + esc(key) + ']" value="' + esc(catName || '') + '" placeholder="' + esc(config.catPlaceholder || 'Category name') + '">'
                + '    <span class="badge bg-secondary cg-pending-count" style="font-size:11px;">0 selected</span>'
                + '  </div>'
                + '  <div class="d-flex align-items-center gap-2">'
                + '    <label for="' + esc(inputId) + '" class="btn btn-outline-primary btn-xs mb-0" style="cursor:pointer; font-weight:600;">'
                + '      <i class="fa fa-plus-circle me-1"></i> Select Photos'
                + '    </label>'
                + '    <button type="button" class="btn btn-outline-danger btn-xs cg-remove-cat-btn" title="Remove category"><i class="fa fa-trash"></i></button>'
                + '  </div>'
                + '</div>'
                + '<input type="file" id="' + esc(inputId) + '" name="' + esc(config.fieldPrefix) + '_files_' + esc(key) + '[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple style="display:none;">'
                + '<div class="cg-adm-thumb-grid"></div>'
                + '<div class="cg-cat-err text-danger small mt-1" style="display:none;"></div>';

            rowsHost.appendChild(card);

            var fileInput = card.querySelector('input[type="file"]');
            var grid = card.querySelector('.cg-adm-thumb-grid');
            var countBadge = card.querySelector('.cg-pending-count');
            var errBox = card.querySelector('.cg-cat-err');
            var nameInput = card.querySelector('.cg-adm-cat-name-input');
            var storedFiles = [];
            var objectUrls = [];

            function syncInputFiles() {
                if (typeof DataTransfer !== 'undefined') {
                    var dt = new DataTransfer();
                    storedFiles.forEach(function (f) { dt.items.add(f); });
                    fileInput.files = dt.files;
                }
            }

            function renderGrid() {
                objectUrls.forEach(function (u) { try { URL.revokeObjectURL(u); } catch (e) {} });
                objectUrls = [];
                grid.innerHTML = '';

                var n = storedFiles.length;
                countBadge.textContent = n + ' ' + unit + (n === 1 ? '' : 's') + ' selected';
                countBadge.className = 'badge cg-pending-count ' + (n > 0 ? 'bg-success' : 'bg-secondary');

                storedFiles.forEach(function (file, idx) {
                    var url = URL.createObjectURL(file);
                    objectUrls.push(url);
                    var tile = document.createElement('div');
                    tile.className = 'cg-adm-thumb-tile';
                    tile.innerHTML = '<img src="' + esc(url) + '" alt="' + esc(file.name) + '">'
                        + '<button type="button" class="cg-adm-thumb-del" title="Remove">&times;</button>';
                    tile.querySelector('img').addEventListener('click', function () {
                        window.cgPreviewAlbumImage(url, (nameInput.value || 'Album') + ' — ' + file.name);
                    });
                    tile.querySelector('.cg-adm-thumb-del').addEventListener('click', function () {
                        storedFiles.splice(idx, 1);
                        syncInputFiles();
                        renderGrid();
                    });
                    grid.appendChild(tile);
                });
                notifyWidgetChanged();
            }

            card._cgClearFiles = function () {
                storedFiles = [];
                try {
                    if (typeof DataTransfer !== 'undefined') {
                        fileInput.files = new DataTransfer().files;
                    } else {
                        fileInput.value = '';
                    }
                } catch (e) {
                    fileInput.value = '';
                }
                errBox.style.display = 'none';
                errBox.textContent = '';
                renderGrid();
            };

            fileInput.addEventListener('change', function () {
                errBox.style.display = 'none';
                errBox.textContent = '';
                var newlyPicked = Array.prototype.slice.call(fileInput.files || []);
                var errs = [];
                newlyPicked.forEach(function (f) {
                    var ext = (f.name && f.name.indexOf('.') !== -1) ? f.name.split('.').pop().toLowerCase() : '';
                    if (ALLOWED_IMG_EXTS.indexOf(ext) === -1) {
                        errs.push('"' + f.name + '" skipped (only JPG, JPEG, PNG, WEBP allowed).');
                        return;
                    }
                    if (f.size > MAX_IMG_BYTES) {
                        errs.push('"' + f.name + '" skipped (exceeds 10 MB).');
                        return;
                    }
                    storedFiles.push(f);
                });
                syncInputFiles();
                renderGrid();
                if (errs.length > 0) {
                    errBox.textContent = errs.join(' ');
                    errBox.style.display = 'block';
                }
            });

            card.querySelector('.cg-remove-cat-btn').addEventListener('click', function () {
                objectUrls.forEach(function (u) { try { URL.revokeObjectURL(u); } catch (e) {} });
                card.remove();
                notifyWidgetChanged();
            });

            if (focusInput && nameInput) {
                nameInput.focus();
            }
            return card;
        }

        function findOrAddCategory(catName) {
            var target = String(catName || '').trim().toLowerCase();
            var existingInputs = rowsHost.querySelectorAll('.cg-adm-cat-name-input');
            for (var i = 0; i < existingInputs.length; i++) {
                if (existingInputs[i].value.trim().toLowerCase() === target) {
                    var card = existingInputs[i].closest('.cg-adm-cat-card');
                    var fIn = card ? card.querySelector('input[type="file"]') : null;
                    if (fIn) fIn.click();
                    return;
                }
            }
            addCategoryRow(catName, false);
        }

        root.querySelectorAll('.cg-adm-pill-btn[data-cat]').forEach(function (pill) {
            pill.addEventListener('click', function () {
                findOrAddCategory(pill.getAttribute('data-cat'));
            });
        });

        var addCustomBtn = root.querySelector('.cg-add-custom-cat-btn');
        if (addCustomBtn) {
            addCustomBtn.addEventListener('click', function () {
                addCategoryRow('', true);
            });
        }

        (config.defaultCats || []).forEach(function (c) {
            addCategoryRow(c, false);
        });
    };
})();
</script>
<?php endif; ?>

<div class="cg-adm-album-wrap" id="<?php echo htmlspecialchars($wId); ?>">
    <div class="cg-adm-album-head">
        <div>
            <h5 class="cg-adm-album-title">
                <i class="fa <?php echo htmlspecialchars($wIcon); ?>" style="color:#E91E63;"></i>
                <span><?php echo htmlspecialchars($wTitle); ?></span>
            </h5>
            <div class="cg-adm-album-sub"><?php echo htmlspecialchars($wSubtitle); ?></div>
        </div>
        <button type="button" class="btn btn-outline-dark btn-xs cg-add-custom-cat-btn" style="font-weight:600;">
            <i class="fa fa-plus me-1"></i> Add Custom Category
        </button>
    </div>

    <div class="cg-adm-inherited-slot"></div>

    <?php if (!empty($existingAlbs)): ?>
    <div class="cg-adm-existing-box">
        <div style="font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.4px; color:#475569; margin-bottom:10px;">
            Currently Uploaded Albums
        </div>
        <?php foreach ($existingAlbs as $alb):
            $cnt = (int)($alb['count'] ?? 0);
        ?>
        <div class="cg-adm-existing-cat">
            <div class="cg-adm-existing-cat-title">
                <span><?php echo htmlspecialchars($alb['category']); ?></span>
                <span class="badge bg-primary cg-existing-cnt-badge" data-unit="<?php echo htmlspecialchars($itemUnit); ?>" style="font-size:10.5px;">
                    <?php echo $cnt . ' ' . htmlspecialchars($itemUnit) . ($cnt === 1 ? '' : 's'); ?>
                </span>
            </div>
            <div class="cg-adm-thumb-grid">
                <?php foreach ($alb['items'] as $it):
                    $imgUrl = function_exists('get_image_url') ? get_image_url($it['img'], '') : $it['img'];
                    $itemId = (int)($it['id'] ?? 0);
                ?>
                <div class="cg-adm-thumb-tile"<?php echo $entityType === 'event_dress' ? ' data-dress-id="' . $itemId . '"' : ''; ?>>
                    <img src="<?php echo htmlspecialchars($imgUrl); ?>"
                        alt="<?php echo htmlspecialchars($alb['category']); ?>"
                        onclick='cgPreviewAlbumImage(<?php echo json_encode($imgUrl); ?>, <?php echo json_encode($alb["category"]); ?>)'>
                    <button type="button" class="cg-adm-thumb-del" title="Delete photo"
                        onclick="cgDeleteExistingAlbumPhoto(this, '<?php echo htmlspecialchars($entityType, ENT_QUOTES); ?>', <?php echo $itemId; ?>, <?php echo $entityId; ?>)">&times;</button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="cg-adm-upload-controls">
        <div class="cg-adm-quick-pills">
            <span style="font-size:12px; font-weight:600; color:#475569; margin-right:2px;">Quick Add:</span>
            <?php foreach ($quickCats as $qCat): ?>
            <button type="button" class="cg-adm-pill-btn" data-cat="<?php echo htmlspecialchars($qCat); ?>">
                + <?php echo htmlspecialchars($qCat); ?>
            </button>
            <?php endforeach; ?>
        </div>

        <div class="cg-adm-album-rows"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.cgAlbumUploaderInit) {
        window.cgAlbumUploaderInit(<?php echo json_encode([
            'widgetId'    => $wId,
            'fieldPrefix' => $fieldPrefix,
            'defaultCats'    => array_values($defaultCats),
            'itemUnit'       => $itemUnit,
            'catPlaceholder' => (string)($cfg['cat_placeholder'] ?? ($itemUnit === 'photo' ? 'Category name (e.g. Men, Women, Couple)' : 'Category name (e.g. Food, Bar, Drinks)')),
        ]); ?>);
    }
});
</script>
