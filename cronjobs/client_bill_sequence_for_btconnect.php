<?php
ob_start();
class SendSequence 
{
	function fetch_sequence($session_dist_ver,$orderstatus,$con,$da)
	{
		$scri = $da.' '.date("H:i:s");
		$temp_date2=strtotime($da);
		$month_arr=array("Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec");
        $month_arr_temp=array("J","K","L","A","B","C","D","E","F","G","H","I");
        $curre_month=date("M",strtotime($da));
        for($gh=0;$gh<count($month_arr);$gh++)
        {
           if($month_arr[$gh]==$curre_month)
           {
               $temp_string_=$month_arr_temp[$gh];
               $temp_string=trim($temp_string_);
           }
        }
        $temp_explode="";
		if($orderstatus=="Tax Invoice")
        {
			$check_seq=mysqli_query($con,"select bill_sequence from `tbl_distributor` where distributor_id='$session_dist_ver'");
			$select_seq =  mysqli_fetch_array($check_seq);
			
			$bill_seq_yearwise='No';
			$select_order=mysqli_query($con,"select recent_sequence from `tbl_sequence` where distributor_id='$session_dist_ver'");
			$select_row =  mysqli_fetch_array($select_order);
			if(mysqli_num_rows($select_order)>0)
			{
				$temp=$select_row['recent_sequence'];
				if($select_seq['bill_sequence']=="Standard")
				{
					if($temp_string==$temp[0])
					{
						$final_invoice=(int)substr($temp,1);
						$final_invoice=$final_invoice+1;
						$final_invoice1=(string)$final_invoice;
						$string_count=5-(int)strlen($final_invoice1);
						for($vb=0;$vb<$string_count;$vb++)
						{
							$temp_explode=$temp_explode."0";
						}
						$sd=$temp_string.$temp_explode.$final_invoice;
					}
					else
					{
						$sd=$temp_string."00001";
					}
				}
				$uq_sequence=mysqli_query($con,"UPDATE tbl_sequence SET recent_sequence='$sd',last_update_datetime='$scri' where distributor_id='$session_dist_ver'");
			}
			else
			{
				$sd=$temp_string."00001";
				$uq_sequence =mysqli_query($con,"insert into tbl_sequence(distributor_id,recent_sequence,last_update_datetime)values('$session_dist_ver','$sd','$scri')");
			} 
		}
		return $sd;
	}
}
?>