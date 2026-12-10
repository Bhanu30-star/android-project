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
$res = mysqli_query($con,"select * from vwMSGDuplicateBill");   
if(mysqli_num_rows($res)>0)
{
	while($select_record=mysqli_fetch_assoc($res))
	{
		$msg_id=$select_record['message_txn_id'];
		$txn_from=$select_record['transaction_from'];
		$txn_to=$select_record['transaction_to'];
		$cnt=$select_record['count(*)'];
		
		$res_client_val=mysqli_query($con,"select * from tbl_distributor where distributor_id in (select distributor_id from tbl_user where user_id='$txn_from')"); 
		while($select_client=mysqli_fetch_assoc($res_client_val))
		{
			$msg_client_detail=$select_client['distributor_id'].' - '.$select_client['distributor_name'].' - '.$select_client['phone_no'];
		}
		
		$res_bill = mysqli_query($con,"select * from tbl_party_transaction,tbl_user,tbl_party where tbl_party_transaction.transaction_from = tbl_user.user_id and tbl_party_transaction.transaction_to = tbl_party.party_id and tbl_party_transaction.transaction_date='$da' and tbl_party_transaction.message_txn_id='$msg_id' and tbl_party_transaction.transaction_from='$txn_from' and tbl_party_transaction.transaction_to='$txn_to'"); 
		while($select_bill=mysqli_fetch_assoc($res_bill))
		{
			$party_detail=$select_bill['party_name'].' - '.$select_bill['party_phone'];
			$party_bill=$select_bill['transaction_bill_number'];
			$party_amount=$select_bill['final_amt'];
			$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$msg_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$cnt</td><td align='center' style='border:2px #d6d6d6 solid;'>$party_detail</td><td align='center' style='border:2px #d6d6d6 solid;'>$party_bill</td><td align='center' style='border:2px #d6d6d6 solid;'>$party_amount</td><td align='center' style='border:2px #d6d6d6 solid;'>$msg_client_detail</td></tr>";
		}
	}
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Data Found' where job_name='Duplicate BILL Number'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check TBL_PARTY_TRANSACTION for having duplicate bill against same MESSAGE Transaction ID as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><td align='center' style='border:2px #d6d6d6 solid;'><b>Message Transaction Id</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Count</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Party Detail</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Bill No</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Amount</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Client Detail</b></td></tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'Message Transaction Alert - Multiple Entry'; 

	$subject = "BTHAWK Message Txn"; 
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
