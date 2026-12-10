<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$scro = date("H:i:s");
$da_start = date("Y-m-01", strtotime("-1 months"));
$da_end = date("Y-m-t", strtotime("-1 months"));
$da_month_cron = date("M-Y", strtotime("-1 months"));
$scri =$da." ".$scro;
$current_dtime=date("Y-m-d H:i:s");
$datetime2=date("Y-m-d 20:00:00");
$mail_body=''; 
$error_detail='';
$res_payout_val = mysqli_query($con,"SELECT * FROM `tbl_btcw_distributor_fees_transactions`,tbl_bth_bank_account WHERE tbl_btcw_distributor_fees_transactions.bank_id= tbl_bth_bank_account.bank_id and tbl_btcw_distributor_fees_transactions.fees_trans_status='2' AND tbl_btcw_distributor_fees_transactions.transaction_date>='$da_start' and tbl_btcw_distributor_fees_transactions.transaction_date<='$da_end' and tbl_btcw_distributor_fees_transactions.einvoice_flag='0' and tbl_bth_bank_account.Bank_name!='CASH' order by tbl_btcw_distributor_fees_transactions.transaction_date, tbl_btcw_distributor_fees_transactions.fees_txn_id asc limit 400");
while($fetch_product=mysqli_fetch_assoc($res_payout_val))
{
	$session_dist_ver=='';
	$distid=$fetch_product['distributor_id'];
	$feespayid=$fetch_product['fees_txn_id'];
	$dist_gst_config='Inclusive';
	$paychequeno=$fetch_product['utr'];
	$panno_for_bthawk=$fetch_product['panno_for_bthawk'];
	$bill_txn_date=$fetch_product['transaction_date'];
	$dist_state=$dist_phone='';
	
	$res_client = mysqli_query($con,"Select * from tbl_distributor where distributor_id='$distid' and status='Active'");
	while($fetchrow_detail=mysqli_fetch_assoc($res_client))
	{
		$dist_phone=$fetchrow_detail['phone_no'];
		$dist_gstin=$fetchrow_detail['gstin_no'];
		$dist_state=$fetchrow_detail['place_of_supply'];
		$dist_name=$fetchrow_detail['distributor_name'];
		$dist_statecode=$fetchrow_detail['state_code'];
		$dist_address=$fetchrow_detail['distributor_address'];
	}
	
	if($dist_state!='')
	{
		if($panno_for_bthawk=='')
		{
			$result_state = mysqli_query($con, "SELECT * from tbl_state_master,tbl_distributor where tbl_state_master.bthawk_id=tbl_distributor.distributor_id and tbl_state_master.state_name='$dist_state'");
			$fetch_state = mysqli_fetch_array($result_state);
			$session_dist_ver=$fetch_state['bthawk_id'];
			$distributor_place_supply=$fetch_state['place_of_supply'];
			$dist_einv_applicable=$fetch_state['einvoice_applicable'];
		}
		else
		{
			$result_state = mysqli_query($con, "SELECT * from tbl_distributor where pan_no='$panno_for_bthawk'");
			$fetch_state = mysqli_fetch_array($result_state);
			$session_dist_ver=$fetch_state['distributor_id'];
			$distributor_place_supply=$fetch_state['place_of_supply'];
			$dist_einv_applicable=$fetch_state['einvoice_applicable'];
		}
		
		
		if($session_dist_ver=='')
		{
			$error_detail=$error_detail.' [Associate Internal Firm Not Created : '.$session_dist_ver.']';
		}
	}
	else
	{
		$error_detail=$error_detail.' [Client State Blank : '.$distid.']';
	}
}

if($error_detail!='')
{
	$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'><b>Error Detail</b></td><td align='center' style='border:2px #d6d6d6 solid;'>$error_detail</td></tr>";
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='Data Found' where job_name='BTCONNECT Einvoice Check'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>BTCONNECT Payment Invoice Generation Process Cron Check Successfully Executed for the month of $da_month_cron.!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Total Bill</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Time</b></td>
	</tr>
	$mail_body
	</table><br><br><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'kajal.rawat@bthawk.com'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTCONNECT - Payment Invoice Generation Check"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	$headers .= 'Cc: shilpa@bthawk.com' . "\r\n";  
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}
}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='No Data Found' where job_name='BTCONNECT Einvoice Check'");
}
?>
												