<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$da  = date("Y-m-d");
$scro  = date("H:i:s");
$current_dtime=date("Y-m-d H:i:s");
$mail_body='';
$query1 = mysqli_query($con,"select * from  tbl_party_einvoice where status='Pending' and json_data!='' order by document_no asc");
if(mysqli_num_rows($query1)>0)
{     
	while($fetch_user_message=mysqli_fetch_assoc($query1))
	{
		if($fetch_user_message['status']=="Pending" && $fetch_user_message['json_data']!='') 
		{
			$temp_1=$fetch_user_message['invoice_id'];
			$session_dist_ver=$fetch_user_message['distributor_id'];
			$message_detail='';
			$distrbutr=mysqli_query($con,"SELECT distributor_name,phone_no FROM tbl_distributor WHERE distributor_id='$session_dist_ver'");
			$fetch_distrbutr=mysqli_fetch_assoc($distrbutr);
			$txn_date=mysqli_query($con,"SELECT * FROM tbl_party_transaction WHERE transaction_id='$temp_1'");
			while($fetch_txn_date=mysqli_fetch_assoc($txn_date))
			{
				$x=0;
				while($x <=1) {
					if($x==0){
						$phoneNumber = '7627041256';
					}
					else if($x==1){
						$phoneNumber = $fetch_distrbutr['phone_no'];
					}
					$x++;
					$apiKeySql = mysqli_query($con,"SELECT * FROM `tbl_btcw_whatsapp_api_detail` WHERE `status`='Active'");
					$apiKeyResult = mysqli_fetch_array($apiKeySql);

					$templateSql = mysqli_query($con,"SELECT * FROM `tbl_btcw_whatsapp_api_message_template` WHERE `template_for`='E-Invoice Error' AND `status`='Active'");
					$templateResult = mysqli_fetch_array($templateSql);

					$url = $apiKeyResult['url'];
					$apiKey = $apiKeyResult['api_key'];
					$message_for = $templateResult['template_for'];
					$templateName =$templateResult['template_name'];
					$languageCode = $templateResult['language_code'];

					$client_id = $session_dist_ver;
					$countryCode = '+91';
					

					$headerValues = $fetch_distrbutr['distributor_name'];
					$dist = $session_dist_ver;

					$cont="Distributor id :".$dist."-".$fetch_distrbutr['distributor_name'];
					$error = $fetch_user_message['json_data'];


					$arrayToSend = [
						"countryCode" => $countryCode, 
						"phoneNumber" => $phoneNumber, 
						"callbackData" => "Message Send", 
						"type" => "Template", 
						"template" => [
							"name" => $templateName, 
							"languageCode" => $languageCode, 
							"headerValues" => [
								$headerValues 
							], 
							"bodyValues" => [
								$cont,  
								$error
							] 
						] 
					];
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
					$message_id = $resultRes->id;
					$status = $resultRes->result;
				//Close request
					if($response === FALSE){
						die('FCM Send Error: ' . curl_error($ch));
					}else{
						echo $response;
						$insertSql = mysqli_query($con,"INSERT INTO `tbl_btcw_whatsapp_api_response`(`client_id`, `message_id`, `message_for`, `unique_id`, `status`,client_phone) VALUES ('$client_id','$message_id','$message_for','$temp_1','$status','$phoneNumber')");
					}
					curl_close($ch);
				}
				$mail_body=$mail_body . "<tr>
				<td align='center' style='border:2px #d6d6d6 solid;'>".$session_dist_ver." - ".$fetch_distrbutr['distributor_name']." - ".$fetch_distrbutr['phone_no']."</td>
				<td align='center' style='border:2px #d6d6d6 solid;'>".$fetch_txn_date['transaction_bill_number']."</td>
				<td align='center' style='border:2px #d6d6d6 solid;'>".$fetch_user_message['json_data']."</td>
				</tr>";
				// echo $mail_body;
			}
		}
	}
}

if($mail_body!="")
{

	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='Data Found' where job_name='E-Invoice API Error'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>E-Invoice API Error Cron Successfully Executed!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Distributor Detail</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Bill No</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Error Detail</b></td>
	</tr>
	$mail_body
	</table><br><br><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";

	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - E-Invoice API Error"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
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
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='No Data Found' where job_name='E-Invoice API Error'");
}




?>