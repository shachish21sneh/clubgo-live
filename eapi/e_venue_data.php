<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
require dirname(dirname(__FILE__)) . '/include/eventconfig.php';
header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);

$loc_id = isset($data['loc_id']) ? intval($data['loc_id']) : 0;
$uid = isset($data['uid']) ? intval($data['uid']) : 0;

if ($loc_id <= 0) {
    echo json_encode(["ResponseCode" => "400", "Result" => "false", "ResponseMsg" => "Venue ID is required"]);
    exit;
}

// 1. Fetch Venue Record
cg_ensure_venue_menu_column($event);
cg_ensure_venue_location_columns($event);
$stmt = $event->prepare("SELECT v.*, c.name AS cityName FROM tbl_veneu v LEFT JOIN tbl_city c ON v.loc_city_id = c.id WHERE v.loc_id = ? AND v.loc_status = 'A' LIMIT 1");
$stmt->bind_param("i", $loc_id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    echo json_encode(["ResponseCode" => "404", "Result" => "false", "ResponseMsg" => "No data found"]);
    exit;
}

$row = $result->fetch_assoc();
$venueLoc = cg_resolve_venue_location($row);
$row['place_name'] = $venueLoc['place_name'];
$row['loc_address'] = $venueLoc['address'];
$row['address'] = $venueLoc['address'];
$row['latitude'] = $venueLoc['latitude'];
$row['longtitude'] = $venueLoc['longtitude'];

// 2. Pre-load taxonomy maps
$cuisinesMap = [];
$cuRes = $event->query("SELECT id, name FROM tbl_cuisines");
if ($cuRes) while ($r = $cuRes->fetch_assoc()) $cuisinesMap[(int)$r['id']] = $r['name'];

$facilitiesMap = [];
$faRes = $event->query("SELECT id, name FROM tbl_facilities");
if ($faRes) while ($r = $faRes->fetch_assoc()) $facilitiesMap[(int)$r['id']] = $r['name'];

$knownForMap = [];
$knRes = $event->query("SELECT id, name FROM tbl_known_for");
if ($knRes) while ($r = $knRes->fetch_assoc()) $knownForMap[(int)$r['id']] = $r['name'];

$packagesMap = [];
$pkRes = $event->query("SELECT pi.id, pi.name, p.title AS pkg_title, p.price AS pkg_price FROM tbl_package_items pi LEFT JOIN tbl_package p ON pi.package_id = p.id");
if ($pkRes) {
    while ($r = $pkRes->fetch_assoc()) {
        $packagesMap[(int)$r['id']] = [
            'name' => $r['name'],
            'pkg_title' => (string)($r['pkg_title'] ?? ''),
            'pkg_price' => (string)($r['pkg_price'] ?? ''),
        ];
    }
}

$venueCatMap = [];
$vcRes = $event->query("SELECT id, name FROM tbl_venue_category WHERE status = 'A'");
if ($vcRes) while ($r = $vcRes->fetch_assoc()) $venueCatMap[(int)$r['id']] = $r['name'];

$catMap = [];
$catRes = $event->query("SELECT id, title FROM tbl_cat");
if ($catRes) while ($r = $catRes->fetch_assoc()) $catMap[(int)$r['id']] = $r['title'];

// Venue categories
$vcList = [];
if (!empty($row['loc_category_id'])) {
    foreach (explode(',', $row['loc_category_id']) as $vcId) {
        $vcId = (int)trim($vcId);
        if (isset($venueCatMap[$vcId])) $vcList[] = ["id" => $vcId, "name" => $venueCatMap[$vcId]];
    }
}
$row['venue_categories'] = $vcList;

// Map taxonomy
$cList = [];
if (!empty($row['loc_cuisines_id'])) {
    foreach (explode(',', $row['loc_cuisines_id']) as $cId) {
        $cId = (int)trim($cId);
        if (isset($cuisinesMap[$cId])) $cList[] = ["id" => $cId, "name" => $cuisinesMap[$cId]];
    }
}
$row['cuisines'] = $cList;

$fList = [];
if (!empty($row['loc_facilities_id'])) {
    foreach (explode(',', $row['loc_facilities_id']) as $fId) {
        $fId = (int)trim($fId);
        if (isset($facilitiesMap[$fId])) $fList[] = ["id" => $fId, "name" => $facilitiesMap[$fId]];
    }
}
$row['facilities'] = $fList;

$kList = [];
if (!empty($row['loc_known_for'])) {
    foreach (explode(',', $row['loc_known_for']) as $kId) {
        $kId = (int)trim($kId);
        if (isset($knownForMap[$kId])) $kList[] = ["id" => $kId, "name" => $knownForMap[$kId]];
    }
}
$row['known_for'] = $kList;

$pList = [];
if (!empty($row['loc_package_id'])) {
    foreach (explode(',', $row['loc_package_id']) as $pId) {
        $pId = (int)trim($pId);
        if (isset($packagesMap[$pId])) {
            $pList[] = [
                "id" => $pId,
                "name" => $packagesMap[$pId]['name'],
                "pkg_title" => $packagesMap[$pId]['pkg_title'],
                "pkg_price" => $packagesMap[$pId]['pkg_price'],
            ];
        }
    }
}
$row['pakages'] = $pList;

// Format Dates
$date = date_create($row['loc_from_date']);
$dateend = date_create($row['loc_to_date']);
$row['loc_days_to'] = ($date && $dateend) ? (date_format($date, "l") . ' TO ' . date_format($dateend, "l")) : '';
$row['loc_time_day'] = ($date && $dateend) ? (date_format($date, "l") . ',' . date("g:i A", strtotime($row['loc_start_time'])) . ' TO ' . date_format($dateend, "l") . ',' . date("g:i A", strtotime($row['loc_end_time']))) : '';

$today = date("Y-m-d");

// 3. Similar Venues (batched real eventcount)
$similarVenues = [];
if (!empty($row['loc_similer_venue'])) {
    $sIds = array_map('intval', explode(',', $row['loc_similer_venue']));
    $sIdString = implode(',', array_filter($sIds));
    if (!empty($sIdString)) {
        $svCntMap = [];
        $svCntRes = $event->query("SELECT loc_id, COUNT(id) AS c FROM tbl_event WHERE loc_id IN ($sIdString) AND status = 1 AND (sdate >= '$today' OR (edate IS NOT NULL AND edate != '' AND edate >= '$today')) GROUP BY loc_id");
        if ($svCntRes) while ($scr = $svCntRes->fetch_assoc()) $svCntMap[(int)$scr['loc_id']] = (int)$scr['c'];

        $svRes = $event->query("SELECT v.loc_id, v.priority, v.loc_title, v.loc_image, c.name AS city 
                                FROM tbl_veneu v 
                                LEFT JOIN tbl_city c ON v.loc_city_id = c.id 
                                WHERE v.loc_id IN ($sIdString) AND v.loc_status = 'A'
                                ORDER BY CASE WHEN v.priority > 0 THEN 0 ELSE 1 END ASC, v.priority ASC, v.loc_updated_on DESC, v.loc_id DESC");
        if ($svRes) {
            while ($sv = $svRes->fetch_assoc()) {
                $svIdInt = (int)$sv['loc_id'];
                $similarVenues[] = [
                    "id"         => $svIdInt,
                    "priority"   => (int)($sv['priority'] ?? 0),
                    "name"       => $sv['loc_title'],
                    "loc_image"  => $sv['loc_image'],
                    "eventcount" => (int)($svCntMap[$svIdInt] ?? 0),
                    "city"       => $sv['city'] ?? '',
                    "rating"     => 5.0
                ];
            }
        }
    }
}
$row['similarvenue'] = $similarVenues;

// 4. Hosted Events Assigned to Venue (Current & Upcoming, chronological, batched pricing/avatars — zero N+1)
$se = [];
$evResult = $event->query("SELECT id, loc_id, priority, title, img, sdate, edate, stime, place_name, address, payment_type, non_booking, cid FROM tbl_event WHERE loc_id = $loc_id AND status = 1 AND (sdate >= '$today' OR (edate IS NOT NULL AND edate != '' AND edate >= '$today')) ORDER BY sdate ASC, stime ASC, CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC LIMIT 12");
$hostedRows = [];
$hostedIds = [];
if ($evResult && $evResult->num_rows > 0) {
    while ($rn = $evResult->fetch_assoc()) {
        $hostedRows[] = $rn;
        $hostedIds[] = (int)$rn['id'];
    }
}
if (!empty($hostedIds)) {
    $hIdStr = implode(',', $hostedIds);
    $userBookmarks = [];
    if ($uid > 0) {
        $favRes = $event->query("SELECT eid FROM tbl_fav WHERE uid=$uid AND eid IN ($hIdStr)");
        if ($favRes) while ($fr = $favRes->fetch_assoc()) $userBookmarks[(int)$fr['eid']] = 1;
    }

    $hMembersMap = [];
    $mRes = $event->query("SELECT DISTINCT t.eid, u.pro_pic FROM tbl_ticket t JOIN tbl_user u ON t.uid=u.id WHERE t.eid IN ($hIdStr) AND u.pro_pic IS NOT NULL AND u.pro_pic != ''");
    if ($mRes) {
        while ($mr = $mRes->fetch_assoc()) {
            $k = (int)$mr['eid'];
            if (!isset($hMembersMap[$k])) $hMembersMap[$k] = [];
            if (count($hMembersMap[$k]) < 3) $hMembersMap[$k][] = $mr['pro_pic'];
        }
    }

    $hBooksMap = [];
    $hPriceBuckets = [];
    $tAllRes = $event->query("SELECT eid, ticket_book, status, entry_type, price, discount_price, couple_price, discount_couple_price, female_price, discount_female_price, male_price, discount_male_price FROM tbl_type_price WHERE eid IN ($hIdStr)");
    if ($tAllRes) {
        while ($tr = $tAllRes->fetch_assoc()) {
            $k = (int)$tr['eid'];
            $hBooksMap[$k] = (int)($hBooksMap[$k] ?? 0) + (int)($tr['ticket_book'] ?? 0);
            if ((int)($tr['status'] ?? 1) === 1) $hPriceBuckets[$k]['active'][] = $tr;
            $hPriceBuckets[$k]['all'][] = $tr;
        }
    }

    foreach ($hostedRows as $rownew) {
        $eid = (int)$rownew['id'];
        $cTitles = [];
        if (!empty($rownew['cid'])) {
            foreach (explode(',', $rownew['cid']) as $catId) {
                $catId = (int)trim($catId);
                if (isset($catMap[$catId])) $cTitles[] = $catMap[$catId];
            }
        }
        $tRowsUse = !empty($hPriceBuckets[$eid]['active']) ? $hPriceBuckets[$eid]['active'] : ($hPriceBuckets[$eid]['all'] ?? []);
        $minP = cg_event_min_display_price($tRowsUse);
        $seLoc = cg_resolve_event_location($event, $rownew, $row);
        $se[] = [
            'event_id'              => (string)$eid,
            'priority'              => (int)($rownew['priority'] ?? 0),
            'event_title'           => $rownew['title'],
            'event_img'             => $rownew['img'],
            'event_sdate'           => date("d M", strtotime($rownew['sdate'])),
            'event_time'            => date("h:i A", strtotime($rownew['stime'])),
            'event_address'         => $seLoc['address'] !== '' ? $seLoc['address'] : $seLoc['place_name'],
            'payment_type'          => $rownew['payment_type'],
            'non_booking'           => $rownew['non_booking'] ?? '',
            'ticket_price'          => $minP ? cg_api_price_string($minP['effective']) : '0',
            'ticket_original_price' => $minP ? cg_api_price_string($minP['original']) : '0',
            'ticket_has_discount'   => $minP ? !empty($minP['has_discount']) : false,
            'ticket_percent_off'    => $minP ? (int)($minP['percent_off'] ?? 0) : 0,
            'ticket_is_free'        => $minP ? !empty($minP['is_free']) : true,
            'ticket_free_label'     => $minP ? (string)($minP['free_label'] ?? '') : 'Free Entry',
            'ticket_free_detail'    => $minP ? (string)($minP['free_detail'] ?? '') : '',
            'category'              => $cTitles,
            'IS_BOOKMARK'           => isset($userBookmarks[$eid]) ? 1 : 0,
            'member_list'           => $hMembersMap[$eid] ?? [],
            'total_member_list'     => (int)($hBooksMap[$eid] ?? 0)
        ];
    }
}
$row['similar_events'] = $se;
$row['eventcount'] = count($se);

// 5. Venue Images & Gallery (Main image + banner + all tbl_venue_gallery images, deduplicated)
$g = [];
$venueImagesAll = [];
$addUniqueVenueImg = function (array &$arr, $p) {
    $clean = trim((string)$p);
    if ($clean !== '' && !in_array($clean, $arr, true)) {
        $arr[] = $clean;
    }
};
$addUniqueVenueImg($venueImagesAll, $row['loc_image'] ?? '');
$addUniqueVenueImg($venueImagesAll, $row['banner_image'] ?? '');
$gal = $event->query("SELECT img FROM tbl_venue_gallery WHERE vid = $loc_id AND status = 1 ORDER BY id ASC");
if ($gal) {
    while ($row1 = $gal->fetch_assoc()) {
        $addUniqueVenueImg($g, $row1['img'] ?? '');
        $addUniqueVenueImg($venueImagesAll, $row1['img'] ?? '');
    }
}
$row['gallery'] = $g;
$row['venue_images'] = $venueImagesAll;

// 6. Venue Menu (Flat backward-compatible list + Grouped Category Albums)
$venueMenuData = cg_fetch_venue_menu_albums($event, $loc_id, true);
$me = [];
foreach ($venueMenuData['flat'] as $row2) {
    $me[] = [
        'menu_id'    => $row2['menu_id'],
        'menu_img'   => $row2['menu_img'],
        'menu_title' => $row2['menu_title']
    ];
}
$row['menu'] = $me;
$row['menu_albums'] = array_map(function ($alb) {
    return [
        'category'  => $alb['category'],
        'count'     => (int)$alb['count'],
        'cover_img' => $alb['cover_img'],
        'images'    => $alb['images'],
    ];
}, $venueMenuData['albums']);

$menuFileInfo = cg_venue_menu_info($row['menu_file'] ?? '');
$row['menu_file'] = $menuFileInfo['path'];
$row['menu_file_url'] = $menuFileInfo['absolute_url'];
$row['menu_file_type'] = $menuFileInfo['file_type'];

echo json_encode([
    "ResponseCode" => "200",
    "Result"       => "true",
    "ResponseMsg"  => "Data fetched successfully",
    "venues"       => [$row]
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);