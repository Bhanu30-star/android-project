<?php
ob_start();
error_reporting(0);
header('X-Frame-Options: DENY');
include("../connect.php");

$selrenew = mysqli_query($con, "SELECT * FROM tbl_distributor WHERE status='Active' and distributor_id='12'");
$clients = [];
while ($client_data = mysqli_fetch_assoc($selrenew)) {
	
		echo $body = '
        <center role="article" aria-roledescription="email" lang="en" style="width:100%; background-color:#f5f7fb;">
		<table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color:#f5f7fb;">
		<tr>
        <td align="center" style="padding:24px;">
          <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" class="container" style="width:600px; max-width:600px; background-color:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 3px 12px rgba(16,24,40,0.06);">

            <!-- Header / Logo -->
            <tr>
              <td class="logo p-24" style="padding:28px 28px 0 28px; text-align:center;">
                <a href="https://bthawk.com" target="_blank" rel="noopener">
                  <img src="https://bthawk.appexperts.net/assets/new_bthawk_logo_new.png" width="200" alt="BTHAWK+" style="display:block; border:0; outline:none; text-decoration:none; margin:0 auto; max-width:200px; height:auto;">
                </a>
              </td>
            </tr>

            <!-- Hero / Title -->
            <tr>
              <td class="p-24" style="padding:8px 28px 0 28px;">
                <h1 style="margin:0; font-family: Inter, Arial, sans-serif; font-size:24px; line-height:32px; color:#101828; font-weight:700; text-align:center;"> Unsecured Loan Facility Now Available via BTHAWK</h1>
                <p style="margin:12px 0 0 0; font-family: Inter, Arial, sans-serif; font-size:15px; line-height:24px; color:#475467; text-align:center;">Apne business ya personal financial needs ke liye ab loan lena hua aur bhi aasaan 💼<br>BTHAWK ke through aap ab le sakte hain Unsecured Loan, bina kisi collateral ke.</p>
              </td>
            </tr>

            <!-- Feature list -->
            <tr>
              <td class="p-24" style="padding:20px 28px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                  <tr>
                    <td class="stack" width="33.33%" style="vertical-align:top; padding:8px;">
                      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f9fafb; border:1px solid #eaecf0; border-radius:10px;">
                        <tr><td style="padding:11px; font-family: Inter, Arial, sans-serif; font-size:14px; line-height:22px; color:#344054;text-align: center;">
                          <strong>Minimum Loan Amount</strong><br> ₹10,000
                        </td></tr>
                      </table>
                    </td>
                    <td class="stack" width="33.33%" style="vertical-align:top; padding:8px;">
                      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f9fafb; border:1px solid #eaecf0; border-radius:10px;">
                        <tr><td style="padding:11px; font-family: Inter, Arial, sans-serif; font-size:14px; line-height:22px; color:#344054;text-align: center;">
                          <strong>Interest Rate</strong><br> 10.8%
                        </td></tr>
                      </table>
                    </td>
                    <td class="stack" width="33.33%" style="vertical-align:top; padding:8px;">
                      <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f9fafb; border:1px solid #eaecf0; border-radius:10px;">
                        <tr><td style="padding:11px; font-family: Inter, Arial, sans-serif; font-size:14px; line-height:22px; color:#344054;text-align: center;">
                          <strong>Processing Fee</strong><br> ₹1,500 + GST
                        </td></tr>
                      </table>
                    </td>
                  </tr>
                </table>
              </td>
            </tr>
			
			<tr>
				<td class="p-24" style="padding:0 28px 8px 28px;">
				<center>
					<a href="https://play.google.com/store/search?q=BTHAWK&c=apps" target="_blank">
					  <img src="https://bthawk.appexperts.net/assets/bthawkAppDownload.jpg" width="450">
					</a>
				</center>
				</td>
			</tr>

            <!-- Account Help -->
            <tr>
              <td class="p-24" style="padding:0 28px 8px 28px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#fcfcfd; border:1px solid #f2f4f7; border-radius:10px;">
                  <tr>
                    <td style="padding:16px; font-family:Inter, Arial, sans-serif; font-size:14px; line-height:22px; color:#475467;">
                      
					  
					  
						⚡ Quick Approval & Easy Process<br>

						📄 Minimal Documentation Required<br>
					  
					  
					  Sab kuch ek hi trusted platform par — BTHAWK. Loan process bilkul transparent aur hassle-free hai.
					  
					  
					  
                    </td>
                  </tr>
                </table>
              </td>
            </tr>

            <!-- CTA Button -->
            <tr>
              <td align="center" style="padding:8px 28px 24px 28px;">
                <a href="https://bthawk.appexperts.net/" target="_blank" rel="noopener" style="background:#5B67F1; border-radius:8px; display:inline-block; font-family:Inter, Arial, sans-serif; font-size:16px; font-weight:700; line-height:44px; text-align:center; text-decoration:none; width:260px; color:#ffffff;padding:5px;"> Log in to BTHAWK+ </a>
                <p style="margin:12px 0 0 0; font-family:Inter, Arial, sans-serif; font-size:12px; line-height:18px; color:#667085;">Or paste this into your browser: <span style="word-break:break-all;">https://bthawk.appexperts.net/</span></p>
              </td>
            </tr>

            <!-- App badges -->
            <tr>
              <td class="p-24" style="padding:0 28px 8px 28px; text-align:center;">
                <p style="margin:0 0 8px 0; font-family:Inter, Arial, sans-serif; font-size:14px; line-height:22px; color:#475467;">Prefer mobile? Get the BTHAWK+ app</p>
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center">
                  <tr>
                    <td style="padding:8px;">
                      <a href="https://play.google.com/store/apps/details?id=com.bthawk" target="_blank" rel="noopener"><img src="https://bthawk.appexperts.net/assets/googleplaystore.png" width="140" alt="Get it on Google Play" style="border:0; display:block; height:auto;"></a>
                    </td>
                  </tr>
                </table>
              </td>
            </tr>

            <!-- Support / Contact -->
            <tr>
              <td class="p-24" style="padding:8px 28px 20px 28px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#fcfcfd; border:1px solid #f2f4f7; border-radius:10px;">
                  <tr>
                    <td style="padding:16px; font-family:Inter, Arial, sans-serif; font-size:14px; line-height:22px; color:#475467;">
                      Need help? Write to <a href="mailto:sales@bthawk.com" style="color:#5B67F1; text-decoration:none;">sales@bthawk.com</a> · Call <a href="tel:+917627071256" style="color:#5B67F1; text-decoration:none;">+91‑7627071256</a> / <a href="tel:+917340400171" style="color:#5B67F1; text-decoration:none;">7340400171</a> · Visit <a href="https://bthawk.com" target="_blank" rel="noopener" style="color:#5B67F1; text-decoration:none;">bthawk.com</a>
                    </td>
                  </tr>
                </table>
              </td>
            </tr>

            <!-- Footer -->
            <tr>
              <td style="padding:16px 28px 32px 28px; text-align:center;">
                <p style="margin:0 0 8px 0; font-family:Inter, Arial, sans-serif; font-size:12px; line-height:18px; color:#98a2b3;">© 2025 BTHAWK+ · <a href="https://bthawk.com" target="_blank" rel="noopener" style="color:#98a2b3; text-decoration:underline;">bthawk.com</a></p>
                <p style="margin:0; font-family:Inter, Arial, sans-serif; font-size:12px; line-height:18px; color:#98a2b3;">ZUCOL Solutions Pvt. Ltd., India · <a href="#unsubscribe" target="_blank" rel="noopener" style="color:#98a2b3; text-decoration:underline;">Unsubscribe</a> · <a href="#viewbrowser" target="_blank" rel="noopener" style="color:#98a2b3; text-decoration:underline;">View in browser</a></p>
              </td>
            </tr>
          </table>
          <p style="margin:16px 0 0 0; font-family: Arial, sans-serif; font-size:12px; line-height:18px; color:#98a2b3; text-align:center;">Security tip: For your protection, we never send plain‑text passwords in email.</p>
        </td>
      </tr>
    </table>
  </center>
';
	
}
?>