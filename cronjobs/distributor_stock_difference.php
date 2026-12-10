<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$cdate  = date("Y-m-d");
$da =$cdate." ".$scro;
$mail_body="";
$res = mysqli_query($con,"select distributor_id,distributor_name,phone_no from tbl_distributor where next_renew_date>='$cdate' and status='Active' and distributor_id in (select distributor_id from tbl_client_service where self_bthawk='Yes') and distributor_category NOT LIKE '%Ecommerce%'");   
while($fetch_distributor=mysqli_fetch_assoc($res))
{
	$ver=$fetch_distributor['distributor_id'];
	$temp_dist_name=$fetch_distributor['distributor_name'];
	$temp_dist_phone=$fetch_distributor['phone_no'];
	$res11=mysqli_query($con,"SELECT product_id,stock_quantity,product_type,product_name FROM tbl_product where status='Active' and distributor_id='$ver' and product_type not in ('Payout','Money Payout','RET PAYOUT','Commission') and product_category!='BRANDING' and maintain_inventory='Yes' and consumable_raw_product='No'");
	while($fetch_product1=mysqli_fetch_assoc($res11))
	{
		$stock_quan_detail=round($fetch_product1['stock_quantity']);
		$tamt_opening=$tamt_closing=$tamt_preturn=$total_c_qty=$tsmt_pcreditqty=$tamt_pdebitqty=$temp_inventory_price=0;
		$product_id=$fetch_product1['product_id'];
		$product_name=$fetch_product1['product_name'];
		$purchase_price=$fetch_product1['purchase_price'];
		$CGST=$fetch_product1['CGST'];
		$SGST=$fetch_product1['SGST'];
		$IGST=$fetch_product1['IGST'];
		
		$product_preturn=mysqli_query($con,"SELECT return_quantity FROM tbl_purchase_return_transaction where  transaction_date='$cdate' and distributor_id='$ver' and product_id='$product_id'");
		if(mysqli_num_rows($product_preturn)>0)
		{  
			while($fetch_pdetail=mysqli_fetch_assoc($product_preturn))
			{
				$tamt_preturn=$tamt_preturn+$fetch_pdetail['return_quantity'];
			}
		}											
		$product_debitnote=mysqli_query($con,"SELECT quantity FROM tbl_party_debit_note where transaction_date='$cdate' and distributor_id='$ver' and product_id='$product_id'");
		if(mysqli_num_rows($product_debitnote)>0)
		{  
			while($fetch_pdebit=mysqli_fetch_assoc($product_debitnote))
			{
				$tamt_pdebitqty=$tamt_pdebitqty+$fetch_pdebit['quantity'];
			}
		}
													
		$product_creditnote=mysqli_query($con,"SELECT quantity FROM tbl_party_credit_note where transaction_date='$cdate' and distributor_id='$ver' and product_id='$product_id'");
		if(mysqli_num_rows($product_creditnote)>0)
		{  
			while($fetch_pcredit=mysqli_fetch_assoc($product_creditnote))
			{
				$tsmt_pcreditqty=$tsmt_pcreditqty+$fetch_pcredit['quantity'];
			}
		}										
													
		$product_detail=mysqli_query($con,"SELECT * FROM tbl_distributor_stock where date<='$cdate' and distributor_id='$ver' and product_id='$product_id' order by date DESC limit 1");
		if(mysqli_num_rows($product_detail)>0)
		{  
			while($fetch_detail=mysqli_fetch_array($product_detail))
			{
				if($fetch_detail['date']==$cdate)
				{
					$tamt_opening=$fetch_detail['opening_stock'];
					$tamt_closing=$fetch_detail['closing_stock'];
				}
				else
				{
					$tamt_opening=$fetch_detail['closing_stock'];
					$tamt_closing=$fetch_detail['closing_stock'];
				}
			}
		}
																
		$stockin_detail=mysqli_query($con,"SELECT sum(quantity) as tadd,sum(free_qty) as t_fqty FROM tbl_distributor_transaction where distributor_id='$ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Add' group by product_id");
		$temp_stockin=$tamt_stockadd=0;
		if(mysqli_num_rows($stockin_detail)>0)
		{     
			while($fetch_stockin=mysqli_fetch_array($stockin_detail))
			{
				$temp_stockin=$temp_stockin+$fetch_stockin['tadd']+$fetch_stockin['t_fqty'];
			}
			$tamt_stockadd=$temp_stockin;
		}
		
		$stockin_detail_new=mysqli_query($con,"SELECT sum(quantity) as tadd FROM tbl_distributor_stock_add_reduce where distributor_id='$ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Add' group by product_id");
		if(mysqli_num_rows($stockin_detail_new)>0)
		{     
			while($fetch_stockin=mysqli_fetch_array($stockin_detail_new))
			{
				$tamt_stockadd=$tamt_stockadd+$fetch_stockin['tadd'];
			}
		}
		
		
		$stockout_detail=mysqli_query($con,"SELECT sum(quantity) as ttrans FROM tbl_distributor_transaction where distributor_id='$ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Transfer' group by product_id");
		$temp_stockout=$tamt_stocktrans=0;
		if(mysqli_num_rows($stockout_detail)>0)
		{     
			while($fetch_stockout=mysqli_fetch_array($stockout_detail))
			{
				$temp_stockout=$temp_stockout+$fetch_stockout['ttrans'];
			}
			$tamt_stocktrans=$temp_stockout;
		}													
		$stockout_return=mysqli_query($con,"SELECT sum(quantity) as trtn FROM tbl_distributor_transaction where distributor_id='$ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Return' group by product_id");
		$temp_stockreturn=$tamt_stockrtn=0;
		if(mysqli_num_rows($stockout_return)>0)
		{     
			while($fetch_stockreturn=mysqli_fetch_array($stockout_return))
			{
				$temp_stockreturn=$temp_stockreturn+$fetch_stockreturn['trtn'];
			}
			$tamt_stockrtn=$temp_stockreturn;
		}
		
		$stockout_sale_current = mysqli_query($con, "SELECT tbl_party_transaction_detail.quantity, tbl_party_transaction_detail.free_qty FROM tbl_party_transaction, tbl_party_transaction_detail where tbl_party_transaction.transaction_id = tbl_party_transaction_detail.transaction_id and tbl_party_transaction.transaction_date ='$cdate' and tbl_party_transaction.converted_transaction_id='' and tbl_party_transaction.performa_invoice='No' and tbl_party_transaction.transaction_from in (select user_id from tbl_user where `distributor_id` = '$ver') and tbl_party_transaction_detail.product_id='$product_id' and (tbl_party_transaction.source!='' or  tbl_party_transaction.txn_service_type='Retail') and tbl_party_transaction.invoice_add_date='0000-00-00' and tbl_party_transaction.bill_mode!='Auto'");
		if (mysqli_num_rows($stockout_sale_current) > 0) {
			while ($fetch_stock_sale = mysqli_fetch_array($stockout_sale_current)) {
				$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
			}
		}
		
		
		$stockout_sale_current1 = mysqli_query($con, "SELECT tbl_party_transaction_detail.quantity, tbl_party_transaction_detail.free_qty FROM tbl_party_transaction, tbl_party_transaction_detail where tbl_party_transaction.transaction_id = tbl_party_transaction_detail.transaction_id and tbl_party_transaction.invoice_add_date ='$cdate' and tbl_party_transaction.converted_transaction_id='' and tbl_party_transaction.performa_invoice='No' and tbl_party_transaction.transaction_from in (select user_id from tbl_user where `distributor_id` = '$ver') and tbl_party_transaction_detail.product_id='$product_id' and (tbl_party_transaction.source!='' or  tbl_party_transaction.txn_service_type='Retail') and tbl_party_transaction.bill_mode!='Auto'");
		if (mysqli_num_rows($stockout_sale_current1) > 0) {
			while ($fetch_stock_sale = mysqli_fetch_array($stockout_sale_current1)) {
				$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
			}
		}
													
		$stockout_sale2=mysqli_query($con,"SELECT tbl_party_transaction_consumable_detail.total_qty_consume FROM tbl_party_transaction, tbl_party_transaction_detail,tbl_party_transaction_consumable_detail where tbl_party_transaction.transaction_id = tbl_party_transaction_detail.transaction_id and tbl_party_transaction_detail.transaction_detail_id = tbl_party_transaction_consumable_detail.transaction_detail_id and tbl_party_transaction_consumable_detail.consume_product_id='$product_id' and   tbl_party_transaction.transaction_date='$cdate' and tbl_party_transaction.transaction_from in (select user_id from tbl_user where `distributor_id` = '$ver') and (tbl_party_transaction.source!='' or tbl_party_transaction.txn_service_type='Retail')");
		if(mysqli_num_rows($stockout_sale2)>0)
		{     
			while($fetch_stock_sale1=mysqli_fetch_array($stockout_sale2))
			{
				$temp_stock_sale=$temp_stock_sale+$fetch_stock_sale1['total_qty_consume'];
			}
		}
		
													
		$damage_detail=mysqli_query($con,"SELECT sum(quantity) as damageqty FROM tbl_distributor_damage_stock_master where distributor_id='$ver' and product_id='$product_id' and transaction_date='$cdate' and status='Complete' group by product_id");
		$temp_damagestock=0;
		if(mysqli_num_rows($damage_detail)>0)
		{     
			while($fetch_damagestock=mysqli_fetch_array($damage_detail))
			{
				$temp_damagestock=$temp_damagestock+$fetch_damagestock['damageqty'];
			}
		}
		
		$damage_detail_new=mysqli_query($con,"SELECT sum(quantity) as tadd FROM tbl_distributor_stock_add_reduce where distributor_id='$ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Reduce' group by product_id");
		if(mysqli_num_rows($damage_detail_new)>0)
		{     
			while($fetch_stockin=mysqli_fetch_array($damage_detail_new))
			{
				$temp_damagestock=$temp_damagestock+$fetch_stockin['tadd'];
			}
		}
		
		$stockcancel_sale = mysqli_query($con, "SELECT tbl_bill_cancel_detail.quantity, tbl_bill_cancel_detail.free_qty FROM tbl_bill_cancel, tbl_bill_cancel_detail where tbl_bill_cancel.transaction_id = tbl_bill_cancel_detail.transaction_id and tbl_bill_cancel.transaction_date='$cdate' and tbl_bill_cancel.converted_transaction_id='' and tbl_bill_cancel.transaction_from in (select user_id from tbl_user where `distributor_id`='$ver') and tbl_bill_cancel_detail.product_id='$product_id' and tbl_bill_cancel.source='' and tbl_bill_cancel.stock_add='Admin'");
		$temp_stockcancel_sale = 0;
		if (mysqli_num_rows($stockcancel_sale) > 0) {
			while ($fetch_stock_sale = mysqli_fetch_array($stockcancel_sale)) {
				$temp_stockcancel_sale = $temp_stockcancel_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
			}
		}
		
		$performa_detail=mysqli_query($con,"SELECT sum(quantity) as issueqty FROM tbl_party_transaction_detail_performa where product_id='$product_id' and insert_date='$cdate' and transaction_id in (select transaction_id from tbl_party_transaction_performa where status!='Deleted' and source='Web' and invoice_type='Performa Invoice') group by product_id");
		$temp_performa_issue=0;
		if(mysqli_num_rows($performa_detail)>0)
		{     
			while($fetch_issuestock=mysqli_fetch_array($performa_detail))
			{
				$temp_performa_issue=$temp_performa_issue+$fetch_issuestock['issueqty'];
			}
		}
													
		$performa_detail=mysqli_query($con,"SELECT quantity,txn_type FROM tbl_party_transaction_detail_performa_other where product_id='$product_id' and insert_date='$cdate' and transaction_id in (select transaction_id from tbl_party_transaction_performa where status!='Deleted' and source='Web' and invoice_type='Performa Invoice')");
		$temp_performa_received=0;
		if(mysqli_num_rows($performa_detail)>0)
		{     
			while($fetch_issuestock=mysqli_fetch_array($performa_detail))
			{
				if($fetch_issuestock['txn_type']=='Add')
					$temp_performa_issue=$temp_performa_issue+$fetch_issuestock['quantity'];
				else
					$temp_performa_received=$temp_performa_received+$fetch_issuestock['quantity'];
			}
		}
		
		$mat_issue_detail = mysqli_query($con, "SELECT sum(quantity) as trtn FROM tbl_distributor_material_transfer where product_id='$product_id' and transaction_date='$cdate' and status!='Deleted' group by product_id");
		$temp_matissue = 0;
		if (mysqli_num_rows($mat_issue_detail) > 0) {
			while ($fetch_matissue = mysqli_fetch_array($mat_issue_detail)) {
				$temp_matissue = $temp_matissue + $fetch_matissue['trtn'];
			}
		}

		$mat_received_detail = mysqli_query($con, "SELECT sum(quantity) as trtn FROM tbl_distributor_material_received where product_id='$product_id' and transaction_date='$cdate' group by product_id");
		$temp_matreceived = 0;
		if (mysqli_num_rows($mat_received_detail) > 0) {
			while ($fetch_matissue = mysqli_fetch_array($mat_received_detail)) {
				$temp_matreceived = $temp_matreceived + $fetch_matissue['trtn'];
			}
		}
		
		$temp_inventory_price=round($tamt_opening+$tamt_stockadd-$tamt_preturn-$tamt_stocktrans+$tamt_stockrtn-$tamt_pdebitqty+$tsmt_pcreditqty-$temp_stock_sale-$temp_damagestock-$temp_performa_issue+$temp_performa_received+$temp_stockcancel_sale-$temp_matissue+$temp_matreceived);

		//$temp_inventory_price=round($temp_inventory_price);
		$tamt_closing=round($tamt_closing);
		
		if($tamt_closing!=$temp_inventory_price)
		{ 
			$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$ver</td><td align='center' style='border:2px #d6d6d6 solid;'>$temp_dist_name - $temp_dist_phone</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_name</td><td align='center' style='border:2px #d6d6d6 solid;'>$tamt_closing</td><td align='center' style='border:2px #d6d6d6 solid;'>$temp_inventory_price</td><td align='center' style='border:2px #d6d6d6 solid;'>Distributor stock Table</td></tr>";
		}
		if($temp_inventory_price!=$stock_quan_detail)
		{
			$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$ver</td><td align='center' style='border:2px #d6d6d6 solid;'>$temp_dist_name - $temp_dist_phone</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_name</td><td align='center' style='border:2px #d6d6d6 solid;'>$stock_quan_detail</td><td align='center' style='border:2px #d6d6d6 solid;'>$temp_inventory_price</td><td align='center' style='border:2px #d6d6d6 solid;'>Product Table</td></tr>";
		}	
	}
}


if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$da', remarks='Data Found' where job_name='Distributor Stock Difference'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check TBL_DISTRIBUTOR_STOCK,TBL_PRODUCT for different stock quantity as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><th align='center' style='border:2px #d6d6d6 solid;'>Distributor-Id</th><th align='center' style='border:2px #d6d6d6 solid;'>Distributor-Detail</th><th align='center' style='border:2px #d6d6d6 solid;'>Product-Id</th><th align='center' style='border:2px #d6d6d6 solid;'>Product-Name</th><th align='center' style='border:2px #d6d6d6 solid;'>BTHAWK Stock</th><th align='center' style='border:2px #d6d6d6 solid;'>Actual Stock</th><th align='center' style='border:2px #d6d6d6 solid;'>Status</th></tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'TechSupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - DISTRIBUTOR STOCK DIFFERENCE"; 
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
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$da', remarks='No Data Found' where job_name='Distributor Stock Difference'");
}

?>
