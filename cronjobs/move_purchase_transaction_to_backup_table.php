<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$cdate2  = date("Y-m-d");
$cdate =$cdate2." ".date("h:i:s");

if(date("m")>3)
{
	$backup_date  = date("Y-04-01");
}
else
{
	$backup_date  =(date("Y")-1).date("-04-01");
}

$processtxn=0;

$bill_cart_total=mysqli_query($con,"SELECT unique_bill,bill_date,bill_no,party_id,transaction_id FROM tbl_distributor_transaction WHERE txn_type ='Add' and payment_status='Complete' and bill_date<'$backup_date'");
$utxnid=mysqli_num_rows($bill_cart_total);
if(mysqli_num_rows($bill_cart_total)>0)
{
	while($f_data=mysqli_fetch_assoc($bill_cart_total))
	{
		$txnbill_id=$f_data['bill_no'];
		$txn_id=$f_data['transaction_id'];
		
		
		$txn_partyid=$f_data['party_id'];
		$txn_date=$f_data['bill_date'];
		$txn_bill=$f_data['unique_bill'];
		$bill_financial_year=mysqli_query($con,"SELECT * FROM tbl_distributor_previous_data_record WHERE start_date<='$txn_date' and end_date>='$txn_date' and purchase_txn_table!='tbl_distributor_transaction'");
		if(mysqli_num_rows($bill_financial_year)>0)
		{
			while($f_data_fetch=mysqli_fetch_assoc($bill_financial_year))
			{
				$extra_link1=$f_data_fetch['purchase_txn_table'];
				$extra_link2=$f_data_fetch['purchase_charge_table'];	
				$bill_check_txn_table=mysqli_query($con,"SELECT * FROM ".$extra_link1." WHERE bill_no='$txnbill_id' and bill_date='$txn_date' and unique_bill='$txn_bill' and txn_type='Add' and party_id='$txn_partyid' and transaction_id='$txn_id'");
				if(mysqli_num_rows($bill_check_txn_table)==0)
				{
					$res = mysqli_query($con,"INSERT INTO `".$extra_link1."`(`transaction_id`, `product_id`, `product_price`, `distributor_id`, `user_id`, `bag_type`, `bag_qty`, `quantity`, `free_qty`, `transaction_date`, `transaction_time`, `batch_no`, `expiry_date`, `packing`, `batch_qty_adjust`, `conversion`, `txn_type`, `disc_type`, `disc_val`, `total_amount`, `cess_amt`, `discount_amt`, `final_net_amt`, `gst_perc`, `cgst_amt`, `sgst_amt`, `igst_amt`, `party_id`, `bill_no`, `unique_bill`, `bill_date`, `bill_time`, `operator_detail`, `purchase_type`, `message_txn_id`, `purchase_category`, `remark_detail`, `update_status`, `payment_mode`, `discount_on_total`, `payment_type`, `payment_status`, `pay_amount`, `pay_remark`, `bank_id`, `bank_wallet_name`, `payment_txn_id`, `cheque_txn_date`, `message_id`, `update_bill_datetime`, `bill_type`, `src`) select `transaction_id`, `product_id`, `product_price`, `distributor_id`, `user_id`, `bag_type`, `bag_qty`, `quantity`, `free_qty`, `transaction_date`, `transaction_time`, `batch_no`, `expiry_date`, `packing`, `batch_qty_adjust`, `conversion`, `txn_type`, `disc_type`, `disc_val`, `total_amount`, `cess_amt`, `discount_amt`, `final_net_amt`, `gst_perc`, `cgst_amt`, `sgst_amt`, `igst_amt`, `party_id`, `bill_no`, `unique_bill`, `bill_date`, `bill_time`, `operator_detail`, `purchase_type`, `message_txn_id`, `purchase_category`, `remark_detail`, `update_status`, `payment_mode`, `discount_on_total`, `payment_type`, `payment_status`, `pay_amount`, `pay_remark`, `bank_id`, `bank_wallet_name`, `payment_txn_id`, `cheque_txn_date`, `message_id`, `update_bill_datetime`, `bill_type`, `src` from tbl_distributor_transaction where bill_no='$txnbill_id' and bill_date='$txn_date' and unique_bill='$txn_bill' and txn_type='Add' and party_id='$txn_partyid' and transaction_id='$txn_id'"); 
		
					if($res)
					{
						$bill_check_txn_table_final=mysqli_query($con,"SELECT * FROM tbl_distributor_transaction WHERE bill_no='$txnbill_id' and bill_date='$txn_date' and unique_bill='$txn_bill' and txn_type='Add' and party_id='$txn_partyid' and payment_status='Complete'");
						
						
						$bill_check_txn_table1=mysqli_query($con,"SELECT * FROM ".$extra_link2." WHERE bill_no='$txnbill_id' and bill_date='$txn_date' and unique_bill='$txn_bill' and party_id='$txn_partyid'");
						if(mysqli_num_rows($bill_check_txn_table1)==0 && mysqli_num_rows($bill_check_txn_table_final)>0)
						{
							$res_detail = mysqli_query($con,"insert into ".$extra_link2." ( `distributor_id`, `party_id`, `bill_no`, `unique_bill`, `bill_date`, `labour_charges`, `freight_charges`, `other_expenses`, `total_amt`, `tcs_percentage`, `is_tcs`, `tcs_amt`, `disc_amt`, `net_amt`, `return_total_amt`, `return_tcs_amt`, `return_disc_amt`, `return_net_amt`, `status`, `inserted_at`, `updated_at`) select  `distributor_id`, `party_id`, `bill_no`, `unique_bill`, `bill_date`, `labour_charges`, `freight_charges`, `other_expenses`, `total_amt`, `tcs_percentage`, `is_tcs`, `tcs_amt`, `disc_amt`, `net_amt`, `return_total_amt`, `return_tcs_amt`, `return_disc_amt`, `return_net_amt`, `status`, `inserted_at`, `updated_at` from tbl_distributor_transaction_charges where bill_no='$txnbill_id' and bill_date='$txn_date' and unique_bill='$txn_bill' and party_id='$txn_partyid'"); 
						}
						
					}
				}
				else
				{
					$bill_delete_txn=mysqli_query($con,"delete from tbl_distributor_transaction WHERE bill_no='$txnbill_id' and bill_date='$txn_date' and unique_bill='$txn_bill' and txn_type='Add' and party_id='$txn_partyid' and transaction_id='$txn_id'");
				}
			}
			
			if($res_detail)
			{
				$processtxn=$processtxn+1;
				$bill_delete_txn=mysqli_query($con,"delete from tbl_distributor_transaction WHERE bill_no='$txnbill_id' and bill_date='$txn_date' and unique_bill='$txn_bill' and txn_type='Add' and party_id='$txn_partyid' and transaction_id='$txn_id'");
				$bill_delete_txn_detail=mysqli_query($con,"delete from tbl_distributor_transaction_charges WHERE bill_no='$txn_id' and bill_date='$txn_date' and unique_bill='$txn_bill' and party_id='$txn_partyid'");
			}
		}

	}	
}
	
	if($processtxn>0) {
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Bill Found' where job_name='Purchase Backup Transaction Update'");
	$user_mail_body="
	<p>Team,<br><br style='font-size:14px;'>Backup Purchase Transaction Update Cron Successfully Executed!!</p><br><br>
	
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Total Bill</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Processed Bill</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Time</b></td>
	</tr>
	<tr>
	<td align='center' style='border:2px #d6d6d6 solid;'>$utxnid</td>
	<td align='center' style='border:2px #d6d6d6 solid;'>$processtxn</td>
	<td align='center' style='border:2px #d6d6d6 solid;'>$cdate</td>
	</tr>
	</table><br><br>
	
	<hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - Backup Purchase Transaction Update"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	$headers .= 'Cc: dy@bthawk.com' . "\r\n"; 
	 //$headers .= 'Bcc: shilpa@bthawk.com' . "\r\n"; 
	/*if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}*/
	

}
else
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Bill Found' where job_name='Purchase Backup Transaction Update'");
}
?>                   