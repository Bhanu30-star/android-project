<?php
ob_start();
error_reporting(0);
include("connect.php");
include("distributor-session-check.php");
date_default_timezone_set('Asia/Calcutta');
$da = date("Y-m-d");
?>
<!DOCTYPE html>
<html lang="en">
<!-- BEGIN HEAD -->

<head>
	<meta charset="utf-8" />
	<title>BTHAWK | Admin Dashboard</title>
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta content="width=device-width, initial-scale=1" name="viewport" />
	<meta content="Manage your stock, sales, collection and communication along with GST reporting!!" name="description" />
	<meta content="" name="author" />
	<link rel="stylesheet" type="text/css" href="assets/select2/select2.css">
	<?php include 'top-script-new.php'; ?>
	<script>
		function printDiv(divName) {
			var printContents = document.getElementById(divName).innerHTML;
			var originalContents = document.body.innerHTML;

			document.body.innerHTML = printContents;

			window.print();

			document.body.innerHTML = originalContents;
		}
	</script>
</head>
<style>
	table>thead>tr th {
		color: #5366ff !important;
		background: #dde8ff !important;
		font-size: 11px !important;
		font-weight: 500 !important;
	}

	.form-control {
		border-color: #E8E8E8 !important;
		color: #6F6F6F !important;
		background-color: #ffffff !important;
		font-size: 12px !important;
		font-weight: 400 !important;
		line-height: 1.6 !important;
		border-radius: 5px !important;
		padding: 0.5rem 0.85rem !important;
		box-shadow: 0px 4px 4px 0px rgba(219, 219, 219, 0.2509803922) !important;
		min-height: 34px !important;
	}


	.select2-container--classic .select2-selection--single,
	.select2-container--default .select2-selection--single,
	.select2-container--default .select2-selection--single .select2-selection__rendered,
	.select2-container--default .select2-selection--single .select2-selection__arrow,
	.select2-container--default .select2-selection--multiple,
	.select2-container--classic .select2-selection--single .select2-selection__arrow,
	.select2-container--classic .select2-selection--single .select2-selection__rendered {
		line-height: 34px !important;
		height: 34px !important;
	}

	.select2-container--default .select2-selection--single {
		border: 1px solid var(--Stroke, rgba(145, 158, 171, 0.3)) !important;
		border-radius: 5px;
	}

	.select2-container--focus .select2-selection--single {
		background: #FFF !important;
	}

	.select2-container--classic .select2-selection--single,
	.select2-container--default .select2-selection--single,
	.select2-container--default .select2-selection--single .select2-selection__rendered,
	.select2-container--default .select2-selection--single .select2-selection__arrow,
	.select2-container--default .select2-selection--multiple,
	.select2-container--classic .select2-selection--single .select2-selection__arrow,
	.select2-container--classic .select2-selection--single .select2-selection__rendered {
		border-color: #E8E8E8 !important;
		color: #6F6F6F !important;
	}

	label {
		font-weight: 600 !important;
	}
	.btn-pdf:hover{
	color: #fff;
        background-color: #e73d4a !important;
        border-color: #e31d2d !important;
}
</style>
<!-- END HEAD -->

<body class="page-header-fixed page-sidebar-closed-hide-logo page-container-bg-solid">
	<div class="page-wrapper">
		<!-- BEGIN HEADER -->
		<?php include("header.php"); ?>

		<!-- END HEADER -->
		<!-- BEGIN HEADER & CONTENT DIVIDER -->
		<div class="clearfix"> </div>
		<!-- END HEADER & CONTENT DIVIDER -->
		<!-- BEGIN CONTAINER -->
		<div class="page-container">
			<!-- BEGIN SIDEBAR -->
			<?php include("menu.php"); ?>

			<!-- END SIDEBAR -->
			<!-- BEGIN CONTENT -->
			<div class="page-content-wrapper">
				<!-- BEGIN CONTENT BODY -->
				<div class="page-content">
					<!-- BEGIN PAGE HEADER-->
					<!-- BEGIN PAGE BAR -->
					<div class="page-bar">
						<ul class="page-breadcrumb">
							<li>
								<a class="renew_expire" href="dashboard.php">Home</a>
								<i class="fa fa-circle"></i>
							</li>
							<li>
								<span> <span>Distributor Stock Register</span></span>
							</li>
						</ul>
						<div class="actions" style="padding-top:1%; text-align:right;">
							<a class="renew_expire" href="reports.php"><button type="submit" style="padding:3px 10px;" class="btn btn-outline btn-circle blue btn-sm blue btn-primary" name="searchd">Back </button></a>
						</div>
					</div>
					<!-- END PAGE BAR -->
					<!-- BEGIN PAGE TITLE-->
					<h1 class="page-title">
					</h1>
					<?php
					$check_author = mysqli_query($con, "select doctorapp_type,performa_applicable from tbl_distributor where distributor_id='$session_dist_ver'");
					while ($fetch_check = mysqli_fetch_array($check_author)) {
						$doctorapp_type = $fetch_check['doctorapp_type'];
						$performa_applicable = $fetch_check['performa_applicable'];
					}
					if (isset($_POST['searchd'])) {
						$pcat = $_POST['searchcat'];
						$cdate = $_POST['searchdate1'];
						$proname = $_POST['prodname'];
						date_default_timezone_set('Asia/Calcutta');
						$cdate11  = date("Y-m-d");
						$r = strtotime($cdate11);
						$r2 = strtotime("-550 day", $r);
						$newdate = trim(date('Y-m-d', $r2));
						if ($cdate < $newdate)
							$cdate = $cdate11;
						$queryres = "SELECT * FROM tbl_product,tbl_product_category_master where tbl_product.category_id = tbl_product_category_master.category_id and tbl_product.status='Active' and tbl_product.distributor_id='$session_dist_ver' and product_type not in ('Payout','Money Payout') and product_category!='BRANDING' and maintain_inventory='Yes' and consumable_raw_product in ('No','')";
						if ($proname != "") {
							$queryres = $queryres . " " . "and product_name like '%$proname%'";
						}
						if ($pcat != "") {
							$queryres = $queryres . " " . "and tbl_product.subcategory_id ='$pcat'";
						}

						
						$select_product1 = mysqli_query($con, $queryres);
					} else {
						date_default_timezone_set('Asia/Calcutta');
						$cdate  = date("Y-m-d");
						$select_product1 = mysqli_query($con, "SELECT * FROM tbl_product,tbl_product_category_master where tbl_product.category_id = tbl_product_category_master.category_id and tbl_product.status='Active' and tbl_product.distributor_id='$session_dist_ver' and product_type not in ('Payout','Money Payout') and product_category!='BRANDING' and maintain_inventory='Yes' and consumable_raw_product in ('No','')");
					}
					?>
					<!-- END PAGE TITLE-->
					<!-- END PAGE HEADER-->
					<div class="row">
						<div class="col-md-12">
							<!-- BEGIN SAMPLE TABLE PORTLET-->
							<div class="portlet light">
								<div class="portlet-title">
									<div class="caption">
										<i class="fa fa-bell-o"></i>Distributor Stock Register
									</div>
									<div class="actions">
										<form method="post" name="searchdate">

											<div class="col-md-4" style="padding-left:0px;padding-right:0px;">
												<select class="select2 select2-accessible form-control" name="searchcat" id="searchcat" data-live-search="true" data-size="4">
													<option value="">Select Category</option>
													<?php
													$res_fse = mysqli_query($con, "select * from tbl_product_subcategory_master where category_id in (select category_id from tbl_product_category_master where distributor_id='$session_dist_ver')");
													while ($fetch_cat = mysqli_fetch_assoc($res_fse)) { ?>
														<option value="<?php echo $fetch_cat['subcategory_id']; ?>" <?php if ($pcat == $fetch_cat['subcategory_id']) {
																														echo "selected";
																													} ?>><?php echo $fetch_cat['subcategory_name']; ?></option>
													<?php } ?>
												</select>
											</div>
											<div class="col-md-3" style="padding-left:0px;padding-right:0px;">
												<div class="form-group">
													<input type="text" placeholder="Product Name" value="<?php echo $proname; ?>" name="prodname" class="form-control" />
												</div>
											</div>

											<div class="col-md-3" style="padding-left:0px;padding-right:0px;">
												<div class="form-group">
													<input type="date" placeholder="YYYY-MM-DD" value="<?php echo $cdate; ?>" max="<?php echo date("Y-m-d"); ?>" name="searchdate1" class="form-control" required />
												</div>
											</div>
											<div class="col-md-2" style="padding-left:0px;">
												<div class="form-group">
													<button type="submit" class="form-control btn-primary" name="searchd"> <i class="fa fa-search"></i></button>
												</div>
											</div>


										</form>

									</div>
								</div>
								<?php
								$bill_financial_year = mysqli_query($con, "SELECT * FROM tbl_distributor_previous_data_record where start_date<='$cdate' && end_date>='$cdate'");
								if (mysqli_num_rows($bill_financial_year) > 0) {
									while ($f_data_fetch = mysqli_fetch_assoc($bill_financial_year)) {
										$extra_link1 = $f_data_fetch['txn_table'];
										$extra_link2 = $f_data_fetch['txn_detail_table'];
										$extra_link3 = $f_data_fetch['purchase_txn_table'];
									}
								}
								?>

								<div class="portlet-body" id="printableArea" style="padding-bottom:0; margin-bottom:0.8%; height:340px; overflow-Y:scroll; overflow-X:hidden;">
									<div class="table-scrollable">
										<table class="table table-striped table-bordered table-advance table-hover">
											<thead>
												<tr>
													<th style="font-size:11px;text-align:center;"><b>#</b> </th>
													<th style="font-size:11px;text-align:center;"><b>Product<br>Name</b></th>
													<th style="font-size:11px;text-align:center;"><b>Category</b></th>
													<th style="font-size:11px;text-align:center;"><b>GST</b></th>
													<th style="font-size:11px;text-align:center;"><b>Opening<br>Stock</b></th>
													<th style="font-size:11px;text-align:center;"><b>Add</b></th>
													<th style="font-size:11px;text-align:center;"><b>Transfer</b></th>
													<th style="font-size:11px;text-align:center;"><b>FSE<br>Return</b></th>
													<th style="font-size:11px;text-align:center;"><b>Purchase<br>Return</b></th>
													<th style="font-size:11px;text-align:center;"><b>Debit<br>Note</b></th>
													<th style="font-size:11px;text-align:center;"><b>Credit<br>Note</b></th>
													<th style="font-size:11px;text-align:center;"><b>Dist. <br>Sale</b></th>
													<th style="font-size:11px;text-align:center;"><b>Mat<br>Transfer</b></th>
													<th style="font-size:11px;text-align:center;"><b>Mat <br>Received</b></th>
													<th style="font-size:11px;text-align:center;"><b>Damage / Reduce<br>Stock</b></th>
													<th style="font-size:11px;text-align:center;"><b> FSE Bill<br>Cancel Stock</b></th>
													<?php if ($performa_applicable == 'Yes') { ?>
														<th style="font-size:11px;text-align:center;"><b>Performa<br>Issue</b></th>
														<th style="font-size:11px;text-align:center;"><b>Performa<br>Received</b></th>
													<?php } ?>
													<th style="font-size:11px;text-align:center;"><b>Closing<br>Stock</b></th>
													<th style="font-size:11px;text-align:center;"><b>FSE<br>Stock</b></th>
													<th style="font-size:11px;text-align:center;"><b>Total<br>Stock</b></th>
													<th style="font-size:11px;text-align:center;"><b>Current<br>Price</b></th>
													<th style="font-size:11px;text-align:center;"><b>Total Stock<br>Amount</b></th>
												</tr>
											</thead>
											<tbody>
												<?php
												$c = $b = 1;
												$tamt_opening = $tamt_stockadd = $tamt_stocktrans = $tamt_stockrtn = $tamt_closing = $tamt_pdebitqty = $tsmt_pcreditqty = 0;
												while ($fetch_product1 = mysqli_fetch_array($select_product1)) {
													$tamt_opening = $tamt_closing = $tamt_preturn = $total_c_qty = $tsmt_pcreditqty = $tamt_pdebitqty = $temp_inventory_price = 0;
													$product_id = $fetch_product1['product_id'];
													$product_name = $fetch_product1['product_name'];
													$purchase_price = $fetch_product1['purchase_price'];
													$CGST = $fetch_product1['CGST'];
													$SGST = $fetch_product1['SGST'];
													$IGST = $fetch_product1['IGST'];
													$temp_closing_stock = 0;
													$fos_user = mysqli_query($con, "select * from tbl_user where distributor_id='$session_dist_ver' and status in ('Active','Deactive')");
													while ($fetch_product = mysqli_fetch_assoc($fos_user)) {
														$temp_uid = $fetch_product['user_id'];
														$fos_product_detail = mysqli_query($con, "SELECT * FROM tbl_user_stock where user_id='$temp_uid' and product_id='$product_id' and date<='$cdate' order by date DESC limit 1");
														if (mysqli_num_rows($fos_product_detail) > 0) {
															while ($fetch_detail_fos = mysqli_fetch_array($fos_product_detail)) {
																$temp_closing_stock = $temp_closing_stock + $fetch_detail_fos['quantity'];
															}
														}
													}
													$product_preturn = mysqli_query($con, "SELECT return_quantity FROM tbl_purchase_return_transaction where  transaction_date='$cdate' and distributor_id='$session_dist_ver' and product_id='$product_id'");
													if (mysqli_num_rows($product_preturn) > 0) {
														while ($fetch_pdetail = mysqli_fetch_assoc($product_preturn)) {
															$tamt_preturn = $tamt_preturn + $fetch_pdetail['return_quantity'];
														}
													}


													$product_debitnote = mysqli_query($con, "SELECT quantity FROM tbl_party_debit_note where transaction_date='$cdate' and distributor_id='$session_dist_ver' and product_id='$product_id'");
													if (mysqli_num_rows($product_debitnote) > 0) {
														while ($fetch_pdebit = mysqli_fetch_assoc($product_debitnote)) {
															$tamt_pdebitqty = $tamt_pdebitqty + $fetch_pdebit['quantity'];
														}
													}

													$product_creditnote = mysqli_query($con, "SELECT quantity FROM tbl_party_credit_note where transaction_date='$cdate' and distributor_id='$session_dist_ver' and product_id='$product_id'");
													if (mysqli_num_rows($product_creditnote) > 0) {
														while ($fetch_pcredit = mysqli_fetch_assoc($product_creditnote)) {
															$tsmt_pcreditqty = $tsmt_pcreditqty + $fetch_pcredit['quantity'];
														}
													}


													$product_detail = mysqli_query($con, "SELECT * FROM tbl_distributor_stock where date<='$cdate' and distributor_id='$session_dist_ver' and product_id='$product_id' order by date DESC limit 1");
													if (mysqli_num_rows($product_detail) > 0) {
														while ($fetch_detail = mysqli_fetch_array($product_detail)) {
															if ($fetch_detail['date'] == $cdate) {
																$tamt_opening = $fetch_detail['opening_stock'];
																$tamt_closing = $fetch_detail['closing_stock'];
															} else {
																$tamt_opening = $fetch_detail['closing_stock'];
																$tamt_closing = $fetch_detail['closing_stock'];
															}
														}
													}

													$stockin_detail = mysqli_query($con, "SELECT sum(quantity) as tadd,sum(free_qty) as t_fqty FROM " . $extra_link3 . " where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Add' group by product_id");
													$temp_stockin = 0;
													if (mysqli_num_rows($stockin_detail) > 0) 
													{
														while ($fetch_stockin = mysqli_fetch_array($stockin_detail)) 
														{
															$temp_stockin = $temp_stockin + $fetch_stockin['tadd'] + $fetch_stockin['t_fqty'];
														}
														$tamt_stockadd = $temp_stockin;
													} else 
													{
														$tamt_stockadd = $temp_stockin;
													}
													
													
													

													$stockin_detail_current = mysqli_query($con, "SELECT sum(quantity) as tadd,sum(free_qty) as t_fqty FROM tbl_distributor_transaction where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Add' group by product_id");
													$temp_stockin = 0;
													if (mysqli_num_rows($stockin_detail_current) > 0) {
														while ($fetch_stockin = mysqli_fetch_array($stockin_detail_current)) {
															$temp_stockin = $temp_stockin + $fetch_stockin['tadd'] + $fetch_stockin['t_fqty'];
														}
														$tamt_stockadd = $temp_stockin;
													} else {
														$tamt_stockadd = $temp_stockin;
													}





													$stockin_detail_new = mysqli_query($con, "SELECT sum(quantity) as tadd FROM tbl_distributor_stock_add_reduce where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Add' group by product_id");
													if (mysqli_num_rows($stockin_detail_new) > 0) {
														while ($fetch_stockin = mysqli_fetch_array($stockin_detail_new)) {
															$tamt_stockadd = $tamt_stockadd + $fetch_stockin['tadd'];
														}
													}

													$stockout_detail = mysqli_query($con, "SELECT sum(quantity) as ttrans FROM " . $extra_link3 . " where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Transfer' group by product_id");
													$temp_stockout = 0;
													if (mysqli_num_rows($stockout_detail) > 0) {
														while ($fetch_stockout = mysqli_fetch_array($stockout_detail)) {
															$temp_stockout = $temp_stockout + $fetch_stockout['ttrans'];
														}
														$tamt_stocktrans = $temp_stockout;
													} else {
														$tamt_stocktrans = $temp_stockout;
													}

													$stockout_return = mysqli_query($con, "SELECT sum(quantity) as trtn FROM " . $extra_link3 . " where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Return' group by product_id");
													$temp_stockreturn = 0;
													if (mysqli_num_rows($stockout_return) > 0) {
														while ($fetch_stockreturn = mysqli_fetch_array($stockout_return)) {
															$temp_stockreturn = $temp_stockreturn + $fetch_stockreturn['trtn'];
														}
														$tamt_stockrtn = $temp_stockreturn;
													} else {
														$tamt_stockrtn = $temp_stockreturn;
													}
													
													
													$stockout_sale = mysqli_query($con, "SELECT " . $extra_link2 . ".quantity, " . $extra_link2 . ".free_qty FROM " . $extra_link1 . ", " . $extra_link2 . " where " . $extra_link1 . ".transaction_id = " . $extra_link2 . ".transaction_id and " . $extra_link1 . ".transaction_date='$cdate' and " . $extra_link1 . ".converted_transaction_id='' and " . $extra_link1 . ".performa_invoice='No' and " . $extra_link1 . ".transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and " . $extra_link2 . ".product_id='$product_id' and (" . $extra_link1 . ".source!='' or  " . $extra_link1 . ".txn_service_type='Retail') and " . $extra_link1 . ".invoice_add_date='0000-00-00' and ".$extra_link1.".bill_mode!='Auto'");
													$temp_stock_sale = 0;
													if (mysqli_num_rows($stockout_sale) > 0) {
														while ($fetch_stock_sale = mysqli_fetch_array($stockout_sale)) {
															$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
														}
													}
													
													if($extra_link1!='tbl_party_transaction')
													{
														$stockout_sale_current = mysqli_query($con, "SELECT tbl_party_transaction_detail.quantity, tbl_party_transaction_detail.free_qty FROM tbl_party_transaction, tbl_party_transaction_detail where tbl_party_transaction.transaction_id = tbl_party_transaction_detail.transaction_id and tbl_party_transaction.transaction_date ='$cdate' and tbl_party_transaction.converted_transaction_id='' and tbl_party_transaction.performa_invoice='No' and tbl_party_transaction.transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and tbl_party_transaction_detail.product_id='$product_id' and (tbl_party_transaction.source!='' or  tbl_party_transaction.txn_service_type='Retail') and tbl_party_transaction.invoice_add_date='0000-00-00' and tbl_party_transaction.bill_mode!='Auto'");
														if (mysqli_num_rows($stockout_sale_current) > 0) {
															while ($fetch_stock_sale = mysqli_fetch_array($stockout_sale_current)) {
																$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
															}
														}
													}
													
													$stockout_sale_1 = mysqli_query($con, "SELECT " . $extra_link2 . ".quantity, " . $extra_link2 . ".free_qty FROM " . $extra_link1 . ", " . $extra_link2 . " where " . $extra_link1 . ".transaction_id = " . $extra_link2 . ".transaction_id and " . $extra_link1 . ".invoice_add_date='$cdate' and " . $extra_link1 . ".converted_transaction_id='' and " . $extra_link1 . ".performa_invoice='No' and " . $extra_link1 . ".transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and " . $extra_link2 . ".product_id='$product_id' and (" . $extra_link1 . ".source!='' or  " . $extra_link1 . ".txn_service_type='Retail') and ".$extra_link1.".bill_mode!='Auto'");
													if (mysqli_num_rows($stockout_sale_1) > 0) {
														while ($fetch_stock_sale = mysqli_fetch_array($stockout_sale_1)) {
															$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
														}
													}
													
													if($extra_link1!='tbl_party_transaction')
													{
														$stockout_sale_current_2 = mysqli_query($con, "SELECT tbl_party_transaction_detail.quantity, tbl_party_transaction_detail.free_qty FROM tbl_party_transaction, tbl_party_transaction_detail where tbl_party_transaction.transaction_id = tbl_party_transaction_detail.transaction_id and tbl_party_transaction.invoice_add_date ='$cdate' and tbl_party_transaction.converted_transaction_id='' and tbl_party_transaction.performa_invoice='No' and tbl_party_transaction.transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and tbl_party_transaction_detail.product_id='$product_id' and (tbl_party_transaction.source!='' or  tbl_party_transaction.txn_service_type='Retail') and tbl_party_transaction.bill_mode!='Auto'");
														if (mysqli_num_rows($stockout_sale_current_2) > 0) {
															while ($fetch_stock_sale = mysqli_fetch_array($stockout_sale_current_2)) {
																$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
															}
														}
													}

													$stockout_sale2 = mysqli_query($con, "SELECT tbl_party_transaction_consumable_detail.total_qty_consume FROM " . $extra_link1 . "," . $extra_link2 . ",tbl_party_transaction_consumable_detail where " . $extra_link1 . ".transaction_id = " . $extra_link2 . ".transaction_id and ".$extra_link2.".transaction_detail_id= tbl_party_transaction_consumable_detail.transaction_detail_id and  tbl_party_transaction_consumable_detail.consume_product_id='$product_id' and   " . $extra_link1 . ".transaction_date='$cdate' and " . $extra_link1 . ".transaction_from in (select user_id from tbl_user where `distributor_id` = '$session_dist_ver') and (" . $extra_link1 . ".source!='' or  " . $extra_link1 . ".txn_service_type='Retail')");
													if (mysqli_num_rows($stockout_sale2) > 0) {
														while ($fetch_stock_sale1 = mysqli_fetch_array($stockout_sale2)) {
															$temp_stock_sale = $temp_stock_sale + $fetch_stock_sale1['total_qty_consume'];
														}
													}

													$mat_issue_detail = mysqli_query($con, "SELECT sum(quantity) as trtn FROM tbl_distributor_material_transfer where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and status!='Deleted' group by product_id");
													$temp_matissue = 0;
													if (mysqli_num_rows($mat_issue_detail) > 0) {
														while ($fetch_matissue = mysqli_fetch_array($mat_issue_detail)) {
															$temp_matissue = $temp_matissue + $fetch_matissue['trtn'];
														}
													}

													$mat_received_detail = mysqli_query($con, "SELECT sum(quantity) as trtn FROM tbl_distributor_material_received where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' group by product_id");
													$temp_matreceived = 0;
													if (mysqli_num_rows($mat_received_detail) > 0) {
														while ($fetch_matissue = mysqli_fetch_array($mat_received_detail)) {
															$temp_matreceived = $temp_matreceived + $fetch_matissue['trtn'];
														}
													}

													$damage_detail = mysqli_query($con, "SELECT sum(quantity) as damageqty FROM tbl_distributor_damage_stock_master where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and status='Complete' group by product_id");
													$temp_damagestock = 0;
													if (mysqli_num_rows($damage_detail) > 0) {
														while ($fetch_damagestock = mysqli_fetch_array($damage_detail)) {
															$temp_damagestock = $temp_damagestock + $fetch_damagestock['damageqty'];
														}
													}

													$damage_detail_new = mysqli_query($con, "SELECT sum(quantity) as tadd FROM tbl_distributor_stock_add_reduce where distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date='$cdate' and txn_type='Reduce' group by product_id");
													if (mysqli_num_rows($damage_detail_new) > 0) {
														while ($fetch_stockin = mysqli_fetch_array($damage_detail_new)) {
															$temp_damagestock = $temp_damagestock + $fetch_stockin['tadd'];
														}
													}


													$stockcancel_sale = mysqli_query($con, "SELECT tbl_bill_cancel_detail.quantity, tbl_bill_cancel_detail.free_qty FROM tbl_bill_cancel, tbl_bill_cancel_detail where tbl_bill_cancel.transaction_id = tbl_bill_cancel_detail.transaction_id and tbl_bill_cancel.invoice_add_date='$cdate' and tbl_bill_cancel.converted_transaction_id='' and tbl_bill_cancel.transaction_from in (select user_id from tbl_user where `distributor_id`='$session_dist_ver') and tbl_bill_cancel_detail.product_id='$product_id' and tbl_bill_cancel.source='' and tbl_bill_cancel.stock_add='Admin'");
													$temp_stockcancel_sale = 0;
													if (mysqli_num_rows($stockcancel_sale) > 0) {
														while ($fetch_stock_sale = mysqli_fetch_array($stockcancel_sale)) {
															$temp_stockcancel_sale = $temp_stockcancel_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
														}
													}

													$stockcancel_sale1 = mysqli_query($con, "SELECT tbl_bill_cancel_detail.quantity, tbl_bill_cancel_detail.free_qty FROM tbl_bill_cancel, tbl_bill_cancel_detail where tbl_bill_cancel.transaction_id = tbl_bill_cancel_detail.transaction_id and tbl_bill_cancel.transaction_date='$cdate' and tbl_bill_cancel.converted_transaction_id='' and tbl_bill_cancel.transaction_from in (select user_id from tbl_user where `distributor_id`='$session_dist_ver') and tbl_bill_cancel_detail.product_id='$product_id' and tbl_bill_cancel.source='' and tbl_bill_cancel.stock_add='Admin' and tbl_bill_cancel.invoice_add_date='0000-00-00'");
													if (mysqli_num_rows($stockcancel_sale1) > 0) {
														while ($fetch_stock_sale = mysqli_fetch_array($stockcancel_sale1)) {
															$temp_stockcancel_sale = $temp_stockcancel_sale + $fetch_stock_sale['quantity'] + $fetch_stock_sale['free_qty'];
														}
													}



													if ($performa_applicable == 'Yes') {
														$performa_detail = mysqli_query($con, "SELECT sum(quantity) as issueqty FROM tbl_party_transaction_detail_performa where product_id='$product_id' and insert_date='$cdate' and transaction_id in (select transaction_id from tbl_party_transaction_performa where status!='Deleted' and source='Web' and invoice_type='Performa Invoice') group by product_id");
														$temp_performa_issue = 0;
														if (mysqli_num_rows($performa_detail) > 0) {
															while ($fetch_issuestock = mysqli_fetch_array($performa_detail)) {
																$temp_performa_issue = $temp_performa_issue + $fetch_issuestock['issueqty'];
															}
														}

														$performa_detail = mysqli_query($con, "SELECT quantity,txn_type FROM tbl_party_transaction_detail_performa_other where product_id='$product_id' and insert_date='$cdate' and transaction_id in (select transaction_id from tbl_party_transaction_performa where status!='Deleted' and source='Web' and invoice_type='Performa Invoice')");
														$temp_performa_received = 0;
														if (mysqli_num_rows($performa_detail) > 0) {
															while ($fetch_issuestock = mysqli_fetch_array($performa_detail)) {
																if ($fetch_issuestock['txn_type'] == 'Add')
																	$temp_performa_issue = $temp_performa_issue + $fetch_issuestock['quantity'];
																else
																	$temp_performa_received = $temp_performa_received + $fetch_issuestock['quantity'];
															}
														}
													}

												?>
													<tr>
														<td title="S.No."><?php echo $c++; ?></td>
														<td><?php echo $product_name; ?></td>
														<td><?php echo $fetch_product1['category_name']; ?></td>
														<td><?php echo $CGST + $SGST . '%'; ?></td>
														<td> <?php echo $tamt_opening; ?> </td>
														<td> <?php echo $tamt_stockadd; ?> </td>
														<td> <?php echo $tamt_stocktrans; ?> </td>
														<td> <?php echo $tamt_stockrtn; ?> </td>
														<td> <?php echo $tamt_preturn; ?> </td>
														<td> <?php echo $tamt_pdebitqty; ?> </td>
														<td><?php echo $tsmt_pcreditqty; ?></td>
														<td><?php echo $temp_stock_sale; ?></td>

														<td><?php echo $temp_matissue; ?></td>
														<td><?php echo $temp_matreceived; ?></td>
														<td><?php echo $temp_damagestock; ?></td>

														<td><?php echo $temp_stockcancel_sale; ?></td>


														<?php if ($performa_applicable == 'Yes') { ?>
															<td> <?php echo $temp_performa_issue; ?> </td>
															<td> <?php echo $temp_performa_received; ?> </td>
														<?php } ?>
														<td> <?php echo $tamt_closing; ?> </td>
														<td><?php echo $temp_closing_stock; ?></td>
														<td> <?php echo $tamt_closing + $temp_closing_stock; ?> </td>
														<td><?php echo $purchase_price; ?></td>
														<td>
															<a class="accordion-toggle accordion-toggle-styled collapsed renew_expire" data-toggle="collapse" data-parent="#accordion3" href="#collapse_3_<?= $b ?>" aria-expanded="false" onMouseOver="this.style.color='#e4531d'" onMouseOut="this.style.color='#1c237e'"><b>
																	<?php
																	$total_c_qty = $tamt_closing + $temp_closing_stock;
																	if ($total_c_qty > 0) {

																		$bill_financial_year1 = mysqli_query($con, "SELECT * FROM tbl_distributor_previous_data_record order by detail_id desc");
																		while ($f_data_fetch1 = mysqli_fetch_assoc($bill_financial_year1)) {
																			$extra_link31 = $f_data_fetch1['purchase_txn_table'];
																			if ($total_c_qty > 0) {
																				$inventory_detail = mysqli_query($con, "SELECT quantity,product_price as tprice, transaction_id,final_net_amt FROM " . $extra_link31 . " where distributor_id='$session_dist_ver' and product_id='$product_id' and txn_type='Add' and transaction_date<='$cdate' order by transaction_id desc");
																				if (mysqli_num_rows($inventory_detail) > 0) {
																					while ($fetch_inventory = mysqli_fetch_array($inventory_detail)) {
																						$actual_price_per_qty = round($fetch_inventory['final_net_amt'] / $fetch_inventory['quantity'], 5);
																						$purchase_qty = $fetch_inventory['quantity'];
																						$purchase_txn_id = $fetch_inventory['transaction_id'];
																						$inventory_prorturn = 0;
																						$product_inventory_return = mysqli_query($con, "SELECT return_quantity FROM tbl_purchase_return_transaction where transaction_id='$purchase_txn_id' and distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date<='$cdate'");
																						if (mysqli_num_rows($product_inventory_return) > 0) {
																							while ($fetch_return = mysqli_fetch_assoc($product_inventory_return)) {
																								$inventory_prorturn = $inventory_prorturn + $fetch_return['return_quantity'];
																							}
																						}
																						$purchase_qty = $purchase_qty - $inventory_prorturn;
																						if ($total_c_qty >= $purchase_qty) {
																							$total_c_qty = $total_c_qty - $purchase_qty;
																							$temp_inventory_price = $temp_inventory_price + ($purchase_qty * $actual_price_per_qty);
																						} else {
																							$temp_inventory_price = $temp_inventory_price + ($total_c_qty * $actual_price_per_qty);
																							$total_c_qty = 0;
																							break;
																						}
																					}
																				}
																			}
																		}
																		echo round($temp_inventory_price, 2);
																	} else {
																		echo round($temp_inventory_price, 2);
																	}
																	?>
																</b>
															</a>
														</td>
													</tr>

													<tr class="panel-group accordion" id="accordion3">
													<tr id="collapse_3_<?= $b ?>" class="panel-collapse collapse" aria-expanded="false">
														<td colspan="14" style="text-align:center;">
															<table class="table table-bordered">
																<tr>
																	<th style="text-align:center; background-color:#bdb9b9;"><b>#</b> </th>
																	<th style="text-align:center; background-color:#bdb9b9;"><b>Txn Date</b> </th>
																	<th style="text-align:center; background-color:#bdb9b9;"><b>Bill Date</b> </th>
																	<th style="text-align:center; background-color:#bdb9b9;"><b>Qty</b></th>
																	<th style="text-align:center; background-color:#bdb9b9;"><b>Price Inc. GST</b></th>
																	<th style="text-align:center; background-color:#bdb9b9;"><b>Stock Amt Inc. GST</b></th>
																	<th style="text-align:center; background-color:#bdb9b9;"><b>Price Exc. GST</b></th>
																	<th style="text-align:center; background-color:#bdb9b9;"><b>Stock Amt Exc. GST</b></th>

																</tr>

																<tbody>
																	<?php
																	$c1 = 1;
																	$total_c_qty = $tamt_closing + $temp_closing_stock;
																	if ($total_c_qty > 0) {
																		$bill_financial_year1 = mysqli_query($con, "SELECT * FROM tbl_distributor_previous_data_record order by detail_id desc");
																		while ($f_data_fetch1 = mysqli_fetch_assoc($bill_financial_year1)) {
																			$extra_link31 = $f_data_fetch1['purchase_txn_table'];
																			$inventory_detail1 = mysqli_query($con, "SELECT quantity,product_price as tprice,transaction_id, transaction_date,bill_date,final_net_amt FROM " . $extra_link31 . " where distributor_id='$session_dist_ver' and product_id='$product_id' and txn_type='Add' and transaction_date<='$cdate' order by transaction_id desc");
																			if (mysqli_num_rows($inventory_detail1) > 0) {
																				while ($fetch_inventory1 = mysqli_fetch_array($inventory_detail1)) {
																					$actual_price_per_qty = round($fetch_inventory1['final_net_amt'] / $fetch_inventory1['quantity'], 5);
																					$purchase_qty = $fetch_inventory1['quantity'];
																					$purchase_txn_id = $fetch_inventory1['transaction_id'];
																					$inventory_prorturn1 = 0;
																					$product_inventory_return = mysqli_query($con, "SELECT return_quantity FROM tbl_purchase_return_transaction where transaction_id='$purchase_txn_id' and distributor_id='$session_dist_ver' and product_id='$product_id' and transaction_date<='$cdate'");
																					if (mysqli_num_rows($product_inventory_return) > 0) {
																						while ($fetch_return = mysqli_fetch_assoc($product_inventory_return)) {
																							$inventory_prorturn1 = $inventory_prorturn1 + $fetch_return['return_quantity'];
																						}
																					}
																					$purchase_qty = $purchase_qty - $inventory_prorturn1;
																	?>
																					<tr>
																						<td title="S.No."><?php echo $c1++; ?></td>
																						<td title="Txn Date"><?php echo date("d-M-Y", strtotime($fetch_inventory1['transaction_date'])); ?> </td>
																						<td title="Bill Date"><?php echo date("d-M-Y", strtotime($fetch_inventory1['bill_date'])); ?> </td>
																						<?php if ($total_c_qty >= $purchase_qty) {
																							$total_c_qty = $total_c_qty - $purchase_qty; ?>
																							<td title="Quantity"><?php echo $purchase_qty; ?> </td>
																							<td title="Price Inc. GST"><?php echo $fetch_inventory1['tprice']; ?> </td>
																							<td title="Stock Amt Inc. GST"><?php echo round($purchase_qty * $actual_price_per_qty, 4); ?></td>
																							<?php
																							$txn_rate = $fetch_inventory1['tprice'] / ((100 + $CGST + $SGST) / 100);
																							$tax_rate_val = round($txn_rate, 5); ?>

																							<td title="Price Exc. GST"><?php echo $tax_rate_val; ?> </td>
																							<td title="Stock Amt Exc. GST"><?php echo round($purchase_qty * $tax_rate_val, 4); ?></td>

																						<?php } else { ?>
																							<td title="Quantity"><?php echo $total_c_qty; ?> </td>
																							<td title="Price"><?php echo $fetch_inventory1['tprice']; ?> </td>
																							<td title="Stock Amt Inc. GST"><?php echo round($total_c_qty * $actual_price_per_qty, 4); ?></td>

																							<?php
																							$txn_rate = $fetch_inventory1['tprice'] / ((100 + $CGST + $SGST) / 100);
																							$tax_rate_val = round($txn_rate, 5); ?>

																							<td title="Price Exc. GST"><?php echo $tax_rate_val; ?> </td>
																							<td title="Stock Amt Exc. GST"><?php echo round($purchase_qty * $tax_rate_val, 4); ?></td>


																						<?php
																							$total_c_qty = 0;
																							break;
																						} ?>
																					</tr>
																	<?php }
																			}
																		}
																	} ?>
																</tbody>

															</table>
														</td>
													</tr>
													</tr>



												<?php $b++;
												} ?>

											</tbody>
										</table>
									</div>

								</div>
								<div id="editor"></div>
								<!-- END SAMPLE TABLE PORTLET-->
								

								<a class="renew_expire" href="download-distributor-stock-report.php?cdate=<?php echo $cdate; ?>&pname=<?php echo $proname; ?>&pcat=<?php echo $pcat; ?>">
									<button type="button" class="btn btn-excel"><i class='fa-solid fa-file-excel'></i> Excel</button>
								</a>
								<a class="renew_expire" href="stock-master-pdf.php?cdate1=<?php echo $cdate; ?>&pname=<?php echo base64_encode($proname); ?>&pcat=<?php echo $pcat; ?>&type=distributorreport1" target="_blank">
									<button type="button" class="btn btn-pdf"><i class="fa-solid fa-file-pdf"></i> Pdf </button>
								</a>
								<a class="renew_expire" href="download-distributor-inventory-detail.php?cdate=<?php echo $cdate; ?>&pname=<?php echo $proname; ?>&pcat=<?php echo $pcat; ?>">
									<button type="button" class="btn btn-excel"><i class='fa-solid fa-file-excel'></i> Inventory Detail</button>
								</a>
								<a class="renew_expire" href="stock-master-pdf.php?cdate1=<?php echo $cdate; ?>&pname=<?php echo base64_encode($proname); ?>&pcat=<?php echo $pcat; ?>&type=distributorreport2" target="_blank">
									<button type="button" class="btn btn-pdf"><i class="fa-solid fa-file-pdf"></i> Inventory Detail</button>
								</a>
								<?php
								$query_serial = mysqli_query($con, "select *  from tbl_distributor where distributor_id='$session_dist_ver' and distributor_category like '%Serial No%'");
								if (mysqli_num_rows($query_serial) > 0) {
								?>
									<a class="renew_expire" href="download-distributor-stock-report-serialno.php?cdate=<?php echo $cdate; ?>&pname=<?php echo $proname; ?>&pcat=<?php echo $pcat; ?>">
										<button type="button" class="btn btn-excel"><i class='fa-solid fa-file-excel'></i> Serial-No Stock Detail</button>
									</a>
										<a class="renew_expire" href="stock-master-pdf.php?cdate1=<?php echo $cdate; ?>&pname=<?php echo base64_encode($proname); ?>&pcat=<?php echo $pcat; ?>&type=distributorreport3" target="_blank">
										<button type="button" class="btn btn-pdf"><i class='fa-solid fa-file-pdf'></i> Serial-No Stock Detail</button>
									</a>
								<?php } ?>
							
							</div>
							<!-- END SAMPLE TABLE PORTLET-->
						</div>


					</div>
				</div>
				<!-- END CONTENT BODY -->
			</div>
			<!-- END CONTENT -->

		</div>
		<!-- END CONTAINER -->
		<!-- BEGIN FOOTER -->
		<?php include 'footer.php'; ?>
		<!-- END FOOTER -->
	</div>
	<!-- BEGIN QUICK NAV -->
	<div class="quick-nav-overlay"></div>
	<!-- END QUICK NAV -->
	<?php include 'footer-script-new.php'; ?>
	<script src="assets/select2/select2.js" type="text/javascript"></script>
	<script>
		$(document).ready(function() {
			$('#clickmewow').click(function() {
				$('#radio1003').attr('checked', 'checked');
			});
		})
	</script>
</body>

</html>