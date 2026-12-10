<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$cdate2  = date("Y-m-d");
$cdate =$cdate2." ".date("h:i:s");

$req_date_p= date('Y-m-d', strtotime("-2 days", strtotime($cdate2)));

$query_request=mysqli_query($con,"select * from tbl_financial_year_sale_data_request where status='Pending'");
if(mysqli_num_rows($query_request)>0)
{     
	while($fetch_req=mysqli_fetch_assoc($query_request))
	{
		$req_id=$fetch_req['request_id'];
		$session_dist_ver=$fetch_req['distributor_id'];
		$cdate_sear = $fetch_req['fy_detail'];
		$cparty = $fetch_req['party_detail'];
		$searchtype=$fetch_req['search_type'];
		$cdate1 = $fetch_req['start_date'];
		$cdate2 = $fetch_req['end_date'];
		$extra_link1='tbl_party_transaction_'.$cdate_sear;
		$extra_link2='tbl_party_transaction_detail_'.$cdate_sear;
		
		
		if($fetch_req['file_detail']=='')
		{
			$csv_filename15_file = 'upload_data_files/'.'BTHAWK_TallySalesReport_'.date('Y-m-d H:i:sa').'_'.$cdate_sear.'_'.$session_dist_ver.'.csv';
			$csv_filename15 = '../upload_data_files/'.'BTHAWK_TallySalesReport_'.date('Y-m-d H:i:sa').'_'.$cdate_sear.'_'.$session_dist_ver.'.csv';
			$diff = abs(strtotime($cdate2)-strtotime($cdate1));
			$years = floor($diff / (365*60*60*24));
			$months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));
			$p_date_start=$cdate1;
			$p_date_end= date('Y-m-t', strtotime("+2 months", strtotime($p_date_start)));
			$resd11 = mysqli_query($con,"update tbl_financial_year_sale_data_request set file_detail='$csv_filename15_file',pr_start_date='$p_date_start',pr_end_date='$p_date_end' where distributor_id='$session_dist_ver' and request_id='$req_id'");
			$fp = fopen($csv_filename15, 'w');
			
			$dist_details=mysqli_query($con,"SELECT * FROM tbl_distributor where status='Active' and distributor_id='$session_dist_ver'");
			while($res_dist_details=mysqli_fetch_assoc($dist_details))
			{
				$Distributor_name=$res_dist_details['distributor_name'];
				$distributor_email=$res_dist_details['distributor_email'];
				$phone_no=$res_dist_details['phone_no'];
				$Distributor_address=$res_dist_details['distributor_address'];
				fputcsv($fp, array($Distributor_name,$phone_no,$distributor_email));
				fputcsv($fp, array($Distributor_address,'','','','',''));
				fputcsv($fp, array(''));
			}
			$file_location=$csv_filename15_file;
		}
		else
		{
			$p_date_start= date('Y-m-d', strtotime("+1 day", strtotime($fetch_req['pr_end_date'])));
			$p_date_end= date('Y-m-t', strtotime("+2 months", strtotime($p_date_start)));
			
			if($p_date_end>$cdate2)
			{
				$p_date_end=$cdate2;
			}
			$file_location=$fetch_req['file_detail'];
			$csv_filename15 = '../'.$fetch_req['file_detail'];
			$resd11 = mysqli_query($con,"update tbl_financial_year_sale_data_request set pr_start_date='$p_date_start',pr_end_date='$p_date_end' where distributor_id='$session_dist_ver' and request_id='$req_id'");
			$fp = fopen($csv_filename15, 'a+');
		}
		
		fputcsv($fp, array('VCH NO','DATE','CODE','NAME','STATE','Payment Mode','GST NO','Final Bill Amount','Other Discount','Other Charges','ITEM NAME','UNIT','BILLED QTY','RATE','AMOUNT(R*S)','DISCOUNT','CESS','NET AMT','TAX RATE','TAX AMT'));

		$res = "select *  from ".$extra_link1.",tbl_party,tbl_user where ".$extra_link1.".transaction_to=tbl_party.party_id and ".$extra_link1.".transaction_from = tbl_user.user_id and tbl_user.distributor_id='$session_dist_ver' and ".$extra_link1.".transaction_date>='$p_date_start' and ".$extra_link1.".transaction_date<='$p_date_end'";
		if($cparty!="")
		{
			$res=$res." "."and (tbl_party.party_name LIKE '".$cparty."%' or tbl_party.party_phone LIKE '".$cparty."%')";
		}
		$res=$res." "."order by ".$extra_link1.".transaction_date,".$extra_link1.".transaction_bill_number ASC";
		$query1=mysqli_query($con,$res);
		if(mysqli_num_rows($query1)>0)
		{     
			while($fetch_product2=mysqli_fetch_assoc($query1))
			{
				$finalbillamt=$fetch_product2['final_amt'];
				$finalbilldiscount=$fetch_product2['discount_on_total'];
				$finalbill_othercharges=$fetch_product2['labour_charges']+$fetch_product2['freight_charges']+$fetch_product2['other_expenses']+$fetch_product2['tcs_amount'];
				$bill_date=$fetch_product2['transaction_date'];
				$bill_no=$fetch_product2['transaction_bill_number'];
				$sale_type=$fetch_product2['payment_mode'];
				if($searchtype=='pname')
					$party_name=$fetch_product2['party_name'];
				else if($searchtype=='pphone')
					$party_name=$fetch_product2['party_phone'];
				else
					$party_name=$fetch_product2['party_name']." - ".$fetch_product2['party_phone'];
				$dist_gst_config=$fetch_product2['gst_configure'];	
				$mc_name=$fetch_product2['user_name']." - ".$fetch_product2['user_phone'];	
				$trans_id=$fetch_product2['transaction_id'];
				$cpro_json=1;
				$res1 = mysqli_query($con,"select *,".$extra_link2.".product_price as saleprice from ".$extra_link2.",tbl_product where ".$extra_link2.".product_id=tbl_product.product_id and ".$extra_link2.".transaction_id='$trans_id' and ".$extra_link2.".free_flag!='Yes' and tbl_product.product_name!='Airtel Money'");
				while($fetch_product3=mysqli_fetch_assoc($res1))
				{
					if($cpro_json>1)
					{
						$finalbillamt=$finalbilldiscount=$finalbill_othercharges=0;
					}
					$cpro_json=$cpro_json+1;
					$actual_bill_qty=$fetch_product3['quantity'];
					if($fetch_product3['bag_type']>0)
						$actual_bill_qty=$fetch_product3['bag_qty'];
					if($fetch_product3['cess_calculation']=="Inclusive")
					{
						$sale_total_amt =$actual_bill_qty*$fetch_product3['saleprice'];
						$gst_cal=$fetch_product3['saleprice'];
					}
					else
					{
						if($dist_gst_config=="Inclusive")
						{
							$sale_total_amt =$actual_bill_qty*$fetch_product3['saleprice']+$fetch_product3['cess_final_amt'];
							$gst_cal=$fetch_product3['saleprice'];
						}
						else
						{
							$sale_total_amt =$actual_bill_qty*$fetch_product3['saleprice']+$fetch_product3['CGST_amount']+$fetch_product3['SGST_amount']+$fetch_product3['IGST_amount']+$fetch_product3['cess_final_amt'];
							$gst_cal=$fetch_product3['saleprice'];
						}
					}
				
					fputcsv($fp, array($bill_no,date("d-M-Y", strtotime($bill_date)),$mc_name, $party_name,$fetch_product2['place_of_supply'],$sale_type,$fetch_product2['gstin_no'],$finalbillamt,$finalbilldiscount,$finalbill_othercharges,$fetch_product3['product_name'],$fetch_product3['unit'],$actual_bill_qty,round($gst_cal,4),round($sale_total_amt,2),$fetch_product3['product_disc'],$fetch_product3['cess_final_amt'],round($sale_total_amt-$fetch_product3['product_disc'],2),($fetch_product3['CGST']+$fetch_product3['SGST']),($fetch_product3['CGST_amount']+$fetch_product3['SGST_amount']+$fetch_product3['IGST_amount'])));
					
				}
			}
		}
		fputcsv($fp, array(''));
		
		if($cdate2==$p_date_end)
		{
			$resd1 = mysqli_query($con,"update tbl_financial_year_sale_data_request set status='Complete' where distributor_id='$session_dist_ver' and request_id='$req_id'");
			
			$dist_details=mysqli_query($con,"SELECT distributor_name,phone_no FROM tbl_distributor where status='Active' and distributor_id='$session_dist_ver'");
			while($res_dist_details=mysqli_fetch_assoc($dist_details))
			{
				$Distributor_name=$res_dist_details['distributor_name'];
				$phone_no=$res_dist_details['phone_no'];
			}
			
			if($phone_no!='')
			{
				$final_location="https://bthawk.appexperts.net/".$file_location;
				$client_id = $session_dist_ver;	
				$bussiness_name=$Distributor_name;
				$send_contact=$phone_no;
				//$send_contact='9460700029';
					
				$arrayToSend = [
					"countryCode" => '+91', 
					"phoneNumber" => $send_contact,
					"callbackData" => "Message Send", 
					"type" => "Template", 
						 
					"template" => [ 
						"headerValues" => [ 
							$final_location
						],
						"bodyValues" => [
							$bussiness_name
						] 
					] 
				];

				$url = "https://api.interakt.ai/v1/public/message/";
				$apiKey = "Basic aWlMOEFiVHFFcmpWWG8wQUlHbkZzUUtINm5lc2p3djVzbkVfTVRqa0xTNDo=";
				$message_for = "Financial Year Data";
				$templateName = "financial_year_data_share";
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
				$response = curl_exec($ch);
				$resultRes = json_decode($response);
				if($resultRes->result)
				{
					$message_id = $resultRes->id;
					$status = $resultRes->result;
					$unlink_location="./".$file_location;
					$insertSql = mysqli_query($con,"INSERT INTO `tbl_btcw_whatsapp_api_response`(`client_id`, `message_id`, `message_for`, `unique_id`, `status`,`file_link`) VALUES ('$client_id','$message_id','$message_for','F.Y. Excel Share','$status','$unlink_location')");
				}
				curl_close($ch);
			}
									
		}
	}
}
$mail_body='';
$query_request=mysqli_query($con,"select *,tbl_financial_year_sale_data_request.status as reqstatus from tbl_financial_year_sale_data_request,tbl_distributor where tbl_financial_year_sale_data_request.distributor_id=tbl_distributor.distributor_id and tbl_financial_year_sale_data_request.inserted_at>='$req_date_p' and tbl_financial_year_sale_data_request.status='Pending'");
if(mysqli_num_rows($query_request)>0)
{     
	$ck=1;
	while($fetch_req=mysqli_fetch_assoc($query_request))
	{
		$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>".$ck++."</td><td align='center' style='border:2px #d6d6d6 solid;'>$fetch_req[distributor_id] </td><td align='center' style='border:2px #d6d6d6 solid;'>$fetch_req[distributor_name]</td><td align='center' style='border:2px #d6d6d6 solid;'>$fetch_req[start_date]</td><td align='center' style='border:2px #d6d6d6 solid;'>$fetch_req[end_date]</td><td align='center' style='border:2px #d6d6d6 solid;'>$fetch_req[pr_start_date]</td><td align='center' style='border:2px #d6d6d6 solid;'>$fetch_req[pr_end_date]</td><td align='center' style='border:2px #d6d6d6 solid;'>$fetch_req[reqstatus]</td></tr>";
	}
}


if($mail_body!="")
{

$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='Bill Found' where job_name='F.Y Data Request Cron'");
	$user_mail_body="
	<p>Team,<br><br style='font-size:14px;'>F.Y Data Request Cron Successfully Executed!!</p><br><br>
	
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>#</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Client ID</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Client Detail</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Request Start Date</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Request End Date</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Process Start Date</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Process End Date</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Status</b></td>
	</tr>
	$mail_body
	</table><br><br>
	
	<hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - F.Y Data Request Cron"; 
	// Set content-type header for sending HTML email 
	$headers = "MIME-Version: 1.0" . "\r\n"; 
	$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n"; 
	// Additional headers 
	$headers .= 'From: '.$fromName.'<'.$from.'>' . "\r\n"; 
	$headers .= 'Cc: dy@bthawk.com' . "\r\n"; 
	 //$headers .= 'Bcc: shilpa@bthawk.com' . "\r\n"; 
	if(mail($to, $subject, $user_mail_body, $headers)){ 
		return 1;
	}else{ 
		return 0;
	}

}
else
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate', remarks='No Request Found' where job_name='F.Y Data Request Cron'");
}

?>