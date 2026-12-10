<?php
ob_start();
class SendSequence 
{
	function fetch_sequence($session_dist_ver,$orderstatus,$con)
	{
		date_default_timezone_set('Asia/Calcutta');
		$scri = date("Y-m-d").' '.date("H:i:s");
		$da  = date("Y-m-d");
		$temp_date2=strtotime($da);
		$month_arr=array("Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec");
        $month_arr_temp=array("J","K","L","A","B","C","D","E","F","G","H","I");
        $curre_month=date("M",$temp_date2);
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
				else
				{
					if($session_dist_ver=='5373')
					{
						$temp_data=explode('/',$temp);
						$final_invoice=(int)($temp_data[0]);
						$final_invoice=$final_invoice+1;
						$final_invoice1=(string)$final_invoice;
						if((int)strlen($final_invoice1)==1)
						{
							$temp_explode="0".$final_invoice;
						}
						else
						{
							$temp_explode=$final_invoice;
						}
						if (date('m') > 3) {
							$my_year = date('y')."-".(date('y') +1);
						}
						else {
							$my_year = (date('y')-1)."-".date('y');
						}
						$sd=$temp_explode.'/'.$my_year;
					} 
					elseif($session_dist_ver=='8675')
					{
						$check_client_detail=mysqli_query($con,"select distributor_name from `tbl_distributor` where distributor_id='$session_dist_ver'");
						$select_nameval =  mysqli_fetch_array($check_client_detail);
						$rest = substr($select_nameval['distributor_name'], 0, 2);
						
						$temp_data=explode('/',$temp);
						$final_invoice=(int)($temp_data[2]);
						$final_invoice=$final_invoice+1;
						$final_invoice1=(string)$final_invoice;
						if((int)strlen($final_invoice1)==1)
						{
							$temp_explode="0".$final_invoice;
						}
						else
						{
							$temp_explode=$final_invoice;
						}
						if (date('m') > 3) {
							$my_year = date('y')."-".(date('y') +1);
						}
						else {
							$my_year = (date('y')-1)."-".date('y');
						}
						$sd=$rest.'/'.$my_year."/".$temp_explode;
					}
					else
					{
						$temp_explode=substr($temp,0,2);
						$final_invoice=(int)substr($temp,2);
						$final_invoice=$final_invoice+1;
						$final_invoice1=(string)$final_invoice;
						$string_count=5-(int)strlen($final_invoice1);
						for($vb=0;$vb<$string_count;$vb++)
						{
							$temp_explode=$temp_explode."0";
						}
						$sd=$temp_explode.$final_invoice;
					}
				}
				$uq_sequence=mysqli_query($con,"UPDATE tbl_sequence SET recent_sequence='$sd',last_update_datetime='$scri' where distributor_id='$session_dist_ver'");
			}
			else
			{
				if (date('m') > 3) {
					$my_year = date('y')."-".(date('y') +1);
				}
				else {
					$my_year = (date('y')-1)."-".date('y');
				}
				if($select_seq['bill_sequence']=="Standard")
					$sd=$temp_string."00001";
				else if($session_dist_ver=='5373')
					$sd="01/".$my_year;
				else if($session_dist_ver=='8675')
				{
					$check_client_detail=mysqli_query($con,"select distributor_name from `tbl_distributor` where distributor_id='$session_dist_ver'");
					$select_nameval =  mysqli_fetch_array($check_client_detail);
					$rest = substr($select_nameval['distributor_name'], 0, 2);
					$sd=$rest."/".$my_year."/01";
				}
				else
					$sd="I-00001";
				$uq_sequence =mysqli_query($con,"insert into tbl_sequence(distributor_id,recent_sequence,last_update_datetime)values('$session_dist_ver','$sd','$scri')");
			} 
		}
        else
        {
			$select_order=mysqli_query($con,"select challan_sequence from `tbl_sequence` where distributor_id='$session_dist_ver'");
            $select_row =  mysqli_fetch_assoc($select_order);
            if(mysqli_num_rows($select_order)>0)
            {
				$temp=$select_row['challan_sequence'];
                if($temp_string==$temp[0])
                {
					$final_invoice=(int)substr($temp,2);
                    $final_invoice=$final_invoice+1;
                    $final_invoice1=(string)$final_invoice;
                    $string_count=5-(int)strlen($final_invoice1);
                    for($vb=0;$vb<$string_count;$vb++)
                    {
						$temp_explode=$temp_explode."0";
                    }
                    $sd=$temp_string."C".$temp_explode.$final_invoice;
				}
                else
                {
					$sd=$temp_string."C00001";
                }
                $uq_sequence=mysqli_query($con,"UPDATE tbl_sequence SET challan_sequence='$sd',last_update_datetime='$scri' where distributor_id='$session_dist_ver'");
			}
            else
            {
                $sd=$temp_string."C00001";
                $uq_sequence =mysqli_query($con,"insert into tbl_sequence(distributor_id,challan_sequence,last_update_datetime)values('$session_dist_ver','$sd','$scri')");
            } 
		}
		return $sd;
	}
}
?>