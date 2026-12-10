<?php
ob_start();
error_reporting(0);
include("../connect.php");
header( 'X-Frame-Options: DENY' );
date_default_timezone_set('Asia/Calcutta');
$cdate2  = date("Y-m-d");
$scro = date("H:i:s");
$cdate =$cdate2." ".date("h:i:s");
include("../client_bill_sequence.php");


$bill_cart_detail=mysqli_query($con,"select * from tbl_party_credit_note where transaction_date >='2025-04-01' group by bill_no, unique_bill");
if(mysqli_num_rows($bill_cart_detail)>0)
{
	while($fetch_row_data=mysqli_fetch_assoc($bill_cart_detail))
	{
		$session_dist_ver=$fetch_row_data['distributor_id'];
		$pp_id1=$fetch_row_data['party_id'];
		$cgstamt=$fetch_row_data['cgst_amt'];
		$igstamt=$fetch_row_data['igst_amt'];
		
		$billno=$fetch_row_data['bill_no'];
		$uniquebill=$fetch_row_data['unique_bill'];
			
		$dist_supply=$party_supply='';
		$check_author = mysqli_query($con,"select place_of_supply from tbl_distributor where distributor_id='$session_dist_ver'");
		while($row_data = mysqli_fetch_array($check_author))
		{
			$dist_supply=$row_data['place_of_supply'];
		}
			
		$search_partyselect=mysqli_query($con,"select place_of_supply from tbl_party where distributor_id='$session_dist_ver' and party_id='$pp_id1'");
		while($fetch_party=mysqli_fetch_array($search_partyselect))
		{
			$party_supply=$fetch_party['place_of_supply'];
		}	
		$show_flag=0;
		if($dist_supply=='' || $party_supply=='')
		{ 
			$show_flag=0; 
		} 
		else
		{ 
			if($party_supply==$dist_supply)
				$show_flag=0;
			else
				$show_flag=1;
		} 	
			
		if($show_flag==0 && cgstamt==0 	&& $igstamt>0)
		{
			$uq1=mysqli_query($con,"UPDATE tbl_party_credit_note SET cgst_amt=round(igst_amt/2,2),sgst_amt=round(igst_amt/2,2) where distributor_id='$session_dist_ver' and party_id='$pp_id1' and bill_no='$billno' and unique_bill='$uniquebill'");
		}
		else if($show_flag==1 && cgstamt>0 	&& $igstamt==0)
		{
			
		}
	}
}
?>                   