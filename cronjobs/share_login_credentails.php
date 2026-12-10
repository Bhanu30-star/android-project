<?php
ob_start();
error_reporting(0);
include("../connect.php");

$client_id = '12';			
$bodyval1 = 'Big Hike Fashion';
$bodyval2 = 'bighikefashions@gmail.com';
$bodyval3 = '9460700029';
$bodyval4 = 'demo@123';

$arrayToSend = [
        "countryCode" => '+91', 
        "phoneNumber" => $bodyval3,
        "callbackData" => "Message Send", 
        "type" => "Template", 
        "template" => [ 
            "bodyValues" => [
                $bodyval1,  
				$bodyval2,
				$bodyval4,
				$bodyval3
            ] 
        ] 
    ];

    $url = "https://api.interakt.ai/v1/public/message/";
    $apiKey = "Basic aWlMOEFiVHFFcmpWWG8wQUlHbkZzUUtINm5lc2p3djVzbkVfTVRqa0xTNDo=";
    $message_for = "Login Credential";
    $templateName = "credential";
    $languageCode = "en";

    $arrayToSend['template']['name']=$templateName;
    $arrayToSend['template']['languageCode']=$languageCode;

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
	echo "<br>";
    $resultRes = json_decode($response);
    if($resultRes->result)
	{
        $message_id = $resultRes->id;
		$status = $resultRes->result;
        $retData = array('success'=>true,'details'=>'Whatsapp Msg send successfully !!');
		$insertSql = mysqli_query($con,"INSERT INTO `tbl_btcw_whatsapp_api_response`(`client_id`, `message_id`, `message_for`, `unique_id`, `status`) VALUES ('$client_id','$message_id','$message_for','Login Credentails Share','$status')");
    }
	else
	{
        $retData = array('success'=>false,'details'=>$resultRes->message);
    }
    curl_close($ch);
    //Close the request

    print_r($retData);
?>