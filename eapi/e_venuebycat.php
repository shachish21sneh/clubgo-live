<?php 
require dirname(dirname(__FILE__)) . '/include/eventconfig.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$loc_category_id = isset($data['loc_category_id']) ? intval($data['loc_category_id']) : 0;
$uid = isset($data['uid']) ? intval($data['uid']) : 0;
//$loc_category_id=2;
// $query = "SELECT v.*, 
//                  c.name as cityName, 
//                  GROUP_CONCAT(DISTINCT CONCAT(cu.id, ':', cu.name)) AS cuisines, 
//                  GROUP_CONCAT(DISTINCT CONCAT(f.id, ':', f.name)) AS facilities, 
//                  GROUP_CONCAT(DISTINCT CONCAT(k.id, ':', k.name)) AS known_for,
//                  GROUP_CONCAT(DISTINCT CONCAT(ve.loc_id, ':', v.loc_title, ':', v.loc_image)) AS similarvenue 
//           FROM tbl_veneu v
//           LEFT JOIN tbl_city c ON v.loc_city_id = c.id
//           LEFT JOIN tbl_cuisines cu ON FIND_IN_SET(cu.id, v.loc_cuisines_id)
//           LEFT JOIN tbl_facilities f ON FIND_IN_SET(f.id, v.loc_facilities_id)
//           LEFT JOIN tbl_known_for k ON FIND_IN_SET(k.id, v.loc_known_for)
//           LEFT JOIN tbl_veneu ve ON FIND_IN_SET(ve.loc_id, v.loc_similer_venue)
//           WHERE v.loc_status = 'A' AND FIND_IN_SET('".$loc_category_id."', v.loc_category_id)";

// $stmt = $event->prepare($query);

$query="SELECT 
v.*, 
c.name AS cityName, 
GROUP_CONCAT(DISTINCT CONCAT(cu.id, ':', cu.name)) AS cuisines,
GROUP_CONCAT(DISTINCT CONCAT(f.id, ':', f.name)) AS facilities,
GROUP_CONCAT(DISTINCT CONCAT(k.id, ':', k.name)) AS known_for,
(
  SELECT GROUP_CONCAT(DISTINCT CONCAT(ve.loc_id, ':', ve.loc_title, ':', ve.loc_image))
  FROM tbl_veneu ve
  WHERE FIND_IN_SET(ve.loc_id, v.loc_similer_venue)
) AS similarvenue
FROM tbl_veneu v
LEFT JOIN tbl_city c ON v.loc_city_id = c.id
LEFT JOIN tbl_cuisines cu ON FIND_IN_SET(cu.id, v.loc_cuisines_id)
LEFT JOIN tbl_facilities f ON FIND_IN_SET(f.id, v.loc_facilities_id)
LEFT JOIN tbl_known_for k ON FIND_IN_SET(k.id, v.loc_known_for)
WHERE v.loc_status = 'A'
AND FIND_IN_SET('".$loc_category_id."', REPLACE(v.loc_category_id, ' ', ''))
GROUP BY v.loc_id
ORDER BY CASE WHEN v.priority > 0 THEN 0 ELSE 1 END ASC, v.priority ASC, v.loc_updated_on DESC, v.loc_id DESC";
$stmt = $event->prepare($query);

if ($stmt->execute()) {
    $result = $stmt->get_result();
    $venues = [];
    $favVenueMap = [];
    if ($uid > 0) {
        $fvRes = $event->query("SELECT vid FROM tbl_fav_venue WHERE uid = $uid");
        if ($fvRes) while ($fvr = $fvRes->fetch_assoc()) $favVenueMap[(int)$fvr['vid']] = 1;
    }
    $todayStr = date('Y-m-d');
    $evCntMap = [];
    $ecRes = $event->query("SELECT loc_id, COUNT(id) AS cnt FROM tbl_event WHERE status = 1 AND (sdate >= '$todayStr' OR (edate IS NOT NULL AND edate != '' AND edate >= '$todayStr')) GROUP BY loc_id");
    if ($ecRes) while ($ecr = $ecRes->fetch_assoc()) $evCntMap[(int)$ecr['loc_id']] = (int)$ecr['cnt'];

    while ($row = $result->fetch_assoc()) {
        $vId = (int)$row['loc_id'];
        $vLoc = cg_resolve_venue_location($row);
        $nav = [
            "venue_id" => $row['loc_id'],
            "priority" => (int)($row['priority'] ?? 0),
            "venue_title" => $row['loc_title'],
            "place_name" => $vLoc['place_name'],
            "venue_image" => $row['loc_image'],
            "venue_description" => $row['loc_description'],
            "venue_address" => $vLoc['address'] !== '' ? $vLoc['address'] : ($row['loc_customer_headlines'] ?? ''),
            "loc_address" => $vLoc['address'],
            "loc_customer_headlines" => $row['loc_customer_headlines'] ?? '',
            "latitude" => $vLoc['latitude'],
            "longtitude" => $vLoc['longtitude'],
            "venue_category" => $row['loc_category_id'],
            "venue_days" => $row['loc_days'],
            "loc_days_json" => $row['loc_days_json'] ?? '',
            "venue_start_time" => $row['loc_start_time'],
            "venue_end_time" => $row['loc_end_time'],
            "cityName" => $row['cityName'],
            "eventcount" => (int)($evCntMap[$vId] ?? 0),
            "IS_BOOKMARK" => isset($favVenueMap[$vId]) ? 1 : 0
        ];

        // Convert 'id:name' strings into associative arrays
        $nav['cuisines'] = !empty($row['cuisines']) ? array_map(function ($item) {
            $parts = explode(':', $item, 2);
            return ["id" => (int)$parts[0], "name" => $parts[1] ?? ''];
        }, explode(',', $row['cuisines'])) : [];

        $nav['facilities'] = !empty($row['facilities']) ? array_map(function ($item) {
            $parts = explode(':', $item, 2);
            return ["id" => (int)$parts[0], "name" => $parts[1] ?? ''];
        }, explode(',', $row['facilities'])) : [];

        $nav['known_for'] = !empty($row['known_for']) ? array_map(function ($item) {
            $parts = explode(':', $item, 2);
            return ["id" => (int)$parts[0], "name" => $parts[1] ?? ''];
        }, explode(',', $row['known_for'])) : [];

        $nav['similarvenue'] = !empty($row['similarvenue']) ? array_map(function ($item) use ($evCntMap) {
            $parts = explode(':', $item, 3);
            $sId = (int)$parts[0];
            return ["id" => $sId, "name" => $parts[1] ?? '', "loc_image" => $parts[2] ?? '', "eventcount" => (int)($evCntMap[$sId] ?? 0), "rating" => 5.0];
        }, explode(',', $row['similarvenue'])) : [];

        $venues[] = $nav;
    }

    if (!empty($venues)) {
        echo json_encode([
            "ResponseCode" => "200",
            "Result" => "true",
            "ResponseMsg" => "Data fetched successfully",
            "SearchData" => $venues
        ]);
    } else {
        echo json_encode([
            "ResponseCode" => "404",
            "Result" => "false",
            "ResponseMsg" => "No data found"
        ]);
    }
}

?>
