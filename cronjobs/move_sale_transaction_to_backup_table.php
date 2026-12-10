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
	//$backup_date  =(date("Y")-1).date("-04-01");
}
else
{
	$backup_date  =(date("Y")-1).date("-04-01");
}

$fetch_data_date = date('Y-m-d', strtotime($cdate2. ' - 7 days'));
$processtxn=0;

$bill_cart_total=mysqli_query($con,"SELECT transaction_id,transaction_date FROM tbl_party_transaction WHERE payment_status='Complete' and transaction_date<'$backup_date' and cash_receipt_date<'$fetch_data_date'");
$utxnid=mysqli_num_rows($bill_cart_total);
if(mysqli_num_rows($bill_cart_total)>0)
{
	while($f_data=mysqli_fetch_assoc($bill_cart_total))
	{
		$txn_id=$f_data['transaction_id'];
		$txn_date=$f_data['transaction_date'];
		$bill_financial_year=mysqli_query($con,"SELECT * FROM tbl_distributor_previous_data_record WHERE start_date<='$txn_date' and end_date>='$txn_date' and txn_table!='tbl_party_transaction'");
		if(mysqli_num_rows($bill_financial_year)>0)
		{
			while($f_data_fetch=mysqli_fetch_assoc($bill_financial_year))
			{
				$extra_link1=$f_data_fetch['txn_table'];
				$extra_link2=$f_data_fetch['txn_detail_table'];	
				$bill_check_txn_table=mysqli_query($con,"SELECT * FROM ".$extra_link1." WHERE transaction_id='$txn_id' and transaction_date='$txn_date'");
				if(mysqli_num_rows($bill_check_txn_table)==0)
				{
					$res = mysqli_query($con,"INSERT INTO `".$extra_link1."`(`unique_transaction_id`,`transaction_id`, `transaction_bill_number`, `txn_type`, `transaction_date`, `transaction_time`, `transaction_from`, `transaction_to`, `party_gstin`, `total_amount`, `round_off_amt`, `disc_amt`, `discount_on_total`, `tds_amt`, `cess_amount`, `final_amt`, `tcs_percentage`, `is_tcs`, `tcs_amount`, `final_amt_w_tcs`, `labour_charges`, `freight_charges`, `other_expenses`, `operator_detail`, `bill_discount_percentage`, `bill_cgst`, `bill_sgst`, `bill_igst`, `payment_mode`, `payment_type`, `payment_status`, `credit_days`, `bank_id`, `bank_name`, `cheque_no`, `cheque_date`, `supply_place`, `reverse_charge`, `cash_amount`, `cheque_amount`, `online_amt`, `invoice_receipt`, `sign_image`, `remark`, `cash_receipt_date`, `bill_type`, `barcode_bill`, `converted_transaction_id`, `converted_date`, `performa_invoice`, `performa_convert_id`, `txn_id`, `bill_date`, `serial_no_bill`, `consignee_name`, `transport_company`, `broker_no`, `g_r_no`, `transport_date`, `transport_address`, `reason`, `reason_datetime`, `latitude`, `longitude`, `courier_facility`, `courier_no`, `message_txn_id`, `autofill_bill`, `reference_no`, `courier_date`, `courier_company`, `bill_editmove`, `bill_editable`, `bill_edit_datetime`, `transaction_bill_type`, `generated_by`, `source`, `txn_service_type`, `gst_configure`, `bill_mode_operator`, `bill_mode`, `update_by`, `gst_invoice_generation`, `dsr_requirement_val`, `transaction_unique_id`, `process_stage`, `error_msg`, `inserted_at`, `updated_at`) select concat(DATE_FORMAT(transaction_date,'%Y%d%m'), TIME_FORMAT(transaction_time,'%H%i%s'),'-',transaction_id) as unique_txn,`transaction_id`, `transaction_bill_number`, `txn_type`, `transaction_date`, `transaction_time`, `transaction_from`, `transaction_to`, `party_gstin`, `total_amount`, `round_off_amt`, `disc_amt`, `discount_on_total`, `tds_amt`, `cess_amount`, `final_amt`, `tcs_percentage`, `is_tcs`, `tcs_amount`, `final_amt_w_tcs`, `labour_charges`, `freight_charges`, `other_expenses`, `operator_detail`, `bill_discount_percentage`, `bill_cgst`, `bill_sgst`, `bill_igst`, `payment_mode`, `payment_type`, `payment_status`, `credit_days`, `bank_id`, `bank_name`, `cheque_no`, `cheque_date`, `supply_place`, `reverse_charge`, `cash_amount`, `cheque_amount`, `online_amt`, `invoice_receipt`, `sign_image`, `remark`, `cash_receipt_date`, `bill_type`, `barcode_bill`, `converted_transaction_id`, `converted_date`, `performa_invoice`, `performa_convert_id`, `txn_id`, `bill_date`, `serial_no_bill`, `consignee_name`, `transport_company`, `broker_no`, `g_r_no`, `transport_date`, `transport_address`, `reason`, `reason_datetime`, `latitude`, `longitude`, `courier_facility`, `courier_no`, `message_txn_id`, `autofill_bill`, `reference_no`, `courier_date`, `courier_company`, `bill_editmove`, `bill_editable`, `bill_edit_datetime`, `transaction_bill_type`, `generated_by`, `source`, `txn_service_type`, `gst_configure`, `bill_mode_operator`, `bill_mode`, `update_by`, `gst_invoice_generation`, `dsr_requirement_val`, `transaction_unique_id`, `process_stage`, `error_msg`, `inserted_at`, `updated_at` from tbl_party_transaction where transaction_id='$txn_id' and transaction_date ='$txn_date'"); 
		
					if($res)
					{
						$res_detail = mysqli_query($con,"insert into ".$extra_link2." (`unique_transaction_id`,`transaction_id`, `product_id`, `product_name`, `product_name_hindi`, `product_price`, `MRP`, `quantity`, `free_flag`, `bag_type`, `bag_qty`, `free_qty`, `total_bag`, `actual_quantity`, `IMEI_NO`, `barcode`, `product_disc`, `CGST_amount`, `SGST_amount`, `IGST_amount`, `discount_type`, `dis_type`, `discount_percentage`, `cess_pc_amt`, `cess_percentage`, `cess_final_amt`, `gst_perc`, `sale_unit`, `product_total_amt`, `taxable_amount`, `batch_no`, `expiry_date`, `adjust_stock`, `packing`, `consume_detail`, `insert_at`, `updated_at`) select b.unique_transaction_id, a.transaction_id, a.product_id, a.product_name, a.product_name_hindi, a.`product_price`, a.`MRP`, a.`quantity`, a.`free_flag`, a.`bag_type`, a.`bag_qty`, a.`free_qty`, a.`total_bag`, a.`actual_quantity`, a.`IMEI_NO`, a.`barcode`, a.`product_disc`, a.`CGST_amount`, a.`SGST_amount`, a.`IGST_amount`, a.`discount_type`, a.`dis_type`, a.`discount_percentage`, a.`cess_pc_amt`, a.`cess_percentage`, a.`cess_final_amt`, a.`gst_perc`, a.`sale_unit`, a.`product_total_amt`, a.`taxable_amount`, a.`batch_no`, a.`expiry_date`, a.`adjust_stock`, a.`packing`, a.`consume_detail`, a.`insert_at`, a.`updated_at` from tbl_party_transaction_detail a, ".$extra_link1." b where a.transaction_id = b.transaction_id and a.transaction_id='$txn_id'"); 
					}
				}
				else
				{
					$bill_update_txn=mysqli_query($con,"update ".$extra_link1." set payment_status='Complete' WHERE transaction_id='$txn_id' and transaction_date='$txn_date'");
				}
			}
			
			if($bill_update_txn || $res_detail)
			{
				$processtxn=$processtxn+1;
				$bill_delete_txn=mysqli_query($con,"delete from tbl_party_transaction_detail WHERE transaction_id='$txn_id'");
				if($bill_delete_txn)
					$bill_delete_txn_detail=mysqli_query($con,"delete from tbl_party_transaction WHERE transaction_id='$txn_id'");
			}
		}

	}	
}
	
	if($processtxn>0) {
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Bill Found' where job_name='Backup Transaction Update'");
	$user_mail_body="
	<p>Team,<br><br style='font-size:14px;'>Backup Sale Transaction Update Cron Successfully Executed!!</p><br><br>
	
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

	$subject = "BTHAWK - Backup Sale Transaction Update"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	$headers .= 'Cc: dy@bthawk.com' . "\r\n"; 
	 //$headers .= 'Bcc: shilpa@bthawk.com' . "\r\n"; 
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}

}
else
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Bill Found' where job_name='Backup Transaction Update'");
}
?>                   