<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$cdate1  = date("Y-m-d");
$cdate_datetime=date("Y-m-d")." ".date("h:i:s");
$da  = date("Y-m-d");
$ctime  = date("H:i:s");
$current_dtime=date("Y-m-d H:i:s");
$mail_body='';
$system_gen='System Generation';
$query1=mysqli_query($con,"select * from tbl_party_einvoice where status='Pending' and json_data='' order by transaction_id asc");
if(mysqli_num_rows($query1)>0)
{     
	$num_rows=mysqli_num_rows($query1);
	$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$num_rows</td><td align='center' style='border:2px #d6d6d6 solid;'>$num_rows</td><td align='center' style='border:2px #d6d6d6 solid;'>$cdate_datetime</td></tr>";
	while($fetch_user_message=mysqli_fetch_assoc($query1))
	{
		$response = $TranDtls = $DocDtls = $SellerDtls = $BuyerDtls = $ItemList = $ValDtls = array();
		$transaction_id = $fetch_user_message['transaction_id'];
		$session_dist_ver = $fetch_user_message['distributor_id'];
		$response['Version']=$fetch_user_message['version'];
		$TranDtls['TaxSch']=$fetch_user_message['taxsch'];
		$TranDtls['SupTyp']=$fetch_user_message['transaction_category'];
		$TranDtls['IgstOnIntra']=$fetch_user_message['igst_intra'];
		$TranDtls['RegRev']=$fetch_user_message['reverse_charges'];
		if($fetch_user_message['ecommerce_gstin']!='')
			$TranDtls['EcmGstin']=$fetch_user_message['ecommerce_gstin'];
		else
			$TranDtls['EcmGstin']=null;
		$response['TranDtls']=$TranDtls;
		
		$DocDtls['Typ']=$fetch_user_message['document_type'];
		$DocDtls['No']=$fetch_user_message['document_no'];
		$DocDtls['Dt']=date("d/m/Y", strtotime($fetch_user_message['document_date']));
		$response['DocDtls']=$DocDtls;
		
		$SellerDtls['Gstin']=$fetch_user_message['seller_gstin'];
		$SellerDtls['LglNm']=$fetch_user_message['seller_legal_name'];
		if($fetch_user_message['seller_trade']!='')
			$SellerDtls['TrdNm']=$fetch_user_message['seller_trade'];
		else
			$SellerDtls['TrdNm']=null;
		$SellerDtls['Addr1']=$fetch_user_message['seller_address1'];
		if($fetch_user_message['seller_address2']!='')
			$SellerDtls['Addr2']=$fetch_user_message['seller_address2'];
		else
			$SellerDtls['Addr2']=null;
		
		if($fetch_user_message['seller_location']!='')
			$SellerDtls['Loc']=$fetch_user_message['seller_location'];
		else
			$SellerDtls['Loc']=null;
		$SellerDtls['Pin']=(int)$fetch_user_message['seller_pin'];
		if($fetch_user_message['seller_statecode']!='')
			$SellerDtls['Stcd']=$fetch_user_message['seller_statecode'];
		else
			$SellerDtls['Stcd']=null;
		$SellerDtls['Ph']=$fetch_user_message['seller_phone'];
		$SellerDtls['Em']=$fetch_user_message['seller_email'];
		$response['SellerDtls']=$SellerDtls;
		
		$BuyerDtls['Gstin']=$fetch_user_message['buyer_gstin'];
		$BuyerDtls['LglNm']=$fetch_user_message['buyer_legalname'];
		if($fetch_user_message['buyer_trade']!='')
			$BuyerDtls['TrdNm']=$fetch_user_message['buyer_trade'];
		else
			$BuyerDtls['TrdNm']=null;
		$BuyerDtls['Pos']=$fetch_user_message['buyer_place_supply'];
		$BuyerDtls['Addr1']=$fetch_user_message['buyer_address1'];
		if($fetch_user_message['buyer_address2']!='')
			$BuyerDtls['Addr2']=$fetch_user_message['buyer_address2'];
		else
			$BuyerDtls['Addr2']=null;
		$BuyerDtls['Loc']=$fetch_user_message['buyer_location'];
		$BuyerDtls['Pin']=(int)$fetch_user_message['buyer_pin'];
		$BuyerDtls['Stcd']=$fetch_user_message['buyer_statecode'];
		if($fetch_user_message['buyer_phone']!='')
			$BuyerDtls['Ph']=$fetch_user_message['buyer_phone'];
		else
			$BuyerDtls['Ph']=null;
		$BuyerDtls['Em']=null;
		$response['BuyerDtls']=$BuyerDtls;
		
		$response['DispDtls']=null;
		$response['ShipDtls']=null;
		
		$select_item_detail=mysqli_query($con,"SELECT * FROM tbl_party_einvoice_detail where transaction_id='$transaction_id'");
		if(mysqli_num_rows($select_item_detail)>0)
		{     
			$c=1;
			while($fetch_item_data=mysqli_fetch_assoc($select_item_detail))
			{
				$ItemList['SlNo']=(string)$c++;
				$ItemList['PrdDesc']=$fetch_item_data['product_name'];
				$select_item_hsncode=mysqli_query($con,"SELECT * FROM tbl_party_einvoice_service_hsncode where hsn_code='".$fetch_item_data['hsn_code']."'");
				if(mysqli_num_rows($select_item_hsncode)>0)
				{
					$ItemList['IsServc']='Y';
				}
				else
				{
					$ItemList['IsServc']='N';
				}
				$ItemList['HsnCd']=$fetch_item_data['hsn_code'];
				if($fetch_item_data['IMEI_NO']!="")
					$ItemList['Barcde']=$fetch_item_data['IMEI_NO'];
				else
					$ItemList['Barcde']=null;
				$ItemList['Qty']=$fetch_item_data['quantity'];
				$ItemList['Unit']='PCS';
				
				$ItemList['UnitPrice']=$fetch_item_data['product_price'];
				$ItemList['TotAmt']=$fetch_item_data['product_total_amt'];
				$ItemList['Discount']=$fetch_item_data['product_disc'];
				$ItemList['AssAmt']=$fetch_item_data['assess_amount'];
				$ItemList['GstRt']=$fetch_item_data['gst_perc'];
				$ItemList['IgstAmt']=$fetch_item_data['IGST_amount'];
				$ItemList['SgstAmt']=$fetch_item_data['SGST_amount'];
				$ItemList['CgstAmt']=$fetch_item_data['CGST_amount'];
				if($fetch_item_data['cess_percentage']>0)
				{
					$ItemList['CesRt']=$fetch_item_data['cess_percentage'];
					$ItemList['CesAmt']=$fetch_item_data['cess_final_amt'];
				}
				else
				{
					$ItemList['CesRt']=0;
					$ItemList['CesAmt']=0;
				}
				$ItemList['TotItemVal']=$fetch_item_data['net_amount'];
				$response['ItemList'][]=$ItemList;
			}
		}
		
		$ValDtls['AssVal']=$fetch_user_message['doc_assess_amount'];
		$ValDtls['CgstVal']=$fetch_user_message['doc_cgst_amt'];
		$ValDtls['SgstVal']=$fetch_user_message['doc_sgst_amt'];
		$ValDtls['IgstVal']=$fetch_user_message['doc_igst_amt'];
		$ValDtls['CesVal']=$fetch_user_message['doc_cess_amt'];
		$ValDtls['StCesVal']=0;
		$ValDtls['Discount']=$fetch_user_message['doc_discount_amt'];
		$ValDtls['OthChrg']=$fetch_user_message['doc_other_charges'];
		$ValDtls['RndOffAmt']=0;
		$ValDtls['TotInvValFc']=0;
		$ValDtls['TotInvVal']=$fetch_user_message['doc_item_amount'];
		$response['ValDtls']=$ValDtls;
	
		$token_genrate_flag=0;
		$select_client_data=mysqli_query($con,"select einvoice_username,einvoice_password,gstin_no,master_einvoice_id,master_einvoicepass from tbl_distributor where distributor_id='$session_dist_ver'");
		while($fetch_client_data=mysqli_fetch_assoc($select_client_data))
		{
			$clnt_gstuname=$fetch_client_data['einvoice_username'];
			$einvoice_password=$fetch_client_data['einvoice_password'];
			$einvoice_gstin_no=$fetch_client_data['gstin_no'];
			$master_einvoice_id=$fetch_client_data['master_einvoice_id'];
			$master_einvoicepass=$fetch_client_data['master_einvoicepass'];
		}
		
		$select_client_token=mysqli_query($con,"select * from tbl_party_einvoice_token_detail where distributor_id='$session_dist_ver' and insert_date<='$da' and status='Active' order by insert_date desc limit 1");
		if(mysqli_num_rows($select_client_token)>0)
		{
			while($fetch_client_token=mysqli_fetch_assoc($select_client_token))
			{
				$today_time = date("Y-m-d H:i:s",strtotime($current_dtime));
				$expire_time = date("Y-m-d H:i:s",strtotime($fetch_client_token['expired_datetime']));
				$anhour_before_time = date('Y-m-d H:i:s', strtotime($expire_time. ' -1 hours'));
				if ($anhour_before_time < $today_time) 
				{
					$token_genrate_flag=0;
				}
				else
				{
					$client_authtkn=$fetch_client_token['token_value'];
					$dist_updt=mysqli_query($con,"UPDATE tbl_party_einvoice SET AuthToken='$client_authtkn' WHERE distributor_id='$session_dist_ver' and status='Pending' and transaction_id='$transaction_id'");
					$token_genrate_flag=1;
				}
			}
		}
		
		if($token_genrate_flag==0)
		{
			$result_activation = mysqli_query($con,"select * from tbl_gst_api_activation where status='Active'");
			$fetch_activation = mysqli_fetch_array($result_activation);
			$baseurl=$fetch_activation['base_url'];
			if($fetch_activation['api_active']=='Chartered Information')
			{
				$url = $baseurl."/eivital/dec/v1.04/auth?&aspid=1684392722&password=Jaipur@40123&Gstin=".$einvoice_gstin_no."&user_name=".$clnt_gstuname."&eInvPwd=".$einvoice_password;
				$ch_session_tkn = curl_init();
				curl_setopt($ch_session_tkn, CURLOPT_RETURNTRANSFER, 1);
				curl_setopt($ch_session_tkn, CURLOPT_URL, $url);
				$result = curl_exec($ch_session_tkn);
				curl_close($ch_session_tkn);
				$decoded_json_tkn = json_decode($result, true);
				if($decoded_json_tkn["Status"]==1)
				{
					$client_authtkn = $decoded_json_tkn["Data"]["AuthToken"];
					$authtkn_expiry = $decoded_json_tkn["Data"]["TokenExpiry"];
					$dist_updt_token=mysqli_query($con,"UPDATE tbl_party_einvoice_token_detail SET status='Expired' WHERE distributor_id='$session_dist_ver' and insert_date='$da' and status='Active'");
					$dist_insert_token = mysqli_query($con,"INSERT INTO `tbl_party_einvoice_token_detail`(`distributor_id`, `token_value`, `status`, `insert_date`, `insert_time`, `expired_datetime`) VALUES ('$session_dist_ver','$client_authtkn','Active','$da','$ctime','$authtkn_expiry')");
					$dist_updt=mysqli_query($con,"UPDATE tbl_party_einvoice SET AuthToken='$client_authtkn' WHERE distributor_id='$session_dist_ver' and status='Pending' and AuthToken!='$client_authtkn'");
				}
			}
			else
			{
				$ip_address = $_SERVER['REMOTE_ADDR'];
				$ch_session_tkn = curl_init();
				curl_setopt_array($ch_session_tkn, array(
				  CURLOPT_URL => $baseurl.'/einvoice/authenticate?email=dy%40zucolsolutions.com',
				  CURLOPT_RETURNTRANSFER => true,
				  CURLOPT_ENCODING => '',
				  CURLOPT_MAXREDIRS => 10,
				  CURLOPT_TIMEOUT => 0,
				  CURLOPT_FOLLOWLOCATION => true,
				  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				  CURLOPT_CUSTOMREQUEST => 'GET',
				  CURLOPT_HTTPHEADER => array(
					'username: '.$master_einvoice_id,
					'password: '.$master_einvoicepass,
					'ip_address: '.$ip_address,
					'client_id: EINPfa79e0a3-0633-470a-bfe3-33445bb1e51b',
					'client_secret: EINP7584c691-cad5-4a53-8d9f-98966d210e60',
					'gstin: '.$einvoice_gstin_no
				  ),
				));
				$result = curl_exec($ch_session_tkn);
				curl_close($ch_session_tkn);
				$decoded_json_tkn = json_decode($result, true);
				if($decoded_json_tkn["status_cd"]=='Sucess')
				{
					$client_authtkn = $decoded_json_tkn["data"]["AuthToken"];
					$authtkn_expiry = $decoded_json_tkn["data"]["TokenExpiry"];
					$dist_updt_token=mysqli_query($con,"UPDATE tbl_party_einvoice_token_detail SET status='Expired' WHERE distributor_id='$session_dist_ver' and insert_date='$da' and status='Active'");
					$dist_insert_token = mysqli_query($con,"INSERT INTO `tbl_party_einvoice_token_detail`(`distributor_id`, `token_value`, `status`, `insert_date`, `insert_time`, `expired_datetime`) VALUES ('$session_dist_ver','$client_authtkn','Active','$da','$ctime','$authtkn_expiry')");
					$dist_updt=mysqli_query($con,"UPDATE tbl_party_einvoice SET AuthToken='$client_authtkn' WHERE distributor_id='$session_dist_ver' and status='Pending' and AuthToken!='$client_authtkn'");
				}
			}
		}
		
		
		if($client_authtkn!='')
		{
			$result_activation = mysqli_query($con,"select * from tbl_gst_api_activation where status='Active'");
			$fetch_activation = mysqli_fetch_array($result_activation);
			if($fetch_activation['api_active']=='Chartered Information')
			{
				$url = $baseurl.'/eicore/dec/v1.03/Invoice?aspid=1684392722&password=Jaipur@40123&Gstin='.$einvoice_gstin_no.'&AuthToken='.$client_authtkn.'&user_name='.$clnt_gstuname.'&QrCodeSize=250';
				$ch_session = curl_init();
				$payload = json_encode ($response);
				curl_setopt_array($ch_session, array(
				CURLOPT_URL => $url,
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_ENCODING => '',
				CURLOPT_MAXREDIRS => 10,
				CURLOPT_TIMEOUT => 0,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				CURLOPT_CUSTOMREQUEST => 'POST',
				CURLOPT_POSTFIELDS =>$payload,
				CURLOPT_HTTPHEADER => array(
					'Content-Type: application/json'
				),
				));
				$result_data = curl_exec($ch_session);
				curl_close($ch_session);
				$decoded_json = json_decode($result_data, true);
				if($decoded_json['Status']==0 && $decoded_json['InfoDtls'][0]['InfCd']=="DUPIRN")
				{
					$json_AckNo=$decoded_json['InfoDtls'][0]['Desc']['AckNo'];
					$json_AckDt=$decoded_json['InfoDtls'][0]['Desc']['AckDt'];
					$json_Irn=$decoded_json['InfoDtls'][0]['Desc']['Irn'];
					$dist_updt=mysqli_query($con,"UPDATE tbl_party_einvoice SET Irn='$json_Irn',AckNo='$json_AckNo',AckDt='$json_AckDt',status='Complete',system_process_status='$system_gen' WHERE distributor_id='$session_dist_ver' and transaction_id='$transaction_id'");
				}
				else if($decoded_json['Status']==1)
				{
					$array_check=json_decode($decoded_json['Data'],true);
					$json_AckNo=$array_check['AckNo'];
					$json_AckDt=$array_check['AckDt'];
					$json_Irn=$array_check['Irn'];
					$json_qrcode=$array_check['QrCodeImage'];
					$dist_updt=mysqli_query($con,"UPDATE tbl_party_einvoice SET Irn='$json_Irn',AckNo='$json_AckNo',AckDt='$json_AckDt',status='Complete',json_data='$result_data',system_process_status='$system_gen',SignedQRCode='$json_qrcode' WHERE distributor_id='$session_dist_ver' and transaction_id='$transaction_id'");
					if($dist_updt)
					{
						$res_einvoice_check_crn = mysqli_query($con,"SELECT * FROM tbl_party_einvoice,tbl_party_transaction where tbl_party_einvoice.invoice_id =tbl_party_transaction.transaction_id and where tbl_party_einvoice.distributor_id='$session_dist_ver' and tbl_party_einvoice.transaction_id='$transaction_id' AND tbl_party_einvoice.document_type='CRN'");
						if(mysqli_num_rows($res_einvoice_check_crn)>0)
						{
							$row_party_einv_detail =  mysqli_fetch_assoc($res_einvoice_check_crn);
							$pp_id1=$row_party_einv_detail['transaction_to'];
							$net_amount=$row_party_einv_detail['doc_item_amount'];
							$billno1=$row_party_einv_detail['document_no'];
							$uniqueId=uniqid();
							$uniqueId1="CN".strtoupper($uniqueId);
							$res_einvoice_detail = mysqli_query($con,"SELECT * FROM tbl_party_einvoice_detail where transaction_id='$transaction_id'");
							while($fetch_data=mysqli_fetch_assoc($res_einvoice_detail))
							{
								$proid=$fetch_data['product_id'];
								$pquanity=$fetch_data['quantity'];
								$query = mysqli_query($con,"INSERT INTO `tbl_party_credit_note`(`distributor_id`, `party_id`, `bill_no`, `product_id`, `quantity`, `product_price`,`total_amount`,`cgst_amt`, `sgst_amt`,`igst_amt`, `final_net_amt`, `bill_date`,`bill_time`, `transaction_date`, `transaction_time`,`unique_bill`, `cess_amt`) VALUES ('$session_dist_ver','$pp_id1','$billno1','$proid','$pquanity','".$fetch_data['product_price']."','".$fetch_data['product_total_amt']."','".$fetch_data['CGST_amount']."','".$fetch_data['SGST_amount']."','".$fetch_data['IGST_amount']."','".$fetch_data['net_amount']."','$da','$ctime','$da','$ctime','$uniqueId1','".$fetch_data['cess_final_amt']."')");
								
								
								$res_stock = mysqli_query($con,"SELECT closing_stock FROM tbl_distributor_stock where date ='$da' and distributor_id='$session_dist_ver' and product_id='$proid' ORDER BY `date` DESC LIMIT 1");
								$row_stock =  mysqli_fetch_assoc($res_stock);
								if(mysqli_num_rows($res_stock)>0)
								{
									$stock_quantity=$row_stock['closing_stock'];
									$temp_quantity=$stock_quantity+$pquanity;
									$uq=mysqli_query($con,"UPDATE tbl_distributor_stock SET closing_stock='$temp_quantity',time='$ctime' where date ='$da' and distributor_id='$session_dist_ver' and product_id='$proid'");
									$uq1=mysqli_query($con,"UPDATE tbl_product SET stock_quantity='$temp_quantity',tb_updatedatetime='$da' where product_id='$proid' and distributor_id='$session_dist_ver'");
								}
								else
								{
									$res_stock1 = mysqli_query($con,"SELECT closing_stock FROM  tbl_distributor_stock where date <='$da' and distributor_id='$session_dist_ver' and product_id='$proid' ORDER BY `date` DESC LIMIT 1");
									$row_stock1 =  mysqli_fetch_assoc($res_stock1);
									if(mysqli_num_rows($res_stock1)>0)
									{
										$stock_quantity=$row_stock1['closing_stock'];
										$temp_quantity=$stock_quantity+$pquanity;
										$stock_insert=mysqli_query($con,"insert into tbl_distributor_stock(distributor_id,product_id,opening_stock,closing_stock,date,time)values('$session_dist_ver','$proid','$stock_quantity','$temp_quantity','$da','$ctime')");
										$uq1=mysqli_query($con,"UPDATE tbl_product SET stock_quantity='$temp_quantity',tb_updatedatetime='$da' where product_id='$proid' and distributor_id='$session_dist_ver'");
									}
								}
							}
							include("sale-purchase-balance-effect-class.php");
							$CashCollection=new Collectionbalance();
							$collections=$CashCollection->saleminuscollection($session_dist_ver,$net_amount,$da,$pp_id1);
						}
					
					}
				}
				else
				{
					if($decoded_json['Status']==0 && $decoded_json['ErrorDetails'][0]['ErrorCode']=='5002' && $decoded_json['ErrorDetails'][0]['ErrorMessage']=='Application error, issue with application while processing the request. Please try again. If error persists kindly raise a ticket along with request JSON, error details and timestamp of the error occurrence.')
					{
						$dist_updt=mysqli_query($con,"UPDATE tbl_party_einvoice SET system_process_status='$system_gen' WHERE distributor_id='$session_dist_ver' and transaction_id='$transaction_id'");
					}
					else if($decoded_json['Status']==0 && $decoded_json['ErrorDetails'][0]['ErrorCode']=='1005' && $decoded_json['ErrorDetails'][0]['ErrorMessage']=='Invalid Token')
					{
						$dist_updt_env=mysqli_query($con,"UPDATE tbl_party_einvoice SET status='Pending',AuthToken='' WHERE distributor_id='$session_dist_ver' and transaction_id='$transaction_id'");
						
						$client_updt_token=mysqli_query($con,"UPDATE tbl_party_einvoice_token_detail SET status='Expired' WHERE distributor_id='$session_dist_ver' and status= 'Active'");
					}
					else if($decoded_json['status_cd']==0 && $decoded_json['error']['error_cd']=='GSP752' && $decoded_json['error']['message']=='Error: eInvoice AuthToken not found or expired. Please call Authenticate API on IRP: 1')
					{
						$dist_updt_env=mysqli_query($con,"UPDATE tbl_party_einvoice SET status='Pending',AuthToken='' WHERE distributor_id='$session_dist_ver' and transaction_id='$transaction_id'");
						$client_updt_token=mysqli_query($con,"UPDATE tbl_party_einvoice_token_detail SET status='Expired' WHERE distributor_id='$session_dist_ver' and status= 'Active'");
					}
					else
					{
						$error_data=mysqli_real_escape_string($con,$result_data);
						$dist_updt=mysqli_query($con,"UPDATE tbl_party_einvoice SET json_data='$error_data',system_process_status='$system_gen' WHERE distributor_id='$session_dist_ver' and transaction_id='$transaction_id'");
					}
				}
			}
			else
			{
				$ch_session = curl_init();
				$payload = json_encode ($response);
				curl_setopt_array($ch_session, array(
				  CURLOPT_URL => $baseurl.'/einvoice/type/GENERATE/version/V1_03?email=dy%40zucolsolutions.com',
				  CURLOPT_RETURNTRANSFER => true,
				  CURLOPT_ENCODING => '',
				  CURLOPT_MAXREDIRS => 10,
				  CURLOPT_TIMEOUT => 0,
				  CURLOPT_FOLLOWLOCATION => true,
				  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
				  CURLOPT_CUSTOMREQUEST => 'POST',
				  CURLOPT_POSTFIELDS =>$payload,
				  CURLOPT_HTTPHEADER => array(
					'ip_address:'.$ip_address,
					'client_id: EINPfa79e0a3-0633-470a-bfe3-33445bb1e51b',
					'client_secret: EINP7584c691-cad5-4a53-8d9f-98966d210e60',
					'username: '.$master_einvoice_id,
					'auth-token: '.$client_authtkn,
					'gstin: '.$einvoice_gstin_no,
					'Content-Type: application/json'
				  ),
				));

				$result_data = curl_exec($ch_session);
				curl_close($ch_session);
				$decoded_json = json_decode($result_data, true);
				if($decoded_json['status_cd']==0 && $decoded_json['status_desc'][0]['ErrorMessage']=="Duplicate IRN")
				{
					$dist_updt=mysqli_query($con,"UPDATE tbl_party_einvoice SET json_data='$result_data',system_process_status='$system_gen',status='Complete' WHERE distributor_id='$session_dist_ver' and transaction_id='$transaction_id'");
				}
				else if($decoded_json['status_cd']==1)
				{
					$json_AckNo=$decoded_json['data']['AckNo'];
					$json_AckDt=$decoded_json['data']['AckDt'];
					$json_Irn=$decoded_json['data']['Irn'];
					$json_qrcode=$decoded_json['data']['SignedQRCode'];
					$dist_updt=mysqli_query($con,"UPDATE tbl_party_einvoice SET Irn='$json_Irn',AckNo='$json_AckNo',AckDt='$json_AckDt',status='Complete',json_data='$result_data',system_process_status='$system_gen',SignedQRCode='$json_qrcode' WHERE distributor_id='$session_dist_ver' and transaction_id='$transaction_id'");
					if($dist_updt)
					{
						$res_einvoice_check_crn = mysqli_query($con,"SELECT * FROM tbl_party_einvoice,tbl_party_transaction where tbl_party_einvoice.invoice_id =tbl_party_transaction.transaction_id and where tbl_party_einvoice.distributor_id='$session_dist_ver' and tbl_party_einvoice.transaction_id='$transaction_id' AND tbl_party_einvoice.document_type='CRN'");
						if(mysqli_num_rows($res_einvoice_check_crn)>0)
						{
							$row_party_einv_detail =  mysqli_fetch_assoc($res_einvoice_check_crn);
							$pp_id1=$row_party_einv_detail['transaction_to'];
							$net_amount=$row_party_einv_detail['doc_item_amount'];
							$billno1=$row_party_einv_detail['document_no'];
							$uniqueId=uniqid();
							$uniqueId1="CN".strtoupper($uniqueId);
							$res_einvoice_detail = mysqli_query($con,"SELECT * FROM tbl_party_einvoice_detail where transaction_id='$transaction_id'");
							while($fetch_data=mysqli_fetch_assoc($res_einvoice_detail))
							{
								$proid=$fetch_data['product_id'];
								$pquanity=$fetch_data['quantity'];
								$query = mysqli_query($con,"INSERT INTO `tbl_party_credit_note`(`distributor_id`, `party_id`, `bill_no`, `product_id`, `quantity`, `product_price`,`total_amount`,`cgst_amt`, `sgst_amt`,`igst_amt`, `final_net_amt`, `bill_date`,`bill_time`, `transaction_date`, `transaction_time`,`unique_bill`, `cess_amt`) VALUES ('$session_dist_ver','$pp_id1','$billno1','$proid','$pquanity','".$fetch_data['product_price']."','".$fetch_data['product_total_amt']."','".$fetch_data['CGST_amount']."','".$fetch_data['SGST_amount']."','".$fetch_data['IGST_amount']."','".$fetch_data['net_amount']."','$da','$ctime','$da','$ctime','$uniqueId1','".$fetch_data['cess_final_amt']."')");
								
								
								$res_stock = mysqli_query($con,"SELECT closing_stock FROM tbl_distributor_stock where date ='$da' and distributor_id='$session_dist_ver' and product_id='$proid' ORDER BY `date` DESC LIMIT 1");
								$row_stock =  mysqli_fetch_assoc($res_stock);
								if(mysqli_num_rows($res_stock)>0)
								{
									$stock_quantity=$row_stock['closing_stock'];
									$temp_quantity=$stock_quantity+$pquanity;
									$uq=mysqli_query($con,"UPDATE tbl_distributor_stock SET closing_stock='$temp_quantity',time='$ctime' where date ='$da' and distributor_id='$session_dist_ver' and product_id='$proid'");
									$uq1=mysqli_query($con,"UPDATE tbl_product SET stock_quantity='$temp_quantity',tb_updatedatetime='$da' where product_id='$proid' and distributor_id='$session_dist_ver'");
								}
								else
								{
									$res_stock1 = mysqli_query($con,"SELECT closing_stock FROM  tbl_distributor_stock where date <='$da' and distributor_id='$session_dist_ver' and product_id='$proid' ORDER BY `date` DESC LIMIT 1");
									$row_stock1 =  mysqli_fetch_assoc($res_stock1);
									if(mysqli_num_rows($res_stock1)>0)
									{
										$stock_quantity=$row_stock1['closing_stock'];
										$temp_quantity=$stock_quantity+$pquanity;
										$stock_insert=mysqli_query($con,"insert into tbl_distributor_stock(distributor_id,product_id,opening_stock,closing_stock,date,time)values('$session_dist_ver','$proid','$stock_quantity','$temp_quantity','$da','$ctime')");
										$uq1=mysqli_query($con,"UPDATE tbl_product SET stock_quantity='$temp_quantity',tb_updatedatetime='$da' where product_id='$proid' and distributor_id='$session_dist_ver'");
									}
								}
							}
							include("sale-purchase-balance-effect-class.php");
							$CashCollection=new Collectionbalance();
							$collections=$CashCollection->saleminuscollection($session_dist_ver,$net_amount,$da,$pp_id1);
						}
					
					}
				}
				else
				{
					$error_data=mysqli_real_escape_string($con,$result_data);
					$dist_updt=mysqli_query($con,"UPDATE tbl_party_einvoice SET json_data='$error_data',system_process_status='$system_gen' WHERE distributor_id='$session_dist_ver' and transaction_id='$transaction_id'");
				}
				
			}
		}
	}
}


if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_datetime', remarks='Data Found' where job_name='E-Invoice Generation'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>E-Invoice Generation Cron Successfully Executed!!</p><br><br>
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

	$subject = "BTHAWK - E-Invoice Generation"; 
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

	// $mail = new PHPMailer;
	// $mail->isSMTP();            
	// //Set SMTP host name                          
	// $mail->Host = "server1.appexperts.net";
	// //Set this to true if SMTP host requires authentication to send email
	// $mail->SMTPAuth = true;                          
	// //Provide username and password     
	// $mail->Username = "monitoring@appexperts.net";                 
	// $mail->Password = "8u+b+P![Aki2";                           
	// //If SMTP requires TLS encryption then set it
	// $mail->SMTPSecure = "tls";                           
	// //Set TCP port to connect to 
	// $mail->Port = 587;   
	// //From email address and name
	// $mail->From = "monitoring@appexperts.net";
	// $mail->FromName = "BTHAWK-System Update";
	// $mail->CharSet = 'UTF-8';
	// //To address and name
	// $mail->addAddress("techsupport@bthawk.com","TechSupport");
	// //$mail->addCC("sk@bthawk.com","Sanjay");
	// $mail->addCC("dy@bthawk.com","Dushyant");
	// $mail->isHTML(true);
	// $mail->Subject = "BTHAWK - E-Invoice Generation";
	// $mail->Body = "$user_mail_body";
	// //$mail->AltBody = "This is the plain text version of the email content";
	// if($mail->send()) 
	// {
	// 	return 1;
	// }
	// else
	// {
	// 	return 0;
	// }
}
else
{
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$cdate_datetime', remarks='No Data Found' where job_name='E-Invoice Generation'");
}
?>