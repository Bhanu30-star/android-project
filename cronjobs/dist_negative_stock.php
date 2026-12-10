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
$res = mysqli_query($con,"select * from vwDistNegativeStock where DIST_ID not in ('8488','12','1484')");   
if(mysqli_num_rows($res)>0)
{
	while($select_record=mysqli_fetch_assoc($res))
	{
		$dist_id=$select_record['DIST_ID'];
		$prod_id=$select_record['PROD_ID'];
		if($dist_id==0)
		{
			$search_partyselect=mysqli_query($con,"select distributor_id,product_name from tbl_product where product_id='$prod_id'");
			$fetch_pro=mysqli_fetch_array($search_partyselect);
			$dist_id=$fetch_pro['distributor_id'];
			$pro_name=$fetch_pro['product_name'];
		}
		else
		{
			$search_partyselect=mysqli_query($con,"select product_name from tbl_product where product_id='$prod_id'");
			$fetch_pro=mysqli_fetch_array($search_partyselect);
			$pro_name=$fetch_pro['product_name'];
		}
		if($dist_id>0)
		{
			$search_partyselect=mysqli_query($con,"select distributor_name,phone_no,negative_billing from tbl_distributor where distributor_id='$dist_id'");
			$fetch_pro=mysqli_fetch_array($search_partyselect);
			$dist_name=$fetch_pro['distributor_name'];
			$dist_phoneno=$fetch_pro['phone_no'];
			$dist_negative_billing=$fetch_pro['negative_billing'];
		}
		if($dist_negative_billing=='No' && $dist_id>0 && $prod_id>0)
		{
			$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$dist_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$dist_name - $dist_phoneno</td><td align='center' style='border:2px #d6d6d6 solid;'>$prod_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$pro_name</td></tr>";
		}
		else
		{
			$search_delete=mysqli_query($con,"delete from tbl_distributor_stock where product_id='0'");
			$search_delete1=mysqli_query($con,"delete from tbl_distributor_stock where distributor_id='0'");
		}
	}
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Data Found' where job_name='Distributor Negative Stock'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check TBL_DISTRIBUTOR_STOCK for having negative entries as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><td align='center' style='border:2px #d6d6d6 solid;'><b>Dist ID</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Dist Detail</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Product Id</b></td><td align='center' style='border:2px #d6d6d6 solid;'><b>Product Name</b></td></tr>$mail_body</table><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'TechSupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - DIST NEGATIVE STOCK"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	//$headers .= 'Cc: dy@bthawk.com' . "\r\n"; 
	// $headers .= 'Bcc: vijay.sharma@bthawk.com' . "\r\n"; 
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}
}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Data Found' where job_name='Distributor Negative Stock'");
}

?>
