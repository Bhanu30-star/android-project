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
$res = mysqli_query($con,"select * from vwIGSTTxn");   
if(mysqli_num_rows($res)>0)
{
	while($select_record=mysqli_fetch_assoc($res))
	{
		$user_id=$select_record['user_id'];
		$txn_id=$select_record['transaction_id'];
		$txn_detail_id=$select_record['transaction_detail_id'];
		$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$user_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$txn_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$txn_detail_id</td></tr>";
	}
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Data Found' where job_name='IGST Entries'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check TBL_PARTY_TRANSACTION_DETAIL for having IGST Record Entries as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><td align='center' style='border:2px #d6d6d6 solid;'><b>User Id</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Transaction Id</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Transaction Detail Id</b></td></tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
			
			$to = 'techsupport@bthawk.com';
		$toname='TechSupport'; 
		$from = 'monitoring@appexperts.net'; 
		$fromName = 'BTHAWK-System Update'; 

		$subject = "BTHAWK - IGST Transaction Alert"; 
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
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Data Found' where job_name='IGST Entries'");
	$upd_qry1=mysqli_query($con,"UPDATE tbl_party_transaction SET payment_status='Complete' where payment_mode='Credit' and payment_status  not in ('Complete','Converted') and final_amt=cash_amount");
	
}








?>