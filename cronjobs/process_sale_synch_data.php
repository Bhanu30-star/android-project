<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
$mail_body="";
date_default_timezone_set('Asia/Calcutta');
$cdate =date("Y-m-d");
$cdate_time =date("Y-m-d") . " " . date('H:i:sa');
$ctime=date('H:i:sa');
$res_fetch_data = mysqli_query($con,"select * from tbl_client_auto_sync_message_detail where type_detail='Sale' and status='Pending' and retailer_phone!=''");   
if(mysqli_num_rows($res_fetch_data)>0)
{
	$total_records=mysqli_num_rows($res_fetch_data);
	$mail_body="sale Process 1 Completed Successfully with total no of transactions : ".$total_records;
	while($select_data=mysqli_fetch_assoc($res_fetch_data))
	{
		$retailer_phn=$fse_phone=$dist_id='';
		$dist_id=$select_data['distributor_id'];
		$msg_id=$select_data['message_id'];
		$msg_type=$select_data['message_type'];
		$pro_price=round($select_data['amount']/$select_data['quantity'],5);
		$retailer_phn=$select_data['retailer_phone'];
		$fse_phone=$select_data['fse_phone'];
		$txn_billno=$select_data['txn_bill_no'];
		$bill_msg_date=$select_data['message_date'];
		
		$res_party = mysqli_query($con,"SELECT * FROM  tbl_party where party_phone='$retailer_phn' and distributor_id='$dist_id'");
		if(mysqli_num_rows($res_party)<=0)
		{
			$pp_gstin='';
			$res1 = mysqli_query($con,"select place_of_supply,state_code from tbl_distributor where distributor_id='$dist_id'");
			while($fetch_state=mysqli_fetch_assoc($res1)) {
				$pcode=$fetch_state['state_code'];
				$pstate=$party_place_id=$fetch_state['place_of_supply'];
			}
			if($msg_type=="Auto Refill")
				$res = mysqli_query($con,"select user_id from tbl_user where distributor_id='$dist_id' and status='Active' and user_phone='$fse_phone' limit 1");
			else
				$res = mysqli_query($con,"select user_id from tbl_user where distributor_id='$dist_id' and status='Active' limit 1");
			while($fetch_product=mysqli_fetch_assoc($res))
			{ 
				$client1=$fetch_product['user_id'];
				$query_insert=mysqli_query($con,"INSERT IGNORE INTO tbl_party(party_name,party_phone,distributor_id,tb_insertdatetime, tb_inserttime, group_name,state_name,place_of_supply,party_code,`password`)values('$retailer_phn','$retailer_phn','$dist_id','$cdate','$ctime','Sundry Debtors','$pstate','$party_place_id','$pcode','$retailer_phn')");
				$pp_id1 = mysqli_insert_id($con);
				if($query_insert)
				{
					$query11=mysqli_query($con,"INSERT IGNORE INTO tbl_party_user(party_id,user_id,insert_date)values('$pp_id1','$client1','$cdate')");
				}
			}
		}
		else
		{
			$result = mysqli_query($con, "SELECT party_id,gstin_no,place_of_supply from tbl_party where distributor_id='$dist_id' and status='Active' and party_phone='$retailer_phn' limit 1");
			while($row_data = mysqli_fetch_array($result)){
				$pp_id1=$row_data['party_id'];
				$pp_gstin=$row_data['gstin_no'];
				$party_place_id=$row_data['place_of_supply'];
			}
			if($msg_type=="Auto Refill")
				$res_fetch = mysqli_query($con,"select user_id from tbl_user where distributor_id='$dist_id' and status='Active' and user_phone='$fse_phone' limit 1");
			else
				$res_fetch = mysqli_query($con,"select user_id from tbl_user where distributor_id='$dist_id' and status='Active' limit 1");
			while($fetch_product=mysqli_fetch_assoc($res_fetch))
			{ 
				$client1=$fetch_product['user_id'];
			}
		}
		$operator_detail=$select_data['operator_detail'];
		if($operator_detail=='Airtel')
			$operatordetail='LAPU BALANCE';
		else if($operator_detail=='Jio')
			$operatordetail='JIO BALANCE';
		else if($operator_detail=='Money')
			$operatordetail='Money';
		else if($operator_detail=='Airtel DTH')
			$operatordetail='LAPU DTH';	
		
		$res_product = mysqli_query($con, "select product_id,CGST,SGST,product_name from tbl_product where distributor_id='$dist_id' and product_category='$operatordetail'");
		if(mysqli_num_rows($res_product)>0)
		{
			$pro_id=$pro_name=$pro_gst='';
			while($select_record=mysqli_fetch_assoc($res_product))
			{
				$pro_id=$select_record['product_id'];
				$pro_name=$select_record['product_name'];
				$pro_gst=$select_record['CGST']+$select_record['SGST'];
				if($client1>0 && $pp_id1>0)
				{
					$res_process = mysqli_query($con, "INSERT INTO `tbl_autofill_retailer_message_detail`(`distributor_id`, `user_id`, `transaction_id`, `product_id`,`product_price_val`, `quantity`, `amount`, `retailer_id`,`party_phone`,`gst_value`,`message_date`, `insert_date`, `insert_time`,`order_type`, `status`, `upload_by`, `product_name`, `operator_detail`, `auto_gen_billno`) VALUES ('$dist_id','$client1', '".$select_data['message_txn_id']."','$pro_id','$pro_price','".$select_data['quantity']."','".$select_data['amount']."','$pp_id1','$retailer_phn','$pro_gst','$bill_msg_date','$cdate','$ctime','$msg_type','Process','App','$pro_name','$operator_detail','$txn_billno')");
						$upd_qry=mysqli_query($con,"UPDATE tbl_client_auto_sync_message_detail SET status='Process', process_at='$cdate_time' where message_id='$msg_id'");
					}
					else
					{
						$mail_body=$mail_body."<br><br>Error Message : FSE Not Created client id =".$dist_id."<br>";
					}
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
		$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_time', remarks='Data Found' where job_name='Auto Sale Process 1'");
		$user_mail_body="
		<p>Team,<br style='font-size:14px;'><br>$mail_body</p><br><br><hr>
		<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
		
		$to = 'techsupport@bthawk.com';
		$toname='TechSupport'; 
		$from = 'monitoring@appexperts.net'; 
		$fromName = 'BTHAWK-System Update'; 

		$subject = "BTHAWK - Auto Sale Process 1"; 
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
		$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_time', remarks='No Data Found' where job_name='Auto Sale Process 1'");
	}
?>