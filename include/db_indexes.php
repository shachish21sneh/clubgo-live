<?php
/**
 * Idempotent MySQL Performance Index Migration for ClubGo
 * Safe to run multiple times — checks SHOW INDEX before adding any index,
 * then runs ANALYZE TABLE so the query optimizer immediately uses them.
 */
if (!function_exists('cg_apply_performance_indexes')) {
    function cg_apply_performance_indexes(mysqli $conn): array
    {
        $indexes = [
            // Events (hot queries across Home, Events, Venue Events, Categories, APIs)
            ['tbl_event', 'idx_event_pub_list', '(status, event_status, priority, sdate, edate)'],
            ['tbl_event', 'idx_event_pub_edate', '(status, event_status, edate, priority)'],
            ['tbl_event', 'idx_event_loc_pub', '(loc_id, status, event_status, edate, priority)'],
            ['tbl_event', 'idx_event_cid_pub', '(cid(64), status, event_status, priority)'],

            // Venues (city filter, priority order, featured order, venue category)
            ['tbl_veneu', 'idx_venue_city_prio', '(loc_status, loc_city_id, priority, loc_id)'],
            ['tbl_veneu', 'idx_venue_feat_prio', '(loc_status, is_featured, priority, loc_id)'],
            ['tbl_veneu', 'idx_venue_cat_prio', '(loc_status, loc_category_id(64), priority)'],

            // Ticket Tiers (queried on every event card, detail page, and booking flow)
            ['tbl_type_price', 'idx_tp_eid_status_entry', '(eid, status, entry_type, start_time)'],
            ['tbl_type_price', 'idx_tp_status_eid', '(status, eid)'],

            // Bookings / Tickets (My Tickets 3-tab switcher & seat limit checks)
            ['tbl_ticket', 'idx_ticket_uid_type_id', '(uid, ticket_type, id)'],
            ['tbl_ticket', 'idx_ticket_eid_type_id', '(eid, ticket_type, id)'],

            // OTP Verification (26k+ rows — instant latest OTP lookup & verification)
            ['tbl_otp_verification', 'idx_otp_mobile_id', '(mobile, id)'],
            ['tbl_otp_verification', 'idx_otp_mobile_status_created', '(mobile, status, created_at)'],

            // Users (111k+ rows — mobile login & admin user pagination)
            ['tbl_user', 'idx_user_ccode_mobile', '(ccode, mobile)'],
            ['tbl_user', 'idx_user_status_id', '(status, id)'],

            // Bookmarks (reverse counts)
            ['tbl_fav', 'idx_fav_eid', '(eid)'],
            ['tbl_fav_venue', 'idx_fav_venue_vid', '(vid)'],

            // Media Albums (grouped category menus, dress codes, floor plans)
            ['tbl_menu', 'idx_menu_eid_status_cat', '(eid, status, menu_cat_id)'],
            ['tbl_venue_menu', 'idx_vmenu_vid_status_cat', '(vid, status, menu_cat_id)'],
            ['tbl_event_dress_code', 'idx_edc_eid_status_sort', '(eid, status, sort_order, id)'],
            ['tbl_event_floor_plan', 'idx_efp_eid_status_sort', '(eid, status, sort_order, id)'],

            // News / Blog category filtering
            ['tbl_blog', 'idx_blog_status_cat_pub', '(status, category, published_at, id)'],

            // Lookup & Master tables (eliminate full-table scans on Home & Detail pages)
            ['tbl_cat', 'idx_cat_status', '(status, id)'],
            ['tbl_city', 'idx_city_status', '(status, id)'],
            ['tbl_venue_category', 'idx_vcat_status', '(status, id)'],
            ['tbl_cuisines', 'idx_cuisines_status', '(status, id)'],
            ['tbl_facilities', 'idx_facilities_status', '(status, id)'],
            ['tbl_known_for', 'idx_known_status', '(status, id)'],
            ['tbl_package', 'idx_package_status', '(status, id)'],
            ['tbl_page', 'idx_page_status', '(status, id)'],
            ['tbl_payment_list', 'idx_pay_status_show', '(status, p_show, id)'],
            ['faq_cat', 'idx_fcat_status', '(status, id)'],
            ['menu_category', 'idx_mcat_status', '(status, id)'],
            ['tbl_code', 'idx_code_status', '(status, id)'],
        ];

        $report = ['added' => [], 'exists' => [], 'skipped' => [], 'errors' => []];
        $touchedTables = [];

        foreach ($indexes as $def) {
            list($table, $idxName, $cols) = $def;
            $tEsc = $conn->real_escape_string($table);
            $tblCheck = $conn->query("SHOW TABLES LIKE '{$tEsc}'");
            if (!$tblCheck || $tblCheck->num_rows === 0) {
                $report['skipped'][] = "{$table}.{$idxName} (table missing)";
                continue;
            }

            $idxEsc = $conn->real_escape_string($idxName);
            $idxCheck = $conn->query("SHOW INDEX FROM `{$table}` WHERE Key_name = '{$idxEsc}'");
            if ($idxCheck && $idxCheck->num_rows > 0) {
                $report['exists'][] = "{$table}.{$idxName}";
                continue;
            }

            try {
                $conn->query("ALTER TABLE `{$table}` ADD INDEX `{$idxName}` {$cols}");
                $report['added'][] = "{$table}.{$idxName}";
                $touchedTables[$table] = true;
            } catch (Throwable $e) {
                $report['errors'][] = "{$table}.{$idxName}: " . $e->getMessage();
            }
        }

        foreach (array_keys($touchedTables) as $tbl) {
            try {
                $conn->query("ANALYZE TABLE `{$tbl}`");
            } catch (Throwable $e) {
                // Non-fatal
            }
        }

        return $report;
    }
}

// Allow CLI execution directly (never run unauthenticated via web)
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once __DIR__ . '/eventconfig.php';
    $res = cg_apply_performance_indexes($event);
    echo "Added: " . count($res['added']) . "\n";
    foreach ($res['added'] as $a) echo "  + $a\n";
    echo "Already existed: " . count($res['exists']) . "\n";
    if (!empty($res['skipped'])) {
        echo "Skipped: " . count($res['skipped']) . "\n";
        foreach ($res['skipped'] as $s) echo "  ~ $s\n";
    }
    if (!empty($res['errors'])) {
        echo "Errors: " . count($res['errors']) . "\n";
        foreach ($res['errors'] as $er) echo "  ! $er\n";
        exit(1);
    }
}
