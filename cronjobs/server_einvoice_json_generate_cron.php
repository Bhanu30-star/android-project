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

$result_secret = mysqli_query($con,"select * from tbl_gst_api_auth_detail");
$row_secret = mysqli_fetch_array($result_secret);

$query1 = mysqli_query($con,"select * from tbl_party_einvoice_generation_process where status='In Process'");
if(mysqli_num_rows($query1)>0)
{     
	$num_rows=mysqli_num_rows($query1);
	$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$num_rows</td><td align='center' style='border:2px #d6d6d6 solid;'>$num_rows</td><td align='center' style='border:2px #d6d6d6 solid;'>$current_dtime</td></tr>";
	while($fetch_user_message=mysqli_fetch_assoc($query1))
	{
		$temp_1=$fetch_user_message['transaction_id'];
		$session_dist_ver=$fetch_user_message['distributor_id'];
		$message_detail='';
		$distrbutr=mysqli_query($con,"SELECT * FROM tbl_distributor WHERE distributor_id='$session_dist_ver'");
		$fetch_distrbutr=mysqli_fetch_assoc($distrbutr);
		$txn_date=mysqli_query($con,"SELECT * FROM tbl_party_transaction WHERE transaction_id='$temp_1'");
        while($fetch_txn_date=mysqli_fetch_assoc($txn_date))
		{
			$temp_flag=0;
			$error_count=0;
			$select_message=mysqli_query($con,"select * from `tbl_party_einvoice` where invoice_id='$temp_1' and distributor_id='$session_dist_ver'");
			if(mysqli_num_rows($select_message)>0)
			{
				$check_txn=mysqli_fetch_assoc($select_message);
				if($check_txn['status']=="Pending" || $check_txn['status']=="Hold" || ($check_txn['Irn']!='' && $check_txn['status']=="Deleted") || $check_txn['status']=="Complete")
				{
					$temp_flag=1;
					if($error_count>0)
						$message_detail=$message_detail.' '.'E-Invoice JSON Already Generated...!!';
					else
						$message_detail='E-Invoice JSON Already Generated...!!';
					
					
					
					
					$error_count++;
				}
			}
			if($fetch_txn_date['generated_by'] =='Distributor') {
				$bill_date=$fetch_txn_date['bill_date'];
				$bill_no_detail=ltrim($fetch_txn_date['txn_id'],'0');
			}
			else
			{
				$bill_date=$fetch_txn_date['transaction_date'];
				$bill_no_detail=ltrim($fetch_txn_date['transaction_bill_number'],'0');
			}						
            $party_id=$fetch_txn_date['transaction_to'];
				
			if($fetch_distrbutr['gstin_no']=='' || $fetch_distrbutr['legal_name']=='' || $fetch_distrbutr['Location']=='' || $fetch_distrbutr['pin_code']=='' || $fetch_distrbutr['state_code']=='' || $fetch_distrbutr['distributor_address']=='' || substr($fetch_distrbutr['gstin_no'],0,2)!=$fetch_distrbutr['state_code'])
			{
				$temp_flag=1;
				if($error_count>0)
					$message_detail=$message_detail.' '.'Seller Detail is not correct.!!';
				else
					$message_detail='Seller Detail is not correct.!!';
				$error_count++;
			}
			
			if($fetch_distrbutr['gstin_no']==$fetch_txn_date['party_gstin'])
			{
				$temp_flag=1;
				if($error_count>0)
					$message_detail=$message_detail.' '.'Supplier and recipient GSTIN should not be the same.';
				else
					$message_detail='Supplier and recipient GSTIN should not be the same.';
				$error_count++;
			}
			

            $party=mysqli_query($con,"SELECT * FROM tbl_party WHERE party_id='$party_id' and status='Active'");
            $fetch_party=mysqli_fetch_assoc($party);
				
			if(($fetch_party['gstin_no']!='' && $fetch_party['party_code']=='') || $fetch_party['verified']=='No')
				$buyer_statecode=substr($fetch_party['gstin_no'],0,2);
			else
				$buyer_statecode=$fetch_party['party_code'];
				
			$legalname = $tradename = $pincode1 = $location1=$baddress1=$baddress2='';
			if($fetch_party['verified']=='No' && $fetch_party['gstin_no']!='')
			{
				
				$result_activation = mysqli_query($con,"select * from tbl_gst_api_activation where status='Active'");
				$fetch_activation = mysqli_fetch_array($result_activation);
				$baseurl=$fetch_activation['base_url'];
				if($fetch_activation['api_active']=='Chartered Information')
				{
					$curl = curl_init();
					curl_setopt_array($curl, array(
					  CURLOPT_URL => 'https://einvapimum1.charteredinfo.com/commonapi/v1.1/search?aspid=1684392722&password=Jaipur%40123&Action=TP&SearchGstin='.$fetch_party['gstin_no'],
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
						$legalname = $decoded_json_tkn["lgnm"];
						$tradename = $decoded_json_tkn["tradeNam"];
						$array_check=$decoded_json_tkn["pradr"];
						$pincode1=$array_check["addr"]["pncd"];
						$location1=$array_check["addr"]["dst"];
						if($array_check["addr"]["flno"]!='')
						{
							$baddress1=$array_check["addr"]["flno"];
							$baddress1=$baddress1.' '.$array_check["addr"]["bno"].' '.$array_check["addr"]["st"];
						}
						else
						{
							$baddress1=$baddress1.' '.$array_check["addr"]["bno"].' '.$array_check["addr"]["st"];
						}
						if($array_check["addr"]["landMark"]!='')
							$baddress1=$baddress1.' '.$array_check["addr"]["landMark"];
						$baddress1=$baddress1.' '.$array_check["addr"]["loc"].' '.$array_check["addr"]["dst"].' '.$array_check["addr"]["stcd"].' '.$array_check["addr"]["pncd"];
						$baddress2=$baddress1;
						
						$prty_updt=mysqli_query($con,"UPDATE tbl_party SET legal_name='$legalname',location='$location1',party_code='$buyer_statecode',party_pincode='$pincode1',party_address='$baddress1',verified='Yes',trade_name='$tradename',party_ship_address='$baddress2' WHERE party_id='$party_id'");
					}
					else
					{
						$curl = curl_init();
						curl_setopt_array($curl, array(
						CURLOPT_URL => $baseurl.'/public/search?email=dy%40zucolsolutions.com&gstin='.$fetch_party['gstin_no'],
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
							if($array_check["addr"]["flno"]!='')
							{
								$baddress1=$array_check["addr"]["flno"];
								$baddress1=$baddress1.' '.$array_check["addr"]["bno"].' '.$array_check["addr"]["st"];
							}
							else
							{
								$baddress1=$baddress1.' '.$array_check["addr"]["bno"].' '.$array_check["addr"]["st"];
							}
							if($array_check["addr"]["landMark"]!='')
								$baddress1=$baddress1.' '.$array_check["addr"]["landMark"];
							$baddress1=$baddress1.' '.$array_check["addr"]["loc"].' '.$array_check["addr"]["dst"].' '.$array_check["addr"]["stcd"].' '.$array_check["addr"]["pncd"];
							$baddress2=$baddress1;
						}
					}
				}
				else
				{
					$curl = curl_init();
					curl_setopt_array($curl, array(
					CURLOPT_URL => $baseurl.'/public/search?email=dy%40zucolsolutions.com&gstin='.$fetch_party['gstin_no'],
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
						if($array_check["addr"]["flno"]!='')
						{
							$baddress1=$array_check["addr"]["flno"];
							$baddress1=$baddress1.' '.$array_check["addr"]["bno"].' '.$array_check["addr"]["st"];
						}
						else
						{
							$baddress1=$baddress1.' '.$array_check["addr"]["bno"].' '.$array_check["addr"]["st"];
						}
						if($array_check["addr"]["landMark"]!='')
							$baddress1=$baddress1.' '.$array_check["addr"]["landMark"];
						$baddress1=$baddress1.' '.$array_check["addr"]["loc"].' '.$array_check["addr"]["dst"].' '.$array_check["addr"]["stcd"].' '.$array_check["addr"]["pncd"];
						$baddress2=$baddress1;
					}
				}
			}
			else
			{
				$legalname = mysqli_real_escape_string($con,$fetch_party['legal_name']);
				$tradename = mysqli_real_escape_string($con,$fetch_party['trade_name']);
				$pincode1=$fetch_party['party_pincode'];
				$location1=$fetch_party['location'];
				$baddress1=$fetch_party['party_address'];
				$baddress2=$fetch_party['party_ship_address'];
			}
			
			if(is_numeric($fetch_party['party_phone'])==1) {
				$buyerphone=$fetch_party['party_phone'];
			}
			else
			{
				$buyerphone='';
			}
			if($fetch_txn_date['shipping_address']!='')
				$baddress2=trim($fetch_txn_date['shipping_address']);
			
				
			if($fetch_party['gstin_no']=='' || $legalname=='' || $pincode1=='' || $buyer_statecode=='' || $location1=='' || $baddress1=='' || substr($fetch_party['gstin_no'],0,2)!=$buyer_statecode)
			{
				$temp_flag=1;
				if($error_count>0)
					$message_detail=$message_detail.' '.'Buyer Detail is not correct.!!';
				else
					$message_detail='Buyer Detail is not correct.!!';
				$error_count++;
			}
				
			if($temp_flag==0)
			{
				$show_flag=0;
				if($fetch_distrbutr['state_code']=='' || $buyer_statecode=='')
				{ 
					$show_flag=0; 
				} 
				else
				{ 
					if($buyer_statecode==$fetch_distrbutr['state_code'])
						$show_flag=0;
					else
						$show_flag=1;
				} 
				$gstflag=0;
				$res_test_gst_intra = mysqli_query($con,"select IGST_amount from tbl_party_transaction_detail where transaction_id = '$temp_1'");
				if(mysqli_num_rows($res_test_gst_intra)>0) {
					while($fetch_igst_intra=mysqli_fetch_assoc($res_test_gst_intra))
					{
						if($fetch_igst_intra['IGST_amount']>0)
							$gstflag=1;
					}
				}
				
				if(strlen($fetch_distrbutr['distributor_address'])<=100 && strlen($baddress1)<=100)
				{
					if($show_flag==$gstflag)
					{
						$baddress2='';
						$revcharges=$fetch_txn_date['reverse_charge'];
						$res = mysqli_query($con,"INSERT INTO `tbl_party_einvoice`(`distributor_id`, `invoice_id`, `version`, `taxsch`, `transaction_category`, `reverse_charges`,`ecommerce_gstin`,`igst_intra`,`document_type`,`document_no`,`document_date`,`seller_gstin`,`seller_legal_name`,`seller_trade`,`seller_phone`,`seller_location`,`seller_pin`, `seller_statecode`, `seller_email`, `seller_address1`, `seller_address2`, `buyer_gstin`, `buyer_legalname`, `buyer_trade`,`buyer_pin`,`buyer_place_supply`, `buyer_location`,`buyer_statecode`, `buyer_phone`, `buyer_address1`, `buyer_address2`, `status`, `insert_date`, `insert_time`,`insert_from_data`,`system_process_status`)VALUES('$session_dist_ver','$temp_1','1.1', 'GST','B2B','$revcharges','','N', 'INV','$bill_no_detail','$bill_date','".$fetch_distrbutr['gstin_no']."','".$fetch_distrbutr['legal_name']."','".$fetch_distrbutr['trade_name']."','".$fetch_distrbutr['phone_no']."','".$fetch_distrbutr['Location']."','".$fetch_distrbutr['pin_code']."','".$fetch_distrbutr['state_code']."','".$fetch_distrbutr['distributor_email']."','".$fetch_distrbutr['distributor_address']."','','".$fetch_party['gstin_no']."','$legalname','$tradename','$pincode1','$buyer_statecode','$location1','$buyer_statecode','$buyerphone','$baddress1','$baddress2','Pending','$da','$scro','Web','JSON Generate')");
						$re = mysqli_insert_id($con);
						if($re>0)
						{
							$total_ass_val=$total_item_val=$total_cgst_val=$total_sgst_val=$total_igst_val=$total_cess_val=$total_disc_amt=0;
							$res1 = mysqli_query($con,"select *,tbl_party_transaction_detail.product_price as saleprice from tbl_party_transaction_detail,tbl_product where tbl_party_transaction_detail.product_id = tbl_product.product_id and tbl_party_transaction_detail.transaction_id='$temp_1'");
							if(mysqli_num_rows($res1)>0) 
							{
								while($fetch_product3=mysqli_fetch_assoc($res1))
								{
									$prodid=$fetch_product3['product_id'];
									$prodname=mysqli_real_escape_string($con,$fetch_product3['product_name']);
									if($fetch_product3['bag_type']>0)
										$ordquantiy=round($fetch_product3['bag_qty'],2);
									else
										$ordquantiy=round($fetch_product3['quantity'],2);
									
									$hsn_code = $fetch_product3['hsn_code'];
									$pro_gst_perc = $fetch_product3['gst_perc'];
									$barcode = $fetch_product3['IMEI_NO'];
									$cess_perc = $fetch_product3['cess_percentage'];
									if($fetch_txn_date['gst_configure']=="Inclusive")
										$saleprice=($fetch_product3['saleprice']*100)/(100+$fetch_product3['CGST']+$fetch_product3['SGST']+$fetch_product3['cess_percentage']);
									else
										$saleprice=$fetch_product3['saleprice'];
									$total_amount=round($saleprice*$ordquantiy,2);
									
									if($fetch_txn_date['gst_configure']=="Inclusive")
										$discamt = ($fetch_product3['product_disc']*100)/(100+$fetch_product3['CGST']+$fetch_product3['SGST']);
									else
										$discamt = $fetch_product3['product_disc'];
									$temp_31=($total_amount-$discamt)*($fetch_product3['CGST']+$fetch_product3['SGST']);
									$temp_2=round($temp_31/100,2);
																	
									if($gstflag==0) {
										$cgstamt=$sgstamt=round($temp_2/2,2);
										$igstamt=0;
									}
									else
									{
										$cgstamt=$sgstamt=0;
										$igstamt=round($temp_2,2);
									}						
									$cessamt=0;
									if($fetch_product3['cess_on_sale']=='Yes') 
									{
										//$cess_amt=$fetch_product3['quantity']*$fetch_product3['cess_pc_amt'];
										$cess_temp_amt=(($total_amount-$discamt)*$fetch_product3['cess_percentage'])/100;
										$cessamt=round($cess_amt+$cess_temp_amt,2);
									}	
									
									if($fetch_txn_date['reverse_charge']=='Y')
										$item_net_amt=round(($ordquantiy*$saleprice)-$discamt,3);
									else
										$item_net_amt=round(($ordquantiy*$saleprice)-$discamt+$temp_2+$cessamt,3);
									
									$item_net_amt=round($item_net_amt,2);
									$assess_amount=round(($ordquantiy*$saleprice)-$discamt,2);
									
									
									$total_ass_val=$total_ass_val+$assess_amount;
									$total_item_val=$total_item_val+$item_net_amt;
									$total_cgst_val=$total_cgst_val+$cgstamt;
									$total_sgst_val=$total_sgst_val+$sgstamt;
									$total_igst_val=$total_igst_val+$igstamt;
									$total_cess_val=$total_cess_val+$cessamt;
									$saleprice=round($saleprice,2);
									$discamt=round($discamt,2);
									$query2=mysqli_query($con,"INSERT INTO `tbl_party_einvoice_detail`(`transaction_id`, `product_id`, `product_name`, `hsn_code`, `product_price`, `quantity`, `product_disc`, `CGST_amount`, `SGST_amount`, `IGST_amount`,`gst_perc`,`product_total_amt`,`assess_amount`,`net_amount`,`IMEI_NO`, `cess_percentage`, `cess_final_amt`) VALUES ('$re','$prodid','$prodname','$hsn_code','$saleprice','$ordquantiy','$discamt','$cgstamt','$sgstamt','$igstamt','$pro_gst_perc','$total_amount','$assess_amount','$item_net_amt','$barcode','$cess_perc','$cessamt')");
								}
							
								$total_item_val=$total_item_val+$fetch_txn_date['tcs_amount']+$fetch_txn_date['freight_charges']+$fetch_txn_date['labour_charges']+$fetch_txn_date['other_expenses']-$fetch_txn_date['discount_on_total'];
								
								$total_other_val=$fetch_txn_date['tcs_amount']+$fetch_txn_date['freight_charges']+$fetch_txn_date['labour_charges']+$fetch_txn_date['other_expenses'];
								
								$total_disc_amt=$fetch_txn_date['discount_on_total'];
								
								
								if(round($total_item_val)==round($fetch_txn_date['final_amt']))
								{
									$prty_updt=mysqli_query($con,"UPDATE tbl_party_einvoice SET `doc_assess_amount`='".round($total_ass_val,2)."', `doc_item_amount`='".round($total_item_val,2)."',`doc_cgst_amt`='".round($total_cgst_val,2)."', `doc_sgst_amt`='".round($total_sgst_val,2)."', `doc_igst_amt`='".round($total_igst_val,2)."', `doc_cess_amt`='".round($total_cess_val,2)."', `doc_discount_amt`='".round($total_disc_amt,2)."', system_process_status='',doc_other_charges='$total_other_val' WHERE distributor_id='$session_dist_ver' and invoice_id='$temp_1' and insert_date='$da' and status='Pending' and system_process_status='JSON Generate'");
									
									$prty_error_delete=mysqli_query($con,"update tbl_party_einvoice_error set status='Clear' WHERE distributor_id='$session_dist_ver' and transaction_id='$temp_1'");
								}
								else
								{
									$query_error=mysqli_query($con,"INSERT INTO `tbl_party_einvoice_error`(`distributor_id`, `transaction_id`, `error_detail`) VALUES ('$session_dist_ver','$temp_1','Calculation Error')");
									
									$query_delete = mysqli_query($con,"delete from tbl_party_einvoice where invoice_id='$temp_1' and distributor_id='$session_dist_ver'");
									
									$query_delete_txn = mysqli_query($con,"delete from tbl_party_einvoice_detail where transaction_id='$re'");
								}
							}
						}
					}
					else
					{
						if($error_count>0)
							$message_detail=$message_detail.' '.'Bill Detail Not Correct. Please check GST Calculation!!';
						else
							$message_detail='Bill Detail Not Correct. Please check GST Calculation!!';
						$error_count++;
						$query_error=mysqli_query($con,"INSERT INTO `tbl_party_einvoice_error`(`distributor_id`, `transaction_id`, `error_detail`) VALUES ('$session_dist_ver','$temp_1','$message_detail')");
					}
				}
				else
				{
					$message_detail=$message_detail.' '.'The field Address 1 must be a string with a minimum length of 1 and a maximum length of 100.';
					$query_error=mysqli_query($con,"INSERT INTO `tbl_party_einvoice_error`(`distributor_id`, `transaction_id`, `error_detail`) VALUES ('$session_dist_ver','$temp_1','$message_detail')");
				}
			}
		}
		$query_update = mysqli_query($con,"delete from tbl_party_einvoice_generation_process where transaction_id='$temp_1' and distributor_id='$session_dist_ver'");
	}
}

if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='Data Found' where job_name='E-Invoice JSON Generation Process'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>E-Invoice JSON Generation Process Cron Successfully Executed!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Total Bill</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Processed Bill</b></td>
		<td align='center' style='border:2px #d6d6d6 solid;'><b>Time</b></td>
	</tr>
	$mail_body
	</table><br><br><br><br><hr>
	<font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

	$subject = "BTHAWK - E-Invoice JSON Generation Process"; 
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
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='No Data Found' where job_name='E-Invoice JSON Generation Process'");
}
?>