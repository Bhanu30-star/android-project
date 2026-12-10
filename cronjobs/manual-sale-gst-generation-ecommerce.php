<?php
ob_start();
error_reporting(0);
include("connect.php");
include("distributor-session-check.php");
if(isset($_POST['cdate1']) && isset($_POST['cdate2']))
{
	date_default_timezone_set('Asia/Calcutta');
	$scro = date("h:i:sa");
	$da  = date("Y-m-d");
	$cdate1=$_POST['cdate1'];
	$cdate2=$_POST['cdate2'];
	$res_delete = mysqli_query($con,"delete from gst_reports_ecommerce where transaction_date>='$cdate1' && transaction_date<='$cdate2' and portal_type='Manual'"); 
	$res_step_2=mysqli_query($con,"insert into `gst_reports_ecommerce`(`distributor_id`, `hsn_code`, `gstin_no`, `place_of_supply`, `bill_type`, `portal_type`, `total_quantity`, `total_sale`, `gst_rate`, `total_cgst_amt`, `total_sgst_amt`, `total_igst_amt`, `total_tcs_amt`, `transaction_bill_number`, `party_name`, `transaction_date`) select distributor_id, hsn, party_gstin, place_of_supply,'Tax Invoice', 'Manual', sum(tbl_ecommerce_sale_product_master.quantity), net_round_amount , gst_percent,cgst_amt,sgst_amt,igst_amt,tcs_amt,invoice_no,tbl_party.party_name,invoice_date from tbl_ecommerce_sale_master,tbl_ecommerce_sale_product_master,tbl_party where tbl_ecommerce_sale_master.party_id=tbl_party.party_id and tbl_ecommerce_sale_master.transaction_id=tbl_ecommerce_sale_product_master.transaction_id and tbl_ecommerce_sale_master.invoice_date>='$cdate1' 
	and tbl_ecommerce_sale_master.invoice_date<='$cdate2' and tbl_ecommerce_sale_master.distributor_id = '$session_dist_ver' group by tbl_ecommerce_sale_master.invoice_no,tbl_party.party_name,tbl_ecommerce_sale_master.invoice_date order by tbl_ecommerce_sale_master.id desc");
	$resd1 = mysqli_query($con,"INSERT IGNORE INTO `tbl_distributor_gst_report`(`distributor_id`, `month`, `year`, `insert_date`, `insert_time`,`mail_count`) VALUES ('$session_dist_ver','','','$da','$scro','1')");
	$_SESSION['success'] = 'GST Report Successfully Generated';
}
else
{
	$_SESSION['error'] = 'Fields Not Correct';
}
header("location:ecommerceSaleExcelReader.php");
?>