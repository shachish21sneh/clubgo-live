<?php 
require dirname( dirname(__FILE__) ).'/include/eventconfig.php';
require dirname( dirname(__FILE__) ).'/include/eventmania.php';
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-type: text/json');
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
	$data = array();
}
$uid = isset($data['uid']) ? (int)$data['uid'] : 0;
$eid = isset($data['eid']) ? (int)$data['eid'] : 0;
$type = isset($data['type']) ? (string)$data['type'] : '';
$typeid = isset($data['typeid']) ? (int)$data['typeid'] : 0;
$price = isset($data['price']) ? (string)$data['price'] : '';
$subtotal = isset($data['subtotal']) ? (string)$data['subtotal'] : '';
$cou_amt = isset($data['cou_amt']) ? (string)$data['cou_amt'] : '0';
$total_ticket = isset($data['total_ticket']) ? (int)$data['total_ticket'] : 0;
$total_amt = isset($data['total_amt']) ? (string)$data['total_amt'] : '';
$tax = isset($data['tax']) ? (string)$data['tax'] : '0';
$wall_amt = isset($data['wall_amt']) ? (string)$data['wall_amt'] : '0';
$p_method_id = isset($data['p_method_id']) ? (string)$data['p_method_id'] : '';
$transaction_id = isset($data['transaction_id']) ? (string)$data['transaction_id'] : '';

$select_date = isset($data['select_date']) ? (string)$data['select_date'] : '';
$arrival_time = isset($data['arrival_time']) ? (string)$data['arrival_time'] : '';
$single_qty_input = isset($data['single_qty']) ? max(0, (int)$data['single_qty']) : 0;
$guests_couple = isset($data['guests_couple']) ? max(0, (int)$data['guests_couple']) : 0;
$guests_male = isset($data['guests_male']) ? max(0, (int)$data['guests_male']) : 0;
$guests_female = isset($data['guests_female']) ? max(0, (int)$data['guests_female']) : 0;


if($p_method_id === '' or $transaction_id === '' or $typeid <= 0 or $uid <= 0 or $tax === '' or $eid <= 0 or $type === '' or $price === '' or $subtotal === '' or $cou_amt === '' or $total_ticket <= 0 or $total_amt === '')
{
	$returnArr = array("ResponseCode"=>"401","Result"=>"false","ResponseMsg"=>"Something Went wrong  try again !");
}
else 
{
	cg_ensure_ratio_columns($event);
	$vp = $event->query("select * from tbl_user where id=".$uid."")->fetch_assoc();
	$book = $event->query("select * from tbl_type_price where eid=".$eid." and id=".$typeid."")->fetch_assoc();

	if (!$book) {
		$returnArr = array(
			"ResponseCode" => "404",
			"Result" => "false",
			"ResponseMsg" => "Selected ticket tier not found."
		);
		echo json_encode($returnArr);
		exit;
	}

	// Enforce dynamic Couple:Male Stag Ratio (including min & max stag qty) on server
	$ratioCheck = cg_validate_guest_ratio($book, $guests_couple, $guests_male);
	if (!$ratioCheck['valid']) {
		$returnArr = array(
			"ResponseCode" => "400",
			"Result" => "false",
			"ResponseMsg" => $ratioCheck['message'],
			"ratio_error" => true,
			"ratio_title" => $ratioCheck['title'],
			"ratio_scenario" => $ratioCheck['scenario'],
			"couple_ratio" => $ratioCheck['ratio']['raw'],
			"couple_ratio_display" => $ratioCheck['ratio']['display_ratio'],
			"min_males_required" => $ratioCheck['min_males'],
			"max_males_allowed" => $ratioCheck['max_males']
		);
		echo json_encode($returnArr);
		exit;
	}

	// Authoritative server-side pricing with validated ticket discounts (applied ONCE)
	$originalSubtotal = cg_parse_price($subtotal);
	$discountSavings = 0.0;
	$calcSubtotal = cg_parse_price($subtotal);
	$calcUnitPrice = cg_parse_price($price);

	if ($book) {
		$isSingleTier = (strtolower(trim((string)($book['entry_type'] ?? 'couple'))) === 'single');
		if ($isSingleTier) {
			$legacySum = ($guests_couple * 2) + $guests_male + $guests_female;
			$singleQty = ($single_qty_input > 0)
				? $single_qty_input
				: (($legacySum > 0) ? $legacySum : max(1, $total_ticket));
			$guests_couple = 0;
			$guests_male = 0;
			$guests_female = 0;
			$calc = cg_calculate_booking_totals($book, 0, 0, 0, $singleQty);
		} else {
			$guestSum = $guests_couple + $guests_male + $guests_female;
			$singleQty = ($guestSum > 0) ? null : max(1, $total_ticket);
			$calc = cg_calculate_booking_totals($book, $guests_couple, $guests_male, $guests_female, $singleQty);
		}
		if ($calc['total_ticket'] > 0) {
			$total_ticket = $calc['total_ticket'];
			$calcSubtotal = $calc['subtotal'];
			$originalSubtotal = $calc['original_subtotal'];
			$discountSavings = $calc['discount_savings'];
			$calcUnitPrice = $calc['unit_base_price'];
		}
	}

	$requestedWallAmt = cg_parse_price($wall_amt);
	$userWalletBal = $vp ? max(0.0, round((float)($vp['wallet'] ?? 0), 2)) : 0.0;

	if($vp && ($userWalletBal + 0.001 >= $requestedWallAmt))
	 {
		$adj = cg_apply_checkout_adjustments(
			$calcSubtotal,
			cg_parse_price($cou_amt),
			cg_parse_price($tax),
			$requestedWallAmt,
			$userWalletBal
		);

		$price = cg_api_price_string($calcUnitPrice);
		$subtotal = number_format($adj['subtotal'], 2, '.', '');
		$cou_amt = number_format($adj['coupon_applied'], 2, '.', '');
		$tax = number_format($adj['tax'], 2, '.', '');
		$wall_amt = number_format($adj['wallet_applied'], 2, '.', '');
		$total_amt = number_format($adj['total_amt'], 2, '.', '');

		$p_method_id_esc = $event->real_escape_string($p_method_id);
		$transaction_id_esc = $event->real_escape_string($transaction_id);
		$type_esc = $event->real_escape_string($type);
		$select_date_esc = $event->real_escape_string($select_date);
		$arrival_time_esc = $event->real_escape_string($arrival_time);

	$table="tbl_ticket";
  $field_values=array("p_method_id","transaction_id","eid","type","price","subtotal","cou_amt","total_ticket","total_amt","uid","wall_amt","typeid","tax","select_date","arrival_time","guests_couple","guests_male","guests_female");
  $data_values=array("$p_method_id_esc","$transaction_id_esc","$eid","$type_esc","$price","$subtotal","$cou_amt","$total_ticket","$total_amt","$uid","$wall_amt","$typeid","$tax","$select_date_esc","$arrival_time_esc","$guests_couple","$guests_male","$guests_female");
   $h = new Eventmania();
	  $oid = $h->eventinsertdata_Api_Id($field_values,$data_values,$table);
	  
	  if ($book) {
	  $ticket = intval($book['ticket_book']) + intval($total_ticket);
	  $table="tbl_type_price";
  $field = array('ticket_book'=>"$ticket");
  $where = "where eid=".$eid." and id=".$typeid."";
$h = new Eventmania();
	  $check = $h->eventupdateData_Api($field,$table,$where);
	  }
	  
	  $udata = $event->query("select * from tbl_user where id=".$uid."")->fetch_assoc();
$name = $udata['name'];

	   

if($adj['wallet_applied'] > 0)
{
	$timestamp = date("Y-m-d H:i:s");

	  $mt = max(0.0, round($userWalletBal - $adj['wallet_applied'], 2));
  $table="tbl_user";
  $field = array('wallet'=>"$mt");
  $where = "where id=".$uid."";
$h = new Eventmania();
	  $check = $h->eventupdateData_Api($field,$table,$where);
	  
	  $table="wallet_report";
  $field_values=array("uid","message","status","amt","tdate");
  $data_values=array("$uid",'Wallet Used in Booking Id#'.$oid,'Debit',"$wall_amt","$timestamp");
   
      $h = new Eventmania();
	  $checks = $h->eventinsertdata_Api($field_values,$data_values,$table);
}


$content = array(
       "en" => $name.', Your Booking #'.$oid.' Has Been Received.'
   );
$heading = array(
   "en" => "Booking Received!!"
);

$fields = array(
'app_id' => $set['one_key'],
'included_segments' =>  array("Active Users"),
'data' => array("order_id" =>$oid,"type"=>'normal'),
'filters' => array(array('field' => 'tag', 'key' => 'storeid', 'relation' => '=', 'value' => $uid)),
'contents' => $content,
'headings' => $heading
);
$fields = json_encode($fields);

 
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://onesignal.com/api/v1/notifications");
curl_setopt($ch, CURLOPT_HTTPHEADER, 
array('Content-Type: application/json; charset=utf-8',
'Authorization: Basic '.$set['one_hash']));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
curl_setopt($ch, CURLOPT_HEADER, FALSE);
curl_setopt($ch, CURLOPT_POST, TRUE);
curl_setopt($ch, CURLOPT_POSTFIELDS, $fields);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
 
$response = curl_exec($ch);
curl_close($ch);


$timestamp = date("Y-m-d H:i:s");

 $title_mains = "Booking Received!!";
$descriptions = 'New Booking #'.$oid.' Has Been Received.';

	   $table="tbl_notification";
  $field_values=array("uid","datetime","title","description");
  $data_values=array("$uid","$timestamp","$title_mains","$descriptions");
  
    $h = new Eventmania();
	   $h->eventinsertdata_Api($field_values,$data_values,$table);

	   $tbwallet = $event->query("select * from tbl_user where id=".$uid."")->fetch_assoc();
$returnArr = array(
	"ResponseCode"=>"200",
	"Result"=>"true",
	"ResponseMsg"=>"Order Placed Successfully!!!",
	"wallet"=>$tbwallet['wallet'],
	"order_id" =>$oid,
	"subtotal" => $subtotal,
	"original_subtotal" => number_format($originalSubtotal, 2, '.', ''),
	"discount_savings" => number_format($discountSavings, 2, '.', ''),
	"total_amt" => $total_amt
);
	 }
	 else 
	 {
		 $tbwallet = $event->query("select * from tbl_user where id=".$uid."")->fetch_assoc();
$returnArr = array("ResponseCode"=>"200","Result"=>"false","ResponseMsg"=>"Wallet Balance Not There As Per Order Refresh One Time Screen!!!","wallet"=>$tbwallet['wallet']);
	 }
	  
}

echo json_encode($returnArr);
?>