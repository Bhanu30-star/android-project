<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$da = date("Y-m-d");

$datestring=$da.' first day of last month';
$dt=date_create($datestring);
$gstr_month= $dt->format('Y-m-d');
$gstr_explode=explode("-",$gstr_month);

$cdate =$da." ".$scro;

$res = mysqli_query($con,"select distributor_id from tbl_distributor");   
while($fetch_product=mysqli_fetch_assoc($res))
{
	$temp_dis_id=$fetch_product['distributor_id'];
	$res11 = mysqli_query($con,"select distributor_id from tbl_distributor_gst_report where distributor_id='$temp_dis_id' and month='$gstr_explode[1]' and year='$gstr_explode[0]'");   
	if(mysqli_num_rows($res11)<=0)
	{
		$resd1 = mysqli_query($con,"INSERT INTO `tbl_distributor_gst_report`(`distributor_id`, `month`, `year`, `insert_date`, `insert_time`) VALUES ('$temp_dis_id','$gstr_explode[1]','$gstr_explode[0]','$da','$scro')");
	}
}
$search_month=date("F", strtotime($gstr_month));
$user_mail_body="GSTR pending report generated for the month " . $search_month . "!<br><br><hr>
<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.
Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.";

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


?>