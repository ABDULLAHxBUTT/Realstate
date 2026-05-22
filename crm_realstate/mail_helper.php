<?php
require_once 'mail_config.php';
require_once 'libs/SimpleSMTP.php';

/**
 * System settings se value fetch karne ke liye helper.
 */
function getMailSystemSetting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        error_log("Error fetching setting $key: " . $e->getMessage());
        return $default;
    }
}

/**
 * Multipart message generate karne ke liye helper.
 */
function sendMultipartEmail($to_email, $subject, $html_content, $brand_name) {
    $logo_path = getMailSystemSetting('logo_path', '');
    $boundary = "----=_Part_" . md5(time()) . "_" . rand();
    
    $custom_headers = [
        "Content-Type: multipart/related; boundary=\"$boundary\""
    ];

    $message = "--$boundary\r\n";
    $message .= "Content-Type: text/html; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
    $message .= $html_content . "\r\n\r\n";

    // Logo attachment
    if (!empty($logo_path)) {
        $full_logo_path = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $logo_path);
        if (file_exists($full_logo_path)) {
            $logo_data = base64_encode(file_get_contents($full_logo_path));
            $logo_data = chunk_split($logo_data);
            $logo_ext = pathinfo($full_logo_path, PATHINFO_EXTENSION);
            $mime_type = 'image/' . ($logo_ext == 'jpg' ? 'jpeg' : $logo_ext);

            $message .= "--$boundary\r\n";
            $message .= "Content-Type: $mime_type; name=\"logo.$logo_ext\"\r\n";
            $message .= "Content-Transfer-Encoding: base64\r\n";
            $message .= "Content-ID: <company_logo>\r\n";
            $message .= "Content-Disposition: inline; filename=\"logo.$logo_ext\"\r\n\r\n";
            $message .= $logo_data . "\r\n";
        }
    }

    $message .= "--$boundary--";

    $smtp = new SimpleSMTP(SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS);
    return $smtp->send($to_email, $subject, $message, SMTP_FROM, SMTP_FROM_NAME, $custom_headers);
}

/**
 * Logo HTML generate karne ke liye helper (CID use karte hue).
 */
function getEmailLogoHtml($brand_name) {
    $logo_path = getMailSystemSetting('logo_path', '');
    
    if (!empty($logo_path)) {
        return "<div style='text-align: center; margin-bottom: 20px;'>
                    <img src='cid:company_logo' alt='$brand_name Logo' style='max-height: 80px; display: block; margin: 0 auto;'>
                </div>";
    }
    return "<div style='text-align: center; margin-bottom: 20px;'><h1 style='color: white; margin: 0;'>$brand_name</h1></div>";
}

/**
 * Email bhejne ka function.
 */
function sendResetOTP($to_email, $username, $otp) {
    $brand_name = getMailSystemSetting('brand_name', 'CRM Realstate');
    $subject = "Password Reset OTP - $brand_name";
    $logo_html = getEmailLogoHtml($brand_name);
    
    $html_content = "
    <html>
    <body style='font-family: Arial, sans-serif;'>
        <div style='background: #7E061B; color: white; padding: 20px; text-align: center;'>
            $logo_html
        </div>
        <div style='padding: 20px; border: 1px solid #eee;'>
            <p>Hello <strong>$username</strong>,</p>
            <p>Aapka password reset OTP niche diya gaya hai:</p>
            <h2 style='color: #7E061B; letter-spacing: 5px; text-align: center;'>$otp</h2>
            <p>Yeh OTP 15 minutes ke liye valid hai.</p>
        </div>
    </body>
    </html>";

    return sendMultipartEmail($to_email, $subject, $html_content, $brand_name);
}

/**
 * Sale close hone par customer ko congratulatory email bhejna.
 */
function sendSaleClosureEmail($to_email, $customer_name, $amount, $property_title = 'Property') {
    $brand_name = getMailSystemSetting('brand_name', 'CRM Realstate');
    $logo_html = getEmailLogoHtml($brand_name);

    $subject = "Congratulations on your new property! - $brand_name";
    $formatted_amount = "AED " . number_format($amount, 2);

    $html_content = "
    <html>
    <body style='font-family: \"Segoe UI\", Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; border: 1px solid #eee; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05);'>
            <div style='background: #7E061B; padding: 40px; text-align: center;'>
                $logo_html
                <h1 style='color: white; margin: 0; font-size: 28px;'>Congratulations!</h1>
                <p style='color: rgba(255,255,255,0.8); margin-top: 10px; font-size: 18px;'>Your deal is successfully closed.</p>
            </div>
            <div style='padding: 30px; background: #fff;'>
                <p style='font-size: 18px;'>Dear <strong>$customer_name</strong>,</p>
                <p>We are absolutely thrilled to inform you that your purchase of <strong>$property_title</strong> has been successfully finalized!</p>
                
                <div style='background: #f8f9fa; border-left: 4px solid #7E061B; padding: 25px; margin: 30px 0; border-radius: 4px;'>
                    <h3 style='margin-top: 0; color: #7E061B; font-size: 16px; text-transform: uppercase; letter-spacing: 1px;'>Deal Summary</h3>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <tr>
                            <td style='padding: 8px 0; color: #666;'>Property:</td>
                            <td style='padding: 8px 0; text-align: right; font-weight: bold;'>$property_title</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0; color: #666;'>Total Amount:</td>
                            <td style='padding: 8px 0; text-align: right; font-weight: bold; font-size: 20px; color: #7E061B;'>$formatted_amount</td>
                        </tr>
                        <tr>
                            <td style='padding: 8px 0; color: #666;'>Status:</td>
                            <td style='padding: 8px 0; text-align: right;'><span style='background: #28a745; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px;'>SUCCESSFULLY CLOSED</span></td>
                        </tr>
                    </table>
                </div>
                
                <p>Thank you for trusting <strong>$brand_name</strong> with your real estate journey. It has been a pleasure assisting you, and we look forward to serving you again in the future.</p>
                
                <div style='margin-top: 40px; padding-top: 20px; border-top: 1px solid #eee; text-align: center;'>
                    <p style='margin-bottom: 0;'>Welcome to your new home!</p>
                    <p style='margin-top: 5px; color: #7E061B; font-weight: bold; font-size: 18px;'>Team $brand_name</p>
                </div>
            </div>
            <div style='background: #222; padding: 20px; text-align: center; font-size: 12px; color: #bbb;'>
                <p style='margin: 0;'>&copy; " . date('Y') . " $brand_name. All rights reserved.</p>
                <p style='margin: 5px 0 0;'>This is a formal confirmation of your transaction.</p>
            </div>
        </div>
    </body>
    </html>";

    return sendMultipartEmail($to_email, $subject, $html_content, $brand_name);
}

/**
 * Naye lead ke liye customer ko welcome email bhejna.
 */
function sendLeadWelcomeEmail($to_email, $customer_name) {
    $brand_name = getMailSystemSetting('brand_name', 'CRM Realstate');
    $logo_html = getEmailLogoHtml($brand_name);

    $subject = "We have received your inquiry! - $brand_name";

    $html_content = "
    <html>
    <body style='font-family: \"Segoe UI\", Tahoma, Geneva, Verdana, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; border: 1px solid #eee; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05);'>
            <div style='background: #7E061B; padding: 30px; text-align: center;'>
                $logo_html
                <h1 style='color: white; margin: 0; font-size: 24px;'>Welcome to $brand_name</h1>
            </div>
            <div style='padding: 30px; background: #fff;'>
                <p style='font-size: 18px;'>Hello <strong>$customer_name</strong>,</p>
                <p>Thank you for choosing <strong>$brand_name</strong>. We have successfully received your inquiry and our team is already reviewing it.</p>
                
                <div style='background: #f9f9f9; padding: 20px; border-radius: 8px; margin: 25px 0;'>
                    <p style='margin-top: 0;'><strong>What's next?</strong></p>
                    <ul style='margin-bottom: 0;'>
                        <li>Our dedicated sales agent will contact you shortly.</li>
                        <li>We will provide you with the best options based on your requirements.</li>
                        <li>Feel free to reply to this email if you have any urgent questions.</li>
                    </ul>
                </div>
                
                <p>We are excited to help you find your dream property!</p>
                
                <p style='margin-bottom: 0;'>Best Regards,</p>
                <p style='margin-top: 5px; color: #7E061B; font-weight: bold;'>Team $brand_name</p>
            </div>
            <div style='background: #f1f1f1; padding: 15px; text-align: center; font-size: 12px; color: #777;'>
                <p style='margin: 0;'>&copy; " . date('Y') . " $brand_name. All rights reserved.</p>
                <p style='margin: 5px 0 0;'>This is an automated message, please do not reply directly to this email.</p>
            </div>
        </div>
    </body>
    </html>";

    return sendMultipartEmail($to_email, $subject, $html_content, $brand_name);
}
?>