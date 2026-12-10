<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$cdate2  = date("Y-m-d");
$cdate =$cdate2." ".date("h:i:s");
include("../client_bill_sequence.php");
$bill_cart_total=mysqli_query($con,"SELECT * FROM tbl_bill_generation_process_support WHERE status='Pending' group by request_id");
$utxnid=mysqli_num_rows($bill_cart_total);
$processtxn=0;
$bill_cart_detail=mysqli_query($con,"SELECT * FROM tbl_bill_generation_process_support WHERE status='Pending' group by request_id limit 400");
if(mysqli_num_rows($bill_cart_detail)>0)
{
	while($fetch_row_data=mysqli_fetch_assoc($bill_cart_detail))
	{
		date_default_timezone_set('Asia/Calcutta');
		$scro = date("H:i:s");
		$da  = date("Y-m-d");
		$scri =$da." ".$scro;
		$session_dist_ver=$fetch_row_data['distributor_id'];
		$req_id=$fetch_row_data['request_id'];
		$dist_gst_config=$fetch_row_data['tax_type'];
		$final_bill_amt=0;
		$req_cart_detail=mysqli_query($con,"SELECT * FROM tbl_bill_generation_process_support WHERE distributor_id='$session_dist_ver' and status='Pending' and request_id='$req_id'");
		if(mysqli_num_rows($req_cart_detail)>0)
		{
			while($fetch_pro=mysqli_fetch_assoc($req_cart_detail))
			{
				$pro_id=$fetch_pro['product_id'];
				$result_stock = mysqli_query($con, "select product_price,maintain_inventory,product_id,CGST,SGST,product_name,stock_quantity,cess_percentage from tbl_product where distributor_id='$session_dist_ver' and product_id='$pro_id'");
				$fetch_product11 = mysqli_fetch_array($result_stock);
				$proprice=$fetch_product11['product_price'];
				$ordquantiy= round($fetch_pro['amount']/$proprice,2);
				$not_allow_flag=0;
				if($fetch_product11['maintain_inventory']=='Yes')
				{
					if($fetch_product11['stock_quantity']<$ordquantiy)
					{
						$not_allow_flag=1;
					}
				}
				if($not_allow_flag==0)
				{
					$total_pamt=$fetch_pro['amount'];
					$cessamt = $discamt=0;
					if ($dist_gst_config == "Inclusive") {
						$tgst = $fetch_product11['CGST'] + $fetch_product11['SGST'];
						$final_temp = (100 + $fetch_product11['CGST'] + $fetch_product11['SGST'] + $fetch_product11['cess_percentage']);
						$temp_31 = ($total_pamt - $discamt) / $final_temp;
						$temp_2 =round(($temp_31 * $tgst),2); //gst
						$cess_temp_amt = (($total_pamt - $discamt) * $fetch_product11['cess_percentage']) / $final_temp;
					} else {
						$temp_31 = ($total_pamt - $discamt) * ($fetch_product11['CGST'] + $fetch_product11['SGST']);
						$temp_2 = round($temp_31 / 100,2);
						$cess_temp_amt = (($total_pamt - $discamt) * $fetch_product11['cess_percentage']) / 100;
					}
					$cessamt = round($cess_temp_amt, 2);
					if ($dist_gst_config == "Inclusive") {
						$final_bill_amt = $final_bill_amt + $total_pamt;
					} else {
						$final_bill_amt = $final_bill_amt + $total_pamt + $temp_2 + $cessamt;
					}
					$result_stock_update = mysqli_query($con, "update tbl_bill_generation_process_support set gst_amt='$temp_2',cess_amt='$cessamt' where distributor_id='$session_dist_ver' and product_id='$pro_id' and request_id='$req_id'");
				}
			}
		}
		
		if($not_allow_flag==0)
		{
			$msg_date=$fetch_row_data['bill_date'];
			$check_author = mysqli_query($con,"select place_of_supply,distributor_gst_configure,dsr_requirement,lcharges_configuration from tbl_distributor where distributor_id='$session_dist_ver'");
			while($row_data = mysqli_fetch_array($check_author))
			{
				$dist_supply=$row_data['place_of_supply'];
				$actual_dsr_requirement=$row_data['dsr_requirement'];
			}
			$pmode = $fetch_row_data['payment_mode'];
			$pp_id1=$fetch_row_data['party_id'];
			$party_supply='';
			$search_partyselect=mysqli_query($con,"select tbl_party_user.user_id,tbl_party.party_id,tbl_party.gstin_no,tbl_party.place_of_supply from tbl_party,tbl_party_user where tbl_party.party_id = tbl_party_user.party_id and  tbl_party.distributor_id='$session_dist_ver' and tbl_party.party_id='$pp_id1' limit 1");
			if(mysqli_num_rows($search_partyselect)>0)
			{
				while($fetch_party=mysqli_fetch_array($search_partyselect))
				{
					$fse_id=$fetch_party['user_id'];
					$pp_id1=$fetch_party['party_id'];
					$gstin_no=$fetch_party['gstin_no'];
					$party_supply=$fetch_party['place_of_supply'];
				}
			}
			/*else if($fetch_row_data['party_name']!='')
			{
				$check_fse_list = mysqli_query($con,"select user_id from tbl_user where distributor_id='$session_dist_ver' limit 1");
				$row_fse = mysqli_fetch_array($check_fse_list);
				$fse_id=$row_fse['user_id'];
				$result = mysqli_query($con,"select party_id,gstin_no,place_of_supply from tbl_party where party_name like '%".$fetch_row_data['party_name']."%' and distributor_id='$session_dist_ver' limit 1");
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
					$insert_party=mysqli_query($con,"INSERT INTO tbl_party(party_name,distributor_id,group_name,place_of_supply, state_name,tb_insertdatetime, status,country,currancy) VALUES ('".$fetch_row_data['party_name']."','$session_dist_ver','Sundry Debtors','$dist_supply','$dist_supply','$cdate2','Active','India','INR');");
					$pp_id1 = mysqli_insert_id($con);
					$query11 = mysqli_query($con,"insert into tbl_party_user(party_id,user_id,insert_date)values('$pp_id1','$fse_id','$cdate2')");
				}
			}*/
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
			
			$orderstatus ='Tax Invoice';
			$final_amt_val=round($final_bill_amt);
			$round_off_amt=round($final_amt_val-$final_bill_amt,2);
			$final_amt=round(($final_bill_amt),2);
			
			if($pmode=='Cash')
				$cash_amt=$final_amt_val;
			else
				$cheque_amt=$final_amt_val;
			$pstatus="Complete";
			$SendSequence=new SendSequence();
			$sd=$SendSequence->fetch_sequence($session_dist_ver,$orderstatus,$con);
			if($sd!='')
			{
				$processtxn=$processtxn+1;
				$transaction_id = substr(uniqid(rand(),1),0,7).'_'.uniqid().'_'.substr(rand(),1,3);
				$res = mysqli_query($con,"insert into tbl_party_transaction(transaction_id,transaction_date,transaction_time,transaction_bill_number, transaction_from, transaction_to, total_amount,payment_mode,payment_status,cash_amount,cheque_amount,final_amt,bill_type,round_off_amt, serial_no_bill, bill_date, party_gstin, generated_by,source,gst_configure,message_txn_id,bank_id,is_tcs,tcs_amount)values('$transaction_id','$msg_date','$scro','$sd','$fse_id','$pp_id1','$final_amt','$pmode','$pstatus','$cash_amt','$cheque_amt','$final_amt_val','$orderstatus','$round_off_amt','No','$msg_date','$gstin_no','$session_dist_ver','Web','$dist_gst_config','$req_id','','No','0')"); 	
				if($res)
				{
					$req_cart_detail_check=mysqli_query($con,"SELECT * FROM tbl_bill_generation_process_support WHERE distributor_id='$session_dist_ver' and status='Pending' and request_id='$req_id'");
					if(mysqli_num_rows($req_cart_detail_check)>0)
					{
						while($fetch_pro=mysqli_fetch_assoc($req_cart_detail_check))
						{
							$pro_id=$fetch_pro['product_id'];
							$result_stock = mysqli_query($con, "select product_price,maintain_inventory,product_id,CGST,SGST,product_name,stock_quantity,cess_percentage from tbl_product where distributor_id='$session_dist_ver' and product_id='$pro_id'");
							$fetch_product11 = mysqli_fetch_array($result_stock);
							$proprice=$fetch_product11['product_price'];
							$prodname=$fetch_product11['product_name'];
							$pro_gst_perc = $fetch_product11['CGST']+$fetch_product11['SGST'];
							$proprice=$fetch_product11['product_price'];
							$ordquantiy= round($fetch_pro['amount']/$proprice,2);
							$temp_2=$fetch_pro['gst_amt'];
							$cessamt=$fetch_pro['cess_amt'];
							$cgstamt=$sgstamt=$igstamt=0;
							if($show_flag==0)
							{
								$cgstamt=$sgstamt=round($temp_2/2,2);
							}
							else
							{
								$igstamt=round($temp_2,2);
							}
							$total_pamt=$ordquantiy*$proprice;
							if ($dist_gst_config == "Inclusive") {
								$pur_total_amt = round($total_pamt, 2);
								$pur_taxable_amt = round($total_pamt - $cgstamt - $sgstamt - $igstamt - $cessamt, 2);
							} else {
								$pur_total_amt = round($total_pamt + ($cessamt + $cgstamt + $sgstamt + $igstamt), 2);
								$pur_taxable_amt = round($total_pamt, 2);
							}
							
							$query2=mysqli_query($con,"INSERT INTO tbl_party_transaction_detail(transaction_id,product_id,product_name,quantity, CGST_amount, SGST_amount,product_price,discount_type,discount_percentage,product_disc,IGST_amount,gst_perc,product_total_amt,taxable_amount)VALUES('$transaction_id','$pro_id','$prodname','$ordquantiy','$cgstamt','$sgstamt','$proprice','','','0','$igstamt','$pro_gst_perc','$pur_total_amt','$pur_taxable_amt')");

							if($fetch_product11['maintain_inventory']=="Yes")
							{
								$res_stock = mysqli_query($con,"SELECT * FROM tbl_distributor_stock where date ='$msg_date' and distributor_id='$session_dist_ver' and product_id='$pro_id' ORDER BY `date` DESC LIMIT 1");
								if(mysqli_num_rows($res_stock)>0)
								{
									$row_stock =  mysqli_fetch_assoc($res_stock);
									$stock_quantity=$row_stock['closing_stock'];
									$temp_quantity=round($stock_quantity-$ordquantiy,2);
									$uq=mysqli_query($con,"UPDATE tbl_distributor_stock SET closing_stock='$temp_quantity',time='$scro' where date ='$msg_date' and distributor_id='$session_dist_ver' and product_id='$pro_id'");
									$uq_1=mysqli_query($con,"UPDATE tbl_distributor_stock SET closing_stock=round(closing_stock-'$ordquantiy',2),time='$scro',opening_stock=round(opening_stock-'$ordquantiy',2) where date >'$msg_date' and distributor_id='$session_dist_ver' and product_id='$pro_id'");
									$uq_2=mysqli_query($con,"UPDATE tbl_product SET stock_quantity=round(stock_quantity-'$ordquantiy',2),tb_updatedatetime='$scri' where product_id='$pro_id' and distributor_id='$session_dist_ver'");
								}
								else
								{
									$res_stock1 = mysqli_query($con,"SELECT * FROM  tbl_distributor_stock where date <'$msg_date' and distributor_id='$session_dist_ver' and product_id='$pro_id' ORDER BY `date` DESC LIMIT 1");
									if(mysqli_num_rows($res_stock1)>0)
									{
										$row_stock1 =  mysqli_fetch_assoc($res_stock1);
										$stock_quantity=$row_stock1['closing_stock'];
										$temp_quantity=round($stock_quantity-$ordquantiy,2);
										$stock_insert=mysqli_query($con,"insert into tbl_distributor_stock(distributor_id,product_id,opening_stock, closing_stock, date, time)values('$session_dist_ver','$pro_id','$stock_quantity','$temp_quantity','$msg_date','$scro')");
										$uq_1=mysqli_query($con,"UPDATE tbl_distributor_stock SET closing_stock=round(closing_stock-'$ordquantiy',2),time='$scro',opening_stock=round(opening_stock-'$ordquantiy',2) where date >'$msg_date' and distributor_id='$session_dist_ver' and product_id='$pro_id'");
										$uq_2=mysqli_query($con,"UPDATE tbl_product SET stock_quantity=round(stock_quantity-'$ordquantiy',2),tb_updatedatetime='$scri' where product_id='$pro_id' and distributor_id='$session_dist_ver'");
									}
								}
							}
						}
					}
				}

				if($res && $query2)
				{
					if($actual_dsr_requirement=="Yes")
					{
						if($pmode=='Cash')
						{
							$res_check1st = mysqli_query($con,"SELECT * FROM  tbl_distributor_cash_collection where distributor_id='$session_dist_ver'");
							if(mysqli_num_rows($res_check1st)>0)
							{
								$res_check = mysqli_query($con,"SELECT * FROM  tbl_distributor_cash_collection where distributor_id='$session_dist_ver' and date='$msg_date'");
								if(mysqli_num_rows($res_check)>0)
								{
									$uq_1=mysqli_query($con,"update tbl_distributor_cash_collection SET opening_amt=round(opening_amt+'$final_amt_val',2), closing_amt= round(closing_amt+'$final_amt_val',2) where distributor_id='$session_dist_ver' and date>'$msg_date'");
									$uq_1=mysqli_query($con,"update tbl_distributor_cash_collection SET closing_amt=round(closing_amt+'$final_amt_val',2) where distributor_id='$session_dist_ver' and date='$msg_date'");
								}
								else
								{
									$res_check_2nd = mysqli_query($con,"SELECT * FROM  tbl_distributor_cash_collection where  distributor_id='$session_dist_ver' and date<'$msg_date' ORDER BY date DESC LIMIT 1");
									if(mysqli_num_rows($res_check_2nd)>0)
									{
										$rows_res_check = mysqli_fetch_assoc($res_check_2nd);
										$total_amount = round($rows_res_check['closing_amt']+$final_amt_val,2);
										$query1 = mysqli_query($con,"INSERT INTO tbl_distributor_cash_collection(distributor_id, opening_amt,closing_amt,date) VALUES ('$session_dist_ver',".$rows_res_check['closing_amt'].",'$total_amount','$msg_date')");
										
										$uq_1=mysqli_query($con,"update tbl_distributor_cash_collection SET opening_amt=round(opening_amt+'$final_amt_val',2), closing_amt= round(closing_amt+'$final_amt_val',2) where distributor_id='$session_dist_ver' and date>'$msg_date'");

									}else{
										$query1 = mysqli_query($con,"INSERT INTO tbl_distributor_cash_collection(distributor_id, opening_amt,closing_amt,date) VALUES ('$session_dist_ver','0','$final_amt_val','$msg_date')");
										
										$uq_1=mysqli_query($con,"update tbl_distributor_cash_collection SET opening_amt=round(opening_amt+'$final_amt_val',2),closing_amt= round(closing_amt+'$final_amt_val',2) where distributor_id='$session_dist_ver' and date>'$msg_date'");
									}
								}
							}else{
								$query1 = mysqli_query($con,"INSERT INTO tbl_distributor_cash_collection(distributor_id, opening_amt,closing_amt,date) VALUES ('$session_dist_ver','0','$final_amt_val','$msg_date')");
							}
						}
					}
					$clear_cart=mysqli_query($con,"update tbl_bill_generation_process_support set status='Complete' WHERE distributor_id='$session_dist_ver' and status='Pending' and request_id='$req_id'");
				}
			}	
		}
	}
}
if($processtxn>0)
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Bill Found' where job_name='Bill Request Process'");
	$user_mail_body="
	<p>Team,<br><br style='font-size:14px;'>Request for Bill Generation Cron Successfully Executed!!</p><br><br>
	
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

	$subject = "BTHAWK - Request For Bill Generation"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	//$headers .= 'Cc: dy@bthawk.com' . "\r\n"; 
	 //$headers .= 'Bcc: shilpa@bthawk.com' . "\r\n"; 
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}

}
else
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Bill Found' where job_name='Bill Request Process'");
}
?>                   