<?php
ob_start();
error_reporting(0);
include("../connect.php"); 
date_default_timezone_set('Asia/Calcutta');
$scri=date('H:i:sa');
$current_scro  = date("Y-m-d").' '.date("H:i:s");
$current_timestamp  = date("Y-m-d");
$p_date_time= date('Y-m-d', strtotime("-7 day", strtotime($current_timestamp)));
$unlink_count=0;
$mail_body="";

$res_qr_delete=mysqli_query($con,"delete from tbl_random_qr_generator where inserted_at<'$current_timestamp' and status!='Verified'");

$res_fetch_party_update=mysqli_query($con,"select file_link,id from tbl_btcw_whatsapp_api_response where inserted_at>'$p_date_time' and file_link!=''");
if(mysqli_num_rows($res_fetch_party_update)>0)
{     
	while($fetch_dist_update=mysqli_fetch_assoc($res_fetch_party_update))
	{
		$filelink="../".$fetch_dist_update['file_link'];
		if (unlink($filelink)) 
		{
			$unlink_count=$unlink_count+1;
			$file_fetch_update=mysqli_query($con,"update tbl_btcw_whatsapp_api_response set file_link='' where id='$fetch_dist_update[id]' and file_link!=''");
		}
	}
}

$res_fetch_party=mysqli_query($con,"select * from tbl_party where status in ('Active','Deactive') AND party_id not in (select party_id from tbl_party_ledger)");
if(mysqli_num_rows($res_fetch_party)>0)
{     
	while($fetch_p=mysqli_fetch_assoc($res_fetch_party))
	{
		$fetch_partyid=$fetch_p['party_id'];
		$res = mysqli_query($con,"INSERT INTO `tbl_party_ledger`(`party_id`, `party_name`, `party_phone`, `distributor_id`) select `party_id`, `party_name`, `party_phone`, `distributor_id` from tbl_party where party_id='$fetch_partyid'"); 
	}
}

$res_fetch_partyp=mysqli_query($con,"select * from tbl_purchase_party where status in ('Active','Deactive') AND purchase_party_id not in (select purchase_party_id from tbl_purchase_party_ledger)");
if(mysqli_num_rows($res_fetch_partyp)>0)
{     
	while($fetch_p=mysqli_fetch_assoc($res_fetch_partyp))
	{
		$fetch_partyid=$fetch_p['purchase_party_id'];
		$res = mysqli_query($con,"INSERT INTO `tbl_purchase_party_ledger`(`purchase_party_id`, `party_name`, `party_phone`, `distributor_id`) select `purchase_party_id`, `party_name`, `party_phone`, `distributor_id` from tbl_purchase_party where purchase_party_id='$fetch_partyid'"); 
	}
}

if($unlink_count>0)
{
	$mail_body="Unwanted File Unlink Count : ".$unlink_count;
}

if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_scro', remarks='Data Found' where job_name='File Unlink Cron'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'><br>$mail_body</p><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
		
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - Unwanted File Unlink"; 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	$headers .= 'Cc: dy@bthawk.com' . "\r\n"; 
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}	
}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_scro', remarks='No Data Found' where job_name='File Unlink Cron'");
}
?>