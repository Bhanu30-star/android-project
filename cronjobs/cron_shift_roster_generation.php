<?php
ob_start();
error_reporting(0);
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$da  = date("Y-m-d");

$query1 = mysqli_query($con,"select distributor_id from tbl_distributor where status='Active' and  next_renew_date >='$da'");
if(mysqli_num_rows($query1)>0)
{ 
	while($fetch_data=mysqli_fetch_assoc($query1))
	{
		$dist_id=$fetch_data['distributor_id'];
		$query_shift = mysqli_query($con,"SELECT * FROM tbl_shift_master WHERE status='Active' AND distributor_id='$dist_id'");
		$result_shift=mysqli_fetch_assoc($query_shift);
		$shift_id = $result_shift['id'];
		$shifttime_from = $result_shift['shifttime_from'];
		$shifttime_to = $result_shift['shifttime_to'];
		$shift_hours = $result_shift['shift_hours'];
		$half_shift_hours = $result_shift['half_shift_hours'];

		$query = $con->query("SELECT * FROM tbl_user WHERE distributor_id='$dist_id' and status='Active'");
		while($result = $query->fetch_assoc())
		{
			$from_date = date('Y-m').'-01';
			$to_date = date('Y-m-t',strtotime($from_date));
			$employee_id = $result['user_id'];
			$Variable1 = strtotime($from_date);
			$Variable2 = strtotime($to_date);
      
			for($currentDate = $Variable1; $currentDate <= $Variable2; $currentDate += (86400))
			{
				$date = date('Y-m-d', $currentDate);
				$holidays = mysqli_query($con,"SELECT holiday_id,date FROM `holiday_calendar` WHERE date='$date' AND status='Yes' AND distributor_id='$dist_id'");
				if(date('D',strtotime($date)) == 'Sun'){
					$work_status = 'Weekly Holiday';
				}elseif(mysqli_num_rows($holidays)>0){
					$work_status = 'Holiday';
				}else{
					$work_status = 'Working';
				}
				$check = mysqli_query($con,"SELECT * FROM `tbl_user_shift_roster` WHERE user_id='$employee_id' AND date='$date'");
				if(mysqli_num_rows($check)==0)
				{
					$start_date = $date;
					if($shifttime_to>=01 && $shifttime_to<=07){
						$end_date = date('Y-m-d', strtotime($start_date . ' +1 day'));
					} else {
						$end_date = $date;
					}
					$insert = mysqli_query($con,"INSERT INTO `tbl_user_shift_roster`(`user_id`, `shift_id`, `date`, `start_date`, `end_date`, `work_status`, `status`) VALUES ('$employee_id','$shift_id','$date','$start_date','$end_date','$work_status','System Generated')");
				}
			}
		}
	}
}
if($insert)
{
	$upd_qry1=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='Data Found' where job_name='Shift Roster Generation'");
	$user_mail_body="<p>Team,<br style='font-size:14px;'>Shift Roster Generation Process Cron Successfully Executed!!</p> <br><br> <br><br><hr><font color=#bfbfbf> Disclaimer: This E-Mail may contain Confidential and/or legally privileged Information and is meant for the intended recipient(s) only. If you have received this e-mail in error and are not the intended recipient/s, Kindly notify the sender and then delete this e-mail immediately from your system. You are also hereby notified that any use, any form of reproduction, dissemination, copying, disclosure, modification, distribution and/or publication of this e-mail, its contents or its attachment/s other than by its intended recipient/s is strictly prohibited and may be unlawful.Internet Communications cannot be guaranteed to be secure or error-free as information could be delayed, intercepted, corrupted, lost, or contain viruses. BTHAWK does not accept any liability for any errors, omissions, viruses or computer problems experienced by any recipient as a result of this e-mail.</font>";
	
	$to = 'techsupport@bthawk.com';
	$toname='TechSupport'; 
	$from = 'monitoring@appexperts.net'; 
	$fromName = 'BTHAWK-System Update'; 

		$subject = "BTHAWK - Shift Roster Generation"; 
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
	$upd_qry=mysqli_query($con,"UPDATE tbl_Cron_Jobs SET last_run_time='$current_dtime', remarks='No Data Found' where job_name='Shift Roster Generation'");
}
?>