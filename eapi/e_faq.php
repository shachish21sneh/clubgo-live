<?php 
require dirname( dirname(__FILE__) ).'/include/eventconfig.php';
$data = json_decode(file_get_contents('php://input'), true);
header('Content-type: text/json');
if($data['uid'] == '')
{
    $returnArr = array("ResponseCode"=>"401","Result"=>"false","ResponseMsg"=>"Something Went Wrong!");
}
else
{
    $uid = strip_tags(mysqli_real_escape_string($event,$data['uid']));
    
    
// Batched FAQ load (zero N+1 queries)
$faqsByCat = [];
$faqAll = $event->query("SELECT id, fid, question, answer FROM tbl_faq WHERE status = 1 ORDER BY fid ASC, id ASC");
if ($faqAll) {
    while ($rowp = $faqAll->fetch_assoc()) {
        $faqsByCat[(int)$rowp['fid']][] = [
            'faq_id'  => $rowp['id'],
            'faq_que' => $rowp['question'],
            'faq_ans' => $rowp['answer'],
        ];
    }
}
$check = $event->query("SELECT id, title FROM faq_cat WHERE status = 1 ORDER BY id ASC");
$arr = [];
if ($check) {
    while ($row = $check->fetch_assoc()) {
        $arr[] = [
            'cat_id'   => $row['id'],
            'cat_name' => $row['title'],
            'faq_list' => $faqsByCat[(int)$row['id']] ?? [],
        ];
    }
}
$returnArr = array("FaqData"=>$arr,"ResponseCode"=>"200","Result"=>"true","ResponseMsg"=>"Faq List Get Successfully!!");
}
echo json_encode($returnArr);