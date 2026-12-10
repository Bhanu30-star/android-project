<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$cdate  = date("Y-m-d");
$mail_body="";
					
$select_product1 = mysqli_query($con, "SELECT product_id,product_name,stock_quantity,distributor_id FROM tbl_product where status='Active' and product_type ='Serial No' and serial_type ='Mobile' and maintain_inventory='Yes' and distributor_id in (select distributor_id from tbl_distributor where status='Active' and next_renew_date>='$cdate' and serialno_configuration ='Standard' and distributor_id not in (12,7363,10279))");
while ($fetch_product1 = mysqli_fetch_array($select_product1)) 
{
	$tamt_opening = $tamt_closing = 0;
	$session_dist_ver=$fetch_product1['distributor_id'];
	$product_id = $fetch_product1['product_id'];
	$product_name = $fetch_product1['product_name'];
													
	$product_detail = mysqli_query($con, "SELECT * FROM tbl_distributor_stock where date<='$cdate' and distributor_id='$session_dist_ver' and product_id='$product_id' order by date DESC limit 1");
	if (mysqli_num_rows($product_detail) > 0) {
		while ($fetch_detail = mysqli_fetch_array($product_detail)) {
			if ($fetch_detail['date'] == $cdate) {
				$tamt_opening = $fetch_detail['opening_stock'];
				$tamt_closing = $fetch_detail['closing_stock'];
				$date_insert=$fetch_detail['date'];
				$dstockid=$fetch_detail['distributor_stock_id'];
			} else {
				$tamt_opening = $fetch_detail['closing_stock'];
				$tamt_closing = $fetch_detail['closing_stock'];
				$date_insert=$fetch_detail['date'];
				$dstockid=$fetch_detail['distributor_stock_id'];
			}
		}
	}
	$temp_stockin = 0;
	$stockin_detail = mysqli_query($con, "SELECT * FROM tbl_product_serialno WHERE product_id='$product_id' AND status='Available' and user_id='0'");
	if (!$stockin_detail) {
		die("Query Error: " . mysqli_error($con));
	}

	$temp_stockin = mysqli_num_rows($stockin_detail);

													
	if($fetch_product1['stock_quantity']!=$tamt_closing)
	{
		$mydiff=$fetch_product1['stock_quantity']-$tamt_closing;
		$final_stock_check=$fetch_product1['stock_quantity'];
		$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$session_dist_ver</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_id (Product table)</td><td align='center' style='border:2px #d6d6d6 solid;'>$tamt_closing</td><td align='center' style='border:2px #d6d6d6 solid;'>$final_stock_check</td><td align='center' style='border:2px #d6d6d6 solid;'>$mydiff</td></tr>";
														
	}											

	if($tamt_closing!=$temp_stockin)
	{
		$mydiff=$tamt_closing-$temp_stockin;
		$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$session_dist_ver</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_id ($date_insert)</td><td align='center' style='border:2px #d6d6d6 solid;'>$tamt_closing</td><td align='center' style='border:2px #d6d6d6 solid;'>$temp_stockin</td><td align='center' style='border:2px #d6d6d6 solid;'>$mydiff</td></tr>";
														
	}
												
}

$cdate_datetime=date("Y-m-d")." ".date("h:i:s");					
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_datetime', remarks='Data Found' where job_name='Distributor Stock Difference'");
	echo $user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check Serial No Stock for having not update stock as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><td align='center' style='border:2px #d6d6d6 solid;'><b>Dist ID</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Product Id</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Client Current Stock</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Actual Stock</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Difference</b></td></tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'shilpa@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK System Status'; 

	$subject = "BTHAWK - INVALID Client Stock IMEI Detail"; 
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
