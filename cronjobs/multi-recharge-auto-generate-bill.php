<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$cdate2  = date("Y-m-d");
$cdate =$cdate2." ".date("h:i:s");
include("../client_bill_sequence.php");
$bill_cart_total=mysqli_query($con,"SELECT * FROM tbl_retailer_multi_data_uploader WHERE status='Process' and valid_check='' and fse_id>0");
$utxnid=mysqli_num_rows($bill_cart_total);
$processtxn=0;
$bill_cart_detail=mysqli_query($con,"SELECT * FROM tbl_retailer_multi_data_uploader WHERE status='Process' and valid_check='' and fse_id>0 order by txn_date, msg_txn_id asc limit 250");
if(mysqli_num_rows($bill_cart_detail)>0)
{
	while($fetch_row_data=mysqli_fetch_assoc($bill_cart_detail))
	{
		$session_dist_ver=$fetch_row_data['distributor_id'];
		date_default_timezone_set('Asia/Calcutta');
		$scro = date("H:i:s");
		$da  = date("Y-m-d");
		$scri =$da." ".$scro;
		$productcategory='Multi Recharge';
		$result_stock = mysqli_query($con, "select product_id,CGST,SGST,product_name,stock_quantity from tbl_product where distributor_id='$session_dist_ver' and product_category='$productcategory'");
		$fetch_product11 = mysqli_fetch_array($result_stock);
		
		$ordquantiy= round($fetch_row_data['bill_qty'],2);
		$proprice= round($fetch_row_data['price'],5);
		$cheq_bank_id = $fetch_row_data['bank_id'];
		$pmode = $fetch_row_data['payment_mode'];
		$flag_check=0;
		if($pmode=='Online' && $cheq_bank_id==0)
		{
			$flag_check=1;
		}
		echo $fetch_product11['stock_quantity'];
		if($fetch_product11['stock_quantity']>=$ordquantiy && $flag_check==0)
		{
			$total_pamt=$fetch_row_data['bill_amt'];
			$processtxn=$processtxn+1;
			$pp_id1=$fetch_row_data['party_detail'];
			$fse_id=$fetch_row_data['fse_id'];
			$msg_date=$fetch_row_data['txn_date'];
			$dist_txn_m_id=$fetch_row_data['old_txn_id'];
			$poperator = $fetch_row_data['operator_detail'];
			$dist_gst_config=$fetch_row_data['billtype'];
			$prodisc=$fetch_row_data['pro_disc'];
			if($pro_disc=="")
				$pro_disc=0;
			$check_author = mysqli_query($con,"select place_of_supply,dsr_requirement from tbl_distributor where distributor_id='$session_dist_ver'");
			while($row_data = mysqli_fetch_array($check_author))
			{
				$dist_supply=$row_data['place_of_supply'];
				$actual_dsr_requirement=$row_data['dsr_requirement'];
			}
			
			$party_supply='';
			$search_partyselect=mysqli_query($con,"select gstin_no,place_of_supply from tbl_party where party_id ='$pp_id1' and distributor_id='$session_dist_ver'");
			if(mysqli_num_rows($search_partyselect)>0)
			{
				while($fetch_party=mysqli_fetch_array($search_partyselect))
				{
					$gstin_no=$fetch_party['gstin_no'];
					$party_supply=$fetch_party['place_of_supply'];
				}
			}
			else
			{
				$cart_party=$fetch_row_data['party_phone'];
				$insert_party=mysqli_query($con,"INSERT INTO tbl_party(party_name,party_phone,distributor_id,group_name,place_of_supply, state_name,tb_insertdatetime, status) VALUES ('$cart_party','$cart_party','$session_dist_ver','Sundry Debtors','$dist_supply','$dist_supply','$cdate2','Active');");
				$pp_id1 = mysqli_insert_id($con);
				$query11 = mysqli_query($con,"insert into tbl_party_user(party_id,user_id,insert_date)values('$pp_id1','$fse_id','$cdate2')");
				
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
			
			$orderstatus ='Tax Invoice';
			$courier_facility='No';
			$labouramt=$freightamt=$otherexpamt=$amount=$final_amt=$disc_amt =0;
			if($dist_gst_config=='Inclusive')
			{
				$final_temp=(100+$fetch_product11['CGST']+$fetch_product11['SGST'])/100;
				$temp_31=($total_pamt-$pro_disc)/$final_temp;
				$temp_2=($total_pamt-$pro_disc)-$temp_31;
				$cal_total_amt=round($total_pamt,2);
			}
			else
			{
				$temp_31=(($total_pamt-$pro_disc)*($fetch_product11['CGST']+$fetch_product11['SGST']));
				$temp_2=$temp_31/100;
				$cal_total_amt=round($total_pamt+$temp_2,2);
			}
			
			$cgstamt = $sgstamt = $igstamt=0;
			if($show_flag==0)
				$cgstamt = $sgstamt = round($temp_2/2,2);
			else
				$igstamt=round($temp_2,2);
			
			if($dist_gst_config=='Inclusive')
			{
				$final_amt_val=round($cal_total_amt-$pro_disc);
			}
			else
			{
				$final_amt_val=round($cal_total_amt-$pro_disc+$temp_2);
			}
			$round_off_amt=round($final_amt_val-$cal_total_amt,2);
			$pstatus="Complete";
			if($pmode=="Cash")
			{
				$cash_amt=$final_amt_val;
				$cheque_amt=0;
			}
			else if($pmode=="Online")
			{
				$cash_amt=0;
				$cheque_amt=$final_amt_val;
			}
			else
			{
				$pmode='Credit';
				$pstatus="Pending";
				$cheque_amt=$cash_amt=0;
			}
			
			$SendSequence=new SendSequence();
			$sd=$SendSequence->fetch_sequence($session_dist_ver,$orderstatus,$con);
			echo "hiiii";
			if($sd!='')
			{
				$m_txn_id=$fetch_row_data['msg_txn_id'];
				$transaction_id = substr(uniqid(rand(),1),0,7).'_'.uniqid().'_'.substr(rand(),1,3);
				echo "insert into tbl_party_transaction(transaction_id,transaction_date,transaction_time,transaction_bill_number, transaction_from,transaction_to,total_amount,payment_mode,payment_status,cash_amount,cheque_amount,final_amt,bill_type, round_off_amt,serial_no_bill,bill_date,party_gstin,generated_by,source,gst_configure,message_txn_id,bank_id,operator_detail,disc_amt)values('$transaction_id','$da','$scro','$sd','$fse_id','$pp_id1','$cal_total_amt','$pmode','$pstatus','$cash_amt','$cheque_amt','$final_amt_val','$orderstatus','$round_off_amt','No','$msg_date','$gstin_no','$session_dist_ver','Web','$dist_gst_config','$m_txn_id','$cheq_bank_id','$poperator','$pro_disc')";
				$res = mysqli_query($con,"insert into tbl_party_transaction(transaction_id,transaction_date,transaction_time,transaction_bill_number, transaction_from,transaction_to,total_amount,payment_mode,payment_status,cash_amount,cheque_amount,final_amt,bill_type, round_off_amt,serial_no_bill,bill_date,party_gstin,generated_by,source,gst_configure,message_txn_id,bank_id,operator_detail,disc_amt)values('$transaction_id','$da','$scro','$sd','$fse_id','$pp_id1','$cal_total_amt','$pmode','$pstatus','$cash_amt','$cheque_amt','$final_amt_val','$orderstatus','$round_off_amt','No','$msg_date','$gstin_no','$session_dist_ver','Web','$dist_gst_config','$m_txn_id','$cheq_bank_id','$poperator','$pro_disc')"); 
				$re = mysqli_insert_id($con);		
				$prodid=$fetch_product11['product_id'];
				$prodname=$fetch_product11['product_name'];
				$pro_gst_perc = $fetch_product11['CGST']+$fetch_product11['SGST'];
				
				if($dist_gst_config=='Inclusive')
				{
					$pur_total_amt =round(($ordquantiy*$proprice)-$pro_disc,2);
					$pur_taxable_amt = round(($ordquantiy*$proprice)-$pro_disc-$temp_2,2);
				}
				else
				{
					$pur_total_amt =round(($ordquantiy*$proprice)-$pro_disc+$temp_2,2);
					$pur_taxable_amt = round(($ordquantiy*$proprice)-$pro_disc,2);
				}
				
				$query2=mysqli_query($con,"INSERT INTO tbl_party_transaction_detail(transaction_id,product_id,product_name,quantity, CGST_amount,SGST_amount,product_price,discount_type,discount_percentage,product_disc,IGST_amount,gst_perc,product_total_amt,taxable_amount)VALUES('$transaction_id','$prodid','$prodname','$ordquantiy','$cgstamt','$sgstamt','$proprice','','','$pro_disc','$igstamt','$pro_gst_perc','$pur_total_amt','$pur_taxable_amt')"); 
				
				$res_stock = mysqli_query($con,"SELECT * FROM tbl_distributor_stock where date ='$da' and distributor_id='$session_dist_ver' and product_id='$prodid' ORDER BY `date` DESC LIMIT 1");
				if(mysqli_num_rows($res_stock)>0)
				{
					$row_stock =  mysqli_fetch_assoc($res_stock);
					$stock_quantity=$row_stock['closing_stock'];
					$temp_quantity=$stock_quantity-$ordquantiy;
					$uq=mysqli_query($con,"UPDATE tbl_distributor_stock SET closing_stock='$temp_quantity',time='$scro' where date ='$da' and distributor_id='$session_dist_ver' and product_id='$prodid'");
					$uq1=mysqli_query($con,"UPDATE tbl_product SET stock_quantity='$temp_quantity',tb_updatedatetime='$scri' where product_id='$prodid' and distributor_id='$session_dist_ver'");
				}
				else
				{
					$res_stock1 = mysqli_query($con,"SELECT * FROM  tbl_distributor_stock where date <='$da' and distributor_id='$session_dist_ver' and product_id='$prodid' ORDER BY `date` DESC LIMIT 1");
					if(mysqli_num_rows($res_stock1)>0)
					{
						$row_stock1 =  mysqli_fetch_assoc($res_stock1);
						$stock_quantity=$row_stock1['closing_stock'];
						$temp_quantity=$stock_quantity-$ordquantiy;
						$stock_insert=mysqli_query($con,"insert into tbl_distributor_stock(distributor_id,product_id,opening_stock,closing_stock,date,time)values('$session_dist_ver','$prodid','$stock_quantity','$temp_quantity','$da','$scro')");
						$uq1=mysqli_query($con,"UPDATE tbl_product SET stock_quantity='$temp_quantity',tb_updatedatetime='$scri' where product_id='$prodid' and distributor_id='$session_dist_ver'");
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
								$query1 = mysqli_query($con,"INSERT INTO tbl_distributor_bank_collection(distributor_id, bank_id, opening_amt,closing_amt,date) VALUES ('$session_dist_ver','$cheq_bank_id',".$rows_res_check['closing_amt'].",'$total_amount','$da')");
							}
							else
							{
								$query1 = mysqli_query($con,"INSERT INTO tbl_distributor_bank_collection(distributor_id, bank_id, opening_amt,closing_amt,date) VALUES ('$session_dist_ver','$cheq_bank_id','0','$final_amt_val','$da')");
							}
						}
					}
					else if($pmode=='Cash')
					{
						$res_check = mysqli_query($con,"SELECT * FROM  tbl_distributor_cash_collection where distributor_id='$session_dist_ver' and date='$da'");
						if(mysqli_num_rows($res_check)>0)
						{
							$uq_1=mysqli_query($con,"update tbl_distributor_cash_collection SET closing_amt=round(closing_amt+'$final_amt_val',2) where distributor_id='$session_dist_ver' and date='$da'");
						}
						else
						{
							$res_check_2nd = mysqli_query($con,"SELECT * FROM  tbl_distributor_cash_collection where distributor_id='$session_dist_ver' and date<'$da' ORDER BY date DESC LIMIT 1");
							if(mysqli_num_rows($res_check_2nd)>0)
							{
								$rows_res_check = mysqli_fetch_assoc($res_check_2nd);
								$total_amount = round($rows_res_check['closing_amt']+$final_amt_val,2);
								$query1 = mysqli_query($con,"INSERT INTO tbl_distributor_cash_collection(distributor_id, opening_amt, closing_amt,date) VALUES ('$session_dist_ver',".$rows_res_check['closing_amt'].",'$total_amount','$da')");
							}
							else
							{
								$query1 = mysqli_query($con,"INSERT INTO tbl_distributor_cash_collection(distributor_id, opening_amt, closing_amt,date) VALUES ('$session_dist_ver','0','$final_amt_val','$da')");
							}
						}
					}
					else
					{
						$res_check = mysqli_query($con,"SELECT * FROM tbl_sale_party_balance where distributor_id='$session_dist_ver' and date='$da' and party_id='$pp_id1'");
						if(mysqli_num_rows($res_check)>0)
						{
							$uq_1=mysqli_query($con,"update tbl_sale_party_balance SET closing_amount=round(closing_amount+'$final_amt_val',2) where distributor_id='$session_dist_ver' and date='$da' and party_id='$pp_id1'");
						}
						else
						{
							$res_check_2nd = mysqli_query($con,"SELECT * FROM tbl_sale_party_balance where distributor_id='$session_dist_ver' and date<'$da' and party_id='$pp_id1' ORDER BY date DESC LIMIT 1");
							if(mysqli_num_rows($res_check_2nd)>0)
							{
								$rows_res_check = mysqli_fetch_assoc($res_check_2nd);
								$total_amount = round($rows_res_check['closing_amount']+$final_amt_val,2);
								$query1 = mysqli_query($con,"INSERT INTO tbl_sale_party_balance(distributor_id, opening_amount, closing_amount,date,party_id) VALUES ('$session_dist_ver',".$rows_res_check['closing_amt'].",'$total_amount','$da','$pp_id1')");
							}
							else
							{
								$query1 = mysqli_query($con,"INSERT INTO tbl_sale_party_balance(distributor_id, opening_amount, closing_amount,date,party_id) VALUES ('$session_dist_ver','0','$final_amt_val','$da','$pp_id1')");
							}
						}
					}
				}
			}
			
			$clear_cart=mysqli_query($con,"update tbl_retailer_multi_data_uploader set status='Complete', complete_date='$da',complete_time='$scro' WHERE distributor_id='$session_dist_ver' AND old_txn_id='$dist_txn_m_id'");
		}
		else
		{
			break;
		}
	}
	if($processtxn>0) {
		$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Bill Found' where job_name='Multi Recharge Cron'");
		$user_mail_body="
		<p>Team,<br><br style='font-size:14px;'>Multi Recharge Bill Generation Cron Successfully Executed!!</p><br><br>
		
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

		$subject = "BTHAWK - Multi Recharge Bill Generation"; 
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
}
else
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Bill Found' where job_name='Multi Recharge Cron'");
}
?>                   