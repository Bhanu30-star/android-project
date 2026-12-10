<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$cdate  = date("Y-m-d");
$mail_body="";
$sr_no=1;				
$select_product1 = mysqli_query($con, "SELECT distributor_id FROM tbl_distributor where status='Active' and next_renew_date>='$cdate' AND distributor_id NOT IN (8488, 8487, 12, 7363,10279) and dsr_requirement='Yes'");
while ($fetch_product1 = mysqli_fetch_array($select_product1)) 
{
	$session_dist_ver=$fetch_product1['distributor_id'];
	$tamt_opening = $tamt_closing = $tamt_bank_transfer = $tamt_expense_amt = $dsramt = $clientsale = $clientpurchase = $tamt_bank_withdl = $tamt_receivable = $tamt_payable = 0;
	$product_detail = mysqli_query($con, "SELECT * FROM tbl_distributor_cash_collection where date<='$cdate' and distributor_id='$session_dist_ver' order by date DESC limit 1");
	if (mysqli_num_rows($product_detail) > 0) 
	{
		while ($fetch_detail = mysqli_fetch_array($product_detail)) {
			if ($fetch_detail['date'] == $cdate) {
				$tamt_opening = $fetch_detail['opening_amt'];
				$tamt_closing = round($fetch_detail['closing_amt'],0);
			} else {
				$tamt_opening = $fetch_detail['closing_amt'];
				$tamt_closing = round($fetch_detail['closing_amt'],0);
			}
		}


		$cash_other = mysqli_query($con, "SELECT sum(txn_amount) as payamt FROM tbl_other_cash_txn_master where insert_date='$cdate' and distributor_id='$session_dist_ver' and status='Complete' and txn_type='To Receive'");
		if (mysqli_num_rows($cash_other) > 0) {
			while ($fetch_other = mysqli_fetch_assoc($cash_other)) {
				$tamt_payable = $tamt_payable + $fetch_other['payamt'];
			}
		}


		$cash_other_1 = mysqli_query($con, "SELECT sum(txn_amount) as recamt FROM tbl_other_cash_txn_master where insert_date='$cdate' and distributor_id='$session_dist_ver' and status='Complete' and txn_type!='To Receive'");
		if (mysqli_num_rows($cash_other_1) > 0) {
			while ($fetch_other = mysqli_fetch_assoc($cash_other_1)) {
				$tamt_receivable = $tamt_receivable + $fetch_other['recamt'];
			}
		}

		$cash_other_2 = mysqli_query($con, "SELECT sum(total_amount) as recamt FROM tbl_other_cash_txn_master_detail where receipt_date='$cdate' and status='Complete' and payment_mode='Cash' and bank_id='0' and transaction_id in (SELECT transaction_id FROM tbl_other_cash_txn_master where distributor_id='$session_dist_ver' and status='Complete' and txn_type='To Receive')");
		if (mysqli_num_rows($cash_other_2) > 0) {
			while ($fetch_other = mysqli_fetch_assoc($cash_other_2)) {
				$tamt_receivable = $tamt_receivable + $fetch_other['recamt'];
			}
		}

		$cash_other_3 = mysqli_query($con, "SELECT sum(total_amount) as payamt FROM tbl_other_cash_txn_master_detail where receipt_date='$cdate' and status='Complete' and payment_mode='Cash' and bank_id='0' and transaction_id in (SELECT transaction_id FROM tbl_other_cash_txn_master where distributor_id='$session_dist_ver' and status='Complete' and txn_type!='To Receive')");
		if (mysqli_num_rows($cash_other_3) > 0) {
			while ($fetch_other = mysqli_fetch_assoc($cash_other_3)) {
				$tamt_payable = $tamt_payable + $fetch_other['payamt'];
			}
		}

		$cash_bank = mysqli_query($con, "SELECT sum(transfer_amt) as transbank,sum(withdrawal_amt) as withdl_amt FROM tbl_distributor_bank_transfer where insert_date='$cdate' and distributor_id='$session_dist_ver' and status='Complete' and bank_contra_id='0' and txn_type in ('Withdrawal','Deposite')");
		if (mysqli_num_rows($cash_bank) > 0) {
			while ($fetch_bank = mysqli_fetch_assoc($cash_bank)) {
				$tamt_bank_transfer = $tamt_bank_transfer + $fetch_bank['transbank'];
				$tamt_bank_withdl = $tamt_bank_withdl + $fetch_bank['withdl_amt'];
			}
		}

		$dsr_detail = mysqli_query($con, "select cash_detail from tbl_dsr where dsr_status= 'Accept' and tb_insertdate ='$cdate' and user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver')");
		if (mysqli_num_rows($dsr_detail) > 0) {
			while ($fetch_dsr = mysqli_fetch_assoc($dsr_detail)) {
				$dsramt = $dsramt + $fetch_dsr['cash_detail'];
			}
		}

		$purchase_detail = mysqli_query($con, "SELECT final_net_amt FROM `tbl_distributor_transaction` where transaction_date='$cdate' and txn_type='Add' and payment_mode='Cash' and payment_status='Complete' and `distributor_id` = '$session_dist_ver'");
		if (mysqli_num_rows($purchase_detail) > 0) {
			while ($fetch_purchase = mysqli_fetch_assoc($purchase_detail)) {
				$clientpurchase = $clientpurchase + $fetch_purchase['final_net_amt'];
			}
		}

		$pur_receipt_detail=mysqli_query($con,"SELECT total_amount FROM `tbl_purchase_payment_transaction` where payment_date='$cdate' and payment_mode='Cash' and `distributor_id` = '$session_dist_ver'");
		if (mysqli_num_rows($pur_receipt_detail) > 0) {
			while ($fetch_pur_data = mysqli_fetch_assoc($pur_receipt_detail)) {
				$clientpurchase = $clientpurchase + $fetch_pur_data['total_amount'];
			}
		}

		$advance_receipt_detail = mysqli_query($con, "SELECT total_amount FROM `tbl_purchase_advance_txn_detail` where receipt_date='$cdate' and payment_mode='Cash' and distributor_id='$session_dist_ver' and status='Complete'");
		if (mysqli_num_rows($advance_receipt_detail) > 0) {
			while ($fetch_pur_data = mysqli_fetch_assoc($advance_receipt_detail)) {
				$clientpurchase = $clientpurchase + $fetch_pur_data['total_amount'];
			}
		}

		$sale_detail = mysqli_query($con, "SELECT cash_amount FROM `tbl_party_transaction` where transaction_date='$cdate' and source in ('Admin','Web') and payment_mode in ('Cash','Both') and payment_status!='Converted' and transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and bill_type!='Payout'");
		if (mysqli_num_rows($sale_detail) > 0) {
			while ($fetch_sale = mysqli_fetch_assoc($sale_detail)) {
				$clientsale = $clientsale + $fetch_sale['cash_amount'];
			}
		}

		$res_opening = mysqli_query($con, "SELECT cash_amount FROM tbl_receipt_transaction where receipt_date='$cdate' and generated_user_id='$session_dist_ver' and status='Complete' and source in ('Web','Admin') and payment_mode in ('Cash','Both')");
		if (mysqli_num_rows($res_opening) > 0) {
			while ($fetch_sale = mysqli_fetch_assoc($res_opening)) {
				$clientsale = $clientsale + $fetch_sale['cash_amount'];
			}
		}

		$res12 = mysqli_query($con, "SELECT cash_amount FROM tbl_other_receipt_txn where receipt_date='$cdate' and user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver') and status='Complete' and source in ('Web','Admin') and payment_mode in ('Cash','Both')");
		if (mysqli_num_rows($res12) > 0) {
			while ($fetch_sale = mysqli_fetch_assoc($res12)) {
				$clientsale = $clientsale + $fetch_sale['cash_amount'];
			}
		}


		$cash_expense = mysqli_query($con, "SELECT sum(cash_amt) as expenseamt FROM tbl_distributor_expenses_master where insert_date='$cdate' and distributor_id='$session_dist_ver' and status='Complete' and payment_mode='Cash'");
		if (mysqli_num_rows($cash_expense) > 0) {
			while ($fetch_expense = mysqli_fetch_assoc($cash_expense)) {
				$tamt_expense_amt = $tamt_expense_amt + $fetch_expense['expenseamt'];
			}
		}

		$final_stock_check=round($tamt_opening-$tamt_bank_transfer+$tamt_bank_withdl-$tamt_expense_amt+$dsramt+$clientsale-$clientpurchase+$tamt_receivable-$tamt_payable,0);
		if($tamt_closing!=$final_stock_check)
		{
			$mydiff=$tamt_closing-$final_stock_check;
			$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$sr_no</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$session_dist_ver ($cdate)</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$tamt_opening</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$tamt_bank_transfer</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$tamt_bank_withdl</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$tamt_expense_amt</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$dsramt</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$clientsale</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$clientpurchase</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$tamt_receivable</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$tamt_payable</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$tamt_closing</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$mydiff</td></tr>";		
			$sr_no++;
			$cash_expense = mysqli_query($con, "update tbl_distributor_cash_collection set closing_amt='$final_stock_check' where date='$cdate' and distributor_id='$session_dist_ver'");
															
		}
	}
}

$cdate_datetime=date("Y-m-d")." ".date("h:i:s");					
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_datetime', remarks='Data Found' where job_name='Distributor Cash Difference'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check cash collection detail not update as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><th style='border:2px #d6d6d6 solid;'><b>#</b></th>
	<th style='border:2px #d6d6d6 solid;'><b>Dist ID (Date)</b></th>
	<th style='border:2px #d6d6d6 solid;'><b>Opening</b></th>
	<th style='border:2px #d6d6d6 solid;'><b>Deposit</b></th>
	<th style='border:2px #d6d6d6 solid;'><b>Withdrawal</b></th>
	<th style='border:2px #d6d6d6 solid;'><b>Expences</b></th>
	<th style='border:2px #d6d6d6 solid;'><b>DSR</b></th>
	<th style='text-align:center;border:2px #d6d6d6 solid;'><b>Admin<br>Sale/Receipt</b></th>
	<th style='text-align:center;border:2px #d6d6d6 solid;'><b>Admin<br>Purchase/Receipt</b></th>
	<th style='border:2px #d6d6d6 solid;'><b>Receivable</b></th>
	<th style='border:2px #d6d6d6 solid;'><b>Payable</b></th>
	<th style='border:2px #d6d6d6 solid;'><b>Closing</b></th><th style='border:2px #d6d6d6 solid;'><b>Difference</b></th></tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'shilpa@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK System Status'; 

	$subject = "BTHAWK - INVALID Client Cash Collection Detail"; 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}
}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_datetime', remarks='No Data Found' where job_name='Distributor Cash Difference'");
}

?>
