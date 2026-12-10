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
$res = mysqli_query($con,"select * from vwUserNegativeStock");   
if(mysqli_num_rows($res)>0)
{
	while($select_record=mysqli_fetch_assoc($res))
	{
		$user_id=$select_record['USER_ID'];
		$prod_id=$select_record['PROD_ID'];
		$fetch_detail=mysqli_query($con,"select tbl_distributor.distributor_id,tbl_distributor.distributor_name, tbl_product.product_name,tbl_user.user_name from tbl_distributor,tbl_product,tbl_user where tbl_distributor.distributor_id = tbl_product.distributor_id and tbl_distributor.distributor_id=tbl_user.distributor_id and tbl_product.product_id='$prod_id' and tbl_user.user_id = '$user_id' and tbl_product.status!='Deleted'");
		while($select_detail=mysqli_fetch_assoc($fetch_detail))
		{
			$mail_body=$mail_body . "<tr>
			<td align='center' style='border:2px #d6d6d6 solid;'>".$select_detail['distributor_id']."</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>".$select_detail['distributor_name']."</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$user_id</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>".$select_detail['user_name']."</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>$prod_id</td>
			<td align='center' style='border:2px #d6d6d6 solid;'>".$select_detail['product_name']."</td>
			</tr>";
		}
	}
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Data Found' where job_name='User Negative Stock'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check TBL_USER_STOCK for having negative entries as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Client ID</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Client Name</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>User ID</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>User Name</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Product ID</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Product Name</b></td>
	</tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - USER NEGATIVE STOCK"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	// $headers .= 'Cc: dy@bthawk.com' . "\r\n"; 
	// $headers .= 'Bcc: vijay.sharma@bthawk.com' . "\r\n"; 
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}

}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Data Found' where job_name='User Negative Stock'");
}

?>
