<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
$mail_body="";
date_default_timezone_set('Asia/Calcutta');
$cdate =date("Y-m-d") . " " . date('H:i:sa');
$res = mysqli_query($con,"select * from tbl_client_auto_sync_message_detail where type_detail='Purchase' and status='Pending' and purchase_party_id!=''");   
if(mysqli_num_rows($res)>0)
{
	$mail_body="Purchase Process 1 Completed Successfully with total no of transactions : ".mysqli_num_rows($res);
	while($select_data=mysqli_fetch_assoc($res))
	{
		$dist_id=$select_data['distributor_id'];
		$msg_id=$select_data['message_id'];
		$operator_detail=$select_data['operator_detail'];
		if($operator_detail=='Airtel')
			$operatordetail='LAPU BALANCE';
		else if($operator_detail=='Jio')
			$operatordetail='JIO BALANCE';
		else if($operator_detail=='Airtel Money' || $operator_detail=='Jio Money' || $operator_detail=='VODA Money')
			$operatordetail='Money';
		else if($operator_detail=='Airtel DTH')
			$operatordetail='LAPU DTH';	
		
		$res_product = mysqli_query($con, "select product_id,purchase_price,CGST,SGST,IGST from tbl_product where distributor_id='$dist_id' and product_category='$operatordetail'");
		if(mysqli_num_rows($res_product)>0)
		{
			while($select_record=mysqli_fetch_assoc($res_product))
			{
				$pro_id=$select_record['product_id'];
				$pro_price=$select_record['purchase_price'];
				$pro_amt=$select_data['quantity']*$pro_price;
				$gstval=$select_record['CGST']+$select_record['SGST'];
				$res_process = mysqli_query($con, "INSERT INTO `tbl_client_auto_sync_message_purchase`(`distributor_id`, `message_date`, `quantity`, `amount`, `message_txn_id`, `party_id`, `product_id`, `price`, `status`,`gst_value`) VALUES ('$dist_id','".$select_data['message_date']."','".$select_data['quantity']."','$pro_amt','".$select_data['message_txn_id']."','".$select_data['purchase_party_id']."','$pro_id','$pro_price','Pending','$gstval')");
					$upd_qry=mysqli_query($con,"UPDATE tbl_client_auto_sync_message_detail SET status='Process', process_at='$cdate' where message_id='$msg_id'");
				}
			}
			else
			{
				$mail_body=$mail_body."<br><br>Error Message : Product Not Created client id =".$dist_id."<br>";
			}
		}	
	}
	if($mail_body!="")
	{
		$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Data Found' where job_name='Auto Purchase Process 1'");
		$user_mail_body="
		<p>Team,<br style='font-size:14px;'><br>$mail_body</p><br><br><hr>
		<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
		
		$to = 'techsupport@bthawk.com';
		$toname='TechSupport'; 
		$from = 'monitoring@appexperts.net'; 
		$fromName = 'BTHAWK-System Update'; 

		$subject = "BTHAWK - Auto Purchase Process 1"; 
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
		$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Data Found' where job_name='Auto Purchase Process 1'");
	}
?>