<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$da  = date("Y-m-d");
$cdate =$da." ".$scro;
$mail_body="";
$res = mysqli_query($con,"select * from vwZeroPurchasePrice");   
if(mysqli_num_rows($res)>0)
{
	while($select_record=mysqli_fetch_assoc($res))
	{
		$txn_id=$select_record['transaction_id'];
		$product_id=$select_record['product_id'];
		$dtr_id=$select_record['distributor_id'];
		$check_price=mysqli_query($con,"select * from tbl_product where product_id='$product_id' and distributor_id='$dtr_id' and purchase_price!='0'");
		if(mysqli_num_rows($check_price)>0)
		{
			
			$search_distselect=mysqli_query($con,"select distributor_name,phone_no from tbl_distributor where distributor_id='$dtr_id'");
			$fetch_dist=mysqli_fetch_array($search_distselect);
			$dist_name=$fetch_dist['distributor_name'];
			$dist_phoneno=$fetch_dist['phone_no'];
			
			$search_partyselect=mysqli_query($con,"select product_name from tbl_product where product_id='$product_id'");
			$fetch_pro=mysqli_fetch_array($search_partyselect);
			$pro_name=$fetch_pro['product_name'];
			
			$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$txn_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$pro_name</td><td align='center' style='border:2px #d6d6d6 solid;'>$dtr_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$dist_name - $dist_phoneno</td></tr>";
		}
	}
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Data Found' where job_name='Zero Purchase Price'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check TBL_DISTRIBUTOR_TRANSACTION for having Zero Purchase Price as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><td align='center' style='border:2px #d6d6d6 solid;'><b>Transaction Id</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Product Id</b></td> 
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Product Name</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Distributor Id</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Distributor Detail</b></td></tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK System Status'; 

	$subject = "BTHAWK - Zero Purchase Price"; 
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
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Data Found' where job_name='Zero Purchase Price'");
}
?>