<?php
ob_start();
error_reporting(0);
include("../connect.php"); 
date_default_timezone_set('Asia/Calcutta');
$scri=date('H:i:sa');
$current_fy_check  = date("Y-m");
$currentDate = date('Y-m-d');
$current_scro = date('Y-m-d H:i:s');
$lastdateofbill = date('t M, Y', strtotime($currentDate));
$num_rows=0;
$mail_body=''; 
$res_fetch_party_update=mysqli_query($con,"select distributor_id,phone_no,distributor_name from tbl_distributor_invoice_generation_client where message_send='No' and month!='$current_fy_check' limit 1");
if(mysqli_num_rows($res_fetch_party_update)>0)
{     
	$url = "https://api.interakt.ai/v1/public/message/";
	$apiKey = "Basic aWlMOEFiVHFFcmpWWG8wQUlHbkZzUUtINm5lc2p3djVzbkVfTVRqa0xTNDo=";
	$message_for = "Invoice Generation Prior Notification";
	while($fetch_dist_id=mysqli_fetch_assoc($res_fetch_party_update))
	{
		$client_id=$fetch_dist_id['distributor_id'];
		$bussiness_name=$fetch_dist_id['distributor_name'];
		//$contact=$fetch_dist_id['phone_no'];
		
		$contact=9460700029;
		
		$arrayToSend = [
			"countryCode" => '+91', 
			"phoneNumber" => $contact,
			"callbackData" => "Message Send", 
			"type" => "Template", 
			"template" => [ 
				"bodyValues" => [
					$bussiness_name,
					$lastdateofbill
				] 
			] 
		];
		
		$arrayToSend['template']['name']='bill_generation_notification';
		$arrayToSend['template']['languageCode']='en';
		
		$json = json_encode($arrayToSend);
		$headers = array();
		$headers[] = 'Content-Type: application/json';
		$headers[] = 'Authorization: '.$apiKey;

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST,"POST");
		curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
		curl_setopt($ch, CURLOPT_HTTPHEADER,$headers);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		//Send the request
		$response = curl_exec($ch);
		$resultRes = json_decode($response);
		if($resultRes->result)
		{
			$num_rows++;
			$message_id = $resultRes->id;
			$status = $resultRes->result;
			$insertSql = mysqli_query($con,"INSERT INTO `tbl_bthawk_invoice_whatsapp_api_response`(`client_id`,`client_phone`, `message_id`, `message_for`, `unique_id`, `status`) VALUES ('$client_id','$contact','$message_id','$message_for','bill_generation_notification','$status')");
			$item_detail_query = "UPDATE `tbl_distributor_invoice_generation_client` SET `month`='$current_fy_check',`message_send`='Yes',`Error` = '' WHERE `distributor_id` = '$client_id' AND `phone_no` = '$contact'";
		}
		else
		{
			$item_detail_query = "UPDATE `tbl_distributor_invoice_generation_client` SET `Error` = '$response',`month`='$current_fy_check',`message_send`='Yes' WHERE `distributor_id` = '$client_id' AND `phone_no` = '$contact'";
		}
		curl_close($ch);
		
	}
}

if($num_rows>0)
{
	$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$num_rows </td><td align='center' style='border:2px #d6d6d6 solid;'>$current_scro</td></tr>";
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_scro', remarks='Data Found' where job_name='Monthly Invoice Generation'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>BTHAWK - Monthly Invoice Generation Notification Successfully Generated!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Total Message</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Time</b></td>
	</tr>
	$mail_body
	</table><br><br><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - Invoice Generation Notification"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	//$headers .= 'Cc: dy@bthawk.com' . "\r\n";  
	//if(mail($to, $subject, $user_mail_body, $headers)){ 
		//return 1;
	//}else{ 
		//return 0;
	//}
}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_scro', remarks='No Data Found' where job_name='Monthly Invoice Generation'");
}
?>