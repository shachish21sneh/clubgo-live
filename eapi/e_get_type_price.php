<?php 
require dirname( dirname(__FILE__) ).'/include/eventconfig.php';
header('Content-type: text/json');
$data = json_decode(file_get_contents('php://input'), true);
$uid = $data['uid'];
$eid = $data['eid'];
if($uid == '' or $eid == '')
{
	$returnArr = array("ResponseCode"=>"401","Result"=>"false","ResponseMsg"=>"Something Went wrong  try again !");
}
else 
{
	$v = array();
	$eidInt = (int)$eid;
	$eventlist = $event->query("select * from tbl_event where status=1 and id=".$eidInt);
    $nav = array();
while($ev = $eventlist->fetch_assoc())
{


	$cidList = $ev['cid']; // e.g., "1,2,3"
	$cidArray = explode(',', $cidList); // ['1', '2', '3']
	
	// Sanitize and prepare for SQL
	$cidArray = array_map('intval', $cidArray); // avoid SQL injection
	$cidString = implode(',', $cidArray); // "1,2,3"
	
	$result1 = $event->query("SELECT title FROM tbl_cat WHERE id IN ($cidString)");
	
	$titles = [];
	while ($cat = $result1->fetch_assoc()) {
		$titles[] = $cat['title'];
	}

	$cover_img = array();
	$nav['event_id'] = $ev['id'];
	$nav['event_title'] = $ev['title'];
	$nav['event_img'] = $ev['img'];
	$nav['event_sdate'] = $ev['sdate'];
	$nav['event_edate'] = $ev['edate'];
	$nav['event_stime'] = $ev['stime'];
	$nav['event_address'] = $ev['address'];
	//$category = $event->query("SELECT title FROM `tbl_cat` WHERE id=".$ev['cid']."")->fetch_assoc();
	//$nav['category']=$category["title"];
	$nav['category']=$titles;
	$tick = array();
	$ticket = array();
	cg_ensure_ratio_columns($event);
	$getprice = $event->query("select * from tbl_type_price where eid=".$eidInt." and status=1");
	while($row = $getprice->fetch_assoc())
	{
		$tier = cg_resolve_ticket_tier_pricing($row);
		$ratioInfo = cg_parse_couple_ratio($row);

		$tick = array();
		$tick['typeid'] = $row['id'];
		$tick['ticket_type'] = $row['type'];
		$tick['ticket_name'] = $row['name'];
		$tick['ticket_details'] = $row['details'];
		$tick['ticket_price'] = cg_api_price_string($tier['single']['original']);
		$tick['ticket_discount'] = $tier['single']['has_discount'] ? cg_api_price_string($tier['single']['discount']) : 0;
		$tick['ticket_effective_price'] = cg_api_price_string($tier['single']['effective']);
		$tick['ticket_percent_off'] = $tier['single']['percent_off'];
		$tick['ticket_stime'] = $row['start_time'];
		$tick['ticket_etime'] = $row['end_time'] ?? '';
		$tick['ticket_limit'] = $row['tlimit'] - $row['ticket_book'];
		$tick['couple_ratio'] = $ratioInfo['enabled'] ? $ratioInfo['raw'] : trim((string)($row['couple_ratio'] ?? ''));
		$tick['couple_ratio_display'] = $ratioInfo['enabled'] ? $ratioInfo['display_ratio'] : '';
		$tick['couple_ratio_couples'] = $ratioInfo['couple_ratio'];
		$tick['couple_ratio_males'] = $ratioInfo['max_stag_qty'];
		$tick['min_stag_qty'] = $ratioInfo['min_stag_qty'];
		$tick['max_stag_qty'] = $ratioInfo['max_stag_qty'];
		$tick['ratio_enabled'] = $ratioInfo['enabled'];
		$tick['entry_type'] = $row['entry_type'];
		$tick['ticket_singlename'] = $row['single_name'];
		$tick['ticket_desc'] = trim((string)($row['description'] ?? ''));
		$tick['has_discount'] = $tier['has_discount'];
		
		$tick['ticket_cprice']          = $tier['couple']['original'] > 0 ? cg_api_price_string($tier['couple']['original']) : 0;
		$tick['ticket_cdiscount']       = $tier['couple']['has_discount'] ? cg_api_price_string($tier['couple']['discount']) : 0;
		$tick['ticket_ceffective_price'] = $tier['couple']['effective'] > 0 ? cg_api_price_string($tier['couple']['effective']) : 0;
		$tick['ticket_cpercent_off']    = $tier['couple']['percent_off'];
		$tick['ticket_cdesc']           = $row['description_couple'];

		$tick['ticket_fprice']          = $tier['female']['original'] > 0 ? cg_api_price_string($tier['female']['original']) : 0;
		$tick['ticket_fdesc']           = $row['description_female'];
		$tick['ticket_fdiscount']       = $tier['female']['has_discount'] ? cg_api_price_string($tier['female']['discount']) : 0;
		$tick['ticket_feffective_price'] = $tier['female']['effective'] > 0 ? cg_api_price_string($tier['female']['effective']) : 0;
		$tick['ticket_fpercent_off']    = $tier['female']['percent_off'];

		$tick['ticket_mprice']          = $tier['male']['original'] > 0 ? cg_api_price_string($tier['male']['original']) : 0;
		$tick['ticket_mdiscount']       = $tier['male']['has_discount'] ? cg_api_price_string($tier['male']['discount']) : 0;
		$tick['ticket_meffective_price'] = $tier['male']['effective'] > 0 ? cg_api_price_string($tier['male']['effective']) : 0;
		$tick['ticket_mpercent_off']    = $tier['male']['percent_off'];
		$tick['ticket_mdesc']           = $row['description_male'];

		$ticket[] = $tick;
	}
	$ticket = cg_sort_ticket_rows_by_time($ticket, 'ticket_stime', $ev['stime'] ?? '', 'typeid');
	$nav['ticketlist'] = $ticket;
	$nav['event_disclaimer'] = $ev['disclaimer'];
	$nav['event_tax'] = $set['tax'];
	$v[] = $nav;
}

$returnArr = array("ResponseCode"=>"200","Result"=>"true","ResponseMsg"=>"Event Data Get Successfully!","EventData"=>$v);
}
echo json_encode($returnArr);