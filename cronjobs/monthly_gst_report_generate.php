<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$da  = date("Y-m-d");
$cdate =$da." ".$scro;

$cdate11  = date("m");
$cdate12  = date("Y");
if($cdate11=="01")
{
	$cdate12=$cdate12-1;
	$cdate11=12;
}
else
{
	$cdate11=$cdate11-1;
}

if(strlen($cdate11)==1)
{
	$temp_string2="0".$cdate11;
}
else
{
	$temp_string2=$cdate11;
}

$cdate1 = $cdate12."-".$cdate11."-01";
$cdate2 = $cdate12."-".$cdate11."-31";
$month_name = date("F", mktime(0, 0, 0, $cdate11, 10));

$res_delete = mysqli_query($con,"delete from gst_reports_jan2018 where transaction_date>='$cdate1'"); 
$res_step_1 = mysqli_query($con,"update `tbl_party_transaction` set gst_invoice_generation='No' where transaction_date>='$cdate1' and transaction_date<='$cdate2' and transaction_id in (select transaction_id from tbl_party_transaction_detail where product_id in (select product_id from tbl_product where gst_applicable='No'))"); 
if($res_step_1)
{
	$res_step_2 = mysqli_query($con,"insert into gst_reports_jan2018 (`distributor_id`, `hsn_code`, `gstin_no`, `transaction_to`, `bill_type`, `total_sale`, `total_cgst_amt`, `total_sgst_amt`, `total_igst_amt`, `total_cess_amt`, `transaction_bill_number`, `party_name`, `transaction_date`, `transaction_time`,`verify`,`legal_name`,`trade_name`)
		select tbl_user.distributor_id as distributor_id, tbl_product.hsn_code as hsn_code,
		tbl_party_transaction.party_gstin,tbl_party_transaction.transaction_to, tbl_party_transaction.bill_type, tbl_party_transaction.final_amt as total_sale, 
		sum(tbl_party_transaction_detail.CGST_amount) as total_cgst_amt, 
		sum(tbl_party_transaction_detail.SGST_amount) as total_sgst_amt,
		sum(tbl_party_transaction_detail.IGST_amount) as total_igst_amt, 
		tbl_party_transaction.cess_amount,
		tbl_party_transaction.transaction_bill_number,tbl_party.party_name,tbl_party_transaction.transaction_date,
		tbl_party_transaction.transaction_time , tbl_party.verified,tbl_party.legal_name,tbl_party.trade_name
		from tbl_party_transaction,tbl_user, tbl_party_transaction_detail,tbl_product,tbl_party 
		where tbl_party_transaction.transaction_to=tbl_party.party_id
		and tbl_party_transaction.transaction_id=tbl_party_transaction_detail.transaction_id 
		and tbl_party_transaction_detail.product_id=tbl_product.product_id 
		and tbl_party_transaction.transaction_from=tbl_user.user_id 
		and tbl_party_transaction.transaction_date>='$cdate1' 
		and tbl_party_transaction.transaction_date<='$cdate2' 
		and tbl_user.distributor_id = 5470
		and tbl_product.product_name!='Airtel Money' 
		and tbl_party_transaction.bill_type!='Delivery Challan'
		and tbl_party_transaction.gst_invoice_generation!='No'
		group by tbl_party_transaction.transaction_bill_number,tbl_party.party_name,
		tbl_party_transaction.transaction_date,tbl_party_transaction.transaction_time 
		order by tbl_party_transaction.id desc"); 
}

$query_val1="insert into gst_reports_jan2018 (`distributor_id`, `hsn_code`, `gstin_no`, `transaction_to`, `bill_type`, `total_sale`, `total_cgst_amt`, `total_sgst_amt`, `total_igst_amt`, `total_cess_amt`, `transaction_bill_number`, `party_name`, `transaction_date`, `transaction_time`,`verify`,`legal_name`,`trade_name`)
select tbl_user.distributor_id as distributor_id, tbl_product.hsn_code as hsn_code, tbl_party_transaction.party_gstin, tbl_party_transaction.transaction_to, tbl_party_transaction.bill_type, (tbl_party_transaction.final_amt - tbl_party_transaction.labour_charges - tbl_party_transaction.freight_charges - tbl_party_transaction.other_expenses) as total_sale, '0', '0', '0', tbl_party_transaction.cess_amount,
tbl_party_transaction.transaction_bill_number,tbl_party.party_name,tbl_party_transaction.transaction_date,
tbl_party_transaction.transaction_time , tbl_party.verified,tbl_party.legal_name,tbl_party.trade_name
from tbl_party_transaction,tbl_user, tbl_party_transaction_detail,tbl_product,tbl_party 
where tbl_party_transaction.transaction_to=tbl_party.party_id
and tbl_party_transaction.transaction_id=tbl_party_transaction_detail.transaction_id 
and tbl_party_transaction_detail.product_id=tbl_product.product_id 
and tbl_party_transaction.transaction_from=tbl_user.user_id 
and tbl_party_transaction.transaction_date>='$cdate1' 
and tbl_party_transaction.transaction_date<='$cdate2' 
and tbl_user.distributor_id != 5470
and tbl_product.product_name!='Airtel Money' 
and tbl_party_transaction.bill_type!='Delivery Challan'
and tbl_party_transaction.reverse_charge='Y'
and tbl_party_transaction.gst_invoice_generation!='No'
group by tbl_party_transaction.transaction_bill_number,tbl_party.party_name,
tbl_party_transaction.transaction_date,tbl_party_transaction.transaction_time 
order by tbl_party_transaction.id desc";
$res_step4 = mysqli_query($con,$query_val1);  

$query_val="insert into gst_reports_jan2018 (`distributor_id`, `hsn_code`, `gstin_no`, `transaction_to`, `bill_type`, `total_sale`, `total_cgst_amt`, `total_sgst_amt`, `total_igst_amt`, `total_cess_amt`, `transaction_bill_number`, `party_name`, `transaction_date`, `transaction_time`,`verify`,`legal_name`,`trade_name`)
select tbl_user.distributor_id as distributor_id, tbl_product.hsn_code as hsn_code, tbl_party_transaction.party_gstin, tbl_party_transaction.transaction_to, tbl_party_transaction.bill_type, (tbl_party_transaction.final_amt - tbl_party_transaction.labour_charges - tbl_party_transaction.freight_charges - tbl_party_transaction.other_expenses) as total_sale, sum(tbl_party_transaction_detail.CGST_amount) as total_cgst_amt, 
sum(tbl_party_transaction_detail.SGST_amount) as total_sgst_amt, sum(tbl_party_transaction_detail.IGST_amount) as total_igst_amt, 
tbl_party_transaction.cess_amount, tbl_party_transaction.transaction_bill_number, tbl_party.party_name,tbl_party_transaction.transaction_date,
tbl_party_transaction.transaction_time , tbl_party.verified,tbl_party.legal_name,tbl_party.trade_name
from tbl_party_transaction,tbl_user, tbl_party_transaction_detail,tbl_product,tbl_party 
where tbl_party_transaction.transaction_to=tbl_party.party_id
and tbl_party_transaction.transaction_id=tbl_party_transaction_detail.transaction_id 
and tbl_party_transaction_detail.product_id=tbl_product.product_id 
and tbl_party_transaction.transaction_from=tbl_user.user_id 
and tbl_party_transaction.transaction_date>='$cdate1' 
and tbl_party_transaction.transaction_date<='$cdate2' 
and tbl_user.distributor_id != 5470
and tbl_product.product_name!='Airtel Money' 
and tbl_party_transaction.bill_type!='Delivery Challan'
and tbl_party_transaction.reverse_charge='N'
and tbl_party_transaction.gst_invoice_generation!='No'
group by tbl_party_transaction.transaction_bill_number,tbl_party.party_name,
tbl_party_transaction.transaction_date,tbl_party_transaction.transaction_time 
order by tbl_party_transaction.id desc";
$res_step3 = mysqli_query($con,$query_val);  

if($res_step3)
{
	$ins34 = mysqli_query($con,"INSERT INTO tbl_bthawk_gst_generation(month_name, `month`,`year`,status)VALUES('$month_name','$temp_string2', '$cdate12', 'No')"); 
}
if($ins34)
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='GST Generate' where job_name='GST Generatation'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>GST Generatation from the month of $month_name - $cdate12!!</p>
	<br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK System Status"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	$headers .= 'Cc: dy@bthawk.com' . "\r\n"; 
	// $headers .= 'Bcc: vijay.sharma@bthawk.com' . "\r\n"; 
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}
	
}

?>
