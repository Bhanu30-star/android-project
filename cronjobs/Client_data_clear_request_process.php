<?php
ob_start();
error_reporting(0);
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$current_dtime=date("Y-m-d H:i:s");
$mail_body=''; 
$client_detail=mysqli_query($con,"SELECT * FROM tbl_distributor_clear_whole_data_request WHERE request_status in ('Pending','Process')");
while($fetch_client=mysqli_fetch_assoc($client_detail))
{
	$session_dist_ver=$fetch_client['distributor_id'];
	$final_upd_qry_process=mysqli_query($con,"UPDATE tbl_distributor_clear_whole_data_request set request_status='Process' WHERE distributor_id='$session_dist_ver' and request_status in ('Pending','Process')");
	if ($fetch_client['product'] == "Yes") 
       $clear_check1 = mysqli_query($con, "delete FROM `tbl_product` where distributor_id='$session_dist_ver'");
	if($fetch_client['purchase_party'] == "Yes")
       $clear_check2 = mysqli_query($con, "delete FROM `tbl_purchase_party` where distributor_id='$session_dist_ver'");
	if($fetch_client['sale_party'] == "Yes") 
	{
       $clear_check3 = mysqli_query($con, "delete FROM `tbl_party_user` where user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver')");
       if ($clear_check3)
           $clear_check4 = mysqli_query($con, "delete FROM `tbl_party` where distributor_id='$session_dist_ver'");
    } 
	if($fetch_client['product_category_subcategory'] == "Yes") 
	{
        $clear_check5 = mysqli_query($con, "delete from tbl_product_subcategory_master where category_id in (select category_id from tbl_product_category_master where distributor_id='$session_dist_ver')");
		if ($clear_check5)
          $clear_check6 = mysqli_query($con, "delete from tbl_product_category_master where distributor_id='$session_dist_ver'");
	}

   $uq1 = mysqli_query($con, "update tbl_product set stock_quantity='0', discount_applicable='No',discount_percentage='0', discount_amount='0' where distributor_id='$session_dist_ver'");

   $clear_disc = mysqli_query($con, "delete FROM `tbl_party_discount_detail` where distributor_id='$session_dist_ver'");
   $clear_bank_update = mysqli_query($con, "update `tbl_distributor_bank_master` set opening_balance='0' where distributor_id='$session_dist_ver'");

   $clear_purparty_update = mysqli_query($con, "update `tbl_purchase_party` set adjusted_outstanding_amt='0',outstanding_amount='0' where distributor_id='$session_dist_ver'");
   $clear_party_update = mysqli_query($con, "update `tbl_party` set adjusted_outstanding_amt='0',outstanding_amount='0' where distributor_id='$session_dist_ver'");

   $retva55 = mysqli_query($con, "DELETE FROM tbl_distributor_cash_collection where distributor_id='$session_dist_ver'");
   $retva56 = mysqli_query($con, "DELETE FROM tbl_distributor_bank_collection where distributor_id='$session_dist_ver'");

   $res_pur_charges_history = mysqli_query($con, "DELETE FROM tbl_distributor_transaction_charges_history WHERE distributor_id='$session_dist_ver'");
   $res_autorefill_delete = mysqli_query($con, "DELETE FROM tbl_autofill_retailer_message_detail where distributor_id='$session_dist_ver'");
   $res_view_delete = mysqli_query($con, "DELETE FROM vwSalesSummary where distributor_id='$session_dist_ver'");
   $retval1 = mysqli_query($con, "DELETE FROM tbl_user_request_detail WHERE transaction_id in (select transaction_id from tbl_user_request,tbl_user where tbl_user_request.user_id=tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver')");
   $retval2 = mysqli_query($con, "DELETE FROM tbl_user_request WHERE user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver')");
   $retval3 = mysqli_query($con, "DELETE FROM tbl_user_request_detail_txn WHERE transaction_id in (select transaction_id from tbl_user_request_txn,tbl_user where tbl_user_request_txn.user_id=tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver')");
   $retval4 = mysqli_query($con, "DELETE FROM tbl_user_request_txn WHERE user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver')");
   $retval5 = mysqli_query($con, "DELETE FROM tbl_user_stock WHERE user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver')");
   $retval6 = mysqli_query($con, "DELETE tbl_message_read_detail FROM tbl_user_message,tbl_message_read_detail WHERE tbl_user_message.message_id = tbl_message_read_detail.message_id and  tbl_user_message.distributor_id='$session_dist_ver'");
   $retval7 = mysqli_query($con, "DELETE FROM tbl_sequence WHERE distributor_id='$session_dist_ver'");
   $retval8 = mysqli_query($con, "DELETE FROM tbl_party_product WHERE distributor_id='$session_dist_ver'");
   $retval9 = mysqli_query($con, "DELETE FROM tbl_party_product_history WHERE distributor_id='$session_dist_ver'");
   $retval10 = mysqli_query($con, "DELETE tbl_dsr_rejected FROM tbl_dsr_rejected,tbl_user WHERE tbl_dsr_rejected.user_id = tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver'");
   $retval2 = mysqli_query($con, "DELETE FROM tbl_distributor_stock WHERE distributor_id='$session_dist_ver'");

   $res_select_f_y = mysqli_query($con, "SELECT * FROM `tbl_distributor_previous_data_record` order by detail_id desc");
   while ($fetch = mysqli_fetch_assoc($res_select_f_y)) 
   {
        $sale_txn1 = $fetch['txn_table'];
        $sale_txn2 = $fetch['txn_detail_table'];
        $purchase_txn1 = $fetch['purchase_txn_table'];
        $purchase_txn2 = $fetch['purchase_charge_table'];

        $retval3 = mysqli_query($con, "DELETE FROM $purchase_txn1 WHERE distributor_id='$session_dist_ver'");
        $res_pur_charges = mysqli_query($con, "DELETE FROM $purchase_txn2 WHERE distributor_id='$session_dist_ver'");
        $retva21 = mysqli_query($con, "DELETE FROM tbl_receipt_transaction WHERE transaction_id in (select transaction_id from tbl_user,$sale_txn1 where $sale_txn1.transaction_from=tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver')");
        $retval20 = mysqli_query($con, "DELETE FROM tbl_receipt_cheque_bounce_history WHERE receipt_id in (select receipt_id from tbl_receipt_transaction,tbl_user,$sale_txn1 where tbl_receipt_transaction.transaction_id = $sale_txn1.transaction_id and $sale_txn1.transaction_from=tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver')");
        $retval22 = mysqli_query($con, "DELETE FROM tbl_cheque_bounce_history WHERE transaction_id in (select transaction_id from tbl_user,$sale_txn1 where  $sale_txn1.transaction_from=tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver')");
        $retva23 = mysqli_query($con, "DELETE FROM $sale_txn2 WHERE transaction_id in (select transaction_id from tbl_user,$sale_txn1 where $sale_txn1.transaction_from=tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver')");
        if ($retva23) {
            $retva24 = mysqli_query($con, "DELETE FROM $sale_txn1 WHERE transaction_from in (select user_id from tbl_user where distributor_id='$session_dist_ver')");
        }
    }
    $retval4 = mysqli_query($con, "DELETE FROM tbl_distributor_business_control WHERE distributor_id='$session_dist_ver'");
    $retval11 = mysqli_query($con, "DELETE FROM tbl_bill_cancel_detail WHERE transaction_id in (select transaction_id from tbl_bill_cancel,tbl_user where tbl_bill_cancel.transaction_from=tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver')");
    if ($retval11) {
       $retval5 = mysqli_query($con, "DELETE FROM tbl_bill_cancel WHERE transaction_from in (select user_id from tbl_user where distributor_id='$session_dist_ver')");
    }
	$retval16 = mysqli_query($con, "DELETE FROM tbl_dsr_cashDetail WHERE dsr_id in (select dsr_id from tbl_dsr,tbl_user where tbl_dsr.user_id=tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver')");
   $retval7 = mysqli_query($con, "DELETE FROM tbl_dsr WHERE user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver')");
   $retval18 = mysqli_query($con, "DELETE FROM tbl_other_receipt_cheque_bounce WHERE receipt_txn_id in (select receipt_txn_id from tbl_other_receipt_txn,tbl_user where tbl_other_receipt_txn.user_id=tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver')");

   $retval9 = mysqli_query($con, "DELETE FROM tbl_other_receipt_txn WHERE user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver')");

   $retval33 = mysqli_query($con, "DELETE FROM tbl_other_receipt_cancel_history WHERE user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver')");

   $retva_second = mysqli_query($con, "DELETE FROM tbl_receipt_transaction WHERE transaction_id='0' and party_id in (select party_id from tbl_party where distributor_id='$session_dist_ver')");

   $retva_second_1 = mysqli_query($con, "DELETE FROM tbl_receipt_transaction WHERE transaction_id='' and party_id in (select party_id from tbl_party where distributor_id='$session_dist_ver')");

   $retva34 = mysqli_query($con, "DELETE FROM tbl_party_settlement WHERE party_id in (select party_id from tbl_party,tbl_user where tbl_party.user_id=tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver')");
   $retva25 = mysqli_query($con, "DELETE FROM tbl_product_serialno_fos_return WHERE user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver')");
   $retva26 = mysqli_query($con, "DELETE FROM tbl_product_serialno WHERE product_id in (select product_id from tbl_product where distributor_id='$session_dist_ver')");
   $retva27 = mysqli_query($con, "DELETE FROM tbl_product_serialno_history WHERE product_id in (select product_id from tbl_product where distributor_id='$session_dist_ver')");
   $retva28 = mysqli_query($con, "DELETE FROM tbl_purchase_cart WHERE product_id in (select product_id from tbl_product where distributor_id='$session_dist_ver')");
   $retva37 = mysqli_query($con, "DELETE FROM tbl_sale_cart WHERE product_id in (select product_id from tbl_product where distributor_id='$session_dist_ver')");
   $retva38 = mysqli_query($con, "DELETE FROM tbl_purchase_return_cart WHERE product_id in (select product_id from tbl_product where distributor_id='$session_dist_ver')");
   $retva35 = mysqli_query($con, "DELETE FROM tbl_retailer_sale_return WHERE party_id in (select party_id from tbl_party, tbl_user where tbl_party.user_id=tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver')");
	$retva36 = mysqli_query($con, "DELETE FROM tbl_retailer_sale_return_detail WHERE product_id in (select product_id from tbl_product where distributor_id='$session_dist_ver')");
	$retva39 = mysqli_query($con, "DELETE FROM tbl_retailer_message_detail where user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver')");
	$retva41 = mysqli_query($con, "DELETE FROM tbl_user_message where distributor_id='$session_dist_ver'");
	$retva42 = mysqli_query($con, "DELETE FROM tbl_purchase_return_transaction where distributor_id='$session_dist_ver'");
	$retva43 = mysqli_query($con, "DELETE FROM tbl_purchase_payment_transaction where distributor_id='$session_dist_ver'");
	$retva44 = mysqli_query($con, "DELETE FROM tbl_purchase_bill_cancel where distributor_id='$session_dist_ver'");
	$retva45 = mysqli_query($con, "DELETE FROM tbl_purchase_cancel_serialno where distributor_id='$session_dist_ver'");
	$retva46 = mysqli_query($con, "DELETE FROM tbl_party_debit_note_deatil where unique_bill in (select unique_bill from tbl_party_debit_note where  distributor_id='$session_dist_ver')");
	$retva47 = mysqli_query($con, "DELETE FROM tbl_party_debit_note where distributor_id='$session_dist_ver'");
	$retva48 = mysqli_query($con, "DELETE FROM tbl_party_credit_note_deatil where unique_bill in (select unique_bill from tbl_party_debit_note where  distributor_id='$session_dist_ver')");
    $retva49 = mysqli_query($con, "DELETE FROM tbl_party_credit_note where distributor_id='$session_dist_ver'");
	$retva50 = mysqli_query($con, "DELETE FROM tbl_debitnote_adjustment_cancel where distributor_id='$session_dist_ver'");
    $retva51 = mysqli_query($con, "DELETE FROM tbl_debit_note_adjustment where distributor_id='$session_dist_ver'");
    $retva52 = mysqli_query($con, "DELETE FROM tbl_purchase_return_serialno where product_id in (select product_id from tbl_product where distributor_id='$session_dist_ver')");
    $retva53 = mysqli_query($con, "DELETE FROM tbl_distributor_bank_transfer where distributor_id='$session_dist_ver'");
    $retva54 = mysqli_query($con, "DELETE FROM tbl_distributor_expenses_master where distributor_id='$session_dist_ver'");
    $sale_summry = mysqli_query($con, "DELETE FROM `tblSalesSummary` WHERE distributor_id='$session_dist_ver'");
    $credit_sale = mysqli_query($con, "DELETE FROM `tblCreditSaleSummary` WHERE distributor_id='$session_dist_ver'");
    $ret_consume = mysqli_query($con, "DELETE FROM tbl_party_transaction_consumable_detail WHERE product_id in (select product_id from tbl_product where distributor_id='$session_dist_ver')");
    $ret_consume_delete = mysqli_query($con, "DELETE FROM tbl_bill_cancel_consumable_detail WHERE product_id in (select product_id from tbl_product where distributor_id='$session_dist_ver')");
    $cash_delete_other = mysqli_query($con, "DELETE FROM tbl_other_cash_txn_master_detail WHERE transaction_id in (select transaction_id from tbl_other_cash_txn_master where distributor_id='$session_dist_ver')");
    $cash_delete = mysqli_query($con, "DELETE FROM tbl_other_cash_txn_master WHERE distributor_id='$session_dist_ver'");

    $ret_autobill_delete = mysqli_query($con, "DELETE FROM tbl_client_auto_sync_message_detail WHERE distributor_id='$session_dist_ver'");
    $ret_autopur_delete = mysqli_query($con, "DELETE FROM tbl_client_auto_sync_message_purchase WHERE distributor_id='$session_dist_ver'");

    $ret_purchase_delete = mysqli_query($con, "DELETE FROM tbl_sale_txn_user_for_purchase WHERE distributor_id='$session_dist_ver'");

    $ret_performa_detail = mysqli_query($con, "DELETE FROM tbl_party_transaction_detail_performa WHERE transaction_id in (select transaction_id from tbl_party_transaction_performa where transaction_to in (select party_id from tbl_party where distributor_id='$session_dist_ver'))");
    if ($ret_performa_detail) {
       $ret_performa_delete = mysqli_query($con, "DELETE FROM tbl_party_transaction_performa WHERE transaction_to in (select party_id from tbl_party where distributor_id='$session_dist_ver')");
    }
    $ret_ledger = mysqli_query($con, "delete from tbl_sale_party_balance where party_id in (select party_id from tbl_party where distributor_id ='$session_dist_ver')");
    $purchase_ledger = mysqli_query($con, "delete from tbl_purchase_party_balance where party_id in (select purchase_party_id from tbl_purchase_party where distributor_id ='$session_dist_ver')");
    $sale_message = mysqli_query($con, "delete from tbl_fse_stock_transfer_message where user_id in (select user_id from tbl_user where distributor_id='$session_dist_ver')");

    $cdate  = date("Y-m-d");
    $query11 = mysqli_query($con, "insert into tbl_distributor_clear_control (distributor_id,clear_datetime) values ('$session_dist_ver','$cdate')");
	$final_upd_qry1=mysqli_query($con,"UPDATE tbl_distributor_clear_whole_data_request set request_status='Complete',complete_date=NOW() WHERE distributor_id='$session_dist_ver' and request_status in ('Pending','Process')");
	if($final_upd_qry1)
	{
		$client_detail_profile=mysqli_query($con,"SELECT distributor_name FROM tbl_distributor WHERE distributor_id='$session_dist_ver'");
		$fetch_dist_data=mysqli_fetch_assoc($client_detail_profile);
		$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$session_dist_ver</td><td align='center' style='border:2px #d6d6d6 solid;'>$fetch_dist_data[distributor_name]</td></tr>";
	}
}

if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='Data Found' where job_name='Client BTHAWK Data Clear'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>BTHAWK Client Data Clear Cron Successfully Executed!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Client Id</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Client Name</b></td>
	</tr>
	$mail_body
	</table><br><br><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - Client Data Clear"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	// $headers .= 'Bcc: vijay.sharma@bthawk.com' . "\r\n"; 
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}
	
}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='No Data Found' where job_name='Client BTHAWK Data Clear'");
}
?>