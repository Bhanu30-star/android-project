<?php
ob_start();
error_reporting(0);
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');

$currentDate = date('Y-m-d H:i:s');
$oneMonthLater = date('Y-m-d H:i:s', strtotime('+1 month'));

$getClientList = mysqli_query($con, "SELECT * FROM `tbl_distributor` WHERE status = 'Active' LIMIT 1");

if (mysqli_num_rows($getClientList) != 0) {
    $url = 'https://api.interakt.ai/v1/public/message/';
    $apiKey = "Basic aWlMOEFiVHFFcmpWWG8wQUlHbkZzUUtINm5lc2p3djVzbkVfTVRqa0xTNDo=";
    $message_for = 'Renew Date';

    $validContacts = [];

    while ($fetchClientList = mysqli_fetch_assoc($getClientList)) {
        $next_renew_date = $fetchClientList['next_renew_date'];
        $renewDate = date('d F Y', strtotime($next_renew_date));

        $distributor_id = $fetchClientList['distributor_id'];
        $distributor_name = $fetchClientList['distributor_name'];
        $phone_no = $fetchClientList['phone_no'];
        $trade_name = $fetchClientList['trade_name'];

        $trade_name = !empty($trade_name) ? $trade_name : $distributor_name;
        $dist_name_id = $trade_name . '-' . $distributor_id;

        $chartered_name = '';
        $chartered_no = '';

        $checkChartered = mysqli_query($con, "SELECT * FROM `tbl_gstr_detail` WHERE distributor_id = '$distributor_id' AND status = 'Assign'");
        if (mysqli_num_rows($checkChartered) != 0) {
            $fetchChartered = mysqli_fetch_assoc($checkChartered);
            $getChartered = mysqli_query($con, "SELECT * FROM `tbl_admin_panel` WHERE admin_id = '{$fetchChartered['admin_id']}'");
            if (mysqli_num_rows($getChartered) != 0) {
                $fetchCharteredName = mysqli_fetch_assoc($getChartered);
                $chartered_name = $fetchCharteredName['admin_name'];
                $chartered_no = $fetchCharteredName['official_phoneno'];
            }
        }

        if ($next_renew_date >= $currentDate && $next_renew_date <= $oneMonthLater) {
            // if (!empty($phone_no)) {
            //     $validContacts[] = [
            //         'phone' => $phone_no,
            //         'dist_name_id' => $dist_name_id,
            //         'next_renew_date' => $renewDate,
            //         'distributor_name' => $distributor_name
            //     ];
            // }

            if (!empty($chartered_no)) {
                $validContacts[] = [
                    'phone' => $chartered_no,
                    'dist_name_id' => $dist_name_id,
                    'next_renew_date' => $renewDate,
                    'distributor_name' => $distributor_name
                ];
            }
        }
    }

    $fixedNumbers = ['8938018910', '9460700029'];
    foreach ($fixedNumbers as $fixed) {
        $validContacts[] = [
            'phone' => $fixed,
            'dist_name_id' => $dist_name_id,
            'next_renew_date' => $renewDate,
            'distributor_name' => $distributor_name
        ];
    }

    $uniqueContacts = [];
    foreach ($validContacts as $contact) {
        $uniqueContacts[$contact['phone']] = $contact;
    }

    foreach ($uniqueContacts as $contact) {
        $arrayToSend = [
            "countryCode" => "+91",
            "phoneNumber" => $contact['phone'],
            "callbackData" => "Message Send",
            "type" => "Template",
            "template" => [
                "name" => "subscription_reminder_support",
                "languageCode" => "en",
                "bodyValues" => [
                    "$contact[dist_name_id]",
                    "$contact[next_renew_date]",
                    "$contact[distributor_name]"
                ]
            ]
        ];

        $json = json_encode($arrayToSend);

        $headers = [
            'Content-Type: application/json',
            'Authorization: ' . $apiKey
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        if ($response === false) {
            echo 'Error: ' . curl_error($ch);
        } else {
            echo 'Response: ' . $response;
        }

        curl_close($ch);

        foreach ($fixedNumbers as $fixed) {
            $arrayToSend['phoneNumber'] = $fixed;
            $json = json_encode($arrayToSend);

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);
            if ($response === false) {
                echo 'Error (fixed): ' . curl_error($ch);
            } else {
                echo 'Response (fixed): ' . $response;
            }

            curl_close($ch);
        }
    }
}
