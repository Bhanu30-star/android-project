<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$cdate2  = date("Y-m-d");
$cdate =$cdate2." ".date("h:i:s");
include("../client_bill_sequence.php");
$bill_cart_total=mysqli_query($con,"SELECT * FROM tbl_autofill_retailer_message_detail WHERE status='Pending' and txn_status='Pending' and operator_detail='Digital Transfer' and user_id>0");
$utxnid=mysqli_num_rows($bill_cart_total);
$processtxn=0;
$tcs_tds_percentage=0;
$select_tcstds = mysqli_query($con,"select * from tbl_bthawk_tcs_tds_details");
if(mysqli_num_rows($select_tcstds)>0)
{
	$fetch_tcstds=mysqli_fetch_array($select_tcstds);
	$tcs_tds_percentage=round($fetch_tcstds['value']/100,4);
}
$bill_cart_detail=mysqli_query($con,"SELECT * FROM tbl_autofill_retailer_message_detail WHERE status='Pending' and txn_status='Pending' and operator_detail='Digital Transfer' and user_id>0 limit 600");
if(mysqli_num_rows($bill_cart_detail)>0)
{
	while($fetch_row_data=mysqli_fetch_assoc($bill_cart_detail))
	{
		$session_dist_ver=$fetch_row_data['distributor_id'];
		date_default_timezone_set('Asia/Calcutta');
		$scro = date("H:i:s");
		$da  = date("Y-m-d");
		$scri =$da." ".$scro;
		$productcategory='LAPU BALANCE';
		$result_stock = mysqli_query($con, "select product_price,maintain_inventory,product_id,CGST,SGST,product_name,stock_quantity from tbl_product where distributor_id='$session_dist_ver' and product_category='$productcategory'");
		$fetch_product11 = mysqli_fetch_array($result_stock);
		$proprice=$fetch_product11['product_price'];
		$ordquantiy= round($fetch_row_data['amount']/$proprice,2);
		if($fetch_product11['stock_quantity']>=$ordquantiy)
		{
			$total_pamt=$fetch_row_data['amount'];
			$final_temp=(100+$fetch_product11['CGST']+$fetch_product11['SGST'])/100;
			$processtxn=$processtxn+1;
			$cart_party=$fetch_row_data['party_phone'];
			$fse_id=$fetch_row_data['user_id'];
			$msg_date=$fetch_row_data['message_date'];
			$dist_txn_m_id=$fetch_row_data['message_id'];
			$tds_applicable='';
			$check_author = mysqli_query($con,"select place_of_supply,distributor_gst_configure,dsr_requirement,lcharges_configuration from tbl_distributor where distributor_id='$session_dist_ver'");
			while($row_data = mysqli_fetch_array($check_author))
			{
				$dist_supply=$row_data['place_of_supply'];
				$dist_gst_config=$row_data['distributor_gst_configure'];
				$actual_dsr_requirement=$row_data['dsr_requirement'];
				$dist_lcharges_configure=$row_data['lcharges_configuration'];
				if($actual_dsr_requirement=="Yes")
				{
					$res_bank = mysqli_query($con, "SELECT bank_master_id FROM `tbl_distributor_bank_master` WHERE distributor_id='$session_dist_ver' AND status='Active' and type='Primary'");
					$fetch_bank = mysqli_fetch_array($res_bank);
					$cheq_bank_id=$fetch_bank['bank_master_id'];
				}
			}
			$party_supply='';
			$search_partyselect=mysqli_query($con,"select tbl_party_user.user_id,tbl_party.party_id,tbl_party.gstin_no,tbl_party.place_of_supply, tbl_party.tcs_applicable from tbl_party,tbl_party_user where tbl_party.party_id = tbl_party_user.party_id and  tbl_party.distributor_id='$session_dist_ver' and tbl_party.party_phone like '%".$cart_party."%' and tbl_party_user.user_id='$fse_id' limit 1");
			if(mysqli_num_rows($search_partyselect)>0)
			{
				while($fetch_party=mysqli_fetch_array($search_partyselect))
				{
					$pp_id1=$fetch_party['party_id'];
					$gstin_no=$fetch_party['gstin_no'];
					$party_supply=$fetch_party['place_of_supply'];
					$tds_applicable=$fetch_party['tcs_applicable'];
				}
			}
			else
			{
				$result = mysqli_query($con,"select party_id,gstin_no,place_of_supply from tbl_party where party_phone like '%".$cart_party."%' and distributor_id='$session_dist_ver' limit 1");
				if(mysqli_num_rows($result)>0)
				{
					while($row_party = mysqli_fetch_array($result))
					{
						$pp_id1=$row_party['party_id'];
						$gstin_no=$row_party['gstin_no'];
						$party_supply=$row_party['place_of_supply'];
						$query11 = mysqli_query($con,"insert into tbl_party_user(party_id,user_id,insert_date)values('$pp_id1','$fse_id','$cdate2')");
					}
				}
				else
				{
					$insert_party=mysqli_query($con,"INSERT INTO tbl_party(party_name,party_phone,distributor_id,group_name,place_of_supply, state_name,tb_insertdatetime, status,country,currancy) VALUES ('$cart_party','$cart_party','$session_dist_ver','Sundry Debtors','$dist_supply','$dist_supply','$cdate2','Active','India','INR');");
					$pp_id1 = mysqli_insert_id($con);
					$query11 = mysqli_query($con,"insert into tbl_party_user(party_id,user_id,insert_date)values('$pp_id1','$fse_id','$cdate2')");
				}
			}
			$show_flag=0;
			if($dist_supply=='' || $party_supply=='')
			{ 
				$show_flag=0; 
			} 
			else
			{ 
				if($party_supply==$dist_supply)
					$show_flag=0;
				else
					$show_flag=1;
			} 
			$pmode = 'Online';
			$orderstatus ='Tax Invoice';
			$courier_facility='No';
			$labouramt=$freightamt=$otherexpamt=$amount=$final_amt=$disc_amt =0;
			$temp_31=($total_pamt)/$final_temp;
			$temp_2=($total_pamt)-$temp_31;
			$cgstamt = $sgstamt = $igstamt= $cash_amt=0;
			if($show_flag==0)
				$cgstamt = $sgstamt = round($temp_2/2,2);
			else
				$igstamt=round($temp_2,2);

			$tcsamt_val=0;
			$tcs_applicable ="No";
			if($tds_applicable=='Yes') 
			{
				$tcs_applicable ="Yes";
				$tcsamt_val=round($total_pamt*$tcs_tds_percentage,2);
			}
			$cal_total_amt=$total_pamt+$tcsamt_val;
			$final_amt_val=round($cal_total_amt);
			$round_off_amt=round($final_amt_val-$cal_total_amt,2);
			$final_amt=round(($cal_total_amt),2);
			$cheque_amt=$final_amt;
			$pstatus="Complete";
			$SendSequence=new SendSequence();
			$sd=$SendSequence->fetch_sequence($session_dist_ver,$orderstatus,$con);
			if($sd!='')
			{
				$m_txn_id=$fetch_row_data['transaction_id'];
				$transaction_id = substr(uniqid(rand(),1),0,7).'_'.uniqid().'_'.substr(rand(),1,3);
				$res = mysqli_query($con,"insert into tbl_party_transaction(transaction_id,transaction_date,transaction_time,transaction_bill_number, transaction_from, transaction_to, total_amount,payment_mode,payment_status,cash_amount,cheque_amount,final_amt,bill_type,round_off_amt, serial_no_bill, bill_date,party_gstin,generated_by,source,gst_configure,message_txn_id,bank_id,is_tcs,tcs_amount)values('$transaction_id','$da','$scro','$sd','$fse_id','$pp_id1','$final_amt_val','$pmode','$pstatus','$cash_amt','$cheque_amt','$final_amt_val','$orderstatus','$round_off_amt','No','$msg_date','$gstin_no','$session_dist_ver','Web','$dist_gst_config','$m_txn_id','$cheq_bank_id','$tcs_applicable','$tcsamt_val')"); 	
				if($res)
				{
					$prodid=$fetch_product11['product_id'];
					$prodname=$fetch_product11['product_name'];
					$pro_gst_perc = $fetch_product11['CGST']+$fetch_product11['SGST'];
					$pur_total_amt =round(($ordquantiy*$proprice),2);
					$pur_taxable_amt = round(($ordquantiy*$proprice)-$temp_2,2);
					$query2=mysqli_query($con,"INSERT INTO tbl_party_transaction_detail(transaction_id,product_id,product_name,quantity, CGST_amount, SGST_amount,product_price,discount_type,discount_percentage,product_disc,IGST_amount,gst_perc,product_total_amt,taxable_amount)VALUES('$transaction_id','$prodid','$prodname','$ordquantiy','$cgstamt','$sgstamt','$proprice','','','0','$igstamt','$pro_gst_perc','$pur_total_amt','$pur_taxable_amt')"); 
				}

				if($res && $query2)
				{
					$res_stock = mysqli_query($con,"SELECT * FROM tbl_distributor_stock where date ='$da' and distributor_id='$session_dist_ver' and product_id='$prodid' ORDER BY `date` DESC LIMIT 1");
					if(mysqli_num_rows($res_stock)>0)
					{
						$row_stock =  mysqli_fetch_assoc($res_stock);
						$stock_quantity=$row_stock['closing_stock'];
						$temp_quantity=round($stock_quantity-$ordquantiy,2);
						$maintain_inventory=$fetch_product11['maintain_inventory'];
						if($maintain_inventory!="No"){
							$uq=mysqli_query($con,"UPDATE tbl_distributor_stock SET closing_stock='$temp_quantity',time='$scro' where date ='$da' and distributor_id='$session_dist_ver' and product_id='$prodid'");
							$uq1=mysqli_query($con,"UPDATE tbl_product SET stock_quantity='$temp_quantity',tb_updatedatetime='$scri' where product_id='$prodid' and distributor_id='$session_dist_ver'");
						}
					}
					else
					{
						$res_stock1 = mysqli_query($con,"SELECT * FROM  tbl_distributor_stock where date <='$da' and distributor_id='$session_dist_ver' and product_id='$prodid' ORDER BY `date` DESC LIMIT 1");
						if(mysqli_num_rows($res_stock1)>0)
						{
							$row_stock1 =  mysqli_fetch_assoc($res_stock1);
							$stock_quantity=$row_stock1['closing_stock'];
							$temp_quantity=round($stock_quantity-$ordquantiy,2);
							if($maintain_inventory!="No"){
								$stock_insert=mysqli_query($con,"insert into tbl_distributor_stock(distributor_id,product_id,opening_stock,closing_stock,date,time)values('$session_dist_ver','$prodid','$stock_quantity','$temp_quantity','$da','$scro')");
								$uq1=mysqli_query($con,"UPDATE tbl_product SET stock_quantity='$temp_quantity',tb_updatedatetime='$scri' where product_id='$prodid' and distributor_id='$session_dist_ver'");
							}
						}
					}

					if($actual_dsr_requirement=="Yes")
					{
						if($pmode=='Online')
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
					}
					$clear_cart=mysqli_query($con,"update tbl_autofill_retailer_message_detail set status='Bill',txn_status='Complete', complete_date='$da',complete_time='$scro',product_price_val='$proprice' WHERE distributor_id='$session_dist_ver' AND message_id='$dist_txn_m_id'");
				}
			}	
		}
	}

	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Bill Found' where job_name='Digital Transfer Cron'");
	$user_mail_body="
	<p>Team,<br><br style='font-size:14px;'>Digital Transfer Bill Generation Cron Successfully Executed!!</p><br><br>
	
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

	$subject = "BTHAWK - Digital Transfer Bill Generation"; 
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
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Bill Found' where job_name='Digital Transfer Cron'");
}
?>                   