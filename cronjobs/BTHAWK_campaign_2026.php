<?php
ob_start();
error_reporting(0);
include("../connect.php"); 
date_default_timezone_set('Asia/Calcutta');
$scri=date('H:i:sa');

function sendWhatsApp($phone, $name)
{
    $url = "https://api.interakt.ai/v1/public/message/";
	$apiKey = "Basic aWlMOEFiVHFFcmpWWG8wQUlHbkZzUUtINm5lc2p3djVzbkVfTVRqa0xTNDo=";
	
	$arrayToSend = [
			"countryCode" => '+91', 
			"phoneNumber" => $phone,
			"callbackData" => "Message Send", 
			"type" => "Template", 
			"template" => [ 
				"bodyValues" => [
					$name
				] 
			] 
	];
		
	$arrayToSend['template']['name']='bthawk_campaign';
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
	echo $response = curl_exec($ch);
    curl_close($ch);
    return $response;
}


$res_fetch_party_update=mysqli_query($con,"select distributor_id,distributor_name, phone_no FROM tbl_distributor WHERE distributor_id IN (SELECT distributor_id FROM tbl_btcw_distributor_fees_transactions)
AND next_renew_date <= '2026-01-01' AND status != 'Active' and compliance_status !='Active' and phone_no REGEXP '^[6-9][0-9]{9}$' limit 1");
if(mysqli_num_rows($res_fetch_party_update)>0)
{     
	$message_for = "Campaign 2026";
	while($fetch_dist_id=mysqli_fetch_assoc($res_fetch_party_update))
	{
		echo $client_id=$fetch_dist_id['distributor_id'];
		$bussiness_name=$fetch_dist_id['distributor_name'];
		//$contact=$fetch_dist_id['phone_no'];
		$contact=9460700029;
		$response=sendWhatsApp($contact, $bussiness_name);
		$resultRes = json_decode($response);
		if($resultRes->result)
		{
			$num_rows++;
			$message_id = $resultRes->id;
			$status = $resultRes->result;
			$insertSql = mysqli_query($con,"INSERT INTO `tbl_bthawk_campaign_2026`(`client_id`, `message_id`, `message_for`, `status`, `contact`) VALUES ('$client_id','$message_id','$message_for','$status','$contact')");
		}
		curl_close($ch);
	}
}

?>