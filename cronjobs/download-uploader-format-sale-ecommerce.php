<?php
ob_start();
error_reporting(0);
include("connect.php");
include("distributor-session-check.php");
/* vars for export */
// database record to be exported
// filename for export
$res_admin = mysqli_query($con,"select * from tbl_distributor where distributor_id='$session_dist_ver'");
if(mysqli_num_rows($res_admin)>0)
{
	$select_row =  mysqli_fetch_assoc($res_admin);
	$d_name=$select_row['distributor_name'];
}
$csv_filename = 'BTHAWK_Sale_File_Format_'.$d_name.'_'.date('Y-m-d').'.csv';
header('Content-type: application/csv');
header('Content-Disposition: attachment; filename='.$csv_filename);

$fp = fopen('php://output', 'w');
fputcsv($fp, array('Bill_No','Bill_DATE (YYYY-MM-DD)','Retailer_Name','Item','QTY','Price','Amount','Payment_Mode(Cash/Credit)','GST_Rate','GST_Amount'));	
exit;
?>