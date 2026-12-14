/* ClubGo Admin Core JS - Clean, Fast, Cacheable (Replaces obfuscated 13x sync XHR loader) */
(function ($) {
    'use strict';

    window.makeid = function (len) {
        var chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        var out = '';
        for (var i = 0; i < len; i++) {
            out += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return out;
    };

    function isSummernoteEmptyHtml(html) {
        var raw = String(html || '');
        if (!raw.trim()) return true;
        // Strip empty formatting wrappers; keep if images/hr/text exist
        if (/<img\b|<hr\b|<iframe\b/i.test(raw)) return false;
        var text = raw
            .replace(/<[^>]*>/g, ' ')
            .replace(/&nbsp;/gi, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        return text.length === 0;
    }

    window.postForm = function () {
        if ($ && $.fn && $.fn.summernote) {
            $('textarea').each(function () {
                var $el = $(this);
                if ($el.next('.note-editor').length) {
                    var code = $el.summernote('code');
                    $el.val(isSummernoteEmptyHtml(code) ? '' : code);
                }
            });
        }
        return true;
    };

    window.notifyAdmin = function (type, title, message) {
        try {
            var opts = {
                timeOut: 2500,
                closeButton: true,
                debug: false,
                newestOnTop: true,
                progressBar: true,
                positionClass: 'toast-top-right',
                preventDuplicates: true,
                showDuration: '200',
                hideDuration: '500',
                extendedTimeOut: '800',
                showEasing: 'swing',
                hideEasing: 'linear',
                showMethod: 'fadeIn',
                hideMethod: 'fadeOut'
            };
            if (window.toastr) {
                if (type === 'success' && toastr.success) {
                    toastr.success(message || '', title || 'Success', opts);
                    return;
                } else if (toastr.error) {
                    toastr.error(message || 'Operation failed', title || 'Error', opts);
                    return;
                }
            }
            if (window.iziToast) {
                if (type === 'success') {
                    iziToast.success({ title: title || 'Success', message: message || '', position: 'topRight' });
                } else {
                    iziToast.error({ title: title || 'Error', message: message || 'Operation failed', position: 'topRight' });
                }
                return;
            }
        } catch (e) {}
        if (type !== 'success') {
            alert((title || 'Error') + ': ' + (message || 'Operation failed'));
        }
    };

    function parseJsonSafe(data) {
        if (typeof data === 'object' && data !== null) return data;
        try {
            return JSON.parse(data);
        } catch (e) {
            return null;
        }
    }

    // 1. Numeric / Mobile input guards
    $(document).on('keypress', '.numberonly', function (e) {
        var code = e.which ? e.which : e.keyCode;
        if (String.fromCharCode(code).match(/[^0-9]/g)) return false;
    });

    $(document).on('keypress', '.mobile', function (e) {
        var code = e.which ? e.which : e.keyCode;
        if (String.fromCharCode(code).match(/[^0-9+]/g)) return false;
    });

    // 2. Random Coupon Code Generator (#gen_code)
    $(document).on('click', '#gen_code', function () {
        $('#ccode').val(window.makeid(8));
        return false;
    });

    // 3. Status Toggle Handler (.drop) - Async, Fast Redirect
    $(document).on('click', '.drop', function (e) {
        e.preventDefault();
        var $btn = $(this);
        if ($btn.data('busy')) return false;
        $btn.data('busy', true);

        $.ajax({
            type: 'POST',
            url: 'include/event.php',
            data: {
                type: $btn.attr('data-type'),
                id: $btn.attr('data-id'),
                status: $btn.attr('data-status'),
                coll_type: $btn.attr('coll-type')
            },
            success: function (data) {
                var res = parseJsonSafe(data);
                if (res && res.Result === 'true') {
                    window.notifyAdmin('success', res.title || 'Updated', res.message || '');
                    setTimeout(function () {
                        window.location.href = res.action || window.location.href;
                    }, 650);
                } else {
                    $btn.data('busy', false);
                    window.notifyAdmin('error', (res && res.title) || 'Error', (res && res.message) || 'Status update failed.');
                }
            },
            error: function (xhr) {
                $btn.data('busy', false);
                window.notifyAdmin('error', 'Request Failed (' + xhr.status + ')', 'Could not update status.');
            }
        });
        return false;
    });

    // 4. Delete Handler (.del) - Confirm First, Async, Fast Redirect
    $(document).on('click', '.del', function (e) {
        e.preventDefault();
        var $btn = $(this);
        if ($btn.data('busy')) return false;
        var customMsg = $btn.attr('data-confirm');
        var rowTitle = '';
        var $tr = $btn.closest('tr');
        if ($tr.length) {
            var $strong = $tr.find('strong, .fw-semibold, td:nth-child(2)').first();
            if ($strong.length) {
                rowTitle = ($strong.text() || '').replace(/\s+/g, ' ').trim().slice(0, 60);
            }
        }
        var confirmText = customMsg || (rowTitle
            ? ('Are you sure you want to permanently delete "' + rowTitle + '"?')
            : 'Are you sure you want to permanently delete this item?');
        if (!window.confirm(confirmText)) return false;
        $btn.data('busy', true);

        $.ajax({
            type: 'POST',
            url: 'include/event.php',
            data: {
                type: $btn.attr('data-type'),
                id: $btn.attr('data-id')
            },
            success: function (data) {
                var res = parseJsonSafe(data);
                if (res && res.Result === 'true') {
                    window.notifyAdmin('success', res.title || 'Deleted', res.message || '');
                    setTimeout(function () {
                        window.location.href = res.action || window.location.href;
                    }, 650);
                } else {
                    $btn.data('busy', false);
                    window.notifyAdmin('error', (res && res.title) || 'Error', (res && res.message) || 'Delete failed.');
                }
            },
            error: function (xhr) {
                $btn.data('busy', false);
                window.notifyAdmin('error', 'Request Failed (' + xhr.status + ')', 'Could not delete record.');
            }
        });
        return false;
    });

    // 4b. Inline Event & Venue Priority Update (.adm-priority-save & Enter in .adm-priority-input)
    function savePriority($wrap) {
        var $input = $wrap.find('.adm-priority-input');
        var $btn = $wrap.find('.adm-priority-save');
        var id = $input.attr('data-id');
        var postType = $input.attr('data-type') || $btn.attr('data-type') || 'update_event_priority';
        var val = parseInt($input.val(), 10);
        if (!val || val < 1) {
            window.notifyAdmin('error', 'Invalid Priority', 'Priority must be 1 or higher.');
            $input.focus();
            return;
        }
        if ($btn.data('busy')) return;
        $btn.data('busy', true).prop('disabled', true);

        $.ajax({
            type: 'POST',
            url: 'include/event.php',
            data: { type: postType, id: id, priority: val },
            success: function (data) {
                var res = parseJsonSafe(data);
                if (res && res.Result === 'true') {
                    window.notifyAdmin('success', res.title || 'Priority Updated', res.message || '');
                    setTimeout(function () {
                        window.location.reload();
                    }, 550);
                } else {
                    $btn.data('busy', false).prop('disabled', false);
                    window.notifyAdmin('error', (res && res.title) || 'Error', (res && res.message) || 'Could not update priority.');
                }
            },
            error: function (xhr) {
                $btn.data('busy', false).prop('disabled', false);
                window.notifyAdmin('error', 'Request Failed (' + xhr.status + ')', 'Could not save priority.');
            }
        });
    }

    $(document).on('click', '.adm-priority-save', function (e) {
        e.preventDefault();
        savePriority($(this).closest('.adm-priority-wrap'));
    });

    $(document).on('keydown', '.adm-priority-input', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            savePriority($(this).closest('.adm-priority-wrap'));
        }
    });

    // 5. Global POST Form Handler (WAF-safe base64 payload + multipart files + Summernote sync)
    $(document).on('submit', 'form', function (e) {
        var method = ($(this).attr('method') || '').toLowerCase();
        if (method === 'get') {
            return true;
        }
        e.preventDefault();
        e.stopImmediatePropagation();

        var $form = $(this);
        if (typeof window.beforeAdminFormSubmit === 'function') {
            if (window.beforeAdminFormSubmit($form) === false) {
                return false;
            }
        }
        var $submitBtns = $form.find(':input[type="submit"]');
        $submitBtns.prop('disabled', true);

        window.postForm();

        // Validate required Summernote editors (converted from native required so hidden textarea never blocks browser validation)
        var missingRichLabel = '';
        var $missingRichEl = null;
        $form.find('textarea[data-sn-required="1"]').each(function () {
            var $ta = $(this);
            if (isSummernoteEmptyHtml($ta.val())) {
                $missingRichEl = $ta;
                var lbl = ($ta.closest('.form-group').find('label').first().text() || $ta.attr('data-label') || 'Description').replace(/\*/g, '').trim();
                missingRichLabel = lbl || 'Description';
                return false;
            }
        });
        if ($missingRichEl) {
            $submitBtns.prop('disabled', false);
            window.notifyAdmin('error', 'Required Field', 'Please enter ' + missingRichLabel + '.');
            try { $missingRichEl.summernote('focus'); } catch (ex) {}
            return false;
        }

        var formData = new FormData();
        var serialized = $form.serialize();
        var b64 = btoa(unescape(encodeURIComponent(serialized)));
        formData.append('_b64_form', b64);

        $form.find('input[type="file"]').each(function () {
            var name = $(this).attr('name');
            if (name && this.files && this.files.length > 0) {
                for (var i = 0; i < this.files.length; i++) {
                    formData.append(name, this.files[i]);
                }
            }
        });

        $.ajax({
            type: 'POST',
            url: 'include/event.php',
            data: formData,
            contentType: false,
            cache: false,
            processData: false,
            success: function (data) {
                var res = parseJsonSafe(data);
                if (!res) {
                    $submitBtns.prop('disabled', false);
                    window.notifyAdmin('error', 'Error!', 'Unexpected server response. Please try again.');
                    return;
                }
                if (res.Result === 'true') {
                    window.notifyAdmin('success', res.title || 'Success', res.message || '');
                    setTimeout(function () {
                        window.location.href = res.action || window.location.href;
                    }, 750);
                } else {
                    $submitBtns.prop('disabled', false);
                    window.notifyAdmin('error', res.title || 'Error', res.message || 'Operation failed');
                }
            },
            error: function (xhr) {
                $submitBtns.prop('disabled', false);
                window.notifyAdmin('error', 'Request Failed (' + xhr.status + ')', 'Could not save changes. Please check your input and try again.');
            }
        });
        return false;
    });

    // 6. Initialize only plugins present on the current page
    $(function () {
        // Select2
        if ($.fn.select2 && $('.select2-single').length) {
            $('.select2-single').select2();
        }

        // Summernote Rich Text Enhancement Editor across all Admin Description / Policy / Content textareas
        if ($.fn.summernote) {
            var richToolbar = [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ul', 'ol', 'paragraph']],
                ['insert', ['link', 'hr']],
                ['view', ['codeview']]
            ];
            $('#cdesc, #disclaimer, #menudesc, #terms, #vdesc, #blog_content, .summernote, .cg-rich-editor').each(function () {
                var $el = $(this);
                if ($el.next('.note-editor').length) return;
                if ($el.prop('required') || $el.attr('required') !== undefined) {
                    $el.attr('data-sn-required', '1');
                    $el.removeAttr('required');
                }
                var customH = parseInt($el.attr('data-editor-height') || '0', 10);
                var heightPx = customH > 0 ? customH : ($el.attr('id') === 'blog_content' ? 320 : 210);
                var ph = $el.attr('placeholder') || 'Write formatted description...';
                $el.summernote({
                    height: heightPx,
                    minHeight: 140,
                    placeholder: ph,
                    toolbar: richToolbar,
                    fontSizes: ['11', '12', '13', '14', '15', '16', '18', '20', '24'],
                    tooltip: false,
                    dialogsInBody: true
                });
                // Wire Summernote BS4 dropdowns cleanly to Bootstrap 5 without bs.tooltip collision
                var $editor = $el.next('.note-editor');
                if ($editor.length) {
                    $editor.find('.note-btn').each(function () {
                        if (window.bootstrap && bootstrap.Tooltip && typeof bootstrap.Tooltip.getInstance === 'function') {
                            var tip = bootstrap.Tooltip.getInstance(this);
                            if (tip) tip.dispose();
                        }
                        var origTitle = this.getAttribute('data-original-title') || this.getAttribute('aria-label');
                        if (origTitle && !this.getAttribute('title')) {
                            this.setAttribute('title', origTitle);
                        }
                    });
                    $editor.find('[data-toggle="dropdown"]').each(function () {
                        this.removeAttribute('data-toggle');
                        this.setAttribute('data-bs-toggle', 'dropdown');
                        this.setAttribute('aria-expanded', 'false');
                        if (window.bootstrap && bootstrap.Dropdown && typeof bootstrap.Dropdown.getOrCreateInstance === 'function') {
                            bootstrap.Dropdown.getOrCreateInstance(this);
                        }
                    });
                }
            });
        }

        // DataTables (#example3) - disable sorting on Image/Cover/Status/Action columns & polish search
        if ($.fn.DataTable && $('#example3').length && !$.fn.DataTable.isDataTable('#example3')) {
            var noSortCols = [];
            $('#example3 thead th').each(function (idx) {
                var txt = $(this).text().trim().toLowerCase();
                if (txt === 'action' || txt === 'status' || txt === 'image' || txt === 'cover' || txt === 'icon' || txt === 'publish' || txt === 'wallet') {
                    noSortCols.push(idx);
                }
            });

            $('#example3').DataTable({
                deferRender: true,
                autoWidth: false,
                columnDefs: noSortCols.length ? [{ orderable: false, targets: noSortCols }] : [],
                language: {
                    search: '',
                    searchPlaceholder: 'Search records...',
                    paginate: {
                        next: '<i class="fa fa-angle-double-right" aria-hidden="true"></i>',
                        previous: '<i class="fa fa-angle-double-left" aria-hidden="true"></i>'
                    }
                }
            });
        }

        // 7. Quick "+ Add New" button in list page headers for instant navigation
        var addMap = {
            'list_blog.php': ['add_blog.php', 'Add Blog'],
            'list_category.php': ['add_category.php', 'Add Category'],
            'list_ccode.php': ['add_ccode.php', 'Add Coupon'],
            'list_city.php': ['add_city.php', 'Add City'],
            'list_code.php': ['add_code.php', 'Add Code'],
            'list_cover.php': ['add_cover.php', 'Add Cover'],
            'list_cuisines.php': ['add_cuisines.php', 'Add Cuisine'],
            'list_events.php': ['add_events.php', 'Add Event'],
            'list_facilities.php': ['add_facilities.php', 'Add Facility'],
            'list_faq.php': ['add_faq.php', 'Add FAQ'],
            'list_fcat.php': ['add_fcat.php', 'Add FAQ Category'],
            'list_gallery.php': ['add_gallery.php', 'Add Gallery'],
            'list_knowfor.php': ['add_knowfor.php', 'Add Known For'],
            'list_menu.php': ['add_menu.php', 'Add Menu'],
            'list_menu_cat.php': ['add_menu_cat.php', 'Add Menu Category'],
            'list_package.php': ['add_package.php', 'Add Package'],
            'list_package_item.php': ['add_package_item.php', 'Add Package Item'],
            'list_pages.php': ['add_pages.php', 'Add Page'],
            'list_sponsore.php': ['add_sponsore.php', 'Add Sponsor'],
            'list_type.php': ['add_type.php', 'Add Ticket Tier'],
            'list_venue.php': ['add_venue.php', 'Add Venue'],
            'list_venue_category.php': ['add_venue_category.php', 'Add Category'],
            'list_venue_gallery.php': ['add_venue_gallery.php', 'Add Venue Gallery'],
            'list_venue_menu.php': ['add_venue_menu.php', 'Add Venue Menu']
        };
        var pageFile = (window.location.pathname.split('/').pop() || '').toLowerCase();
        if (addMap[pageFile] && $('.form-head').length && !$('.adm-add-btn').length) {
            $('.form-head').append(
                '<a href="' + addMap[pageFile][0] + '" class="btn btn-primary btn-sm adm-add-btn">' +
                '<i class="fa fa-plus"></i> ' + addMap[pageFile][1] + '</a>'
            );
        } else if (pageFile.indexOf('add_') === 0 && $('.form-head').length && !$('.adm-add-btn').length) {
            var listFile = pageFile.replace(/^add_/, 'list_');
            $('.form-head').append(
                '<a href="' + listFile + '" class="btn btn-outline-secondary btn-sm adm-add-btn">' +
                '<i class="fa fa-arrow-left"></i> Back to List</a>'
            );
        }

        // 8. Click-to-zoom lightbox for compact table & upload preview thumbnails
        var $lb = $('<div id="admImgLightbox"><img src="" alt="Preview"></div>').appendTo('body');
        $(document).on('click', 'table tbody td img:not(.rounded-circle), .adm-upload-preview img', function () {
            var src = $(this).attr('src');
            if (src) {
                $lb.find('img').attr('src', src);
                $lb.addClass('active');
            }
        });
        $lb.on('click', function () {
            $lb.removeClass('active');
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') $lb.removeClass('active');
        });
    });

})(window.jQuery);
