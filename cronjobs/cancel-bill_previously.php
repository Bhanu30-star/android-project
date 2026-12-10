<?php    
ob_start();
include("../connect.php");
date_default_timezone_set('Asia/Calcutta');
$scro = date("h:i:s");
$da  = date("Y-m-d");
$scri =$da." ".$scro;
$id1='22390529';
$txn22='';
$res = mysqli_query($con,"select * from tbl_party_transaction where transaction_id in ($id1)");
while($fetch_product=mysqli_fetch_assoc($res))
{
		extract($fetch_product);
		$id1=$fetch_product['transaction_id'];
		$tuser_id=$fetch_product['transaction_from'];
		$txn_date=$fetch_product['transaction_date'];
		$txn1=$fetch_product['transaction_bill_number'];
		$txn2=$fetch_product['transaction_time'];
		$txn3=$fetch_product['transaction_to'];
		$txn4=$fetch_product['total_amount'];
		$txn5=$fetch_product['payment_mode'];
		$txn6=$fetch_product['payment_status'];
		$txn7=$fetch_product['bank_name'];
		$txn8=$fetch_product['cheque_no'];
		$txn9=$fetch_product['cheque_date'];
		$txn10=$fetch_product['supply_place'];
		$txn11=$fetch_product['reverse_charge'];
		$txn12=$fetch_product['cash_amount'];
		$txn13=$fetch_product['cheque_amount'];
		$txn14=$fetch_product['invoice_receipt'];
		$txn15=$fetch_product['remark'];
		$txn16=$fetch_product['cash_receipt_date'];
		
		$txn17=$fetch_product['disc_amt'];
		$txn18=$fetch_product['final_amt'];
		$txn19=$fetch_product['bill_type'];
		$txn20=$fetch_product['cess_amount'];
		$txn21=$fetch_product['round_off_amt'];
		$txn22=$fetch_product['serial_no_bill'];
		$txn23=$fetch_product['credit_days'];
		
		$txn24=$fetch_product['bill_date'];
		$txn25=$fetch_product['latitude'];
		$txn26=$fetch_product['longitude'];
		$txn27=$fetch_product['courier_facility'];
		$txn28=$fetch_product['courier_no'];
		$txn29=$fetch_product['reference_no'];
		$txn30=$fetch_product['courier_date'];
		$txn31=$fetch_product['courier_company'];
		$txn32=$fetch_product['message_txn_id'];
		
		$txn33=$fetch_product['consignee_name'];
		$txn34=$fetch_product['transport_company'];
		$txn35=$fetch_product['g_r_no'];
		$txn36=$fetch_product['transport_date'];
		$txn37=$fetch_product['transport_address'];
		
		
		$txn40=$fetch_product['labour_charges'];
		$txn41=$fetch_product['freight_charges'];
		$txn42=$fetch_product['other_expenses'];
		
		
		$txn38=$fetch_product['party_gstin'];
		
		$txn39=$fetch_product['tds_amt'];
		$txn43=$fetch_product['online_amt'];
		
		$txn44=$fetch_product['converted_transaction_id'];
		$txn45=$fetch_product['payment_type'];
		$txn46=$fetch_product['txn_service_type'];
		$txn47=$fetch_product['sign_image'];
		$txn49=$fetch_product['gst_configure'];
		$txn48=$fetch_product['source'];
		$txn50=$fetch_product['barcode_bill'];
		$txn51=$fetch_product['discount_on_total'];
		$txn52=$fetch_product['reason'];
		$stock_insert=mysqli_query($con,"insert into tbl_bill_cancel(transaction_id,transaction_bill_number,transaction_date,transaction_time,transaction_from,	transaction_to,total_amount,payment_mode,payment_status,bank_name,cheque_no,cheque_date,supply_place,reverse_charge,cash_amount,cheque_amount,invoice_receipt,remark,cash_receipt_date,disc_amt,final_amt,bill_type,insert_datetime,action_by,cess_amount,round_off_amt,serial_no_bill,credit_days,bill_date,latitude,longitude,courier_facility,courier_no,reference_no,courier_date,courier_company,message_txn_id,consignee_name,transport_company,g_r_no,transport_date,transport_address,party_gstin,tds_amt,labour_charges,freight_charges,other_expenses,online_amt,converted_transaction_id,payment_type,txn_service_type,source,gst_configure,barcode_bill,discount_on_total,reason)values('$id1','$txn1','$txn_date','$txn2','$tuser_id','$txn3','$txn4','$txn5','$txn6','$txn7','$txn8','$txn9','$txn10','$txn11','$txn12','$txn13','$txn14','$txn15','$txn16','$txn17','$txn18','$txn19','$scri','$session_dist_ver','$txn20','$txn21','$txn22','$txn23','$txn24','$txn25','$txn26','$txn27','$txn28','$txn29','$txn30','$txn31','$txn32','$txn33','$txn34','$txn35','$txn36','$txn37','$txn38','txn39','$txn40','$txn41','$txn42','$txn43','$txn44','$txn45','$txn46','$txn48','$txn49','$txn50', '$txn51','$txn52')");
	}
	
	$update_result = mysqli_query($con,"select * from tbl_party_transaction_detail where transaction_id in  ($id1)");  											
	while($fetch_update=mysqli_fetch_assoc($update_result))
	{
		$id1=$fetch_update['transaction_id'];
		$feth_pro=$fetch_update['product_id'];
		$temp_11=$fetch_update['quantity'];
		
		$ft1=$fetch_update['product_name'];
		$ft2=$fetch_update['product_price'];
		$ft3=$fetch_update['quantity'];
		$ft4=$fetch_update['CGST_amount'];
		$ft5=$fetch_update['SGST_amount'];
		$ft11=$fetch_update['IGST_amount'];
		$ft6=$fetch_update['cess_pc_amt'];
		$ft7=$fetch_update['cess_percentage'];
		$ft8=$fetch_update['cess_final_amt'];
		$ft9=$fetch_update['product_disc'];
		$ft10=$fetch_update['IMEI_NO'];
		$ft12=$fetch_update['gst_perc'];
		$ft13=$fetch_update['product_total_amt'];
		$ft14=$fetch_update['taxable_amount'];
		$ft15=$fetch_update['batch_no'];
		$ft16=$fetch_update['expiry_date'];
		$ft17=$fetch_update['adjust_stock'];
		$ft18=$fetch_update['packing'];
		$ft19=$fetch_update['MRP'];
		$ft20=$fetch_update['free_qty'];
		$ft21=$fetch_update['bag_type'];
		$ft22=$fetch_update['bag_qty'];
		$ft23=$fetch_update['actual_quantity'];
		$ft24=$fetch_update['consume_detail'];
		$ft25=$fetch_update['barcode'];
		$ft26=$fetch_update['dis_type'];
		$stock_insert1=mysqli_query($con,"insert into tbl_bill_cancel_detail(transaction_id,product_id,product_name,product_price,quantity,CGST_amount,	SGST_amount,cess_pc_amt,cess_percentage,cess_final_amt,product_disc,IMEI_NO,IGST_amount,gst_perc,product_total_amt,taxable_amount, `batch_no`, `expiry_date`, `adjust_stock`, `packing`, `MRP`, `consume_detail`,`barcode`, `dis_type`)values('$id1','$feth_pro','$ft1','$ft2','$ft3','$ft4','$ft5','$ft6','$ft7','$ft8','$ft9','$ft10','$ft11','$ft12','$ft13','$ft14','$ft15','$ft16','$ft17','$ft18','$ft19','$ft24','$ft25', '$ft26')");
		
	}
	if($stock_insert && $stock_insert1)
	{
		$resd1 = mysqli_query($con,"DELETE FROM tbl_party_transaction where transaction_id in ($id1)");
		$resd2 = mysqli_query($con,"DELETE FROM tbl_party_transaction_detail where transaction_id in ($id1)");
	}
	if($resd1 && $resd2)
	{
		echo "delete successfully";
	}
 ?>