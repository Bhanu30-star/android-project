<?php
ob_start();
error_reporting(0);
include("../connect.php"); 
date_default_timezone_set('Asia/Calcutta');
$scri=date('H:i:sa');

$current_fy_check  = date("Y-m-d");
if(date("m")>3)
	$current_fy_check=date('Y-04-01', strtotime($current_fy_check));
else
{
	$current_fy_check  = (date("Y")-1).'-01-01';
	$current_fy_check=date('Y-04-01', strtotime($current_fy_check));
}
$current_scro  = date("Y-m-d").' '.date("H:i:s");
$num_rows=0;
$c=1;
$tk=0;
$mail_body=''; 
$res_update = mysqli_query($con,"truncate tbl_sale_party_balance_ledger");
$res_fetch_party_update=mysqli_query($con,"select distributor_id from tbl_distributor where status ='Active' and next_renew_date >='2026-01-01' and distributor_id =177 limit 1");
if(mysqli_num_rows($res_fetch_party_update)>0)
{     
	$fetch_dist_update=mysqli_fetch_assoc($res_fetch_party_update);
	$dist_id=$fetch_dist_update['distributor_id'];
	$res_fetch_party = mysqli_query($con,"select distributor_id,party_id from tbl_party_ledger where status='Pending' and distributor_id ='$dist_id'");
	if(mysqli_num_rows($res_fetch_party)>0)
	{     
		while($fetch_dist_id=mysqli_fetch_assoc($res_fetch_party))
		{
			$num_rows++;
			$session_dist_ver=$fetch_dist_id['distributor_id'];
			$cparty=$fetch_dist_id['party_id'];
			
				$running_balance=0;
				$bill_financial_year=mysqli_query($con,"SELECT * FROM tbl_distributor_previous_data_record order by detail_id asc");
				if(mysqli_num_rows($bill_financial_year)>0)
				{
					while($f_data_fetch=mysqli_fetch_assoc($bill_financial_year))
					{
						$extra_link1=$f_data_fetch['txn_table'];
						$cdate1=$f_data_fetch['start_date'];
						$cdate2=$f_data_fetch['end_date'];

						$res_party_add = mysqli_query($con,"SELECT * FROM tbl_party where distributor_id='$session_dist_ver' and party_id='$cparty' and tb_insertdatetime>='$cdate1' and tb_insertdatetime<='$cdate2' and outstanding_amount>0");
						if(mysqli_num_rows($res_party_add)>0)
						{
							$rows_res_partyadd = mysqli_fetch_assoc($res_party_add);
							$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$rows_res_partyadd['tb_insertdatetime']."','To Receive (Outstanding)','','','','','".$rows_res_partyadd['outstanding_amount']."','')");
						}
						$rescredit1 = mysqli_query($con,"select * from tbl_receipt_transaction where status='Complete' and receipt_date>='$cdate1' and receipt_date<='$cdate2' and party_id='$cparty'");
						if(mysqli_num_rows($rescredit1)>0)
						{
							while($fetch_product_credit=mysqli_fetch_assoc($rescredit1))
							{	
								if($fetch_product_credit['payment_mode']=="Cash" || $fetch_product_credit['payment_mode']=="Cheque" || $fetch_product_credit['payment_mode']=="Online" || $fetch_product_credit['payment_mode']=="Wallet") 
								{
									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product_credit['receipt_date']."','By ".$fetch_product_credit['payment_mode']."','Receipt','".$fetch_product_credit['txn_receipt_id']."','','','','".($fetch_product_credit['total_amount']+$fetch_product_credit['receipt_disc_amt'])."')");
								}
							}
						}
						
						
						$res_advance = mysqli_query($con,"SELECT * FROM tbl_other_receipt_txn where party_id='$cparty' and receipt_date>='$cdate1' and receipt_date<='$cdate2' and status='Complete'");
						if(mysqli_num_rows($res_advance)>0)
						{
							while($rows_advance = mysqli_fetch_assoc($res_advance))
							{
								$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$rows_advance['receipt_date']."','By Advance','Receipt','".$rows_advance['cheque_no']."','','','','".$rows_advance['total_amount']."')");
							}
						} 
						
						$res = mysqli_query($con,"SELECT * FROM ".$extra_link1.",tbl_party where ".$extra_link1.".transaction_to=tbl_party.party_id and tbl_party.distributor_id='$session_dist_ver' and ".$extra_link1.".transaction_date>='$cdate1' and ".$extra_link1.".transaction_date<='$cdate2' and ".$extra_link1.".transaction_to='$cparty' and ".$extra_link1.".payment_mode!='' and ".$extra_link1.".payment_status!='Converted'");
						if(mysqli_num_rows($res)>0)
						{     
							while($fetch_product2=mysqli_fetch_assoc($res))
							{
								$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['transaction_date']."','To Sale ','".$fetch_product2['bill_type']."','".$fetch_product2['transaction_bill_number']."','".$fetch_product2['final_amt']."','')");

								if($fetch_product2['payment_mode']=="Cash" || $fetch_product2['payment_mode']=="Cheque" || $fetch_product2['payment_mode']=="Online" || $fetch_product2['payment_mode']=="Wallet")
								{
									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['transaction_date']."','By ".$fetch_product2['payment_mode']."','Receipt','".$fetch_product2['transaction_bill_number']."','','','','".$fetch_product2['final_amt']."')");
								} 
								else if($fetch_product2['payment_mode']=="Both") 
								{
									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['transaction_date']."','By Cash','Receipt','".$fetch_product2['transaction_bill_number']."','','','','".$fetch_product2['cash_amount']."')");

									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['transaction_date']."','By Cheque','Receipt','".$fetch_product2['transaction_bill_number']."','','','','".$fetch_product2['cheque_amount']."')");

								}
							}
						} 
						
						if($current_fy_check!=$cdate1)
						{
						$res_main = mysqli_query($con,"SELECT * FROM tbl_party_transaction,tbl_party where tbl_party_transaction.transaction_to=tbl_party.party_id and tbl_party.distributor_id='$session_dist_ver' and tbl_party_transaction.transaction_date>='$cdate1' and tbl_party_transaction.transaction_date<='$cdate2' and tbl_party_transaction.transaction_to='$cparty' and tbl_party_transaction.payment_mode!='' and tbl_party_transaction.payment_status!='Converted'");
						if(mysqli_num_rows($res_main)>0)
						{     
							while($fetch_product2=mysqli_fetch_assoc($res_main))
							{
								$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['transaction_date']."','To Sale ','".$fetch_product2['bill_type']."','".$fetch_product2['transaction_bill_number']."','".$fetch_product2['final_amt']."','')");

								if($fetch_product2['payment_mode']=="Cash" || $fetch_product2['payment_mode']=="Cheque" || $fetch_product2['payment_mode']=="Online" || $fetch_product2['payment_mode']=="Wallet")
								{
									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['transaction_date']."','By ".$fetch_product2['payment_mode']."','Receipt','".$fetch_product2['transaction_bill_number']."','','','','".$fetch_product2['final_amt']."')");
								} 
								else if($fetch_product2['payment_mode']=="Both") 
								{
									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['transaction_date']."','By Cash','Receipt','".$fetch_product2['transaction_bill_number']."','','','','".$fetch_product2['cash_amount']."')");

									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product2['transaction_date']."','By Cheque','Receipt','".$fetch_product2['transaction_bill_number']."','','','','".$fetch_product2['cheque_amount']."')");

								}
							}
						} }
																						
							
						$bill_financial_year_receipt=mysqli_query($con,"SELECT txn_table,start_date,end_date FROM tbl_distributor_previous_data_record order by detail_id asc");
						while($f_receipt_fetch=mysqli_fetch_assoc($bill_financial_year_receipt))
						{
							$extra_link_receipt=$f_receipt_fetch['txn_table'];		
							$rescredit1 = mysqli_query($con,"select tbl_receipt_transaction.*,".$extra_link_receipt.".transaction_date from tbl_receipt_transaction,".$extra_link_receipt." where tbl_receipt_transaction.transaction_id = ".$extra_link_receipt.".transaction_id and tbl_receipt_transaction.status='Complete' and tbl_receipt_transaction.receipt_date>='$cdate1' and tbl_receipt_transaction.receipt_date<='$cdate2' and ".$extra_link_receipt.".transaction_to='$cparty'");
							while($fetch_product_credit=mysqli_fetch_assoc($rescredit1))
							{	
								$bill_receipt_detail_data=$fetch_product_credit['txn_receipt_id'];
								if($fetch_product_credit['payment_mode']=="Cash" || $fetch_product_credit['payment_mode']=="Cheque" || $fetch_product_credit['payment_mode']=="Online" || $fetch_product_credit['payment_mode']=="Wallet") 
								{
									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product_credit['receipt_date']."','By ".$fetch_product_credit['payment_mode']."','Receipt','$bill_receipt_detail_data','','','','".($fetch_product_credit['total_amount']+$fetch_product_credit['receipt_disc_amt'])."')");
								} 
								else if($fetch_product_credit['payment_mode']=="Both") 
								{
									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product_credit['receipt_date']."','By Cash','Receipt','$bill_receipt_detail_data','','','','".($fetch_product_credit['cash_amount']+$fetch_product_credit['receipt_disc_amt'])."')");

									$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$fetch_product_credit['receipt_date']."','By Cheque','Receipt','$bill_receipt_detail_data','','','','".$fetch_product_credit['cheque_amount']."')");
								}
							}
						}

						$res_debitnote = mysqli_query($con,"SELECT *,sum(final_net_amt) as final_netamt FROM tbl_party_credit_note where distributor_id='$session_dist_ver' and party_id='$cparty' and bill_date>='$cdate1' and bill_date<='$cdate2' group by bill_no,unique_bill");
						if(mysqli_num_rows($res_debitnote)>0)
						{
							while($rows_data = mysqli_fetch_assoc($res_debitnote))
							{
								$res_party_add = mysqli_query($con,"INSERT INTO `tbl_sale_ledger_intermediate_backup`( `distributor_id`, `party_id`, `txn_date`, `particular`, `vch_type`, `vcn_no`, `taxable_amt`, `gst_amt`, `debit_amt`, `credit_amt`) VALUES ('$session_dist_ver','$cparty','".$rows_data['bill_date']."','By Credit-Note','Receipt','".$rows_data['bill_no']."','','','','".round($rows_data['final_netamt'],2)."')");
							}
						} 
						
						if($res_party_add)
						{	
							$res_txn = mysqli_query($con,"SELECT * FROM tbl_sale_ledger_intermediate_backup where distributor_id='$session_dist_ver' and party_id='$cparty' and txn_date>='$cdate1' and txn_date<='$cdate2' order by txn_date,history_id asc");
							if(mysqli_num_rows($res_txn)>0)
							{
								while($rows_data = mysqli_fetch_assoc($res_txn))
								{ 
									$running_balance=$running_balance+round($rows_data['debit_amt'],2);
									$running_balance=$running_balance-round($rows_data['credit_amt'],2);
									$balance_date=$rows_data['txn_date'];
									
									$res_balance_date_check = mysqli_query($con,"SELECT * FROM tbl_sale_party_balance_ledger where distributor_id='$session_dist_ver' and party_id='$cparty' and date='$balance_date'");
									if(mysqli_num_rows($res_balance_date_check)>0)
									{
										while($fetch_data_balance = mysqli_fetch_assoc($res_balance_date_check))
										{
											$res_party_balance_update = mysqli_query($con,"update `tbl_sale_party_balance_ledger` set closing_amount='".round($running_balance,2)."' where distributor_id='$session_dist_ver' and party_id='$cparty' and date='$balance_date'");
										}
									}
									else
									{
										$res_balance_previous_date = mysqli_query($con,"SELECT closing_amount FROM tbl_sale_party_balance_ledger where distributor_id='$session_dist_ver' and party_id='$cparty' and date<'$balance_date' order by date desc limit 1");
										if(mysqli_num_rows($res_balance_previous_date)>0)
										{
											while($fetch_data_bal_prev = mysqli_fetch_assoc($res_balance_previous_date))
											{
												$res_party_balane_add = mysqli_query($con,"INSERT INTO `tbl_sale_party_balance_ledger`(`distributor_id`, `party_id`, `opening_amount`, `closing_amount`, `date`, `time`) VALUES ('$session_dist_ver','$cparty','".$fetch_data_bal_prev['closing_amount']."','".round($running_balance,2)."','$balance_date','$scri')");
											}
										}
										else
										{
											$res_party_balane_add = mysqli_query($con,"INSERT INTO `tbl_sale_party_balance_ledger`(`distributor_id`, `party_id`, `opening_amount`, `closing_amount`, `date`, `time`) VALUES ('$session_dist_ver','$cparty','0','".round($running_balance,2)."','$balance_date','$scri')");
										}
									}
									
								}
							}
						}
					}
				}
				echo "complete : ".$cparty."<br>";
				$uq=mysqli_query($con,"UPDATE tbl_party_ledger SET status='Complete' where distributor_id='$session_dist_ver' and party_id='$cparty'");
				if($uq)
				{
					$res_txn_delete = mysqli_query($con,"delete FROM tbl_sale_ledger_intermediate_backup where distributor_id='$session_dist_ver' and party_id='$cparty'");
				}
			
		}
	}
	if($res_txn_delete || $res_party_balane_1)
	{
		$res_txn_balance_delete = mysqli_query($con,"delete FROM tbl_sale_party_balance where distributor_id='$dist_id' and party_id in (select party_id from tbl_sale_party_balance_ledger where distributor_id='$dist_id')");
		
		if($res_txn_balance_delete)
		{
			$res_party_balane_update = mysqli_query($con,"INSERT INTO `tbl_sale_party_balance`(`distributor_id`, `party_id`, `opening_amount`, `closing_amount`, `date`, `time`) select `distributor_id`, `party_id`, `opening_amount`, `closing_amount`, `date`, `time` from tbl_sale_party_balance_ledger where distributor_id='$dist_id'");
			if($res_party_balane_update)
			{
				$res_txn_balance_truncate = mysqli_query($con,"truncate tbl_sale_party_balance_ledger");
			}
		}
		
	}
}
if($num_rows>0)
{
	$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$num_rows ($dist_id)</td><td align='center' style='border:2px #d6d6d6 solid;'>$current_scro</td></tr>";
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_scro', remarks='Data Found' where job_name='Sale Ledger Update'");
	echo $user_mail_body="
	<p>Team,<br style='font-size:14px;'>BTHAWK - Sale Ledger Update Cron Successfully Executed!!</p><br><br>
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

	$subject = "BTHAWK - Sale Ledger Update"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	//$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	//$headers .= 'Cc: dy@bthawk.com' . "\r\n";  
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}
}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_scro', remarks='No Data Found' where job_name='Sale Ledger Update'");
}


?>