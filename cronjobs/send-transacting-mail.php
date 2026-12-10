<?php
ob_start();
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$da  = date("Y-m-d");
$cdate =$da." ".$scro;
$distributor_zone=array("Jaipur","Kota","Bikaner","Udaipur","Jodhpur");
$arrlength=count($distributor_zone);



/*for($a=0; $a<$arrlength;  $a++) 
{   
    $user_mail_body="<table style='width:65%; border:2px #467ca3 solid; background-color:#f9f9f2; border-radius:15px; padding:0; font-family:Trebuchet MS, Arial, Helvetica, sans-serif;' align='center'>
        
	<tr>
	 <td align='center' style='border:2px #467ca3 solid; background-color:#467ca3; border-radius:15px 15px 0px 0px;'>
	 <img src='https://appexperts.net/bthawk/img/BTHAWK.png' width='150px' height='50px'></td> 
	</tr>
	
	<tr>
	 <td align='left' style=''>Dear Sir,</td> 
	</tr>
	
	<tr>
     <td align='left' style=''>Below is the details of Transacting v/s Non-Transacting Distributors.</td> 	 
	</tr>
	

	<tr> 
	 <td align='center'>
	  <table style='font-family:Trebuchet MS, Arial, Helvetica, sans-serif; border-collapse:collapse; width: 80%; margin-top:7px;'>
		  
		  <thead style='color:white;'>
			<tr style='mso-yfti-irow:0;mso-yfti-firstrow:yes'>&nbsp;</tr>
			
			<tr style='mso-yfti-irow:2;'>
			 <td colspan=7 style='border:solid #DDDDDD 1.0pt;mso-border-alt:solid #DDDDDD .75pt; background:#467CA3; padding:6.75pt 1.75pt 6.75pt 1.5pt'>
			 <p class=MsoNormal align=center style='text-align:center'><b>
			 <span style='font-size:11.5pt;font-family:'Trebuchet MS',sans-serif;color:white'>TRANSACTING<o:p></o:p></span></b></p>
			 </td> 
			</tr> 
			
			<tr style='mso-yfti-irow:3'>
			 
			 <td width='5%' style='width:5.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#467CA3; padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b>
			 <span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;color:white'>#<o:p></o:p></span></b></p>
			 </td>
			 
			 <td width='30%' style='width:30.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#467CA3;padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b>
			 <span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;
			 color:white'>Distributor Name<o:p></o:p></span></b></p>
			 </td> 
			 
			 <td width='7%' style='width:7.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#467CA3;padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b>
			 <span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;
			 color:white'>FSE<o:p></o:p></span></b></p>
			 </td>
			 
			 <td width='13%' style='width:13.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#467CA3;padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b>
			 <span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;
			 color:white'>TM Name<o:p></o:p></span></b></p>
			 </td>
			 
			 <td width='14%' style='width:14.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#467CA3;padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b><span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;
			 color:white'>Reg. Date<o:p></o:p></span></b></p>
			 </td>
			 
			 <td width='16%' style='width:17.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#467CA3;padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b>
			 <span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;
			 color:white'>Renew Date<o:p></o:p></span></b></p> 
			 </td>
			 
			 <td width='19%' style='width:19.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#467CA3;padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b>
			 <span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;
			 color:white'>No. Of Txn<o:p></o:p></span></b></p>
			 </td>
			 
			</tr>
		   </thead>
		  
		  <tbody>";
		  
		   $i=1;
		   $cdate=date("Y-m-d"); 
			
		   $select_transacting=mysqli_query($con,"select tbl_distributor.distributor_id,tbl_distributor.MZone,tbl_distributor.registration_datetime,tbl_distributor.next_renew_date, tbl_distributor.distributor_name,tbl_distributor.TM_Name,count(tbl_party_transaction.transaction_bill_number) as party_transactions
			from tbl_distributor, tbl_user, tbl_party_transaction
			where tbl_party_transaction.transaction_date='$cdate'
			and tbl_party_transaction.transaction_from=tbl_user.user_id
			and tbl_user.distributor_id=tbl_distributor.distributor_id
			and tbl_distributor.MZone='$distributor_zone[$a]'
			group by tbl_distributor.distributor_name, tbl_distributor.TM_Name
			order by tbl_distributor.TM_Name");
			
		   $count_transacting=mysqli_num_rows($select_transacting);
		   if($count_transacting > 0)
		   {
		   while($data_transacting=mysqli_fetch_array($select_transacting))
		   {  extract($data_transacting);
			  if($i%2==0)
				  $set_color="#e3e5e5";
			  else
				  $set_color="white";
				$user_mail_body=$user_mail_body."<tr style='background-color:$set_color;'>
				
				<td style='width:5.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>$i<o:p></o:p></span></p>
				</td>
				
				<td style='width:30.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>$distributor_name<o:p></o:p></span></p>
				</td>
				
				<td style='width:7.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>";

				  $dist_id=$distributor_id; 
				  $select_fse=mysqli_query($con,"SELECT * FROM tbl_user, tbl_distributor WHERE tbl_user.distributor_id=tbl_distributor.distributor_id  and tbl_user.distributor_id='$dist_id' AND tbl_user.status='Active' order by tbl_distributor.TM_Name");
				  $count_fse=mysqli_num_rows($select_fse);
				$user_mail_body=$user_mail_body."$count_fse<o:p></o:p></span></p>
				</td>
				
				<td style='width:13.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>
				 $TM_Name<o:p></o:p></span></p>
				</td>
				
				<td style='width:14.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>";
				$reg_date=$registration_datetime; $reg_date = explode(" ", $reg_date);
				$user_mail_body=$user_mail_body."$reg_date[0] <o:p></o:p></span></p>
				</td>
				
				<td style='width:16.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>";
				$renew_date=$next_renew_date; $renew_date = explode(" ", $renew_date); 
				$user_mail_body=$user_mail_body."$renew_date[0]<o:p></o:p></span></p>
				</td>
				
				<td style='width:19.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>
				 $party_transactions<o:p></o:p></span></p>
				</td>
			  </tr>";
			  
			  $i++; } } else { 
			  $user_mail_body=$user_mail_body."
			  <tr style='background-color:white;'>
			   <td style='border: 1px solid #ddd; padding:5px 5px 5px 15px; font-size:12px;' colspan='7' align='center'>
				 <b>Data Not Available For Transacting Distributor's !</b>
				</td>
			  </tr>";
			   } 
			  $user_mail_body=$user_mail_body."
		  </tbody>
	  </table>
	 </td>
	</tr>
	
	
	
	<tr>
	 <td align='center'>
	  <table style='font-family:Trebuchet MS, Arial, Helvetica, sans-serif; border-collapse:collapse; width: 80%; margin:0px 0px 10px 0px;'>
		  
		  <thead style='color:white;'>
    
			<tr style='mso-yfti-irow:0;mso-yfti-firstrow:yes'>&nbsp;</tr>
		
			<tr style='mso-yfti-irow:2;'>
			 <td colspan=6 style='border:solid #DDDDDD 1.0pt;mso-border-alt:solid #DDDDDD .75pt; background:#FF0000	; padding:6.75pt 1.75pt 6.75pt 1.5pt'>
			 <p class=MsoNormal align=center style='text-align:center'><b>
			 <span style='font-size:11.5pt;font-family:'Trebuchet MS',sans-serif;color:white'>NON-TRANSACTING<o:p></o:p></span></b></p>
			 </td>
			</tr>
			
			<tr style='mso-yfti-irow:3'>
			 
			 <td width='5%' style='width:5.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#FF0000	; padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b>
			 <span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;color:white'>#<o:p></o:p></span></b></p>
			 </td>
			 
			 <td width='35%' style='width:35.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#FF0000	;padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b>
			 <span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;
			 color:white'>Distributor Name<o:p></o:p></span></b></p>
			 </td>
			 
			 <td width='10%' style='width:10.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#FF0000	;padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b>
			 <span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;
			 color:white'>FSE<o:p></o:p></span></b></p>
			 </td>
			 
			 <td width='15%' style='width:15.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#FF0000	;padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b>
			 <span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;
			 color:white'>TM Name<o:p></o:p></span></b></p>
			 </td>
			 
			 <td width='15%' style='width:15.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#FF0000	;padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b><span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;
			 color:white'>Reg. Date<o:p></o:p></span></b></p>
			 </td>
			 
			 <td width='20%' style='width:18.0%;border:solid #DDDDDD 1.0pt;border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt;background:#FF0000	;padding:1.75pt 1.75pt 1.75pt 5.5pt'>
			 <p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'><b>
			 <span style='font-size:10.0pt;font-family:'Trebuchet MS',sans-serif;
			 color:white'>Renewal Date<o:p></o:p></span></b></p>
			 </td>
			</tr>
		   </thead>
		  
		  <tbody>";
		  
		  
		   $i=1;
		   $cdate=date("Y-m-d"); 
		   $select_transacting=mysqli_query($con,"select * from tbl_distributor WHERE MZone='$distributor_zone[$a]' and distributor_id not in (SELECT DTR_ID FROM `vwTransactingDist` where zone ='$distributor_zone[$a]')");
			
		   $count_transacting=mysqli_num_rows($select_transacting);
		   if($count_transacting > 0)
		   {
		   while($data_transacting=mysqli_fetch_array($select_transacting))
		   {  extract($data_transacting);
			  if($i%2==0)
				  $set_color="#e3e5e5";
			  else
				  $set_color="white";
				$user_mail_body=$user_mail_body."
				
			    <tr style='background-color: $set_color'>
				
				<td style='width:5.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>$i<o:p></o:p></span></b></p>
				</td>
				
				<td style='width:5.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>$distributor_name<o:p></o:p></span></b></p>
				</td>
				
				<td style='width:5.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>";
				
				  $dist_id=$distributor_id; 
				  $select_fse=mysqli_query($con,"SELECT * FROM tbl_user, tbl_distributor WHERE tbl_user.distributor_id=tbl_distributor.distributor_id  and tbl_user.distributor_id='$dist_id' AND tbl_user.status='Active' order by tbl_distributor.TM_Name");
				  $count_fse=mysqli_num_rows($select_fse);
				  $user_mail_body=$user_mail_body."$count_fse<o:p></o:p></span></b></p>
				</td>
				
				<td style='width:5.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>
				$TM_Name<o:p></o:p></span></b></p>
				</td> 
				
				<td style='width:5.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>";
				 $reg_date=$registration_datetime; $reg_date = explode(" ", $reg_date);  
				 $user_mail_body=$user_mail_body."$reg_date[0]<o:p></o:p></span></b></p>
				</td>
				
				<td style='width:5.0%;border:solid #DDDDDD 1.0pt; border-top:none;mso-border-top-alt:solid #DDDDDD .75pt;mso-border-alt:solid #DDDDDD .75pt; padding:2.75pt 1.75pt 2.75pt 5.5pt'>
				<p class=MsoNormal style='margin-top:0.25pt;margin-right:0in;margin-bottom:0.25pt;margin-left:0in'>
	            <span style='font-size:9.0pt;font-family:'Trebuchet MS',sans-serif'>";
				  $renew_date=$next_renew_date; $renew_date = explode(" ", $renew_date); 
				  $user_mail_body=$user_mail_body."$renew_date[0]<o:p></o:p></span></b></p>
				</td>
				
			  </tr>
			  ";
			  $i++; } } else { 
			   $user_mail_body=$user_mail_body."
			  <tr style='background-color:white;'>
			   <td style='border: 1px solid #ddd; padding:5px 5px 5px 15px; font-size:12px;' colspan='6' align='center'>
				 <b>Data Not Available For Non-Transacting Distributor's !</b><o:p></o:p></span></b></p>
				</td>
			  </tr>";
			  
			  } 
			$user_mail_body=$user_mail_body."				  
		  </tbody>
	  </table>
	 </td>
	</tr>
	
	
	<tr>&nbsp;</tr>
	<tr><td>Thanks,</td></tr>
	<tr><td>Team-BTHAWK</td></tr>
	<tr>
	<td>
	<b>Note:</b> This is an auto generated email and this email box is not being monitored. For any clarification please send your query to bthawk@belltechnology.in
	</td>
	</tr>
	
	<tr>&nbsp;</tr>
	<tr>&nbsp;</tr>
	
	<tr>
	 <td align='center' style='border:2px #467ca3 solid; background-color:#467ca3; border-radius:0px 0px 15px 15px;'>
	  System generated E-Mail</td>
	</tr>
	
	</table><br><br><hr>
	<font color=#bfbfbf>Disclaimer:This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful. Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$user_mail_body=$user_mail_body;
	$mail = new PHPMailer;
	$mail->isSMTP();            
	//Set SMTP host name                          
	$mail->Host = "server1.appexperts.net";
	//Set this to true if SMTP host requires authentication to send email
	$mail->SMTPAuth = true;                          
	//Provide username and password     
	$mail->Username = "monitoring@appexperts.net";                 
	$mail->Password = "8u+b+P![Aki2";                           
	//If SMTP requires TLS encryption then set it
	$mail->SMTPSecure = "tls";                           
	//Set TCP port to connect to 
	$mail->Port = 587;   
	//From email address and name
	$mail->From = "monitoring@appexperts.net";
	$mail->FromName = "BTHAWK";
	$mail->CharSet = 'UTF-8';
	//To address and name
	

	if($distributor_zone[$a]=='Jaipur')
	{
	 //$mail->addAddress("anurodh.ojha@airtel.com","Anurodh");
	 $mail->addAddress("dy@belltechnology.in","D");
	}
/*	else if($distributor_zone[$a]=='ALWAR')
	{
	 $mail->addAddress("ashutosh.tyagi@airtel.com","Ashutosh");
	}
	else if($distributor_zone[$a]=='JAIPUR RDD')
	{
	 $mail->addAddress("sandeep.jain@airtel.com","Sandeep");
	}
	else if($distributor_zone[$a]=='JAIPUR AMIT')
	{
	 $mail->addAddress("amit14.sharma@airtel.com","Amit");
	}
	else if($distributor_zone[$a]=='JAIPUR MAYANK')
	{
	 $mail->addAddress("mayank.kumar@airtel.com","Mayank");
	 $mail->addAddress("ankit5.sharma@airtel.com","Ankit");
	 $mail->addAddress("arjun.bugalia@airtel.com","Arjun");
	 $mail->addAddress("chandan.singh@airtel.com","Chandan");
	 $mail->addAddress("dileep.shekhawat@airtel.com","Dileep");
	 $mail->addAddress("jitendra.joshi@airtel.com","Jitendra");
	 $mail->addAddress("sandeep.verma@airtel.com","Sandeep");
	 $mail->addAddress("sunil.kumawat@airtel.com","Sunil");
	}
	else if($distributor_zone[$a]=='DAUSA n SM')
	{
	 $mail->addAddress("amit14.sharma@airtel.com","Amit");
	}
	else if($distributor_zone[$a]=='BHARATPUR')
	{
	 $mail->addAddress("dharmendra.sharma@airtel.com","Dharmendra");
	}
	else if($distributor_zone[$a]=='JHUNJHUNU')
	{
	 $mail->addAddress("rohit.tiwari@airtel.com","Rohit");
	}
	else if($distributor_zone[$a]=='JODHPUR RDD')
	{
	 $mail->addAddress("daidipya.panwar@airtel.com","Daidipya");
	}
	else if($distributor_zone[$a]=='NAGAUR')
	{
	 $mail->addAddress("manish.puri@airtel.com","Manish");
	 $mail->addAddress("dipesh.jain@belltechnology.in","Dipesh");
	}
	else if($distributor_zone[$a]=='PALI')
	{
	 $mail->addAddress("arun.rao@airtel.com","Arun");
	 $mail->addAddress("dipesh.jain@belltechnology.in","Dipesh");
	}
	else if($distributor_zone[$a]=='JODHPUR VISHAL')
	{
	 $mail->addAddress("vishal1.maheshwari@airtel.com","Vishal");
	 $mail->addAddress("dipesh.jain@belltechnology.in","Dipesh");	
	 $mail->addAddress("narpat.chauhan@airtel.com","Narpat");	
	 $mail->addAddress("saurabh.tripathi@airtel.com","Saurabh");	
	 $mail->addAddress("yogesh2.gupta@airtel.com","Yogesh");	
    }
	else if($distributor_zone[$a]=='AKHIL BUNDI')
	{
	 $mail->addAddress("akhil.agrawal@airtel.com","Akhil");
	}
	else if($distributor_zone[$a]=='Kota')
	{
	 $mail->addAddress("mohammed.izhar@airtel.com","Izhar");
	 $mail->addAddress("narpat.chouhan@airtel.com","Narpat");
	 $mail->addAddress("sachin3.saxena@airtel.com","Sachin");
	 $mail->addAddress("kamal.goyal@airtel.com","Kamal");
	 $mail->addAddress("neeraj.chittora@airtel.com","Neeraj");
	 $mail->addAddress("danish.khan@airtel.com","Danish");
	}
	else if($distributor_zone[$a]=='ShriGanganagar')
	{
	 $mail->addAddress("dhirendra.thakar@airtel.com","Dhirendra");
	}
	else if($distributor_zone[$a]=='Hanumangarh')
	{
	 $mail->addAddress("lokesh4.sharma@airtel.com","Lokesh");
	}
	else if($distributor_zone[$a]=='Bikaner')
	{
	 $mail->addAddress("vibhu.tiwari@airtel.com","Vibhu");
	}
	else if($distributor_zone[$a]=='Churu')
	{
	 $mail->addAddress("manish12.kumar@airtel.com","Manish");
	}
	else if($distributor_zone[$a]=='Baran')
	{
	 $mail->addAddress("rajendra.jangid@airtel.com","Rajendra");
	}
	$mail->addCC("sonu.bansal@airtel.com","Sonu Bansal");
	$mail->addCC("cto@belltechnology.in","Dushyant");
	$mail->addCC("sk@belltechnology.in","Sanjay"); 
	
	$mail->isHTML(true);
	$mail->Subject = "BTHAWK - Usage Stats of Zone: $distributor_zone[$a] for: $da";
	$mail->Body = "$user_mail_body";
	//$mail->AltBody = "This is the plain text version of the email content";
	//$mail->send();
    
}*/
?>
