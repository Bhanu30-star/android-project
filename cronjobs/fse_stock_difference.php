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
$ck=1;
$res = mysqli_query($con,"select user_id,distributor_id,user_name,user_phone from tbl_user where status='Active' and next_renew_date >='$cdate' order by distributor_id asc"); 
while($fetch_distributor=mysqli_fetch_assoc($res))
{
	$temp_dis_id=$fetch_distributor['distributor_id'];
	$temp_user_id=$fetch_distributor['user_id'];
	$temp_user_name=$fetch_distributor['user_name'];
	$temp_user_phone=$fetch_distributor['user_phone'];
	$select_product1 = mysqli_query($con,"select product_id,stock_quantity,product_type,product_name from tbl_product where distributor_id='$temp_dis_id' and product_type not in ('Payout','Money Payout','RET PAYOUT') and product_category!='BRANDING' and maintain_inventory='Yes' and status!='Deleted'");  
	while($fetch_product1=mysqli_fetch_array($select_product1))
	{
		$product_id=$fetch_product1['product_id'];
		$product_name=$fetch_product1['product_name'];
		$opening_stock=$closing_stock=$stock_in=$stock_out=$stock_return=0;
		
		$temp_stockcancel_sale=$stock_return=$temp_stockreturn=0;
		$stock_out=$temp_stockout=0;
		
		$product_detail=mysqli_query($con,"SELECT * FROM tbl_user_stock where date<='$cdate' and user_id='$temp_user_id' and product_id='$product_id' order by date DESC limit 1");
		if(mysqli_num_rows($product_detail)>0)
		{     
			while($fetch_detail=mysqli_fetch_array($product_detail))
			{
				if($fetch_detail['date']==$cdate)
				{
					$opening_stock=$fetch_detail['opening_stock'];
					$closing_stock=$fetch_detail['quantity'];
				}
				else
				{
					$opening_stock=$fetch_detail['quantity'];
					$closing_stock=$fetch_detail['quantity'];
				}										
				$stockin_detail=mysqli_query($con,"SELECT * FROM tbl_user_request,tbl_user_request_detail where tbl_user_request.transaction_id = tbl_user_request_detail.transaction_id and tbl_user_request.complete_date='$cdate' and tbl_user_request.user_id='$temp_user_id' and tbl_user_request_detail.product_id='$product_id' and tbl_user_request.status='Complete'");
				$stock_in=$temp_stockin=0;
				if(mysqli_num_rows($stockin_detail)>0)
				{     
					while($fetch_stockin=mysqli_fetch_array($stockin_detail))
					{
						$temp_stockin=$temp_stockin+$fetch_stockin['quantity'];
					}
					$stock_in=$temp_stockin;
				}
				$stockout_detail=mysqli_query($con,"SELECT * FROM tbl_party_transaction,tbl_party_transaction_detail where tbl_party_transaction.transaction_id=tbl_party_transaction_detail.transaction_id and tbl_party_transaction.transaction_date='$cdate' and tbl_party_transaction.transaction_from='$temp_user_id' and tbl_party_transaction_detail.product_id='$product_id' and source=''");
				$stock_out=$temp_stockout=0;
				if(mysqli_num_rows($stockout_detail)>0)
				{     
					while($fetch_stockout=mysqli_fetch_array($stockout_detail))
					{
						$temp_stockout=$temp_stockout+$fetch_stockout['quantity'];
					}
					$stock_out=$temp_stockout;
				}
				$stockreturn_detail=mysqli_query($con,"SELECT * FROM tbl_distributor_transaction where distributor_id='$temp_dis_id' and transaction_date='$cdate' and user_id='$temp_user_id' and product_id='$product_id' and txn_type='Return'");
				$stock_return=$temp_stockreturn=0;
				if(mysqli_num_rows($stockreturn_detail)>0)
				{     
					while($fetch_stockreturn=mysqli_fetch_array($stockreturn_detail))
					{
						$temp_stockreturn=$temp_stockreturn+$fetch_stockreturn['quantity'];
					}
					$stock_return=$temp_stockreturn;
				}


				$stockcancel_sale = mysqli_query($con, "SELECT tbl_bill_cancel_detail.quantity, tbl_bill_cancel_detail.free_qty FROM tbl_bill_cancel, tbl_bill_cancel_detail where tbl_bill_cancel.transaction_id = tbl_bill_cancel_detail.transaction_id and tbl_bill_cancel.transaction_date='$cdate' and tbl_bill_cancel.converted_transaction_id='' and tbl_bill_cancel.transaction_from='$temp_user_id' and tbl_bill_cancel_detail.product_id='$product_id' and tbl_bill_cancel.source='' and tbl_bill_cancel.stock_add='Admin'");
				$temp_stockcancel_sale = 0;
				if (mysqli_num_rows($stockcancel_sale) > 0) {
					while ($fetch_stock_sale = mysqli_fetch_array($stockcancel_sale)) {
						$temp_stockcancel_sale = $temp_stockcancel_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
					}
				}
				
			} 
		}
		$closing_stock=round($closing_stock,2);
		$cal_closing_stock=round($opening_stock+$stock_in-$stock_out-$stock_return-$temp_stockcancel_sale,2);
		if($cal_closing_stock!=$closing_stock)
		{
			$res_dist = mysqli_query($con,"select distributor_name,phone_no from tbl_distributor where distributor_id='$temp_dis_id'");   
			$fetch_dist=mysqli_fetch_assoc($res_dist);
			$temp_dist_name=$fetch_dist['distributor_name'];
			$temp_dist_phone=$fetch_dist['phone_no'];
			$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>".$ck++."</td><td align='center' style='border:2px #d6d6d6 solid;'>$temp_dis_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$temp_dist_name - $temp_dist_phone</td><td align='center' style='border:2px #d6d6d6 solid;'>$temp_user_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$temp_user_name - $temp_user_phone</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_name</td><td align='center' style='border:2px #d6d6d6 solid;'>$closing_stock</td><td align='center' style='border:2px #d6d6d6 solid;'>$cal_closing_stock</td></tr>";
		}
	} 
}

if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$da', remarks='Data Found' where job_name='FSE Stock Difference'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check TBL_USER_STOCK for different stock quantity as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>#</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Client ID</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Client Detail</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>FSE ID</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>FSE Name</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Product-Name</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>BTHAWK Stock</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Actual-Stock</b></td>
	</tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK System Status'; 

	$subject = "BTHAWK - FSE STOCK DIFFERENCE"; 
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
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$da', remarks='No Data Found' where job_name='FSE Stock Difference'");
}

?>
