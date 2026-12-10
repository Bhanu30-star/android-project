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
			<th class="all"><b>Party Id</b></th>
			<th class="all"><b>Party Name</b></th>
			<th class="all"><b>Party Phone</b></th>
			<th class="all"><b>Credit Amount</b></th>
			<th class="all"><b>Closing Amt</b></th>
		</tr>
	</thead>
	<tbody>
		<?php
		$ct=1;
		$res_fetch_party = mysqli_query($con,"select distributor_id,party_id,party_name,party_phone from tbl_party_ledger where status='Complete' and verified_check='No'");
		if(mysqli_num_rows($res_fetch_party)>0)
		{     
			while($fetch_dist_id=mysqli_fetch_assoc($res_fetch_party))
			{
				$session_dist_ver=$fetch_dist_id['distributor_id'];
				$cparty=$fetch_dist_id['party_id'];
				$pending_amt=0;
				$res_credit_check_1 = mysqli_query($con,"select  * ,sum(tbl_party_transaction.final_amt) as party_total_amt,sum(tbl_party_transaction.cash_amount) as party_received_amt from tbl_party_transaction,tbl_party where tbl_party_transaction.transaction_to = tbl_party.party_id and tbl_party.distributor_id='$session_dist_ver' and tbl_party_transaction.payment_mode='Credit' and tbl_party_transaction.payment_status In ('Partial Completed','Pending') and tbl_party.party_id='$cparty' group by tbl_party_transaction.transaction_to");
				$res_due_amt = mysqli_query($con,"SELECT * FROM tbl_party where distributor_id='$session_dist_ver' and outstanding_amount>0 and party_id='$cparty' and outstanding_amount!=adjusted_outstanding_amt");
				while($fetch_data=mysqli_fetch_assoc($res_due_amt))
				{
					if(round($fetch_data['outstanding_amount']-$fetch_data['adjusted_outstanding_amt'],2) > 0)
						$pending_amt=$pending_amt+$fetch_data['outstanding_amount']-$fetch_data['adjusted_outstanding_amt'];
				}
				while($fetch_product=mysqli_fetch_assoc($res_credit_check_1))
				{
					extract($fetch_product);
					if($party_total_amt-$party_received_amt>0) {
						$pending_amt=$pending_amt+$party_total_amt-$party_received_amt;
					}
				}
				if($pending_amt>0)
				{	
					$res_amt = mysqli_query($con,"select closing_amount FROM `tbl_sale_party_balance` where party_id='$cparty' order by date desc limit 1");
					while($fetch_dist_amt=mysqli_fetch_assoc($res_amt))
					{
						$closing_balance=$fetch_dist_amt['closing_amount']; 
					}


					$res_advance_amt = mysqli_query($con,"select total_amount,adjust_amount from tbl_other_receipt_txn where party_id ='$cparty'");
					while($fetch_advance_amt=mysqli_fetch_assoc($res_advance_amt))
					{
						$pending_amt=$pending_amt-($fetch_advance_amt['total_amount']-$fetch_advance_amt['adjust_amount']); 
					}


					$res_advance_amt = mysqli_query($con,"select final_net_amt,adjust_amount from tbl_party_credit_note where party_id ='$cparty' and distributor_id='$session_dist_ver'");
					while($fetch_advance_amt=mysqli_fetch_assoc($res_advance_amt))
					{
						$pending_amt=$pending_amt-($fetch_advance_amt['final_net_amt']-$fetch_advance_amt['adjust_amount']); 
					}
					
					if(round($pending_amt)!=round($closing_balance)) {
			?>
			<tr>
				<td style="font-size:13px;"><?php echo $ct++; ?></td>
				<td style="font-size:13px;"><?php echo $session_dist_ver; ?></td>
				<td style="font-size:13px;"><?php echo $cparty; ?></td>
				<td style="font-size:13px;"><?php echo $fetch_dist_id['party_name']; ?></td>
				<td style="font-size:13px;"><?php echo $fetch_dist_id['party_phone']; ?></td>
				<td style="font-size:13px;"><?php echo $pending_amt; ?></td>
				<td style="font-size:13px;"><?php echo $closing_balance; ?></td>		
			</tr>
			<?php 
			}
			else
			{
				$uq=mysqli_query($con,"UPDATE tbl_party_ledger SET verified_check='Yes' where distributor_id='$session_dist_ver' and party_id='$cparty'");
			}
		}
		else
		{
			$res_amt = mysqli_query($con,"select closing_amount FROM `tbl_sale_party_balance` where party_id='$cparty' order by date desc limit 1");
			while($fetch_dist_amt=mysqli_fetch_assoc($res_amt))
			{
				$closing_balance=$fetch_dist_amt['closing_amount']; 
			}
			if($closing_balance<0)
			{
				$res_update = mysqli_query($con,"update `tbl_sale_party_balance` set closing_amount='0' where party_id='$cparty' order by date desc limit 1");
			}
			$uq=mysqli_query($con,"UPDATE tbl_party_ledger SET verified_check='Yes' where distributor_id='$session_dist_ver' and party_id='$cparty'");
		}
	}
	}	
	?>
	</tbody>
	</table>
</div>
