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
$res = mysqli_query($con,"select product_id,stock_quantity,product_name,distributor_id from tbl_product where stock_quantity>0");   
while($fetch_product1=mysqli_fetch_assoc($res))
{
	$stock_quan_detail=round($fetch_product1['stock_quantity'],2);
	$product_id=$fetch_product1['product_id'];
	$product_name=$fetch_product1['product_name'];	
	$ver=$fetch_product1['distributor_id'];	
	$product_detail=mysqli_query($con,"SELECT * FROM tbl_distributor_stock where date<='$cdate' and distributor_id='$ver' and product_id='$product_id' order by date DESC limit 1");
	if(mysqli_num_rows($product_detail)>0)
	{  
		$fetch_detail=mysqli_fetch_array($product_detail);
		$tamt_closing=round($fetch_detail['closing_stock'],2);
		if($stock_quan_detail!=$tamt_closing)
		{
			$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$ver</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$product_name</td><td align='center' style='border:2px #d6d6d6 solid;'>$tamt_closing</td><td align='center' style='border:2px #d6d6d6 solid;'>$stock_quan_detail</td></tr>";
		}	
	}
}

if($mail_body!="")
{
	echo $user_mail_body="
	<p>Team,<br style='font-size:14px;'>Please check TBL_DISTRIBUTOR_STOCK,TBL_PRODUCT for different stock quantity as per details given below!!</p><br><br>
	<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
	<tr><th align='center' style='border:2px #d6d6d6 solid;'>Distributor-Id</th><th align='center' style='border:2px #d6d6d6 solid;'>Product-Id</th><th align='center' style='border:2px #d6d6d6 solid;'>Product-Name</th><th align='center' style='border:2px #d6d6d6 solid;'>BTHAWK Stock</th><th align='center' style='border:2px #d6d6d6 solid;'>Status</th></tr>$mail_body</table>";
}

?>
