<?php
ob_start();
error_reporting(0);
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$mail_body='';
echo "hello";
echo "<br>";
$bill_cart_total=mysqli_query($con,"select distributor_id from tbl_distributor where next_renew_date >='2024-02-01' and distributor_category like '%Serial no%' and distributor_id>='7460' and distributor_id<='8867'");
if(mysqli_num_rows($bill_cart_total)>0)
{
	while($f_data=mysqli_fetch_assoc($bill_cart_total))
	{
		$distributor_id=$f_data['distributor_id'];
		$bill_product=mysqli_query($con,"SELECT product_id,product_name,stock_quantity FROM tbl_product where product_type ='Serial No' and status='Active' and distributor_id ='$distributor_id'");
		if(mysqli_num_rows($bill_product)>0)
		{
			while($f_data_fetch=mysqli_fetch_assoc($bill_product))
			{
				$proid=$f_data_fetch['product_id'];
				$pro_name=$f_data_fetch['product_name'];
				$pro_stock_qty=$f_data_fetch['stock_quantity'];
				$closing_stk=0;
				$bill_check_txn_table=mysqli_query($con,"SELECT * FROM tbl_distributor_stock WHERE distributor_id='$distributor_id' and product_id='$proid' and date<='2024-02-03' order by date desc limit 1");
				if(mysqli_num_rows($bill_check_txn_table)>0)
				{
					while($f_stock=mysqli_fetch_assoc($bill_check_txn_table))
					{
						$closing_stk=$f_stock['closing_stock'];
					}
				}
				
				
				$bill_pro_imei=mysqli_query($con,"SELECT * FROM tbl_product_serialno WHERE product_id='$proid' and status='Available' and user_id ='0'");
				$imei_count=mysqli_num_rows($bill_pro_imei);
				
				
				if($pro_stock_qty!=$imei_count || $pro_stock_qty!=$imei_count)
				{
					$mail_body=$mail_body . "<tr><td align='center' style='border:2px #d6d6d6 solid;'>$distributor_id</td><td align='center' style='border:2px #d6d6d6 solid;'>$proid</td><td align='center' style='border:2px #d6d6d6 solid;'>$pro_name</td><td align='center' style='border:2px #d6d6d6 solid;'>$pro_stock_qty</td><td align='center' style='border:2px #d6d6d6 solid;'>$closing_stk</td><td align='center' style='border:2px #d6d6d6 solid;'>$imei_count</td></tr>";
				}
			}
		}
	}	
}
if($mail_body!='')
{
	$user_mail_body="
		<table style='width:50%; border:2px #d6d6d6 solid;' align='center'>
		<tr>
			<td align='center' style='border:2px #d6d6d6 solid;'><b>Distributor Id</b></td>
			<td align='center' style='border:2px #d6d6d6 solid;'><b>Product_id</b></td>
			<td align='center' style='border:2px #d6d6d6 solid;'><b>Product Name</b></td>
			<td align='center' style='border:2px #d6d6d6 solid;'><b>Product Stock Quantity</b></td>
			<td align='center' style='border:2px #d6d6d6 solid;'><b>Distributor Stock</b></td>
			<td align='center' style='border:2px #d6d6d6 solid;'><b>IMEI Stock</b></td>
		</tr>
		$mail_body
	</table>";
}

?>                   