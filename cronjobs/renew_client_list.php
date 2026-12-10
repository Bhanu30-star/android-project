<?php
ob_start();
error_reporting(0);
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$currentDate = date('Y-m-d');
$oneMonthLater = date('Y-m-d', strtotime('+15 days'));
$getClientList = mysqli_query($con, "SELECT * FROM `tbl_distributor` WHERE status = 'Active' and distributor_id in (select distributor_id from tbl_distributor_users) AND next_renew_date BETWEEN '$currentDate' AND '$oneMonthLater'");
if (mysqli_num_rows($getClientList)) {
    $url = "https://api.interakt.ai/v1/public/message/";
    $apiKey = "Basic aWlMOEFiVHFFcmpWWG8wQUlHbkZzUUtINm5lc2p3djVzbkVfTVRqa0xTNDo=";
    $languageCode = "en";

    while ($client = mysqli_fetch_assoc($getClientList)) {
        $renewDate = date('d F Y', strtotime($client['next_renew_date']));
        $distNameID = ($client['trade_name'] ?: $client['distributor_name']) . '-' . $client['distributor_id'];

        $msgData = [
            ['name' => "subscription_reminder_prior", 'values' => [$distNameID, $renewDate, $client['distributor_name']]],
            ['name' => "subscription_reminder_support", 'values' => [$client['distributor_id'], $client['trade_name'] ?: $client['distributor_name'], $renewDate]]
        ];

        $chartered_no = '7627041256';
        $notify_member = 'CSD';
        $checkChartered = mysqli_query($con, "SELECT * FROM `tbl_gstr_detail` WHERE distributor_id = '{$client['distributor_id']}' AND status = 'Assign'");

        if ($checkChartered && $chartered = mysqli_fetch_assoc($checkChartered)) {
            $admin = mysqli_fetch_assoc(mysqli_query($con, "SELECT * FROM `tbl_admin_panel` WHERE admin_id = '{$chartered['admin_id']}'"));
            if ($admin) {
                $chartered_no = $admin['official_phoneno'];
                $notify_member = 'Chartered';
            }
        }

        $recipients = [
            ['phone' => $client['phone_no'], 'uid' => 'Client Reminder'],
            ['phone' => $chartered_no, 'uid' => $notify_member]
        ];

        foreach ($recipients as $index => $recipient) {
            $bodyValues = $msgData[$index]['values'];
            $templateName = $msgData[$index]['name'];

            $payload = json_encode([
                "countryCode" => '+91',
                "phoneNumber" => $recipient['phone'],
                "callbackData" => "Message Send",
                "type" => "Template",
                "template" => [
                    "name" => $templateName,
                    "languageCode" => $languageCode,
                    "bodyValues" => $bodyValues
                ]
            ]);

            $headers = [
                'Content-Type: application/json',
                'Authorization: ' . $apiKey
            ];

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_CUSTOMREQUEST => "POST",
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true
            ]);
			$response = curl_exec($ch);
			$resultRes = json_decode($response);
            curl_close($ch);

            $status = $resultRes->result ? $resultRes->result : 'false';
            $msg_id = $resultRes->id ?? '';
            mysqli_query($con, "INSERT INTO `tbl_bthawk_invoice_whatsapp_api_response`(`client_id`, `client_phone`, `message_id`, `message_for`, `unique_id`, `status`) VALUES ('{$client['distributor_id']}','{$recipient['phone']}','$msg_id','Renewal Reminder','{$recipient['uid']}','$status')");
        }
    }
}

