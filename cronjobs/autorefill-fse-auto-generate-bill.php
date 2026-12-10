<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$cdate2  = date("Y-m-d");
$cdate =$cdate2." ".date("h:i:s");
include("../client_bill_sequence.php");
$bill_cart_total=mysqli_query($con,"SELECT * FROM tbl_autofill_retailer_message_detail WHERE status='Transfer' and txn_status='Pending' and user_id>0 and retailer_id>0 and autorefill_cron ='Yes'");
$utxnid=mysqli_num_rows($bill_cart_total);
$processtxn=0;
$bill_cart_detail=mysqli_query($con,"SELECT * FROM tbl_autofill_retailer_message_detail WHERE status='Transfer' and txn_status='Pending' and user_id>0 and retailer_id>0 and autorefill_cron ='Yes' limit 800");
if(mysqli_num_rows($bill_cart_detail)>0)
{
	while($fetch_row_data=mysqli_fetch_assoc($bill_cart_detail))
	{
		date_default_timezone_set('Asia/Calcutta');
		$scro = date("H:i:s");
		$da  = date("Y-m-d");
		$scri =$da." ".$scro;
		$session_dist_ver=$fetch_row_data['distributor_id'];
		$client1=$fetch_row_data['user_id'];
		$prodid=$fetch_row_data['product_id'];
		$ordquantiy= $fetch_row_data['quantity'];

		$res_stock = mysqli_query($con,"SELECT quantity FROM tbl_user_stock where date <='$da' and user_id='$client1' and product_id='$prodid' ORDER BY `date` DESC LIMIT 1");
		$fetch_product11 =  mysqli_fetch_assoc($res_stock);
		if($fetch_product11['quantity']>=$ordquantiy)
		{
			$msg_date=$fetch_row_data['message_date'];
			$dist_txn_m_id=$fetch_row_data['message_id'];
			$prodname=$fetch_row_data['product_name'];
			$pro_gst_perc = $fetch_row_data['gst_value'];
			$proprice=$fetch_row_data['product_price_val'];
			$total_pamt=$fetch_row_data['amount'];
			$dist_gst_config=$fetch_row_data["gst_invoice_type"];
			
			$bank_name = isset($fetch_row_data['bankname']) ? $fetch_row_data['bankname'] : '';
			$cheque_no = isset($fetch_row_data['chequeno']) ? $fetch_row_data['chequeno'] : '';
			$cheque_date = isset($fetch_row_data['chequedate']) ? $fetch_row_data['chequedate'] : '';
			
			
			$cheq_bank_id=$fetch_row_data['bank_master_id'];
			$pp_id1=$fetch_row_data['retailer_id'];
			
			$tds_applicable='';
			$check_author = mysqli_query($con,"select place_of_supply,dsr_requirement from tbl_distributor where distributor_id='$session_dist_ver'");
			while($row_data = mysqli_fetch_array($check_author))
			{
				$dist_supply=$row_data['place_of_supply'];
				$actual_dsr_requirement=$row_data['dsr_requirement'];
			}
			$party_supply='';
			$search_partyselect=mysqli_query($con,"select gstin_no,place_of_supply from tbl_party where distributor_id='$session_dist_ver' and party_id='$pp_id1'");
			if(mysqli_num_rows($search_partyselect)>0)
			{
				while($fetch_party=mysqli_fetch_array($search_partyselect))
				{
					$gstin_no=$fetch_party['gstin_no'];
					$party_supply=$fetch_party['place_of_supply'];
				}
				$show_flag=0;
				if($dist_supply!='' && $party_supply!='' && $party_supply!=$dist_supply)
				{ 
					$show_flag=1; 
				}
				
				$pmode = $fetch_row_data['payment_mode'];
				$orderstatus ='Tax Invoice';
				$courier_facility='No';
				$final_amt_val=$cal_total_amt=$cgstamt = $sgstamt = $igstamt= $cash_amt = $cheque_amt=0;
				

				$tcsamt_val=0;
				$tcs_applicable ="No";
				$cal_total_amt=$total_pamt+$tcsamt_val;
				$final_amt_val=round($cal_total_amt);
				$round_off_amt=round($final_amt_val-$cal_total_amt,2);
				$pstatus="Pending";
				if($pmode=="Cash") {
					$cash_amt=$final_amt_val;
					$pstatus="Complete";
				}
				else if($pmode=="Cheque" || $pmode=="Online") {
					$cheque_amt=$final_amt_val;
					$pstatus="Complete";
				}
				
				$SendSequence=new SendSequence();
				$sd=$SendSequence->fetch_sequence($session_dist_ver,$orderstatus,$con);
				if($sd!='')
				{
					$processtxn=$processtxn+1;
					$m_txn_id=$fetch_row_data['transaction_id'];
					$transaction_id = substr(uniqid(rand(),1),0,7).'_'.uniqid().'_'.substr(rand(),1,3);
					$res = mysqli_query($con,"insert into tbl_party_transaction(transaction_id,transaction_date,transaction_time,transaction_bill_number, transaction_from, transaction_to, total_amount,payment_mode,payment_status,cash_amount,cheque_amount,final_amt,bill_type,round_off_amt, serial_no_bill, bill_date,party_gstin,generated_by,source,gst_configure,message_txn_id,bank_id,is_tcs,tcs_amount,bank_name,cheque_no, cheque_date)values('$transaction_id','$da','$scro','$sd','$client1','$pp_id1','$total_pamt','$pmode','$pstatus','$cash_amt','$cheque_amt','$final_amt_val','$orderstatus','$round_off_amt','No','$msg_date','$gstin_no','$session_dist_ver','','$dist_gst_config','$m_txn_id','$cheq_bank_id','$tcs_applicable','$tcsamt_val','$bank_name','$cheque_no','$cheque_date')"); 
					if($res)
					{
						if($fetch_row_data["gst_invoice_type"]=="Inclusive") 
						{
							$final_temp=(100+$pro_gst_perc)/100;
							$temp_31=($total_pamt)/$final_temp;
							$temp_2=$temp_31*($pro_gst_perc/100); //gst
						}
						else 
						{
							$temp_31=$total_pamt*$pro_gst_perc;
							$temp_2=$temp_31/100;
						}
						if($show_flag==0)
							$cgstamt = $sgstamt = round($temp_2/2,2);
						else
							$igstamt=round($temp_2,2);
						$pur_total_amt =round(($ordquantiy*$proprice),2);
						$pur_taxable_amt = round(($ordquantiy*$proprice)-$temp_2,2);
						
						$query2=mysqli_query($con,"INSERT INTO tbl_party_transaction_detail(transaction_id,product_id,product_name,quantity, CGST_amount, SGST_amount,product_price,discount_type,discount_percentage,product_disc,IGST_amount,gst_perc,product_total_amt,taxable_amount)VALUES('$transaction_id','$prodid','$prodname','$ordquantiy','$cgstamt','$sgstamt','$proprice','','','0','$igstamt','$pro_gst_perc','$pur_total_amt','$pur_taxable_amt')"); 
					}

					if($res && $query2)
					{
						$res_stock_up = mysqli_query($con,"SELECT quantity FROM  tbl_user_stock where date ='$da' and user_id='$client1' and product_id='$prodid' ORDER BY `date` DESC LIMIT 1");
						if(mysqli_num_rows($res_stock_up)>0)
						{
							$row_stock =  mysqli_fetch_assoc($res_stock_up);
							$stock_quantity=$row_stock['quantity'];
							$temp_quantity=round($stock_quantity-$ordquantiy,2);
							$uq=mysqli_query($con,"UPDATE tbl_user_stock SET quantity='$temp_quantity' where date ='$da' and user_id='$client1' and product_id='$prodid'");	
						}
						else
						{
							$res_stock1 = mysqli_query($con,"SELECT quantity FROM tbl_user_stock where date <='$da' and user_id='$client1' and product_id='$prodid' ORDER BY `date` DESC LIMIT 1");
							$row_stock1 =  mysqli_fetch_assoc($res_stock1);
							if(mysqli_num_rows($res_stock1)>0)
							{
								$stock_quantity=$row_stock1['quantity'];
								$temp_quantity=round($stock_quantity-$ordquantiy,2);
								$stock_insert=mysqli_query($con,"insert into tbl_user_stock(user_id,product_id,opening_stock,quantity,date)values('$client1','$prodid','$stock_quantity','$temp_quantity','$da')");
							}
						}

						if($pmode=='Online' || $pmode=="Wallet")
						{
							$res_check = mysqli_query($con,"SELECT * FROM  tbl_distributor_bank_collection where distributor_id='$session_dist_ver' and date='$da' AND bank_id='$cheq_bank_id'");
							if(mysqli_num_rows($res_check)>0)
							{
								$uq_1=mysqli_query($con,"update tbl_distributor_bank_collection SET closing_amt=round(closing_amt+'$final_amt_val',2) where distributor_id='$session_dist_ver' and date='$da' AND bank_id='$cheq_bank_id'");
							}
							else
							{
								$res_check_2nd = mysqli_query($con,"SELECT * FROM  tbl_distributor_bank_collection where distributor_id='$session_dist_ver' and date<'$da' AND bank_id='$cheq_bank_id' ORDER BY date DESC LIMIT 1");
								if(mysqli_num_rows($res_check_2nd)>0)
								{
									$rows_res_check = mysqli_fetch_assoc($res_check_2nd);
									$total_amount = round($rows_res_check['closing_amt']+$final_amt_val,2);
									$query1 = mysqli_query($con,"INSERT INTO tbl_distributor_bank_collection(distributor_id, bank_id, opening_amt, closing_amt,date) VALUES ('$session_dist_ver','$cheq_bank_id',".$rows_res_check['closing_amt'].",'$total_amount','$da')");
								}
								else
								{
									$query1 = mysqli_query($con,"INSERT INTO tbl_distributor_bank_collection(distributor_id, bank_id, opening_amt, closing_amt,date) VALUES ('$session_dist_ver','$cheq_bank_id','0','$final_amt_val','$da')");
								}
							}
						}
					
						$clear_cart=mysqli_query($con,"update tbl_autofill_retailer_message_detail set txn_status='Complete', complete_date='$da',complete_time='$scro' WHERE distributor_id='$session_dist_ver' AND message_id='$dist_txn_m_id'");
					}
				}	
			}
		}
	}

	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Bill Found' where job_name='Autorefill FSE Bill Generation'");
	$user_mail_body="
	<p>Team,<br><br style='font-size:14px;'>Autorefill FSE Bill Generation Cron Successfully Executed!!</p><br><br>
	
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

	$subject = "BTHAWK - Autorefill FSE Bill Generation"; 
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
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Bill Found' where job_name='Autorefill FSE Bill Generation'");
}
?>                   