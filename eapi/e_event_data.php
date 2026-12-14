<?php 
error_reporting(E_ALL);
ini_set('display_errors', 0);
require dirname( dirname(__FILE__) ).'/include/eventconfig.php';
header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
$uid = isset($data['uid']) ? (int)$data['uid'] : 0;
$eid = isset($data['eid']) ? (int)$data['eid'] : 0;

if ($eid <= 0) {
    echo json_encode(["ResponseCode" => "401", "Result" => "false", "ResponseMsg" => "Event ID is required!"]);
    exit;
}

// 1. Fetch Event
$eventQuery = $event->query("SELECT * FROM tbl_event WHERE id=$eid AND status=1 LIMIT 1");
if (!$eventQuery || $eventQuery->num_rows === 0) {
    echo json_encode(["ResponseCode" => "404", "Result" => "false", "ResponseMsg" => "Event Not Found!"]);
    exit;
}

$ev = $eventQuery->fetch_assoc();

// 2. Pre-fetch category titles
$titles = [];
if (!empty($ev['cid'])) {
    $cidArray = array_map('intval', explode(',', $ev['cid']));
    $cidString = implode(',', array_filter($cidArray));
    if (!empty($cidString)) {
        $result1 = $event->query("SELECT title FROM tbl_cat WHERE id IN ($cidString)");
        if ($result1) while ($cat = $result1->fetch_assoc()) $titles[] = $cat['title'];
    }
}

// 3. Covers
$cover_img = [];
if (!empty($ev['cover_img'])) $cover_img[] = $ev['cover_img'];
$checkCovers = $event->query("SELECT img FROM tbl_cover WHERE eid=$eid AND status=1");
if ($checkCovers) while ($co = $checkCovers->fetch_assoc()) $cover_img[] = $co['img'];

// 4. Ticket price, structured ticket list & bookings (chronological + ascending price order: Free/0 first)
cg_ensure_ratio_columns($event);
$priceRows = [];
$tpRes = $event->query("SELECT * FROM tbl_type_price WHERE eid=$eid AND status=1 ORDER BY start_time ASC, id ASC");
if ($tpRes) {
    while ($tpRow = $tpRes->fetch_assoc()) {
        $priceRows[] = $tpRow;
    }
}
if (empty($priceRows)) {
    $tpFallbackRes = $event->query("SELECT * FROM tbl_type_price WHERE eid=$eid ORDER BY start_time ASC, id ASC");
    if ($tpFallbackRes) {
        while ($tpRow = $tpFallbackRes->fetch_assoc()) {
            $priceRows[] = $tpRow;
        }
    }
}
$priceRows = cg_sort_ticket_rows_by_time($priceRows, 'start_time', $ev['stime'] ?? '', 'id');
$minPriceInfo = cg_event_min_display_price($priceRows);
$ticketPrice = $minPriceInfo ? cg_api_price_string($minPriceInfo['effective']) : '0';
$ticketOriginalPrice = $minPriceInfo ? cg_api_price_string($minPriceInfo['original']) : '0';
$ticketHasDiscount = $minPriceInfo ? $minPriceInfo['has_discount'] : false;
$ticketPercentOff = $minPriceInfo ? $minPriceInfo['percent_off'] : 0;
$ticketIsFree = $minPriceInfo ? !empty($minPriceInfo['is_free']) : true;
$ticketFreeLabel = $minPriceInfo ? (string)($minPriceInfo['free_label'] ?? '') : 'Free Entry';
$ticketFreeDetail = $minPriceInfo ? (string)($minPriceInfo['free_detail'] ?? '') : '';

$eventTicketsApi = [];
foreach ($priceRows as $tp) {
    $tierPricing = cg_resolve_ticket_tier_pricing($tp);
    $tierMin = cg_tier_min_display_price($tp);
    $entryTypeNorm = ($tierPricing['entry_type'] === 'single') ? 'single' : 'couple';
    $remaining = max(0, (int)($tp['tlimit'] ?? 0) - (int)($tp['ticket_book'] ?? 0));
    $eventTicketsApi[] = [
        'typeid'                  => (string)$tp['id'],
        'ticket_name'             => trim((string)($tp['name'] ?? '')),
        'ticket_details'          => trim((string)($tp['details'] ?? '')),
        'entry_type'              => $entryTypeNorm,
        'ticket_singlename'       => trim((string)($tp['single_name'] ?? '')),
        'ticket_desc'             => trim((string)($tp['description'] ?? '')),
        'ticket_stime'            => (string)($tp['start_time'] ?? ''),
        'ticket_etime'            => (string)($tp['end_time'] ?? ''),
        'ticket_limit'            => $remaining,
        'tlimit'                  => (int)($tp['tlimit'] ?? 0),
        'ticket_price'            => cg_api_price_string($tierPricing['single']['original']),
        'ticket_discount'         => $tierPricing['single']['has_discount'] ? cg_api_price_string($tierPricing['single']['discount']) : '0',
        'ticket_effective_price'  => cg_api_price_string($tierPricing['single']['effective']),
        'ticket_percent_off'      => (int)$tierPricing['single']['percent_off'],
        'ticket_cprice'           => cg_api_price_string($tierPricing['couple']['original']),
        'ticket_cdiscount'        => $tierPricing['couple']['has_discount'] ? cg_api_price_string($tierPricing['couple']['discount']) : '0',
        'ticket_ceffective_price' => cg_api_price_string($tierPricing['couple']['effective']),
        'ticket_cpercent_off'     => (int)$tierPricing['couple']['percent_off'],
        'ticket_cdesc'            => trim((string)($tp['description_couple'] ?? '')),
        'ticket_mprice'           => cg_api_price_string($tierPricing['male']['original']),
        'ticket_mdiscount'        => $tierPricing['male']['has_discount'] ? cg_api_price_string($tierPricing['male']['discount']) : '0',
        'ticket_meffective_price' => cg_api_price_string($tierPricing['male']['effective']),
        'ticket_mpercent_off'     => (int)$tierPricing['male']['percent_off'],
        'ticket_mdesc'            => trim((string)($tp['description_male'] ?? '')),
        'ticket_fprice'           => cg_api_price_string($tierPricing['female']['original']),
        'ticket_fdiscount'        => $tierPricing['female']['has_discount'] ? cg_api_price_string($tierPricing['female']['discount']) : '0',
        'ticket_feffective_price' => cg_api_price_string($tierPricing['female']['effective']),
        'ticket_fpercent_off'     => (int)$tierPricing['female']['percent_off'],
        'ticket_fdesc'            => trim((string)($tp['description_female'] ?? '')),
        'has_discount'            => (bool)$tierPricing['has_any_discount'],
        'min_is_free'             => $tierMin ? !empty($tierMin['is_free']) : false,
        'min_free_label'          => $tierMin ? (string)($tierMin['free_label'] ?? '') : '',
        'min_effective_price'     => $tierMin ? cg_api_price_string($tierMin['effective']) : '0',
        'min_original_price'      => $tierMin ? cg_api_price_string($tierMin['original']) : '0',
        'min_has_discount'        => $tierMin ? !empty($tierMin['has_discount']) : false,
        'min_percent_off'         => $tierMin ? (int)($tierMin['percent_off'] ?? 0) : 0,
    ];
}

$ticketSum = $event->query("SELECT SUM(ticket_book) AS books FROM tbl_type_price WHERE eid=$eid")->fetch_assoc();
$totalMembers = (string)($ticketSum['books'] ?? 0);

// 5. Bookmark
$isBookmark = 0;
if ($uid > 0) {
    $favCheck = $event->query("SELECT 1 FROM tbl_fav WHERE uid=$uid AND eid=$eid LIMIT 1");
    $isBookmark = ($favCheck && $favCheck->num_rows > 0) ? 1 : 0;
}

// 6. Member Avatars in 1 fast indexed JOIN
$members = [];
$mRes = $event->query("SELECT u.pro_pic FROM tbl_ticket t JOIN tbl_user u ON t.uid=u.id WHERE t.eid=$eid AND u.pro_pic IS NOT NULL AND u.pro_pic != '' GROUP BY u.id LIMIT 5");
if ($mRes) {
    while ($mr = $mRes->fetch_assoc()) $members[] = $mr['pro_pic'];
}

$date = date_create($ev['sdate']);
$endDateObj = !empty($ev['edate']) ? date_create($ev['edate']) : false;
$evLoc = cg_resolve_event_location($event, $ev);
$v = [[
    'event_id'            => (string)$ev['id'],
    'priority'            => (int)($ev['priority'] ?? 0),
    'event_title'         => $ev['title'],
    'event_img'           => $ev['img'],
    'event_cover_img'     => $cover_img,
    'event_sdate'         => $date ? date_format($date, "d F, Y") : '',
    'event_edate'         => $endDateObj ? date_format($endDateObj, "d F, Y") : '',
    'event_time_day'      => ($date ? date_format($date, "l") : '') . ', ' . date("g:i A", strtotime($ev['stime'])) . ' TO ' . date("g:i A", strtotime($ev['etime'])),
    'event_address_title' => $evLoc['place_name'],
    'event_address'       => $evLoc['address'],
    'event_latitude'      => $evLoc['latitude'],
    'event_longtitude'    => $evLoc['longtitude'],
    'event_about'         => $ev['description'] ?? '',
    'payment_type'        => $ev['payment_type'],
    'non_booking'         => $ev['non_booking'] ?? '',
    'user_number'         => $ev['user_number'] ?? '',
    'term_and_condition'  => $ev['term_and_condition'] ?? '',
    'disclaimer'          => $ev['disclaimer'] ?? '',
    'user_link'           => $ev['user_link'] ?? '',
    'dress_img'           => $ev['dress_img'] ?? '',
    'floor_img'           => $ev['floor_img'] ?? '',
    'menu_description'    => $ev['menu_description'] ?? '',
    'headline_json'       => $ev['headline_json'] ?? '',
    'ticket_price'        => $ticketPrice,
    'ticket_original_price' => $ticketOriginalPrice,
    'ticket_has_discount' => $ticketHasDiscount,
    'ticket_percent_off'  => $ticketPercentOff,
    'ticket_is_free'      => $ticketIsFree,
    'ticket_free_label'   => $ticketFreeLabel,
    'ticket_free_detail'  => $ticketFreeDetail,
    'IS_BOOKMARK'         => $isBookmark,
    'category'            => $titles,
    'member_list'         => $members,
    'total_member_list'   => $totalMembers
]];

// 7. Complete Merged Media (Event Images/Covers/Gallery + Linked Venue Images + Merged Event/Venue Menu + Dress Code + Floor Plans)
$completeMedia = cg_fetch_event_complete_media($event, $ev);
$g = $completeMedia['all_gallery'];
$venueGalleryApi = $completeMedia['venue_images'];
$galleryAlbumsApi = $completeMedia['gallery_albums'];

// 8. Sponsors
$s = [];
$spon = $event->query("SELECT id AS sponsore_id, img AS sponsore_img, title AS sponsore_title FROM tbl_sponsore WHERE eid=$eid AND status=1");
if ($spon) while ($row = $spon->fetch_assoc()) $s[] = $row;

// 9. Merged Menu (Event Menu + Linked Venue Menu + Official Venue Menu File) & Dress Code & Floor Plans
$me = [];
foreach ($completeMedia['menu_flat'] as $row2) {
    $me[] = [
        'menu_id'    => $row2['menu_id'],
        'menu_img'   => $row2['menu_img'],
        'menu_title' => $row2['menu_title']
    ];
}
$menuAlbumsApi = array_map(function ($alb) {
    return [
        'category'  => $alb['category'],
        'count'     => (int)$alb['count'],
        'cover_img' => $alb['cover_img'],
        'images'    => $alb['images'],
    ];
}, $completeMedia['menu_albums']);

$dressFlatApi = array_map(function ($d) {
    return [
        'dress_id'    => $d['dress_id'],
        'dress_img'   => $d['dress_img'],
        'dress_title' => $d['dress_title'],
    ];
}, $completeMedia['dress_flat']);
$dressAlbumsApi = array_map(function ($alb) {
    return [
        'category'  => $alb['category'],
        'count'     => (int)$alb['count'],
        'cover_img' => $alb['cover_img'],
        'images'    => $alb['images'],
    ];
}, $completeMedia['dress_albums']);

if (empty($v[0]['dress_img']) && !empty($dressFlatApi[0]['dress_img'])) {
    $v[0]['dress_img'] = $dressFlatApi[0]['dress_img'];
}
$v[0]['dress_code_albums'] = $dressAlbumsApi;

$eventFloorPlansApi = $completeMedia['floor_images'];
if (empty($v[0]['floor_img']) && !empty($eventFloorPlansApi[0])) {
    $v[0]['floor_img'] = $eventFloorPlansApi[0];
}
$v[0]['floor_imgs'] = $eventFloorPlansApi;
$v[0]['venue_image'] = $venueGalleryApi[0] ?? '';
$v[0]['venue_images'] = $venueGalleryApi;
$v[0]['venue_menu_file_url'] = $completeMedia['venue_menu_file']['absolute_url'] ?? '';
$v[0]['venue_menu_file_type'] = $completeMedia['venue_menu_file']['file_type'] ?? '';
$v[0]['menu_source'] = $completeMedia['menu_source'] ?? 'none';

// 10. Similar Events (Current & Future only, batched pricing + categories + bookmarks)
$se = [];
$today = date("Y-m-d");
if (!empty($ev['similer_event'])) {
    $simIds = array_map('intval', explode(',', $ev['similer_event']));
    $simString = implode(',', array_filter($simIds));
    if (!empty($simString)) {
        $simQuery = $event->query("SELECT id, loc_id, priority, title, img, sdate, stime, place_name, address, payment_type, non_booking, cid FROM tbl_event WHERE status = 1 AND sdate >= '$today' AND id IN ($simString) ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, sdate ASC, id DESC LIMIT 6");
        $simRows = [];
        $simFoundIds = [];
        if ($simQuery) {
            while ($sim = $simQuery->fetch_assoc()) {
                $simRows[] = $sim;
                $simFoundIds[] = (int)$sim['id'];
            }
        }
        if (!empty($simFoundIds)) {
            $simIdList = implode(',', $simFoundIds);
            $simPricesMap = [];
            $simBooksMap = [];
            $spRes = $event->query("SELECT eid, ticket_book, status, entry_type, price, discount_price, couple_price, discount_couple_price, female_price, discount_female_price, male_price, discount_male_price FROM tbl_type_price WHERE eid IN ($simIdList)");
            if ($spRes) {
                $simBuckets = [];
                while ($spr = $spRes->fetch_assoc()) {
                    $k = (int)$spr['eid'];
                    $simBooksMap[$k] = (int)($simBooksMap[$k] ?? 0) + (int)($spr['ticket_book'] ?? 0);
                    if ((int)($spr['status'] ?? 1) === 1) $simBuckets[$k]['active'][] = $spr;
                    $simBuckets[$k]['all'][] = $spr;
                }
                foreach ($simBuckets as $k => $b) {
                    $simPricesMap[$k] = cg_event_min_display_price(!empty($b['active']) ? $b['active'] : ($b['all'] ?? []));
                }
            }
            $simFavMap = [];
            if ($uid > 0) {
                $sfRes = $event->query("SELECT eid FROM tbl_fav WHERE uid = $uid AND eid IN ($simIdList)");
                if ($sfRes) while ($sfr = $sfRes->fetch_assoc()) $simFavMap[(int)$sfr['eid']] = 1;
            }
            $allCatMap = [];
            $acRes = $event->query("SELECT id, title FROM tbl_cat WHERE status = 1");
            if ($acRes) while ($acr = $acRes->fetch_assoc()) $allCatMap[(int)$acr['id']] = $acr['title'];

            foreach ($simRows as $sim) {
                $sid = (int)$sim['id'];
                $sDate = date_create($sim['sdate']);
                $sTime = date_create($sim['stime']);
                $simLoc = cg_resolve_event_location($event, $sim);
                $simCatNames = [];
                if (!empty($sim['cid'])) {
                    foreach (explode(',', $sim['cid']) as $cIdRaw) {
                        $cIdInt = (int)trim($cIdRaw);
                        if (isset($allCatMap[$cIdInt])) $simCatNames[] = $allCatMap[$cIdInt];
                    }
                }
                $sMinP = $simPricesMap[$sid] ?? null;
                $se[] = [
                    'event_id'              => (string)$sid,
                    'priority'              => (int)($sim['priority'] ?? 0),
                    'event_title'           => $sim['title'],
                    'event_img'             => $sim['img'],
                    'event_sdate'           => $sDate ? date_format($sDate, "d M") : '',
                    'event_address'         => $simLoc['address'] !== '' ? $simLoc['address'] : $simLoc['place_name'],
                    'payment_type'          => $sim['payment_type'],
                    'non_booking'           => $sim['non_booking'] ?? '',
                    'ticket_price'          => $sMinP ? cg_api_price_string($sMinP['effective']) : '0',
                    'ticket_original_price' => $sMinP ? cg_api_price_string($sMinP['original']) : '0',
                    'ticket_has_discount'   => $sMinP ? !empty($sMinP['has_discount']) : false,
                    'ticket_percent_off'    => $sMinP ? (int)($sMinP['percent_off'] ?? 0) : 0,
                    'ticket_is_free'        => $sMinP ? !empty($sMinP['is_free']) : true,
                    'ticket_free_label'     => $sMinP ? (string)($sMinP['free_label'] ?? '') : 'Free Entry',
                    'event_time'            => $sTime ? date_format($sTime, "h:i A") : '',
                    'category'              => $simCatNames,
                    'IS_BOOKMARK'           => isset($simFavMap[$sid]) ? 1 : 0,
                    'member_list'           => [],
                    'total_member_list'     => (int)($simBooksMap[$sid] ?? 0)
                ];
            }
        }
    }
}

echo json_encode([
    "ResponseCode"            => "200",
    "Result"                  => "true",
    "ResponseMsg"             => "Event Data Get Successfully!",
    "EventData"               => $v,
    "Event_tickets"           => $eventTicketsApi,
    "Event_gallery"           => $g,
    "Event_venue_gallery"     => $venueGalleryApi,
    "Event_gallery_albums"    => $galleryAlbumsApi,
    "Event_menu"              => $me,
    "Event_menu_albums"       => $menuAlbumsApi,
    "Event_dress_code"        => $dressFlatApi,
    "Event_dress_code_albums" => $dressAlbumsApi,
    "Event_floor_plans"       => $eventFloorPlansApi,
    "Event_sponsore"          => $s,
    "Event_similer"           => $se
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);