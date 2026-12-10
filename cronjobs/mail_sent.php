<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$da  = date("Y-m-d");
$scro  = date("H:i:s");
$current_dtime=date("Y-m-d H:i:s");
$mail_body='';
$query1 = mysqli_query($con,"select * from tbl_party_einvoice_error where insert_date like '%$da%'");
if(mysqli_num_rows($query1)>0)
{     
	while($fetch_user_message=mysqli_fetch_assoc($query1))
	{
		$temp_1=$fetch_user_message['transaction_id'];
		$session_dist_ver=$fetch_user_message['distributor_id'];
		$message_detail='';
		$distrbutr=mysqli_query($con,"SELECT * FROM tbl_distributor WHERE distributor_id='$session_dist_ver'");
		$fetch_distrbutr=mysqli_fetch_assoc($distrbutr);
		$txn_date=mysqli_query($con,"SELECT * FROM tbl_party_transaction WHERE transaction_id='$temp_1'");
        while($fetch_txn_date=mysqli_fetch_assoc($txn_date))
		{
			$mail_body=$mail_body . "<tr>
			<td align='center' style='border:2px #d6d6d6 solid;'>".$session_dist_ver." - ".$fetch_distrbutr['distributor_name']." - ".$fetch_distrbutr['phone_no']."</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>".$fetch_txn_date['transaction_bill_number']."</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>".$fetch_user_message['error_detail']."</td>
			</tr>";
		}
	}
}

if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='Data Found' where job_name='E-Invoice JSON Generation Error'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>E-Invoice JSON Generation Error Cron Successfully Executed!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Distributor Detail</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Bill No</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Error Detail</b></td>
	</tr>
	$mail_body
	</table><br><br><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - E-Invoice Generation"; 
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
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='No Data Found' where job_name='E-Invoice JSON Generation Error'");
}
?>