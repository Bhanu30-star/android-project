<?php
ob_start();
error_reporting(0);
header( 'X-Frame-Options: DENY' );
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$cdate  = date("Y-m-d");
$da =$cdate." ".$scro;
$mail_body="";
$user_stock_check=mysqli_query($con,"select party_id,user_id,count(user_id) as ccount from tbl_party_user group by party_id,user_id having count(user_id)>1");
if(mysqli_num_rows($user_stock_check)>0)
{     
	while($fetch_data=mysqli_fetch_array($user_stock_check))
	{
		$temp_user_id=$fetch_data['user_id'];	
		$party_id=$fetch_data['party_id'];
		$ccount=$fetch_data['ccount'];
		$ik=1;
		$product_detail=mysqli_query($con,"SELECT party_user_id FROM tbl_party_user where party_id='$party_id' and user_id='$temp_user_id'");	
		while($fetch_detail=mysqli_fetch_array($product_detail))
		{	
			$pp_id=$fetch_detail['party_user_id'];
			if($ik>1)
				$upd_qry1=mysqli_query($con,"delete from tbl_party_user where party_user_id='$pp_id'");
			$ik++;
		}
	} 
}
?>
