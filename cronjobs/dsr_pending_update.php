<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
date_default_timezone_set('Asia/Kolkata');
$scro = date("h:i:s");
$da = date("Y-m-d");
$cdate =$da." ".$scro;

$currentTime = date('H:i');
if ($currentTime >= "22:00" || $currentTime <= "00:00") {

$res_dsr = mysqli_query($con,"select tbl_dsr.dsr_id,tbl_user.distributor_id,tbl_dsr.cash_detail from tbl_dsr,tbl_user where tbl_dsr.user_id=tbl_user.user_id and tbl_dsr.dsr_status='Pending' and tbl_user.distributor_id in (select distributor_id from tbl_client_service where dsr_auto_approve!='No')");   
while($fetch_cash_amt=mysqli_fetch_assoc($res_dsr))
{
	$dsr_id=$fetch_cash_amt['dsr_id'];
	$session_dist_ver=$fetch_cash_amt['distributor_id'];
	$uq1=mysqli_query($con,"UPDATE tbl_dsr SET dsr_status='Accept',accept_reject_datetime='$cdate',update_by='System' where dsr_status='Pending' and dsr_id='$dsr_id'");
	$cash_amt=$fetch_cash_amt['cash_detail'];
	$cash_coll=mysqli_query($con,"SELECT closing_amt FROM tbl_distributor_cash_collection WHERE distributor_id='$session_dist_ver' AND date='$da'");
	if(mysqli_num_rows($cash_coll)>0)
	{
		$updt_cash_coll=mysqli_query($con,"UPDATE tbl_distributor_cash_collection SET closing_amt=closing_amt+$cash_amt WHERE distributor_id='$session_dist_ver' AND date='$da'");
	}
	else
	{
		$cash_coll2=mysqli_query($con,"SELECT closing_amt FROM tbl_distributor_cash_collection WHERE distributor_id='$session_dist_ver' AND date<'$da' ORDER BY date DESC LIMIT 1");
		if(mysqli_num_rows($cash_coll2)>0)
		{
			$fetch_cash_coll2=mysqli_fetch_assoc($cash_coll2);
			$last_closing=$fetch_cash_coll2['closing_amt'];
			$closing=round($last_closing+$cash_amt,2);
			$ins_cash_coll=mysqli_query($con,"INSERT INTO tbl_distributor_cash_collection (`distributor_id`,`opening_amt`,`closing_amt`,`date`) VALUES ('$session_dist_ver','$last_closing','$closing','$da')");
		}
		else
		{
			$ins_cash_coll=mysqli_query($con,"INSERT INTO tbl_distributor_cash_collection (`distributor_id`,`opening_amt`,`closing_amt`,`date`) VALUES ('$session_dist_ver','0','$cash_amt','$da')");
		}
	}
}
$res = mysqli_query($con,"select distributor_id from tbl_distributor where status='Active' and distributor_id not in (select distributor_id from tbl_distributor_business_control where insert_date='$da')");   
while($fetch_product=mysqli_fetch_assoc($res))
{
	$temp_dis_id=$fetch_product['distributor_id'];
	$query = mysqli_query($con,"insert into tbl_distributor_business_control(distributor_id,insert_date,insert_time,update_by)values('$temp_dis_id','$da','$scro','System')");
}
if($query)
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Records Updated' where job_name='DSR Pending Update'");
	if($upd_qry1)
	{
		$user_mail_body="DSR Pending Update and Distributor Day End completed for the day " . $da . "!<br><br><hr>
		<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.	Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.";

		$to = 'techsupport@bthawk.com';
		$toname='TechSupport'; 
		$from = 'monitoring@appexperts.net'; 
		$fromName = 'BTHAWK-System Update'; 

		$subject = "BTHAWK System Status"; 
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
}
}
?>