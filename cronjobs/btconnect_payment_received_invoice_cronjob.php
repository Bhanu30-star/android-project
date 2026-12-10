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
$num_rows=0;
$error_detail='';
include("client_bill_sequence_for_btconnect.php");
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
	
	
	$bill_sub_bank_id=$fetch_product['sub_bank_id'];
	if($bill_sub_bank_id>0)
	{
		$res_client_sub_bank = mysqli_query($con,"Select * from tbl_btcw_sub_bank_details where id='$bill_sub_bank_id' and status='Active'");
		while($fetchrow_detail=mysqli_fetch_assoc($res_client_sub_bank))
		{
			$txn_bank_detail=$fetchrow_detail['bank_name'].' - '.$fetchrow_detail['account_no'];
		}
	}
	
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
		
		if($session_dist_ver!='')
		{	
			$result_state_users = mysqli_query($con, "SELECT * from tbl_user where distributor_id='$session_dist_ver'");
			$fetch_state_user = mysqli_fetch_array($result_state_users);
			$client1=$fetch_state_user['user_id'];
			
			if($distributor_place_supply=='' || $dist_state=='')
			{ 
				$show_flag=0; 
			} 
			else
			{ 
				if($dist_state==$distributor_place_supply)
					$show_flag=0;
				else
					$show_flag=1;
			} 
					
			$result = mysqli_query($con, "SELECT * from tbl_party where distributor_id='$session_dist_ver' and status='Active' and party_phone='$dist_phone' limit 1");
			if(mysqli_num_rows($result)>0)
			{
				$row_data = mysqli_fetch_array($result);
				$pp_id1=$row_data['party_id'];
			}
			else
			{
				$insert_party=mysqli_query($con,"INSERT INTO tbl_party(party_name,party_phone,distributor_id,group_name,place_of_supply,state_name,party_code,tb_insertdatetime, status,gstin_no,party_address,	source, party_ship_address,country,currancy) VALUES ('$dist_name','$dist_phone','$session_dist_ver','Sundry Debtors','$dist_state','$dist_state','$dist_statecode','$da_bill','Active','$dist_gstin','$dist_address','BTCONNECT','$dist_address','India','INR')");
				$pp_id1 = mysqli_insert_id($con);
				$query11 = mysqli_query($con,"insert into tbl_party_user(party_id,user_id,insert_date)values('$pp_id1','$client1','$bill_txn_date')");
			}										
			$pmode = 'Online';
			$orderstatus ='Tax Invoice';
			$courier_facility='No';
			$labouramt=$freightamt=$otherexpamt=$tcs_amount=$disc_amt=0;
			$remark=$fetch_product['remark'];
			$amount=$net_amount=$fetch_product['received_amount']+$fetch_product['tds_amount'];
			$tcs_applicable ="No";
			$final_amt_val=round($net_amount);
			$round_off_amt=round($final_amt_val-$net_amount,2);
			if($fetch_product['tds_amount']>0)
			{
				$remark=$fetch_product['tds_amount'].' Rs TDS Deduction';
			}
			
			$cash_amt=0;
			$cheque_amt=$final_amt_val;
			$pstatus="Complete";

			
			$SendSequence=new SendSequence();
			$sd=$SendSequence->fetch_sequence($session_dist_ver,$orderstatus,$con,$bill_txn_date);
			if($sd!='')
			{
				$num_rows++;
				$transaction_id = substr(uniqid(rand(),1),0,7).'_'.uniqid().'_'.substr(rand(),1,3);
				$res=mysqli_query($con,"insert into tbl_party_transaction(transaction_id,transaction_date, transaction_time,transaction_bill_number,transaction_from, transaction_to, total_amount,payment_mode,payment_status,cash_amount,cheque_amount,remark,disc_amt, final_amt,bill_type, round_off_amt, discount_on_total, serial_no_bill, bill_date, party_gstin,labour_charges,freight_charges,other_expenses, generated_by,online_amt,source, gst_configure,is_tcs, tcs_amount, final_amt_w_tcs,cheque_no,message_txn_id,bank_name)values('$transaction_id','$bill_txn_date','$scro','$sd','$client1','$pp_id1','$amount','$pmode','$pstatus','$cash_amt','$cheque_amt','$remark','$disc_amt','$final_amt_val','$orderstatus','$round_off_amt','0','No','$bill_txn_date','$dist_gstin','$labouramt','$freightamt','$otherexpamt','$session_dist_ver','0','BTCONNECT','$dist_gst_config','$tcs_applicable','$tcs_amount','$final_amt_val','$paychequeno','$feespayid','$txn_bank_detail')"); 
				$res11 = mysqli_query($con,"select * from tbl_product where distributor_id='$session_dist_ver' and product_name like '%consulting and support services%'");
				while($fetch_product11=mysqli_fetch_assoc($res11))
				{
					$prodid=$fetch_product11['product_id'];
					$prodname=mysqli_real_escape_string($con,$fetch_product11['product_name']);
					$ordquantiy=1;
					$total_pamt=$proprice=$net_amount;
					$pro_discount=0;
					$pro_gst_perc=$tgst =18;
					$final_temp=(100+$tgst)/100;
					$temp_31=($total_pamt-$pro_discount)/$final_temp;
					$temp_2=round($temp_31*($tgst/100),2); //gst
					if($show_flag==0) {
						$cgstamt=$sgstamt=round($temp_2/2,2);
						$igstamt=0;
					}
					else
					{
						$cgstamt=$sgstamt=0;
						$igstamt=round($temp_2,2);
					}
					$pur_total_amt =round(($ordquantiy*$proprice)-$pro_discount,2);
					$pur_taxable_amt = round(($ordquantiy*$proprice)-$pro_discount-$temp_2,2);
						
					$query2=mysqli_query($con,"INSERT INTO tbl_party_transaction_detail(transaction_id,product_id,product_name,quantity,CGST_amount,SGST_amount, product_price, product_disc,IGST_amount,gst_perc,product_total_amt,taxable_amount)VALUES('$transaction_id','$prodid','$prodname','$ordquantiy','$cgstamt','$sgstamt','$proprice','$pro_discount','$igstamt','$pro_gst_perc','$pur_total_amt','$pur_taxable_amt')");
																																	
				}
				
				if($dist_gstin!='' && $dist_einv_applicable=='Yes')
				{
					$res_process = mysqli_query($con,"INSERT INTO `tbl_party_einvoice_generation_process`(`distributor_id`,`transaction_id`, `insert_date`,`insert_time`)VALUES('$session_dist_ver','$transaction_id','$bill_txn_date','$scro')");
				}
					
				$res_update = mysqli_query($con,"update `tbl_btcw_distributor_fees_transactions` set einvoice_flag='1' where fees_trans_status='2' AND fees_txn_id='$feespayid' and distributor_id='$distid'");
			}
		}
		else
		{
			$error_detail=$error_detail.' [Associate Internal Firm Not Created : '.$session_dist_ver.']';
		}
	}
	else
	{
		$error_detail=$error_detail.' [Client State Blank : '.$distid.']';
	}
}

if($num_rows>0 && $error_detail!='')
{
	$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$num_rows</td><td align='center' style='border:2px #d6d6d6 solid;'>$current_dtime</td></tr>";
	$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'><b>Error Detail</b></td><td align='center' style='border:2px #d6d6d6 solid;'>$error_detail</td></tr>";
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='Data Found' where job_name='BTCONNECT Einvoice'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>BTCONNECT Payment Invoice Generation Process Cron Successfully Executed for the month of $da_month_cron.!!</p><br><br>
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
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTCONNECT - Payment Invoice Generation"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	$headers .= 'Cc: dy@bthawk.com' . "\r\n";  
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}
}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='No Data Found' where job_name='BTCONNECT Einvoice'");
}
?>
												