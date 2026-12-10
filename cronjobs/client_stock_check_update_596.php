<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$cdate  = date("Y-m-d");
$mail_body="";

$session_dist_ver='596';
$bill_financial_year = mysqli_query($con, "SELECT * FROM tbl_distributor_previous_data_record where start_date<='$cdate' && end_date>='$cdate'");
if (mysqli_num_rows($bill_financial_year) > 0) {
	while ($f_data_fetch = mysqli_fetch_assoc($bill_financial_year)) {
		$extra_link1 = $f_data_fetch['txn_table'];
		$extra_link2 = $f_data_fetch['txn_detail_table'];
		$extra_link3 = $f_data_fetch['purchase_txn_table'];
}
}
					
$select_product1 = mysqli_query($con, "SELECT product_id,product_name,stock_quantity FROM tbl_product where status='Active' and distributor_id='$session_dist_ver' and product_type not in ('Payout','Money Payout') and product_category!='BRANDING' and maintain_inventory='Yes' and consumable_raw_product in ('No','')");
$tamt_opening = $tamt_stockadd = $tamt_stocktrans = $tamt_stockrtn = $tamt_closing = $tamt_pdebitqty = $tsmt_pcreditqty = 0;
while ($fetch_product1 = mysqli_fetch_array($select_product1)) 
{
													$tamt_opening = $tamt_closing = $tamt_preturn = $total_c_qty = $tsmt_pcreditqty = $tamt_pdebitqty = $temp_inventory_price = 0;
													$product_id = $fetch_product1['product_id'];
													$product_name = $fetch_product1['product_name'];
													
													
													
													
													$product_preturn = mysqli_query($con, "SELECT return_quantity FROM tbl_purchase_return_transaction where  transaction_date='$cdate' and distributor_id='$session_dist_ver' and product_id='$product_id'");
													if (mysqli_num_rows($product_preturn) > 0) {
														while ($fetch_pdetail = mysqli_fetch_assoc($product_preturn)) {
															$tamt_preturn = $tamt_preturn + $fetch_pdetail['return_quantity'];
														}
													}


													$product_debitnote = mysqli_query($con, "SELECT quantity FROM tbl_party_debit_note where transaction_date='$cdate' and distributor_id='$session_dist_ver' and product_id='$product_id'");
													if (mysqli_num_rows($product_debitnote) > 0) {
														while ($fetch_pdebit = mysqli_fetch_assoc($product_debitnote)) {
															$tamt_pdebitqty = $tamt_pdebitqty + $fetch_pdebit['quantity'];
														}
													}

													$product_creditnote = mysqli_query($con, "SELECT quantity FROM tbl_party_credit_note where transaction_date='$cdate' and distributor_id='$session_dist_ver' and product_id='$product_id'");
													if (mysqli_num_rows($product_creditnote) > 0) {
														while ($fetch_pcredit = mysqli_fetch_assoc($product_creditnote)) {
															$tsmt_pcreditqty = $tsmt_pcreditqty + $fetch_pcredit['quantity'];
														}
													}


													$product_detail = mysqli_query($con, "SELECT * FROM tbl_distributor_stock where date<='$cdate' and distributor_id='$session_dist_ver' and product_id='$product_id' order by date DESC limit 1");
													if (mysqli_num_rows($product_detail) > 0) {
														while ($fetch_detail = mysqli_fetch_array($product_detail)) {
															if ($fetch_detail['date'] == $cdate) {
																$tamt_opening = $fetch_detail['opening_stock'];
																$tamt_closing = $fetch_detail['closing_stock'];
																$final_stock_id=$fetch_detail['distributor_stock_id'];
															} else {
																$tamt_opening = $fetch_detail['closing_stock'];
																$tamt_closing = $fetch_detail['closing_stock'];
																$final_stock_id=$fetch_detail['distributor_stock_id'];
															}
														}
													}

													$stockin_detail = mysqli_query($con, "SELECT sum(quantity) as tadd,sum(free_qty) as t_fqty FROM " . $extra_link3 . " where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Add' group by product_id");
													$temp_stockin = 0;
													if (mysqli_num_rows($stockin_detail) > 0) 
													{
														while ($fetch_stockin = mysqli_fetch_array($stockin_detail)) 
														{
															$temp_stockin = $temp_stockin + $fetch_stockin['tadd'] + $fetch_stockin['t_fqty'];
														}
														$tamt_stockadd = $temp_stockin;
													} else 
													{
														$tamt_stockadd = $temp_stockin;
													}
													
													
													

													$stockin_detail_current = mysqli_query($con, "SELECT sum(quantity) as tadd,sum(free_qty) as t_fqty FROM tbl_distributor_transaction where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Add' group by product_id");
													$temp_stockin = 0;
													if (mysqli_num_rows($stockin_detail_current) > 0) {
														while ($fetch_stockin = mysqli_fetch_array($stockin_detail_current)) {
															$temp_stockin = $temp_stockin + $fetch_stockin['tadd'] + $fetch_stockin['t_fqty'];
														}
														$tamt_stockadd = $temp_stockin;
													} else {
														$tamt_stockadd = $temp_stockin;
													}





													$stockin_detail_new = mysqli_query($con, "SELECT sum(quantity) as tadd FROM tbl_distributor_stock_add_reduce where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Add' group by product_id");
													if (mysqli_num_rows($stockin_detail_new) > 0) {
														while ($fetch_stockin = mysqli_fetch_array($stockin_detail_new)) {
															$tamt_stockadd = $tamt_stockadd + $fetch_stockin['tadd'];
														}
													}

													$stockout_detail = mysqli_query($con, "SELECT sum(quantity) as ttrans FROM " . $extra_link3 . " where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Transfer' group by product_id");
													$temp_stockout = 0;
													if (mysqli_num_rows($stockout_detail) > 0) {
														while ($fetch_stockout = mysqli_fetch_array($stockout_detail)) {
															$temp_stockout = $temp_stockout + $fetch_stockout['ttrans'];
														}
														$tamt_stocktrans = $temp_stockout;
													} else {
														$tamt_stocktrans = $temp_stockout;
													}

													$stockout_return = mysqli_query($con, "SELECT sum(quantity) as trtn FROM " . $extra_link3 . " where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Return' group by product_id");
													$temp_stockreturn = 0;
													if (mysqli_num_rows($stockout_return) > 0) {
														while ($fetch_stockreturn = mysqli_fetch_array($stockout_return)) {
															$temp_stockreturn = $temp_stockreturn + $fetch_stockreturn['trtn'];
														}
														$tamt_stockrtn = $temp_stockreturn;
													} else {
														$tamt_stockrtn = $temp_stockreturn;
													}
													
													
													$stockout_sale = mysqli_query($con, "SELECT " . $extra_link2 . ".quantity, " . $extra_link2 . ".free_qty FROM " . $extra_link1 . ", " . $extra_link2 . " where " . $extra_link1 . ".transaction_id = " . $extra_link2 . ".transaction_id and " . $extra_link1 . ".transaction_date='$cdate' and " . $extra_link1 . ".converted_transaction_id='' and " . $extra_link1 . ".performa_invoice='No' and " . $extra_link1 . ".transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and " . $extra_link2 . ".product_id='$product_id' and (" . $extra_link1 . ".source!='' or  " . $extra_link1 . ".txn_service_type='Retail') and " . $extra_link1 . ".invoice_add_date='0000-00-00' and ".$extra_link1.".bill_mode!='Auto'");
													$temp_stock_sale = 0;
													if (mysqli_num_rows($stockout_sale) > 0) {
														while ($fetch_stock_sale = mysqli_fetch_array($stockout_sale)) {
															$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
														}
													}
													
													if($extra_link1!='tbl_party_transaction')
													{
														$stockout_sale_current = mysqli_query($con, "SELECT tbl_party_transaction_detail.quantity, tbl_party_transaction_detail.free_qty FROM tbl_party_transaction, tbl_party_transaction_detail where tbl_party_transaction.transaction_id = tbl_party_transaction_detail.transaction_id and tbl_party_transaction.transaction_date ='$cdate' and tbl_party_transaction.converted_transaction_id='' and tbl_party_transaction.performa_invoice='No' and tbl_party_transaction.transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and tbl_party_transaction_detail.product_id='$product_id' and (tbl_party_transaction.source!='' or  tbl_party_transaction.txn_service_type='Retail') and tbl_party_transaction.invoice_add_date='0000-00-00' and tbl_party_transaction.bill_mode!='Auto'");
														if (mysqli_num_rows($stockout_sale_current) > 0) {
															while ($fetch_stock_sale = mysqli_fetch_array($stockout_sale_current)) {
																$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
															}
														}
													}
													
													$stockout_sale_1 = mysqli_query($con, "SELECT " . $extra_link2 . ".quantity, " . $extra_link2 . ".free_qty FROM " . $extra_link1 . ", " . $extra_link2 . " where " . $extra_link1 . ".transaction_id = " . $extra_link2 . ".transaction_id and " . $extra_link1 . ".invoice_add_date='$cdate' and " . $extra_link1 . ".converted_transaction_id='' and " . $extra_link1 . ".performa_invoice='No' and " . $extra_link1 . ".transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and " . $extra_link2 . ".product_id='$product_id' and (" . $extra_link1 . ".source!='' or  " . $extra_link1 . ".txn_service_type='Retail') and ".$extra_link1.".bill_mode!='Auto'");
													if (mysqli_num_rows($stockout_sale_1) > 0) {
														while ($fetch_stock_sale = mysqli_fetch_array($stockout_sale_1)) {
															$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
														}
													}
													
													if($extra_link1!='tbl_party_transaction')
													{
														$stockout_sale_current_2 = mysqli_query($con, "SELECT tbl_party_transaction_detail.quantity, tbl_party_transaction_detail.free_qty FROM tbl_party_transaction, tbl_party_transaction_detail where tbl_party_transaction.transaction_id = tbl_party_transaction_detail.transaction_id and tbl_party_transaction.invoice_add_date ='$cdate' and tbl_party_transaction.converted_transaction_id='' and tbl_party_transaction.performa_invoice='No' and tbl_party_transaction.transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and tbl_party_transaction_detail.product_id='$product_id' and (tbl_party_transaction.source!='' or  tbl_party_transaction.txn_service_type='Retail') and tbl_party_transaction.bill_mode!='Auto'");
														if (mysqli_num_rows($stockout_sale_current_2) > 0) {
															while ($fetch_stock_sale = mysqli_fetch_array($stockout_sale_current_2)) {
																$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
															}
														}
													}

													$stockout_sale2 = mysqli_query($con, "SELECT tbl_party_transaction_consumable_detail.total_qty_consume FROM " . $extra_link1 . "," . $extra_link2 . ",tbl_party_transaction_consumable_detail where " . $extra_link1 . ".transaction_id = " . $extra_link2 . ".transaction_id and ".$extra_link2.".transaction_detail_id= tbl_party_transaction_consumable_detail.transaction_detail_id and  tbl_party_transaction_consumable_detail.consume_product_id='$product_id' and   " . $extra_link1 . ".transaction_date='$cdate' and " . $extra_link1 . ".transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and (" . $extra_link1 . ".source!='' or  " . $extra_link1 . ".txn_service_type='Retail')");
													if (mysqli_num_rows($stockout_sale2) > 0) {
														while ($fetch_stock_sale1 = mysqli_fetch_array($stockout_sale2)) {
															$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale1['total_qty_consume'];
														}
													}

													$mat_issue_detail = mysqli_query($con, "SELECT sum(quantity) as trtn FROM tbl_distributor_material_transfer where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and status!='Deleted' group by product_id");
													$temp_matissue = 0;
													if (mysqli_num_rows($mat_issue_detail) > 0) {
														while ($fetch_matissue = mysqli_fetch_array($mat_issue_detail)) {
															$temp_matissue = $temp_matissue + $fetch_matissue['trtn'];
														}
													}

													$mat_received_detail = mysqli_query($con, "SELECT sum(quantity) as trtn FROM tbl_distributor_material_received where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' group by product_id");
													$temp_matreceived = 0;
													if (mysqli_num_rows($mat_received_detail) > 0) {
														while ($fetch_matissue = mysqli_fetch_array($mat_received_detail)) {
															$temp_matreceived = $temp_matreceived + $fetch_matissue['trtn'];
														}
													}

													$damage_detail = mysqli_query($con, "SELECT sum(quantity) as damageqty FROM tbl_distributor_damage_stock_master where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and status='Complete' group by product_id");
													$temp_damagestock = 0;
													if (mysqli_num_rows($damage_detail) > 0) {
														while ($fetch_damagestock = mysqli_fetch_array($damage_detail)) {
															$temp_damagestock = $temp_damagestock + $fetch_damagestock['damageqty'];
														}
													}

													$damage_detail_new = mysqli_query($con, "SELECT sum(quantity) as tadd FROM tbl_distributor_stock_add_reduce where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Reduce' group by product_id");
													if (mysqli_num_rows($damage_detail_new) > 0) {
														while ($fetch_stockin = mysqli_fetch_array($damage_detail_new)) {
															$temp_damagestock = $temp_damagestock + $fetch_stockin['tadd'];
														}
													}


													$stockcancel_sale = mysqli_query($con, "SELECT tbl_bill_cancel_detail.quantity, tbl_bill_cancel_detail.free_qty FROM tbl_bill_cancel, tbl_bill_cancel_detail where tbl_bill_cancel.transaction_id = tbl_bill_cancel_detail.transaction_id and tbl_bill_cancel.invoice_add_date='$cdate' and tbl_bill_cancel.converted_transaction_id='' and tbl_bill_cancel.transaction_from in (select user_id from tbl_user where `distributor_id`='$session_dist_ver') and tbl_bill_cancel_detail.product_id='$product_id' and tbl_bill_cancel.source='' and tbl_bill_cancel.stock_add='Admin'");
													$temp_stockcancel_sale = 0;
													if (mysqli_num_rows($stockcancel_sale) > 0) {
														while ($fetch_stock_sale = mysqli_fetch_array($stockcancel_sale)) {
															$temp_stockcancel_sale = $temp_stockcancel_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
														}
													}

													$stockcancel_sale1 = mysqli_query($con, "SELECT tbl_bill_cancel_detail.quantity, tbl_bill_cancel_detail.free_qty FROM tbl_bill_cancel, tbl_bill_cancel_detail where tbl_bill_cancel.transaction_id = tbl_bill_cancel_detail.transaction_id and tbl_bill_cancel.transaction_date='$cdate' and tbl_bill_cancel.converted_transaction_id='' and tbl_bill_cancel.transaction_from in (select user_id from tbl_user where `distributor_id`='$session_dist_ver') and tbl_bill_cancel_detail.product_id='$product_id' and tbl_bill_cancel.source='' and tbl_bill_cancel.stock_add='Admin' and tbl_bill_cancel.invoice_add_date='0000-00-00'");
													if (mysqli_num_rows($stockcancel_sale1) > 0) {
														while ($fetch_stock_sale = mysqli_fetch_array($stockcancel_sale1)) {
															$temp_stockcancel_sale = $temp_stockcancel_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
														}
													}



													$final_stock_check=$tamt_opening+$tamt_stockadd-$tamt_stocktrans+$tamt_stockrtn-$tamt_preturn-$tamt_pdebitqty+$tsmt_pcreditqty-$temp_stock_sale;
													if($tamt_closing!=$final_stock_check)
													{
														$mydiff=$tamt_closing-$final_stock_check;
														$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$session_dist_ver</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_id (Stock table)</td><td align='center' style='border:2px #d6d6d6 solid;'>$tamt_closing</td><td align='center' style='border:2px #d6d6d6 solid;'>$final_stock_check</td><td align='center' style='border:2px #d6d6d6 solid;'>$mydiff</td></tr>";
														
														$update = mysqli_query($con, "update tbl_distributor_stock set closing_stock='$final_stock_check' where distributor_stock_id='$final_stock_id' and distributor_id='$session_dist_ver' and product_id='$product_id'");
														
													}
													if($fetch_product1['stock_quantity']!=$final_stock_check)
													{
														$mydiff=$fetch_product1['stock_quantity']-$final_stock_check;
														$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$session_dist_ver</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_id (Product table)</td><td align='center' style='border:2px #d6d6d6 solid;'>$tamt_closing</td><td align='center' style='border:2px #d6d6d6 solid;'>$final_stock_check</td><td align='center' style='border:2px #d6d6d6 solid;'>$mydiff</td></tr>";
														
														$update = mysqli_query($con, "update tbl_product set stock_quantity='$final_stock_check' where distributor_id='$session_dist_ver' and product_id='$product_id'");
														
														
													}

												}

$cdate_datetime=date("Y-m-d")." ".date("h:i:s");					
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_datetime', remarks='Data Found' where job_name='Distributor Stock Difference'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check tbl_distributor_stock for having not update stock as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><td align='center' style='border:2px #d6d6d6 solid;'><b>Dist ID</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Product Id</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Client Current Stock</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Actual tock</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Difference</b></td></tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'shilpa@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK System Status'; 

	$subject = "BTHAWK - INVALID Client STOCK Detail"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}
}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_datetime', remarks='No Data Found' where job_name='Distributor Stock Difference'");
}

?>
