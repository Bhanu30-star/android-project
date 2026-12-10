<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$cdate1  = date("Y-m-d");
$previousMonth = date('Y-m-d', strtotime('-1 month'));
$scro  = date("H:i:s");
$current_dtime=date("Y-m-d H:i:s");
$datetime2=date("Y-m-d 20:00:00");
$mail_body=''; 
$num_rows=0;
$client_detail=mysqli_query($con,"SELECT distributor_id,gstin_no FROM tbl_distributor WHERE einvoice_applicable ='Yes' and next_renew_date>='$cdate1'");
while($fetch_client=mysqli_fetch_assoc($client_detail))
{
	$session_dist_ver=$fetch_client['distributor_id'];
	$dist_gstin_no=$fetch_client['gstin_no'];

	$query1=mysqli_query($con,"select transaction_id,transaction_time,tcs_amount,transaction_to,party_gstin from tbl_party_transaction where transaction_date>='$previousMonth' and transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and bill_type in ('Tax Invoice') and party_gstin!='' and bill_mode!='Auto' order by id asc");
	if(mysqli_num_rows($query1)>0)
	{
		while($fetch_user_message=mysqli_fetch_assoc($query1))
		{
			$party_gstin=$fetch_user_message['party_gstin'];
			if($party_gstin!=$dist_gstin_no){
				$temp_1=$fetch_user_message['transaction_id'];
				$temp_txn_time=$fetch_user_message['transaction_time'];
				$temp_txn_to=$fetch_user_message['transaction_to'];
				$res_tcs_check = mysqli_query($con,"select tcs_applicable from tbl_party where party_id='$temp_txn_to'");
				$fetch_product=mysqli_fetch_assoc($res_tcs_check);
				$temp_txn_time = date('Y-m-d H:i:s', strtotime($temp_txn_time));
				$check_flag=0;
				$res_check_flag = mysqli_query($con,"select transaction_id,status,Irn from tbl_party_einvoice where invoice_id='".$temp_1."' and distributor_id='$session_dist_ver' and document_type='INV'");
				if(mysqli_num_rows($res_check_flag)>0)
				{
					while($check_txn=mysqli_fetch_assoc($res_check_flag))
					{ 
						if($check_txn['status']=="Pending" || $check_txn['status']=="Hold" || ($check_txn['Irn']!='' && $check_txn['status']=="Deleted") || $check_txn['status']=="Complete")
							$check_flag=1;
					}
				}
				$res_check_flag1 = mysqli_query($con,"select transaction_id from tbl_party_einvoice_generation_process where transaction_id='".$temp_1."' and distributor_id='$session_dist_ver'");
				if(mysqli_num_rows($res_check_flag1)>0)
				{
					$check_flag=1;
				}
				
				if($fetch_product['tcs_applicable']=='Yes' && $fetch_user_message['tcs_amount']==0)
				{
					$check_flag=1;
				}
				
				if($check_flag==0) 
				{
					$res_check_flag_1 = mysqli_query($con,"select * from tbl_party_einvoice_error where transaction_id='".$temp_1."' and distributor_id='$session_dist_ver' and status='Pending' order by error_id desc limit 1");
					if(mysqli_num_rows($res_check_flag_1)==0) 
					{
						if($current_dtime>=$datetime2) 
						{
							$num_rows=$num_rows+1;
							$res = mysqli_query($con,"INSERT INTO `tbl_party_einvoice_generation_process`(`distributor_id`,`transaction_id`, `insert_date`,`insert_time`)VALUES('$session_dist_ver','$temp_1','$cdate1','$scro')");
						}
						else
						{
							$datetime3 = date('Y-m-d H:i:s', strtotime($current_dtime. ' -1 hours'));
							if($temp_txn_time<$datetime3)
							{
								$num_rows=$num_rows+1;
								$res = mysqli_query($con,"INSERT INTO `tbl_party_einvoice_generation_process`(`distributor_id`,`transaction_id`, `insert_date`,`insert_time`)VALUES('$session_dist_ver','$temp_1','$cdate1','$scro')");
							}
						}
					}
				}
			}
		}
	}
}
if($num_rows>0)
{
	$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$num_rows</td><td align='center' style='border:2px #d6d6d6 solid;'>$current_dtime</td></tr>";
}
if($mail_body!="")
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='Data Found' where job_name='E-Invoice Process'");
	$user_mail_body="
	<p>Team,<br style='font-size:14px;'>BTHAWK Invoice Ready to JSON Generation Process Cron Successfully Executed!!</p><br><br>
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
	// $mail->Subject = "BTHAWK - E-Invoice Process Cron";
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
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='No Data Found' where job_name='E-Invoice Process'");
}
?>