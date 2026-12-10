<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$da  = date("Y-m-d");
$cdate =$da." ".$scro;
$mail_body="";
$res = mysqli_query($con,"select * from vwDistDuplicateBill");   
if(mysqli_num_rows($res)>0)
{
	while($select_record=mysqli_fetch_assoc($res))
	{
		$bill_no=$select_record['BILL_NUMBER'];
		$dtr_name=$select_record['DTR_NAME'];
		$dtr_id=$select_record['DTR_ID'];
		$user_id=$select_record['USER_ID'];
		$bill_cnt=$select_record['COUNT'];
		$res_user = mysqli_query($con,"select user_name,user_phone from tbl_user where user_id='$user_id'"); 
		$fetch_fse_detail=mysqli_fetch_assoc($res_user);
		$fse_name=$fetch_fse_detail['user_name'].' - '.$fetch_fse_detail['user_phone'];
		$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$bill_no</td><td align='center' style='border:2px #d6d6d6 solid;'>$dtr_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$dtr_name</td><td align='center' style='border:2px #d6d6d6 solid;'>$user_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$fse_name</td><td align='center' style='border:2px #d6d6d6 solid;'>$bill_cnt</td></tr>";
	}
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Data Found' where job_name='Duplicate BILL Number'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check TBL_PARTY_TRANSACTION for having duplicate bill number as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><td align='center' style='border:2px #d6d6d6 solid;'><b>Transaction Bill Number</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Client Id</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Client Name</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>FSE Id</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>FSE Name</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>No of Bills</b></td></tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK System Status'; 

	$subject = "BTHAWK - DUPLICATE BILL NUMBER"; 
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
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Data Found' where job_name='Duplicate BILL Number'");
}

?>
