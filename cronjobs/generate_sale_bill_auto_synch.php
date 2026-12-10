<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
$dist_gst_config = 'Inclusive';
$mail_body="";
date_default_timezone_set('Asia/Calcutta');
$da  = date("Y-m-d");
$ctime=date('H:i:sa');
$cdate_time  = date("Y-m-d")." ".date('H:i:sa');
$res = mysqli_query($con,"select * from tbl_autofill_retailer_message_detail where status='Process' and retailer_id!='' order by message_date asc");
if(mysqli_num_rows($res)>0)
{
	$mail_body="sale Process 2 Completed Successfully with total no of transactions : ".mysqli_num_rows($res);
	while($select_data=mysqli_fetch_assoc($res))
	{
		$msg_id=$select_data['message_id'];
		$session_dist_ver=$select_data['distributor_id'];
		$pp_id1 = $select_data['retailer_id'];
		$billno1 = $select_data['transaction_id'];
		$billdate1 = $select_data['message_date'];
		$client1 =$select_data['user_id'];
		$sd = $select_data['auto_gen_billno'];
		
		$res1 = mysqli_query($con,"select place_of_supply,state_code from tbl_distributor where distributor_id='$session_dist_ver'");
		while($fetch_state=mysqli_fetch_assoc($res1)) {
			$pcode=$fetch_state['state_code'];
			$dist_supply=$party_place_id=$fetch_state['place_of_supply'];
		}
		
		$result = mysqli_query($con, "SELECT gstin_no,place_of_supply from tbl_party where distributor_id='$session_dist_ver' and status='Active' and party_id='$pp_id1' limit 1");
		while($row_data = mysqli_fetch_array($result)){
			$pp_gstin=$row_data['gstin_no'];
			$party_place_id=$row_data['place_of_supply'];
		}
		if($select_data['order_type']=='Digital Transfer')
			$pmode = 'Online';
		else
			$pmode = 'Cash';
		
		$show_flag=0;
		if($dist_supply!='' && $party_place_id!='' && $party_place_id!=$dist_supply)
		{ 
			$show_flag=1; 
		}
		
		$res_bank = mysqli_query($con, "SELECT bank_master_id FROM `tbl_distributor_bank_master` WHERE distributor_id='$session_dist_ver' AND status='Active' and type='Primary'");
		$fetch_bank = mysqli_fetch_array($res_bank);
		$cheq_bank_id=$fetch_bank['bank_master_id'];
		
		$orderstatus ='Tax Invoice';
		$final_amt=round($select_data['amount'],2);
		$net_amt=round($select_data['amount']);
		$final_amt_val=round($final_amt);
		$round_off_amt=round($final_amt_val-$final_amt,2);
		$cash_amt=$net_amt;
		$cheque_amt=0;
		$pstatus="Complete";
		
		if($sd!='')
		{
			$transaction_id = substr(uniqid(rand(),1),0,7).'_'.uniqid().'_'.substr(rand(),1,3);
			$res_insert=mysqli_query($con,"insert into tbl_party_transaction(transaction_id,transaction_date,transaction_time, transaction_bill_number, transaction_from,transaction_to,total_amount,payment_mode,payment_status, cash_amount,cheque_amount, final_amt,bill_type,round_off_amt,serial_no_bill,bill_date,party_gstin,generated_by,source,gst_configure,is_tcs,message_txn_id, bank_id, bill_mode_operator,bill_mode)values('$transaction_id','$billdate1','$ctime','$sd','$client1','$pp_id1','$final_amt','$pmode','$pstatus','$cash_amt','$cheque_amt','$net_amt','$orderstatus','$round_off_amt','No','$billdate1','$pp_gstin','$session_dist_ver','Web','$dist_gst_config','No','$billno1','$cheq_bank_id','".$select_data['order_type']."','Auto')"); 
			$re = mysqli_insert_id($con);
			if($res_insert)
			{
				$prodid=$select_data['product_id'];
				$prodname=$select_data['product_name'];
				$ordquantiy=$select_data['quantity'];
				$proprice=$select_data['product_price_val'];
				$final_temp = (100 + $select_data['gst_value']) / 100;
				$temp_31 = $final_amt / $final_temp;
				$temp_2 = $final_amt - $temp_31;
				$cgstamt=$sgstamt=$igstamt=0;
				if ($show_flag == 0) 
					$cgstamt = $sgstamt = round($temp_2 / 2, 2);
				else 
					$igstamt = round($temp_2, 2);		
				$total_pamt=$proprice*$ordquantiy;
				$pro_gst_perc = $select_data['gst_value'];
				$pur_total_amt =round($total_pamt,2);
				$pur_taxable_amt = round($total_pamt-$temp_2,2);
				$query2=mysqli_query($con,"INSERT INTO tbl_party_transaction_detail(transaction_id,product_id,product_name, quantity, CGST_amount, SGST_amount,product_price,IGST_amount,gst_perc,product_total_amt,taxable_amount)VALUES('$transaction_id','$prodid','$prodname','$ordquantiy','$cgstamt','$sgstamt','$proprice','$igstamt','$pro_gst_perc','$pur_total_amt','$pur_taxable_amt')");
				if($res_insert && $query2)
				{
					$upd_qry=mysqli_query($con,"UPDATE tbl_autofill_retailer_message_detail SET status='Complete',complete_date='$da',complete_time='$ctime' where message_id='$msg_id' and distributor_id='$session_dist_ver' and message_date='$billdate1'");
					$upd_qry_update=mysqli_query($con,"UPDATE tbl_client_auto_sync_message_detail SET status='Complete', update_at='$cdate_time' where message_txn_id='$billno1' and distributor_id='$session_dist_ver'");
				}
				else
				{
					echo "Bill Detail Not Inserted : ".$billno1."<br>";
				}
			}
		}
		else
		{
			echo "Bill Invoice Not Generate : ".$billno1."<br>";
		}
	}
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_time', remarks='Data Found' where job_name='Auto Sale Process 2'");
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
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_time', remarks='No Data Found' where job_name='Auto Sale Process 2'");
}
?>