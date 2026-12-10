<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$start_date  = date("Y-m-d");
$cdate =$start_date." ".$scro;
$mail_body="";
$res=mysqli_query($con,"SELECT DISTINCT tbl_user.distributor_id as dist_id FROM tbl_party_transaction,tbl_user WHERE tbl_party_transaction.transaction_from=tbl_user.user_id and tbl_party_transaction.transaction_date='$start_date' and tbl_party_transaction.bill_type in ('Tax Invoice','Payout','Both') and tbl_party_transaction.bill_mode !='Auto' group by tbl_party_transaction.transaction_from");
while($fetch_product=mysqli_fetch_assoc($res))
{
	$ver=$fetch_product['dist_id'];
	$bill_start=mysqli_query($con,"SELECT min(transaction_bill_number) as bill_txn_id FROM tbl_party_transaction,tbl_user WHERE tbl_party_transaction.transaction_from=tbl_user.user_id AND tbl_user.distributor_id='$ver' AND tbl_party_transaction.transaction_date='$start_date' and tbl_party_transaction.bill_type in ('Tax Invoice','Payout','Both') and tbl_party_transaction.bill_mode !='Auto'");
	if(mysqli_num_rows($bill_start)>0)
	{
		$fetch_start_data=mysqli_fetch_assoc($bill_start);
		$start=$fetch_start_data['bill_txn_id'];
		$flag_check=0;
		if(strlen($start)!=6)
			$flag_check=1;
		$bill_end=mysqli_query($con,"SELECT max(transaction_bill_number) as bill_txn_id FROM tbl_party_transaction,tbl_user WHERE tbl_party_transaction.transaction_from=tbl_user.user_id AND tbl_user.distributor_id='$ver' AND tbl_party_transaction.transaction_date='$start_date' and tbl_party_transaction.bill_type in ('Tax Invoice','Payout','Both') and tbl_party_transaction.bill_mode !='Auto'");
		$fetch_end_data=mysqli_fetch_assoc($bill_end);
		$end=$fetch_end_data['bill_txn_id'];
		if(strlen($end)!=6)
			$flag_check=1;
		
		if($flag_check==0)
		{
			$total_bill=mysqli_query($con,"SELECT count(transaction_id) as invoices_count FROM tbl_party_transaction,tbl_user WHERE tbl_party_transaction.transaction_from = tbl_user.user_id AND tbl_user.distributor_id='$ver' AND tbl_party_transaction.transaction_date='$start_date' and tbl_party_transaction.bill_type in ('Tax Invoice', 'Payout','Both') and tbl_party_transaction.bill_mode !='Auto'");
			$fetch_total_bill_data=mysqli_fetch_assoc($total_bill);
			
			$bill_end_cancel=mysqli_query($con,"SELECT max(transaction_bill_number) as bill_txn_id FROM tbl_bill_cancel,tbl_user WHERE tbl_bill_cancel.transaction_from = tbl_user.user_id AND tbl_user.distributor_id='$ver' AND tbl_bill_cancel.transaction_date='$start_date' and tbl_bill_cancel.bill_type in ('Tax Invoice', 'Payout', 'Both')");
			$fetch_end_cancel=mysqli_fetch_assoc($bill_end_cancel);
			$end_cancel=$fetch_end_cancel['bill_txn_id'];
			if($end_cancel>$end && $end_cancel!='')
				$end=$end_cancel;
			
			$bill_start_cancel=mysqli_query($con,"SELECT min(transaction_bill_number) as bill_txn_id FROM tbl_bill_cancel,tbl_user WHERE tbl_bill_cancel.transaction_from = tbl_user.user_id AND tbl_user.distributor_id='$ver' AND tbl_bill_cancel.transaction_date='$start_date' and tbl_bill_cancel.bill_type in ('Tax Invoice', 'Payout', 'Both')");
			$fetch_start_cancel=mysqli_fetch_assoc($bill_start_cancel);
			$start_cancel=$fetch_start_cancel['bill_txn_id'];
			if($start_cancel<$start && $start_cancel!='')
				$start=$start_cancel;
			
			$bill_cancel=mysqli_query($con,"SELECT count(transaction_id) as invoices_count FROM tbl_bill_cancel,tbl_user WHERE tbl_bill_cancel.transaction_from=tbl_user.user_id AND tbl_user.distributor_id='$ver' AND tbl_bill_cancel.transaction_date='$start_date' and tbl_bill_cancel.bill_type in ('Tax Invoice','Payout','Both')");
			$fetch_cancel_data=mysqli_fetch_assoc($bill_cancel);
			$cancel_count=$fetch_cancel_data['invoices_count'];
			$dist_total=(int)($fetch_total_bill_data['invoices_count']+$cancel_count);

			$end_inv=(int)substr($end,1);
			$start_inv=(int)substr($start,1);
			$difference=$end_inv-$start_inv+1;
			$flag_check=$end_inv-$start_inv;
			if($dist_total!=$difference && $flag_check>0)
			{
				$bill_final_check=mysqli_query($con,"SELECT * FROM tbl_bill_move_history WHERE distributor_id='$ver' AND insert_date='$start_date'");
				if(mysqli_num_rows($bill_final_check)==0)
				{
					$mydiff=abs($difference);
					$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$ver</td><td align='center' style='border:2px #d6d6d6 solid;'>$start</td><td align='center' style='border:2px #d6d6d6 solid;'>$end</td><td align='center' style='border:2px #d6d6d6 solid;'>$dist_total</td><td align='center' style='border:2px #d6d6d6 solid;'>$mydiff</td></tr>";
				}
			}
		}
	}
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Data Found' where job_name='Distributor Invalid Sequence'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check TBL_PARTY_TRANSACTION for having invalid invoice sequence as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><td align='center' style='border:2px #d6d6d6 solid;'><b>Dist ID</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Start Invoice</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>End Invoice</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Total Invoice</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Difference</b></td></tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK System Status'; 

	$subject = "BTHAWK - INVALID BILL SEQUENCE"; 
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
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Data Found' where job_name='Distributor Invalid Sequence'");
}

?>
