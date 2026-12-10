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
$user_stock_check=mysqli_query($con,"SELECT * FROM tbl_user_stock where date='$cdate'");
if(mysqli_num_rows($user_stock_check)>0)
{     
	while($fetch_data=mysqli_fetch_array($user_stock_check))
	{
		$temp_user_id=$fetch_data['user_id'];		
		$product_id=$fetch_data['product_id'];		
		$product_detail=mysqli_query($con,"SELECT * FROM tbl_user_stock where date<'$cdate' and user_id='$temp_user_id' and product_id='$product_id' order by user_product_id DESC limit 1");	
		while($fetch_detail=mysqli_fetch_array($product_detail))
		{	
			$closing_stock=round($fetch_detail['quantity'],2);
			$upd_qry1=mysqli_query($con,"UPDATE tbl_user_stock SET opening_stock='$closing_stock' where user_id='$temp_user_id' and product_id='$product_id' and date='$cdate'");
			echo "complete : ".$temp_user_id;
		}	
	} 
}
?>
