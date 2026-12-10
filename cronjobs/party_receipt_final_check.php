<?php
ob_start();
error_reporting(0);
include("../connect.php"); 
$current_scro  = date("Y-m-d");
?>
<div>	
<table class="table table-striped table-bordered table-hover dt-responsive" width="100%" id="final_011">
	<thead>
		<tr>
			<th class="all"><b>#</b></th>
			<th class="all"><b>Distributor Id</b></th>
			<th class="all"><b>Transaction Id</b></th>
			<th class="all"><b>Transaction Date</b></th>
			<th class="all"><b>Receipt No</b></th>
			<th class="all"><b>Receipt Date</b></th>
			<th class="all"><b>Receipt Amt</b></th>
		</tr>
	</thead>
	<tbody>
		<?php
		$ct=1;
		$res_fetch_party = mysqli_query($con,"select * from tbl_receipt_transaction where receipt_date>='2024-04-01' and transaction_id !='' group by transaction_id,receipt_date,payment_mode ,total_amount having count(*)>1");
		if(mysqli_num_rows($res_fetch_party)>0)
		{     
			while($fetch_dist_id=mysqli_fetch_assoc($res_fetch_party))
			{
				$rex_txn_id=$fetch_dist_id['transaction_id'];
				$bill_final_amt=$receipt_adjust_amt=0;
				$res_credit_check_1 = mysqli_query($con,"select * from tbl_party_transaction where transaction_id='$rex_txn_id'");
				if(mysqli_num_rows($res_credit_check_1)>0)
				{
					while($fetch_product=mysqli_fetch_assoc($res_credit_check_1))
					{
						$txn_date=$fetch_product['transaction_date'];
						$bill_final_amt=$fetch_product['final_amt'];
						if($fetch_product['cash_amount']>$fetch_product['final_amt']) {
							$uq=mysqli_query($con,"UPDATE tbl_party_transaction SET cash_amount=final_amt where transaction_id='$rex_txn_id'");
						}
					}
				}
				else
				{
					$res_credit_check_11 = mysqli_query($con,"select * from tbl_party_transaction_2023_2024 where transaction_id='$rex_txn_id'");
					while($fetch_product=mysqli_fetch_assoc($res_credit_check_11))
					{
						$txn_date=$fetch_product['transaction_date'];
						$bill_final_amt=$fetch_product['final_amt'];
						if($fetch_product['cash_amount']>$fetch_product['final_amt']) {
							$uq=mysqli_query($con,"UPDATE tbl_party_transaction SET cash_amount=final_amt where transaction_id='$rex_txn_id'");
						}
					}
				}
				$res_due_amt = mysqli_query($con,"select sum(total_amount) as rec_adjust_amt from tbl_receipt_transaction where transaction_id ='$rex_txn_id' group by transaction_id");
				while($fetch_data=mysqli_fetch_assoc($res_due_amt))
				{
						$receipt_adjust_amt=round($fetch_data['rec_adjust_amt']);
				}
				
				
				if($receipt_adjust_amt>$bill_final_amt)
				{	
					
			?>
			<tr>
				<td style="font-size:13px;"><?php echo $ct++; ?></td>
				<td style="font-size:13px;"><?php echo $session_dist_ver; ?></td>
				<td style="font-size:13px;"><?php echo $rex_txn_id; ?></td>
				<td style="font-size:13px;"><?php echo $txn_date; ?></td>
				<td style="font-size:13px;"><?php echo $fetch_dist_id['txn_receipt_id']; ?></td>
				<td style="font-size:13px;"><?php echo $fetch_dist_id['receipt_date']; ?></td>
				<td style="font-size:13px;"><?php echo $fetch_dist_id['total_amount']; ?></td>		
			</tr>
			<?php 
			}
		}
	}
	?>
	</tbody>
	</table>
</div>
