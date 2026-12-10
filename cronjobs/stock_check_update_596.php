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
$res_user = mysqli_query($con, "select user_id  from tbl_user where distributor_id='$session_dist_ver' and status='Active'");
while ($fetch_user = mysqli_fetch_assoc($res_user)) 
{
	$temp_user_id = $fetch_user['user_id'];
	$select_product1 = mysqli_query($con, "select product_id from tbl_product where status='Active' and distributor_id='$session_dist_ver'");
	$tamt_opening = $tamt_stockin = $tamt_stockout = $tamt_closing = 0;
	while ($fetch_product1 = mysqli_fetch_array($select_product1)) 
	{
		$product_id = $fetch_product1['product_id'];
		$opening_stock = 0;
		$closing_stock = 0;
		$stock_in = 0;
		$stock_out = 0;
		$stock_return = 0;
		$temp_stockcancel_sale = 0;
		$product_detail = mysqli_query($con, "SELECT * FROM tbl_user_stock where date<='$cdate' and user_id='$temp_user_id' and product_id='$product_id' order by date DESC limit 1");
		if (mysqli_num_rows($product_detail) > 0) 
		{
				$fetch_detail = mysqli_fetch_array($product_detail);
			
				if ($fetch_detail['date'] == $cdate) {
					$opening_stock = $fetch_detail['opening_stock'];
					$closing_stock = $fetch_detail['quantity'];
					$final_stock_id=$fetch_detail['user_product_id'];
				} else {
					$opening_stock = $fetch_detail['quantity'];
					$closing_stock = $fetch_detail['quantity'];
					$final_stock_id=$fetch_detail['user_product_id'];
				}

				$stockin_detail = mysqli_query($con, "SELECT SUM(tbl_user_request_detail.quantity) as total_qty FROM tbl_user_request, tbl_user_request_detail where tbl_user_request.transaction_id = tbl_user_request_detail.transaction_id and tbl_user_request.complete_date='$cdate' and tbl_user_request.user_id='$temp_user_id' and tbl_user_request_detail.product_id='$product_id' and tbl_user_request.status='Complete'");
				$stock_in = 0;
				if ($stockin_detail && mysqli_num_rows($stockin_detail) > 0) {
					$fetch_stockin = mysqli_fetch_assoc($stockin_detail);
					$stock_in = $fetch_stockin['total_qty'] ?? 0;
				} 
				
				$stockout_detail = mysqli_query($con, "SELECT SUM(tbl_party_transaction_detail.quantity) as total_qty FROM tbl_party_transaction, tbl_party_transaction_detail where tbl_party_transaction.transaction_id = tbl_party_transaction_detail.transaction_id and tbl_party_transaction.transaction_date='$cdate' and tbl_party_transaction.transaction_from='$temp_user_id' and tbl_party_transaction_detail.product_id='$product_id' and source='' and bill_mode!='Auto'");
				$stock_out = 0;
				if ($stockout_detail && mysqli_num_rows($stockout_detail) > 0) 
				{
					$fetch_stockout = mysqli_fetch_assoc($stockout_detail);
					$stock_out = $fetch_stockout['total_qty'] ?? 0;
				}
			


				$stockcancel_sale = mysqli_query($con, "SELECT sum(tbl_bill_cancel_detail.quantity+tbl_bill_cancel_detail.free_qty) as totalqty FROM tbl_bill_cancel, tbl_bill_cancel_detail where tbl_bill_cancel.transaction_id = tbl_bill_cancel_detail.transaction_id and tbl_bill_cancel.transaction_date='$cdate' and tbl_bill_cancel.converted_transaction_id='' and tbl_bill_cancel.transaction_from='$temp_user_id' and tbl_bill_cancel_detail.product_id='$product_id' and tbl_bill_cancel.source='' and tbl_bill_cancel.stock_add='Admin'");
				
				$temp_stockcancel_sale = 0;
				if ($stockcancel_sale && mysqli_num_rows($stockcancel_sale) > 0) 
				{
					$fetch_stock_sale = mysqli_fetch_assoc($stockcancel_sale);
					$temp_stockcancel_sale = $fetch_stock_sale['totalqty'] ?? 0;
				}

				$stockreturn_detail = mysqli_query($con, "SELECT sum(quantity) as totalqty FROM tbl_distributor_transaction where distributor_id='$session_dist_ver' and transaction_date='$cdate' and user_id='$temp_user_id' and product_id='$product_id' and txn_type='Return'");
				$stock_return = 0;
				if ($stockreturn_detail && mysqli_num_rows($stockreturn_detail) > 0) 
				{
					$fetch_stockreturn = mysqli_fetch_assoc($stockreturn_detail);
					$stock_return = $fetch_stockreturn['totalqty'] ?? 0;
				}
				
			
				
			}
		
		$final_stock_check=$opening_stock+$stock_in-$stock_out-$stock_return-$temp_stockcancel_sale;
		if($closing_stock!=$final_stock_check)
		{
			$mydiff=$closing_stock-$final_stock_check;
			$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$session_dist_ver</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$closing_stock</td><td align='center' style='border:2px #d6d6d6 solid;'>$final_stock_check</td><td align='center' style='border:2px #d6d6d6 solid;'>$mydiff</td></tr>";
			
			$update = mysqli_query($con, "update tbl_user_stock set quantity='$final_stock_check' where user_product_id='$final_stock_id' and user_id='$temp_user_id' and product_id='$product_id'");
			
		}
	}
}
					
if($mail_body!="")
{
	$cdate_datetime=date("Y-m-d")." ".date("h:i:s");
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_datetime', remarks='Data Found' where job_name='FSE Stock Difference'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check tbl_user_stock for having not update stock as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><td align='center' style='border:2px #d6d6d6 solid;'><b>Dist ID</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Product Id</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>FSE Current Stock</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Actual tock</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Difference</b></td></tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'shilpa@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK System Status'; 

	$subject = "BTHAWK - INVALID USER STOCK"; 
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


?>
