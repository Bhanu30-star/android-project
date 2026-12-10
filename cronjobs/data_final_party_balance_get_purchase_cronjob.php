<?php
ob_start();
error_reporting(0);
include("../connect.php"); 
date_default_timezone_set('Asia/Calcutta');
$scri=date('H:i:sa');
$current_scro  = date("Y-m-d").' '.date("H:i:s");
$current_fy_check  = date("Y-m-d");
if(date("m")>3)
	$current_fy_check=date('Y-04-01', strtotime($current_fy_check));
else
{
	$current_fy_check  = (date("Y")-1).'-01-01';
	$current_fy_check=date('Y-04-01', strtotime($current_fy_check));
}
$num_rows=0;
$c=1;
$tk=0;
$mail_body=''; 
$res_update = mysqli_query($con,"truncate tbl_purchase_party_balance_ledger");
$res_fetch_party_update=mysqli_query($con,"select distributor_id from tbl_distributor where status ='Active' and next_renew_date >='2024-03-27' and distributor_id in (select distributor_id from tbl_party_ledger where status='Pending') limit 1");
if(mysqli_num_rows($res_fetch_party_update)>0)
{     
	$fetch_dist_update=mysqli_fetch_assoc($res_fetch_party_update);
	$dist_id=$fetch_dist_update['distributor_id'];

	$res_fetch_party = mysqli_query($con,"select distributor_id,purchase_party_id from tbl_purchase_party_ledger where status='Pending' and distributor_id='7750'");
	if(mysqli_num_rows($res_fetch_party)>0)
	{     
		while($fetch_dist_id=mysqli_fetch_assoc($res_fetch_party))
		{
			$num_rows++;
			$session_dist_ver=$fetch_dist_id['distributor_id'];
			$cparty=$fetch_dist_id['purchase_party_id'];
			$pending_amt=0;
		
			$res_credit_check_1 = mysqli_query($con,"SELECT sum(tbl_distributor_transaction.final_net_amt) as bill_final_amt, sum(tbl_distributor_transaction.pay_amount) as paid_amt FROM tbl_distributor_transaction, tbl_purchase_party where tbl_distributor_transaction.party_id = tbl_purchase_party.purchase_party_id and  tbl_distributor_transaction.payment_status!='Complete' and tbl_distributor_transaction.payment_mode='Credit' and tbl_purchase_party.distributor_id='$session_dist_ver' and tbl_distributor_transaction.party_id='$cparty' group by tbl_distributor_transaction.party_id");
			
			$res_due_amt = mysqli_query($con,"SELECT * FROM tbl_purchase_party where distributor_id='$session_dist_ver' and outstanding_amount>0 and purchase_party_id='$cparty' and outstanding_amount!=adjusted_outstanding_amt");
			while($fetch_data=mysqli_fetch_assoc($res_due_amt))
			{
				if(round($fetch_data['outstanding_amount']-$fetch_data['adjusted_outstanding_amt'],2) > 0)
					$pending_amt=$pending_amt+$fetch_data['outstanding_amount']-$fetch_data['adjusted_outstanding_amt'];
			}
			while($fetch_product=mysqli_fetch_assoc($res_credit_check_1))
			{
				extract($fetch_product);
				if($bill_final_amt-$paid_amt>0) {
					$pending_amt=$pending_amt+$bill_final_amt-$paid_amt;
				}
			}
			if($pending_amt>0)
			{
				$running_balance=0;
				$bill_financial_year=mysqli_query($con,"SELECT * FROM tbl_distributor_previous_data_record order by detail_id asc");
				if(mysqli_num_rows($bill_financial_year)>0)
				{
					while($f_data_fetch=mysqli_fetch_assoc($bill_financial_year))
					{
						$extra_link1=$f_data_fetch['purchase_txn_table'];
						$extra_link2=$f_data_fetch['purchase_charge_table'];
						$cdate1=$f_data_fetch['start_date'];
						$cdate2=$f_data_fetch['end_date'];

						$res_party_add = mysqli_query($con,"SELECT * FROM tbl_purchase_party where distributor_id='$session_dist_ver' and purchase_party_id='$cparty' and insert_datetime>='$cdate1' and insert_datetime<='$cdate2' and outstanding_amount>0");
						if(mysqli_num_rows($res_party_add)>0)
						{
							$rows_res_partyadd = mysqli_fetch_assoc($res_party_add);
							$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$rows_res_partyadd['insert_datetime']."','To Pay (Outstanding)','','','','','".$rows_res_partyadd['outstanding_amount']."','')");
						}
						
						$rescredit1 = mysqli_query($con,"select * from tbl_purchase_payment_transaction where distributor_id='$session_dist_ver' and status='Complete' and payment_date>='$cdate1' and payment_date<='$cdate2' and party_id='$cparty'");
						if(mysqli_num_rows($rescredit1)>0)
						{
							while($fetch_product_credit=mysqli_fetch_assoc($rescredit1))
							{	
								if($fetch_product_credit['payment_mode']=="Cash" || $fetch_product_credit['payment_mode']=="Cheque" || $fetch_product_credit['payment_mode']=="Online" || $fetch_product_credit['payment_mode']=="Adjustment") 
								{
									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product_credit['payment_date']."','By ".$fetch_product_credit['payment_mode']."','Receipt','". $fetch_product_credit['cheque_no']."','','','','".($fetch_product_credit['total_amount']+$fetch_product_credit['receive_disc_amt'])."')");
								}
							}
						}
						
						$res_advance = mysqli_query($con,"SELECT * FROM tbl_purchase_advance_txn_detail where distributor_id='$session_dist_ver' and party_id='$cparty' and receipt_date>='$cdate1' and receipt_date<='$cdate2' and status='Complete'");
						if(mysqli_num_rows($res_advance)>0)
						{
							while($rows_advance = mysqli_fetch_assoc($res_advance))
							{
								$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$rows_advance['receipt_date']."','By Payment Out','Receipt','". $rows_advance['cheque_no']."','','','','".$rows_advance['total_amount']."')");
							}
						} 
											
						$res = mysqli_query($con,"select sum(final_net_amt) as finalnetamt,sum(cgst_amt) as finalcgstamt, sum(sgst_amt) as finalsgstamt, sum(igst_amt) as finaligstamt,bill_no,bill_date, unique_bill,payment_mode from ".$extra_link1." where distributor_id='$session_dist_ver' and bill_date>='$cdate1' AND bill_date<='$cdate2' and txn_type='Add' and conversion='' and purchase_category !='Opening Stock' and party_id='$cparty' and payment_mode!='' group by bill_no, unique_bill order by bill_date asc");
						if(mysqli_num_rows($res)>0)
						{     
							while($fetch_product2=mysqli_fetch_assoc($res))
							{
								$total_taxable=0;
								$res_detail = mysqli_query($con,"select net_amt from ".$extra_link2." where distributor_id='$session_dist_ver' and bill_date='".$fetch_product2['bill_date']."' AND bill_no='".$fetch_product2['bill_no']."' and unique_bill='".$fetch_product2['unique_bill']."'");
								if(mysqli_num_rows($res_detail)>0)
								{
									$fetch_data=mysqli_fetch_assoc($res_detail);
									$total_taxable=$fetch_data['net_amt'];
									if($total_taxable<=0)
										$total_taxable=round($fetch_product2['finalnetamt'],2);
								}
								else
								{
									$total_taxable=round($fetch_product2['finalnetamt'],2);
								}
								
								$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['bill_date']."','To Purchase','Bill','".$fetch_product2['bill_no']."','".($total_taxable-($fetch_product2['finalcgstamt']+$fetch_product2['finalsgstamt']+$fetch_product2['finaligstamt']))."','".($fetch_product2['finalcgstamt']+$fetch_product2['finalsgstamt']+$fetch_product2['finaligstamt'])."','".$total_taxable."','')");
													
											
								if($fetch_product2['payment_mode']=="Cash" || $fetch_product2['payment_mode']=="Cheque" || $fetch_product2['payment_mode']=="Online")
								{
									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['bill_date']."','By ".$fetch_product2['payment_mode']."','Receipt','".$fetch_product2['bill_no']."','','','','".$fetch_product2['finalnetamt']."')");
														
								}
								else if($fetch_product2['payment_mode']=="")
								{
									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['bill_date']."','By Payout','Receipt','".$fetch_product2['bill_no']."','','','','".$fetch_product2['finalnetamt']."')");
														
								}
							}
						}
						
						if($current_fy_check!=$cdate1)
						{
							$res = mysqli_query($con,"select sum(final_net_amt) as finalnetamt,sum(cgst_amt) as finalcgstamt, sum(sgst_amt) as finalsgstamt, sum(igst_amt) as finaligstamt,bill_no,bill_date, unique_bill,payment_mode from tbl_distributor_transaction where distributor_id='$session_dist_ver' and bill_date>='$cdate1' AND bill_date<='$cdate2' and txn_type='Add' and conversion='' and purchase_category !='Opening Stock' and party_id='$cparty' and payment_mode!='' group by bill_no, unique_bill order by bill_date asc");
							if(mysqli_num_rows($res)>0)
							{     
								while($fetch_product2=mysqli_fetch_assoc($res))
								{
									$total_taxable=0;
									$res_detail = mysqli_query($con,"select net_amt from tbl_distributor_transaction_charges where distributor_id='$session_dist_ver' and bill_date='".$fetch_product2['bill_date']."' AND bill_no='".$fetch_product2['bill_no']."' and unique_bill='".$fetch_product2['unique_bill']."'");
									if(mysqli_num_rows($res_detail)>0)
									{
										$fetch_data=mysqli_fetch_assoc($res_detail);
										$total_taxable=$fetch_data['net_amt'];
										if($total_taxable<=0)
											$total_taxable=round($fetch_product2['finalnetamt'],2);
									}
									else
									{
										$total_taxable=round($fetch_product2['finalnetamt'],2);
									}
									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['bill_date']."','To Purchase','Bill','".$fetch_product2['bill_no']."','".($total_taxable-($fetch_product2['finalcgstamt']+$fetch_product2['finalsgstamt']+$fetch_product2['finaligstamt']))."','".($fetch_product2['finalcgstamt']+$fetch_product2['finalsgstamt']+$fetch_product2['finaligstamt'])."','".$total_taxable."','')");
														
												
									if($fetch_product2['payment_mode']=="Cash" || $fetch_product2['payment_mode']=="Cheque" || $fetch_product2['payment_mode']=="Online")
									{
										$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['bill_date']."','By ".$fetch_product2['payment_mode']."','Receipt','".$fetch_product2['bill_no']."','','','','".$fetch_product2['finalnetamt']."')");
															
									}
									else if($fetch_product2['payment_mode']=="")
									{
										$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['bill_date']."','By Payout','Receipt','".$fetch_product2['bill_no']."','','','','".$fetch_product2['finalnetamt']."')");
															
									}
								}
							}
						}
						
						
						$bill_financial_year_receipt=mysqli_query($con,"SELECT purchase_txn_table,start_date,end_date FROM tbl_distributor_previous_data_record order by detail_id asc");
						while($f_receipt_fetch=mysqli_fetch_assoc($bill_financial_year_receipt))
						{
							$extra_link_receipt=$f_receipt_fetch['purchase_txn_table'];						
							$rescredit1 = mysqli_query($con,"select * from tbl_purchase_payment_transaction where distributor_id='$session_dist_ver' and status='Complete' and payment_date>='$cdate1' and payment_date<='$cdate2' and unique_bill in (select unique_bill from ".$extra_link_receipt." where distributor_id='$session_dist_ver' and txn_type='Add' and conversion='' and purchase_category !='Opening Stock' and party_id='$cparty')");
							if(mysqli_num_rows($rescredit1)>0)
							{
								while($fetch_product_credit=mysqli_fetch_assoc($rescredit1))
								{	
									if($fetch_product_credit['payment_mode']=="Cash" || $fetch_product_credit['payment_mode']=="Cheque" || $fetch_product_credit['payment_mode']=="Online") 
									{
										$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product_credit['payment_date']."','By ".$fetch_product_credit['payment_mode']."','Receipt','".$fetch_product_credit['cheque_no']."','','','','".($fetch_product_credit['total_amount']+$fetch_product_credit['receive_disc_amt'])."')");
									}
								}
							}
						}
											
						$res_debitnote = mysqli_query($con,"SELECT *,sum(final_net_amt) as final_netamt FROM tbl_party_debit_note where distributor_id='$session_dist_ver' and purchase_party_id='$cparty' and bill_date>='$cdate1' and bill_date<='$cdate2' group by bill_no,unique_bill");
						if(mysqli_num_rows($res_debitnote)>0)
						{
							while($rows_data = mysqli_fetch_assoc($res_debitnote))
							{
								$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$rows_data['bill_date']."','By Debit-Note','Receipt','".$rows_data['bill_no']."','','','','".$rows_data['final_netamt']."')");
							}
						} 
											
						$res_debitnote = mysqli_query($con,"SELECT *,sum(return_net_amt) as final_netamt FROM tbl_purchase_return_transaction where distributor_id='$session_dist_ver' and party_id='$cparty' and transaction_date>='$cdate1' and transaction_date<='$cdate2' group by bill_no,unique_bill,debit_note_receipt");
						if(mysqli_num_rows($res_debitnote)>0)
						{
							while($rows_data = mysqli_fetch_assoc($res_debitnote))
							{
								$res_party_add = mysqli_query($con,"INSERT INTO `tbl_purchase_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$rows_data['transaction_date']."','By Debit-Note','Receipt','".$rows_data['debit_note_receipt']."','','','','".$rows_data['final_netamt']."')");
							}
						} 
						
						
						if($res_party_add)
						{	
							$res_txn = mysqli_query($con,"SELECT * FROM tbl_purchase_ledger_intermediate_backup where distributor_id='$session_dist_ver' and party_id='$cparty' and txn_date>='$cdate1' and txn_date<='$cdate2' order by txn_date,history_id asc");
							if(mysqli_num_rows($res_txn)>0)
							{
								while($rows_data = mysqli_fetch_assoc($res_txn))
								{ 
									$running_balance=$running_balance+round($rows_data['debit_amt'],2);
									$running_balance=$running_balance-round($rows_data['credit_amt'],2);
									$balance_date=$rows_data['txn_date'];
									
									$res_balance_date_check = mysqli_query($con,"SELECT * FROM tbl_purchase_party_balance_ledger where distributor_id='$session_dist_ver' and party_id='$cparty' and date='$balance_date'");
									if(mysqli_num_rows($res_balance_date_check)>0)
									{
										while($fetch_data_balance = mysqli_fetch_assoc($res_balance_date_check))
										{
											$res_party_balance_update = mysqli_query($con,"update `tbl_purchase_party_balance_ledger` set closing_amount='".round($running_balance,2)."' where distributor_id='$session_dist_ver' and party_id='$cparty' and date='$balance_date'");
										}
									}
									else
									{
										$res_balance_previous_date = mysqli_query($con,"SELECT closing_amount FROM tbl_purchase_party_balance_ledger where distributor_id='$session_dist_ver' and party_id='$cparty' and date<'$balance_date' order by date desc limit 1");
										if(mysqli_num_rows($res_balance_previous_date)>0)
										{
											while($fetch_data_bal_prev = mysqli_fetch_assoc($res_balance_previous_date))
											{
												$res_party_balane_add = mysqli_query($con,"INSERT INTO `tbl_purchase_party_balance_ledger`(`distributor_id`, `party_id`, `opening_amount`, `closing_amount`, `date`, `time`) VALUES ('$session_dist_ver','$cparty','".$fetch_data_bal_prev['closing_amount']."','".round($running_balance,2)."','$balance_date','$scri')");
											}
										}
										else
										{
											$res_party_balane_add = mysqli_query($con,"INSERT INTO `tbl_purchase_party_balance_ledger`(`distributor_id`, `party_id`, `opening_amount`, `closing_amount`, `date`, `time`) VALUES ('$session_dist_ver','$cparty','0','".round($running_balance,2)."','$balance_date','$scri')");
										}
									}
									
								}
							}
						}
					}
				}
				echo "complete : ".$cparty."<br>";
				$uq=mysqli_query($con,"UPDATE tbl_purchase_party_ledger SET status='Complete' where distributor_id='$session_dist_ver' and purchase_party_id='$cparty'");
				if($uq)
				{
					$res_txn_delete = mysqli_query($con,"delete FROM tbl_purchase_ledger_intermediate_backup where distributor_id='$session_dist_ver' and party_id='$cparty'");
				}
			}
			else
			{
				echo "complete : ".$cparty."<br>";
				$uq=mysqli_query($con,"UPDATE tbl_purchase_party_ledger SET status='Complete' where distributor_id='$session_dist_ver' and purchase_party_id='$cparty'");
				$res_party_balane_1 = mysqli_query($con,"INSERT INTO `tbl_purchase_party_balance_ledger`(`distributor_id`, `party_id`, `opening_amount`, `closing_amount`, `date`, `time`) VALUES ('$session_dist_ver','$cparty','0','0','2023-03-31','$scri')");

				$res_party_balane_11 = mysqli_query($con,"INSERT INTO `tbl_purchase_party_balance_ledger`(`distributor_id`, `party_id`, `opening_amount`, `closing_amount`, `date`, `time`) VALUES ('$session_dist_ver','$cparty','0','0','$current_scro','$scri')");
			}
		}
	}
	/*if($res_txn_delete || $res_party_balane_1)
	{
		$res_txn_balance_delete = mysqli_query($con,"delete FROM tbl_purchase_party_balance where distributor_id='$dist_id' and party_id in (select party_id from tbl_purchase_party_balance_ledger where distributor_id='$dist_id')");
		
		if($res_txn_balance_delete)
		{
			$res_party_balane_update = mysqli_query($con,"INSERT INTO `tbl_purchase_party_balance`(`distributor_id`, `party_id`, `opening_amount`, `closing_amount`, `date`, `time`) select `distributor_id`, `party_id`, `opening_amount`, `closing_amount`, `date`, `time` from tbl_purchase_party_balance_ledger where distributor_id='$dist_id'");
			if($res_party_balane_update)
			{
				$res_txn_balance_truncate = mysqli_query($con,"truncate tbl_purchase_party_balance_ledger");
			}
		}
		
	}*/
}

if($num_rows>0)
{
	$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$num_rows ($dist_id)</td><td align='center' style='border:2px #d6d6d6 solid;'>$current_scro</td></tr>";
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_scro', remarks='Data Found' where job_name='Purchase Ledger Update'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>BTHAWK - Purchase Ledger Update Cron Successfully Executed!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Total Party</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Time</b></td>
	</tr>
	$mail_body
	</table><br><br><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - Purchase Ledger Update"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	//$headers .= 'Cc: dy@bthawk.com' . "\r\n";  
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}
}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_scro', remarks='No Data Found' where job_name='Purchase Ledger Update'");
}
?>