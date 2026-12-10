<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$scro = date("H:i:s");
$da = date('Y-m-01', strtotime('-1 months'));

$current_dtime=date("Y-m-d H:i:s");
$datetime2=date("Y-m-d 20:00:00");
$mail_body=''; 
$num_rows=0;

$result_secret = mysqli_query($con,"select * from tbl_gst_api_auth_detail");
$row_secret = mysqli_fetch_array($result_secret);
											
$res_gst_einvoice = mysqli_query($con,"SELECT * FROM `gst_reports_jan2018` WHERE transaction_date>='$da' and verify='No' and gstin_no !='' and legal_name='' group by gstin_no limit 50");
while($fetch_data=mysqli_fetch_assoc($res_gst_einvoice))
{
	$distid=$fetch_data['distributor_id'];
	$txnparty_to=$fetch_data['transaction_to'];
	$party_gstin_to=$fetch_data['gstin_no'];
	
	$res_client=mysqli_query($con,"Select * from tbl_party where distributor_id='$distid' and status='Active' and party_id='$txnparty_to' and verified='Yes' and legal_name!=''");
	if(mysqli_num_rows($res_client)>0)
	{
		while($fetch_party=mysqli_fetch_assoc($res_client))
		{
			$num_rows++;
			$res_update = mysqli_query($con,"update `gst_reports_jan2018` set verify='Yes',legal_name='".$fetch_party['legal_name']."',trade_name='".$fetch_party['trade_name']."' where distributor_id='$distid' and transaction_to='$txnparty_to' and gstin_no!='' and transaction_date>='$da' and verify='No'");
		}
	}
	else
	{
		
		$errormsg='';
		$legalname = $tradename = $pincode1 = $location1=$baddress1='';
		
		
		$result_activation = mysqli_query($con,"select * from tbl_gst_api_activation where status='Active'");
		$fetch_activation = mysqli_fetch_array($result_activation);
		if($fetch_activation['api_active']=='Chartered Information')
		{
			$curl = curl_init();
			curl_setopt_array($curl, array(
				CURLOPT_URL => 'https://gstapi.charteredinfo.com/commonapi/v1.1/search?aspid=1684392722&password=Jaipur%40123&Action=TP&SearchGstin='.$pgstin,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => '',
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 0,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_CUSTOMREQUEST => 'GET',
				CURLOPT_HTTPHEADER => array(
					'session-id: '.$row_secret['session_id'],
					'asp-secret: '.$row_secret['asp_secret'],
					'Gstin: '.$row_secret['gstin'],
					'txn: 123456'
				 ),
			));
			
			$result = curl_exec($curl);
			curl_close($curl);
			$decoded_json_tkn = json_decode($result, true);
			if($decoded_json_tkn["lgnm"]!='')
			{
				$num_rows++;
				$legalname = $decoded_json_tkn["lgnm"];
				$tradename = $decoded_json_tkn["tradeNam"];
				$array_check=$decoded_json_tkn["pradr"];
				$pincode1=$array_check["addr"]["pncd"];
				$location1=$array_check["addr"]["dst"];
				$baddress1=$array_check["addr"]["bno"].' '.$array_check["addr"]["st"].' '.$array_check["addr"]["loc"].' '.$array_check["addr"]["dst"];
			}
			elseif($decoded_json_tkn["error"]["message"]!='')
			{
				$curl = curl_init();
				curl_setopt_array($curl, array(
					CURLOPT_URL => 'https://api.whitebooks.in/public/search?email=dy%40zucol.in&gstin='.$pgstin,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => '',
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 0,
					CURLOPT_FOLLOWLOCATION => true,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_CUSTOMREQUEST => 'GET',
					CURLOPT_HTTPHEADER => array(
						'client_id: GSTP11891b32-b514-4b70-bd9d-a5b95d1f4d8d',
						'client_secret: GSTP21ad6d76-410c-4ee3-bac9-758f517388b2'
					),
				));
				$result = curl_exec($curl);
				curl_close($curl);
				$decoded_json_tkn = json_decode($result, true);
				
				if($decoded_json_tkn['data']["lgnm"]!='')
				{
					$verified='Yes';
					$legalname = mysqli_real_escape_string($con,$decoded_json_tkn['data']["lgnm"]);
					$tradename = mysqli_real_escape_string($con,$decoded_json_tkn['data']["tradeNam"]);
					$array_check=$decoded_json_tkn['data']["pradr"];
					$pincode1=$array_check["addr"]["pncd"];
					$location1=$array_check["addr"]["dst"];
					$pstate=$array_check["addr"]["stcd"];
					if($array_check["addr"]["flno"]=='')
						$baddress1=$array_check["addr"]["bno"].' '.$array_check["addr"]["st"].' '.$array_check["addr"]["loc"].' '.$array_check["addr"]["dst"];
					else
						$baddress1=$array_check["addr"]["flno"].' '.$array_check["addr"]["bno"].' '.$array_check["addr"]["st"].' '.$array_check["addr"]["loc"].' '.$array_check["addr"]["dst"];
				}
				else
				{
					$errormsg=$result;
				}
			}
			else
			{
				echo $errormsg=$result;
				echo "<br>";
			}
		}
		else
		{
			$curl = curl_init();
				curl_setopt_array($curl, array(
					CURLOPT_URL => 'https://api.whitebooks.in/public/search?email=dy%40zucol.in&gstin='.$pgstin,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => '',
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 0,
					CURLOPT_FOLLOWLOCATION => true,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_CUSTOMREQUEST => 'GET',
					CURLOPT_HTTPHEADER => array(
						'client_id: GSTP11891b32-b514-4b70-bd9d-a5b95d1f4d8d',
						'client_secret: GSTP21ad6d76-410c-4ee3-bac9-758f517388b2'
					),
				));
				$result = curl_exec($curl);
				curl_close($curl);
				$decoded_json_tkn = json_decode($result, true);
				
				if($decoded_json_tkn['data']["lgnm"]!='')
				{
					$verified='Yes';
					$legalname = mysqli_real_escape_string($con,$decoded_json_tkn['data']["lgnm"]);
					$tradename = mysqli_real_escape_string($con,$decoded_json_tkn['data']["tradeNam"]);
					$array_check=$decoded_json_tkn['data']["pradr"];
					$pincode1=$array_check["addr"]["pncd"];
					$location1=$array_check["addr"]["dst"];
					$pstate=$array_check["addr"]["stcd"];
					if($array_check["addr"]["flno"]=='')
						$baddress1=$array_check["addr"]["bno"].' '.$array_check["addr"]["st"].' '.$array_check["addr"]["loc"].' '.$array_check["addr"]["dst"];
					else
						$baddress1=$array_check["addr"]["flno"].' '.$array_check["addr"]["bno"].' '.$array_check["addr"]["st"].' '.$array_check["addr"]["loc"].' '.$array_check["addr"]["dst"];
				}
				else
				{
					$errormsg=$result;
				}
		}
			
			
			
			
			
			
		$prty_updt=mysqli_query($con,"UPDATE tbl_party SET legal_name='$legalname',location='$location1',party_pincode='$pincode1',party_address='$baddress1',verified='Yes',trade_name='$tradename',gstapi_error='$errormsg' WHERE party_id='$txnparty_to'");
			
		$res_update = mysqli_query($con,"update `gst_reports_jan2018` set verify='Yes',legal_name='$legalname',trade_name='$tradename',gstapi_error='$errormsg' where distributor_id='$distid' and transaction_to='$txnparty_to' and gstin_no!='' and transaction_date>='$da' and verify='No'");
	}
}
if($num_rows>0)
{
	$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$num_rows</td><td align='center' style='border:2px #d6d6d6 solid;'>$current_dtime</td></tr>";
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='Data Found' where job_name='GST R1 DATA VERIFIED'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>GST R1 Data Verified Process Cron Successfully Executed!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Total Bill</b></td>
	<td align='center' style='border:2px #d6d6d6 solid;'><b>Time</b></td>
	</tr>
	$mail_body
	</table><br><br><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - E-Invoice Process Cron"; 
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
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='No Data Found' where job_name='GST R1 DATA VERIFIED'");
}
?>
												