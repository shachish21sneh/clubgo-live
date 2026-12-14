<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require dirname(dirname(__FILE__)) . '/include/eventconfig.php';

header('Content-Type: application/json; charset=utf-8');

// Read JSON input safely
$rawData = file_get_contents('php://input');
$data = json_decode($rawData, true);

// Sanitize inputs
$uid   = isset($data['uid'])   ? (int)$data['uid'] : 0;
$lats  = isset($data['lats'])  ? (float)$data['lats'] : 0.0;
$longs = isset($data['longs']) ? (float)$data['longs'] : 0.0;

if (empty($uid)) {
    echo json_encode([
        "ResponseCode" => "401",
        "Result"       => "false",
        "ResponseMsg"  => "Something went wrong, try again!"
    ]);
    exit;
}

// 1. Fetch categories
$cp = [];
$cato = $event->query("SELECT id, title, img, cover_img FROM tbl_cat WHERE status=1 ORDER BY id ASC");
if ($cato) {
    while ($row = $cato->fetch_assoc()) {
        $cp[] = [
            'id'        => $row['id'],
            'title'     => $row['title'],
            'cat_img'   => $row['img'],
            'cover_img' => $row['cover_img']
        ];
    }
}

$timestamp = date("Y-m-d");
$chtime    = date("Y-m-d H:i:s");

// Keep event_status synced at most once every 5 minutes (avoids write locks on every mobile Home load)
$_syncFlag = sys_get_temp_dir() . '/cg_home_status_sync.ts';
$_lastSync = @file_exists($_syncFlag) ? (int)@file_get_contents($_syncFlag) : 0;
if ((time() - $_lastSync) > 300) {
    $event->query("UPDATE tbl_event SET event_status='Completed' WHERE sdate < '$timestamp' AND event_status='Pending'");
    $event->query("UPDATE tbl_event SET event_status='Pending' WHERE sdate >= '$timestamp' AND event_status='Completed'");
    $event->query("UPDATE tbl_ticket t JOIN tbl_event e ON t.eid = e.id SET t.ticket_type='Completed' WHERE e.sdate < '$timestamp' AND t.ticket_type='Booked'");
    @file_put_contents($_syncFlag, (string)time());
}

// 2. Pre-fetch User Bookmarks into memory map O(1) lookup
$userBookmarks = [];
if ($uid > 0) {
    $favRes = $event->query("SELECT eid FROM tbl_fav WHERE uid=$uid");
    if ($favRes) {
        while ($fr = $favRes->fetch_assoc()) {
            $userBookmarks[(int)$fr['eid']] = 1;
        }
    }
}

// 3. Pre-fetch Ticket Booking Totals & Starting Prices into memory map O(1) lookup
$eventTicketsMap = [];
$eventPriceRowsMap = [];
$tRes = $event->query("SELECT eid, ticket_book, status, entry_type, price, discount_price, couple_price, discount_couple_price, female_price, discount_female_price, male_price, discount_male_price FROM tbl_type_price");
if ($tRes) {
    while ($tr = $tRes->fetch_assoc()) {
        $eKey = (int)$tr['eid'];
        $eventTicketsMap[$eKey] = (string)((int)($eventTicketsMap[$eKey] ?? 0) + (int)($tr['ticket_book'] ?? 0));
        if ((int)($tr['status'] ?? 1) === 1) {
            $eventPriceRowsMap[$eKey]['active'][] = $tr;
        }
        $eventPriceRowsMap[$eKey]['all'][] = $tr;
    }
}
$eventMinPriceMap = [];
foreach ($eventPriceRowsMap as $eKey => $buckets) {
    $rowsToUse = !empty($buckets['active']) ? $buckets['active'] : ($buckets['all'] ?? []);
    $eventMinPriceMap[$eKey] = cg_event_min_display_price($rowsToUse);
}

// 4. Pre-fetch Sponsors into memory map O(1) lookup
$sponsorMap = [];
$sRes = $event->query("SELECT id, eid, img, title FROM tbl_sponsore WHERE status=1 ORDER BY id ASC");
if ($sRes) {
    while ($sr = $sRes->fetch_assoc()) {
        $eIdKey = (int)$sr['eid'];
        if (!isset($sponsorMap[$eIdKey])) {
            $sponsorMap[$eIdKey] = [
                'sponsore_id'    => $sr['id'],
                'sponsore_img'   => $sr['img'],
                'sponsore_title' => $sr['title']
            ];
        }
    }
}

// 5. Pre-fetch Member Avatars in 1 single fast indexed JOIN
$membersMap = [];
$mRes = $event->query("SELECT t.eid, u.pro_pic FROM tbl_ticket t JOIN tbl_user u ON t.uid=u.id WHERE u.pro_pic IS NOT NULL AND u.pro_pic != '' GROUP BY t.eid, t.uid");
if ($mRes) {
    while ($mr = $mRes->fetch_assoc()) {
        $eIdKey = (int)$mr['eid'];
        if (!isset($membersMap[$eIdKey])) {
            $membersMap[$eIdKey] = [];
        }
        if (count($membersMap[$eIdKey]) < 5) {
            $membersMap[$eIdKey][] = $mr['pro_pic'];
        }
    }
}

// In-memory cache for processed events
$eventCache = [];

function getFastEventData($ev, $userBookmarks, $sponsorMap, $membersMap, $eventTicketsMap) {
    global $event, $eventCache, $eventMinPriceMap;
    $eid = (int)$ev['id'];
    if (isset($eventCache[$eid])) {
        return $eventCache[$eid];
    }

    $minP = $eventMinPriceMap[$eid] ?? null;
    $date = date_create($ev['sdate']);
    $evLoc = cg_resolve_event_location($event, $ev);
    $data = [
        'event_id'              => (string)$eid,
        'priority'              => (int)($ev['priority'] ?? 0),
        'event_title'           => $ev['title'],
        'event_img'             => $ev['cover_img'] ?: $ev['img'],
        'is_booked'             => $ev['is_booked'] ?? 0,
        'non_booking'           => $ev['non_booking'] ?? '',
        'event_sdate'           => $date ? date_format($date, "d F") : '',
        'event_address'         => $evLoc['address'] !== '' ? $evLoc['address'] : $evLoc['place_name'],
        'ticket_price'          => $minP ? cg_api_price_string($minP['effective']) : '0',
        'ticket_original_price' => $minP ? cg_api_price_string($minP['original']) : '0',
        'ticket_has_discount'   => $minP ? !empty($minP['has_discount']) : false,
        'ticket_percent_off'    => $minP ? (int)($minP['percent_off'] ?? 0) : 0,
        'ticket_is_free'        => $minP ? !empty($minP['is_free']) : true,
        'ticket_free_label'     => $minP ? (string)($minP['free_label'] ?? '') : 'Free Entry',
        'ticket_free_detail'    => $minP ? (string)($minP['free_detail'] ?? '') : '',
        'IS_BOOKMARK'           => isset($userBookmarks[$eid]) ? 1 : 0,
        'sponsore_list'         => $sponsorMap[$eid] ?? [],
        'member_list'           => $membersMap[$eid] ?? [],
        'total_member_list'     => $eventTicketsMap[$eid] ?? "0"
    ];

    $eventCache[$eid] = $data;
    return $data;
}

// 6. Upcoming events (Current & Future only, sorted by priority ASC)
$v = [];
$eventlist = $event->query("SELECT id, loc_id, priority, title, img, cover_img, sdate, place_name, address, is_booked, non_booking FROM tbl_event WHERE status=1 AND sdate >= '$timestamp' AND event_status='Pending' ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, sdate ASC, id DESC LIMIT 20");
if ($eventlist) {
    while ($ev = $eventlist->fetch_assoc()) {
        $v[] = getFastEventData($ev, $userBookmarks, $sponsorMap, $membersMap, $eventTicketsMap);
    }
}

// 7. Trending events (Current & Future only, sorted by priority ASC)
$sec = [];
$eventlistc = $event->query("SELECT id, loc_id, priority, title, img, cover_img, sdate, place_name, address, is_booked, non_booking FROM tbl_event WHERE status=1 AND sdate >= '$timestamp' ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, sdate ASC, id DESC LIMIT 5");
if ($eventlistc) {
    while ($evc = $eventlistc->fetch_assoc()) {
        $sec[] = getFastEventData($evc, $userBookmarks, $sponsorMap, $membersMap, $eventTicketsMap);
    }
}

// 8. Nearby events (Current & Future only, sorted by priority ASC)
$d = [];
if ($lats != 0.0 && $longs != 0.0) {
    $eventlists = $event->query("
        SELECT (((ACOS(SIN(($lats*PI()/180)) * SIN((latitude*PI()/180))
        + COS(($lats*PI()/180)) * COS((latitude*PI()/180))
        * COS((($longs-longtitude)*PI()/180))))*180/PI())*60*1.1515*1.609344) AS distance,
        id, loc_id, priority, title, img, place_name, address, sdate, stime, is_booked, non_booking, etime, cover_img
        FROM tbl_event
        WHERE status=1 AND sdate >= '$timestamp'
        ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, distance ASC, sdate ASC LIMIT 10
    ");
} else {
    $eventlists = $event->query("
        SELECT 0 AS distance,
        id, loc_id, priority, title, img, place_name, address, sdate, stime, is_booked, non_booking, etime, cover_img
        FROM tbl_event
        WHERE status=1 AND sdate >= '$timestamp'
        ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, sdate ASC, id DESC LIMIT 10
    ");
}
if ($eventlists) {
    while ($evs = $eventlists->fetch_assoc()) {
        $data = getFastEventData($evs, $userBookmarks, $sponsorMap, $membersMap, $eventTicketsMap);
        $date = date_create($evs['sdate']);
        $data['event_sdate'] = strtoupper(($date ? date_format($date, "dS M - D - ") : '') . date("g:i A", strtotime($evs['stime'])));
        $data['event_img']   = $evs['img'];
        $d[] = $data;
    }
}

// 9. This month events (Current & Future only, sorted by priority ASC)
$pop = [];
$month = date("m");
$year = date("Y");
$eve = $event->query("SELECT id, loc_id, priority, title, img, cover_img, sdate, place_name, address, is_booked, non_booking FROM tbl_event WHERE status=1 AND sdate >= '$timestamp' AND MONTH(sdate) = $month AND YEAR(sdate) = $year ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, sdate ASC, id DESC LIMIT 15");
if ($eve) {
    while ($e = $eve->fetch_assoc()) {
        $pop[] = getFastEventData($e, $userBookmarks, $sponsorMap, $membersMap, $eventTicketsMap);
    }
}

// 10. User Wallet
$wallet = 0;
if ($uid > 0) {
    $tbwallet = $event->query("SELECT wallet FROM tbl_user WHERE id=$uid LIMIT 1")->fetch_assoc();
    $wallet = $tbwallet['wallet'] ?? 0;
}

// 11. Settings
$main_data = $event->query("SELECT id, currency, one_key, one_hash, scredit, rcredit FROM tbl_setting LIMIT 1")->fetch_assoc();
$pols = [
    'id'       => $main_data['id'] ?? '1',
    'currency' => $main_data['currency'] ?? '₹',
    'one_key'  => $main_data['one_key'] ?? '',
    'one_hash' => $main_data['one_hash'] ?? '',
    'scredit'  => $main_data['scredit'] ?? '0',
    'rcredit'  => $main_data['rcredit'] ?? '0'
];

// Final Response
$kp = [
    'Catlist'          => $cp,
    'Main_Data'        => $pols,
    'trending_event'   => $sec,
    'wallet'           => $wallet,
    'upcoming_event'   => $v,
    'nearby_event'     => $d,
    'this_month_event' => $pop
];

$returnArr = [
    "ResponseCode" => "200",
    "Result"       => "true",
    "ResponseMsg"  => "Home Data Get Successfully!",
    "HomeData"     => $kp
];

echo json_encode($returnArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
