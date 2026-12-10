<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
$dist_gst_config = 'Inclusive';
$mail_body="";
date_default_timezone_set('Asia/Calcutta');
$da  = date("Y-m-d") . " " . date('H:i:sa');
$scri=date('H:i:sa');
$res = mysqli_query($con,"select * from tbl_client_auto_sync_message_purchase where status='Pending' and party_id!=''");
if(mysqli_num_rows($res)>0)
{
	$mail_body="Purchase Process 2 Completed Successfully with total no of transactions : ".mysqli_num_rows($res);
	while($select_data=mysqli_fetch_assoc($res))
	{
		$msg_id=$select_data['message_id'];
		$session_dist_ver=$select_data['distributor_id'];
		$pp_id1 = $select_data['party_id'];
		$billno1 = strtoupper($select_data['message_txn_id']);
		$billdate1 = $select_data['message_date'];
		$uniqueId = uniqid();
		$uniqueId1 = "PR" . strtoupper($uniqueId);
		$pmode = 'Cash';
		$amount = $select_data['amount'];
		$final_amt = round($select_data['amount'],2);
		$res_charges = mysqli_query($con, "INSERT INTO `tbl_distributor_transaction_charges`(`distributor_id`,`party_id`,`bill_no`, `unique_bill`, `bill_date`,`total_amt`,`is_tcs`,`net_amt`,`status`) VALUES ('$session_dist_ver','$pp_id1','$billno1','$uniqueId1','$billdate1','$amount','No','$final_amt','Complete')");
		if($res_charges)
		{
			$proid = $select_data['product_id'];
			$gst_perc = $select_data['gst_value'];
			$pquanity = $select_data['quantity'];
			$proprice = $select_data['price'];
			$final_temp = (100 + $gst_perc) / 100;
			$temp_31 = $amount / $final_temp;
			$temp_2 = $amount - $temp_31;
			$pcgst=$psgst=$pigst=0;
			$pcgst = $psgst = round($temp_2 / 2, 2);
			$pstatus = 'Complete';
			$pay_amt = round($final_amt);
			$transaction_id = substr(uniqid(rand(),1),0,7).'_'.uniqid().'_'.substr(rand(),1,3);
			
			$query = mysqli_query($con, "INSERT IGNORE INTO tbl_distributor_transaction (transaction_id,product_id,distributor_id,quantity, transaction_date, transaction_time,txn_type,total_amount,cgst_amt,sgst_amt,party_id,bill_no,bill_date,bill_time,unique_bill, final_net_amt, igst_amt, product_price,payment_mode,payment_status,pay_amount,gst_perc,bill_type,message_txn_id, purchase_type)values('$transaction_id','$proid','$session_dist_ver','$pquanity','$billdate1','$scri','Add','$amount','$pcgst','$psgst','$pp_id1','$billno1','$billdate1','$scri','$uniqueId1','$final_amt','$pigst','$proprice','$pmode','$pstatus','$pay_amt','$gst_perc','$dist_gst_config','$billno1','E-Purchase')");
			if($query)
			{
				$upd_qry=mysqli_query($con,"UPDATE tbl_client_auto_sync_message_purchase SET status='Complete' where message_id='$msg_id' and distributor_id='$session_dist_ver'");
				$upd_qry_update=mysqli_query($con,"UPDATE tbl_client_auto_sync_message_detail SET status='Complete', update_at='$da' where message_txn_id='$billno1' and purchase_party_id='$pp_id1' and distributor_id='$session_dist_ver'");
			}
		}
	}
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$da', remarks='Data Found' where job_name='Auto Purchase Process 2'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'><br>$mail_body</p><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - Auto Sale Process 2"; 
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
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$da', remarks='No Data Found' where job_name='Auto Purchase Process 2'");
}
?>