<?php 
require dirname( dirname(__FILE__) ).'/include/eventconfig.php';
header('Content-Type: application/json; charset=utf-8');

$data = json_decode(file_get_contents('php://input'), true);
$uid = isset($data['uid']) ? (int)$data['uid'] : 0;
$cid = isset($data['cid']) ? (int)$data['cid'] : 0;

if ($cid <= 0) {
    echo json_encode(["ResponseCode" => "401", "Result" => "false", "ResponseMsg" => "Category ID is required!"]);
    exit;
}

$today = date("Y-m-d");

$eventlist = $event->query("SELECT id, loc_id, priority, title, img, cover_img, sdate, place_name, address, non_booking FROM tbl_event WHERE status=1 AND sdate >= '$today' AND FIND_IN_SET('$cid', cid) ORDER BY CASE WHEN priority > 0 THEN 0 ELSE 1 END ASC, priority ASC, updated_at DESC, sdate ASC, id DESC LIMIT 50");

$v = [];
if ($eventlist && $eventlist->num_rows > 0) {
    // Pre-fetch bookmarks
    $userBookmarks = [];
    if ($uid > 0) {
        $favRes = $event->query("SELECT eid FROM tbl_fav WHERE uid=$uid");
        if ($favRes) {
            while ($fr = $favRes->fetch_assoc()) {
                $userBookmarks[(int)$fr['eid']] = 1;
            }
        }
    }

    $eids = [];
    $rawEvents = [];
    while ($ev = $eventlist->fetch_assoc()) {
        $rawEvents[] = $ev;
        $eids[] = (int)$ev['id'];
    }

    $eidString = implode(',', $eids);
    $sponsorMap = [];
    $minPriceMap = [];
    if (!empty($eidString)) {
        $sRes = $event->query("SELECT id, eid, img, title FROM tbl_sponsore WHERE status=1 AND eid IN ($eidString) ORDER BY id ASC");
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
        $priceBuckets = [];
        $tRes = $event->query("SELECT eid, status, entry_type, price, discount_price, couple_price, discount_couple_price, female_price, discount_female_price, male_price, discount_male_price FROM tbl_type_price WHERE eid IN ($eidString)");
        if ($tRes) {
            while ($tr = $tRes->fetch_assoc()) {
                $eKey = (int)$tr['eid'];
                if ((int)($tr['status'] ?? 1) === 1) $priceBuckets[$eKey]['active'][] = $tr;
                $priceBuckets[$eKey]['all'][] = $tr;
            }
        }
        foreach ($priceBuckets as $eKey => $b) {
            $minPriceMap[$eKey] = cg_event_min_display_price(!empty($b['active']) ? $b['active'] : ($b['all'] ?? []));
        }
    }

    foreach ($rawEvents as $ev) {
        $eid = (int)$ev['id'];
        $minP = $minPriceMap[$eid] ?? null;
        $date = date_create($ev['sdate']);
        $evLoc = cg_resolve_event_location($event, $ev);
        $v[] = [
            'event_id'              => (string)$eid,
            'priority'              => (int)($ev['priority'] ?? 0),
            'event_title'           => $ev['title'],
            'event_img'             => $ev['cover_img'] ?: $ev['img'],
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
            'sponsore_list'         => $sponsorMap[$eid] ?? (object)[]
        ];
    }
}

if (empty($v)) {
    echo json_encode(["ResponseCode" => "401", "Result" => "false", "ResponseMsg" => "Search Data Not Get!!", "SearchData" => []]);
} else {
    echo json_encode(["ResponseCode" => "200", "Result" => "true", "ResponseMsg" => "Search Data Get Successfully!", "SearchData" => $v]);
}