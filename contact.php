<?php
/**
 * Contact Form Handler - A to Z Online Service Pvt Ltd
 * Gmail SMTP (port 587 TLS) + UltraMsg WhatsApp + Customer Confirmation Email
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST')    { echo json_encode(['success'=>false,'message'=>'Invalid request.']); exit; }

// ============================================================
// CONFIGURATION
// ============================================================
$gmail_user        = 'csc122505@gmail.com';
$gmail_password    = 'ymbn ooyi rasm trem';   // Gmail App Password
$ultramsg_instance = 'instance165665';
$ultramsg_token    = '2ujv263vt5vuymtk';
$whatsapp_to       = '918448110966';
$company           = 'A to Z Online Service Pvt Ltd';
$company_phone     = '+91 8448110966';
$company_website   = 'www.atozonlineservice.com';
$debug_mode        = true;   // ← Set false on live server after testing works
// ============================================================

function clean($v) { return htmlspecialchars(strip_tags(trim($v ?? ''))); }

$name    = clean($_POST['name']    ?? '');
$phone   = clean($_POST['phone']   ?? '');
$email   = clean($_POST['email']   ?? '');
$service = clean($_POST['service'] ?? '');
$message = clean($_POST['message'] ?? '');

if (empty($name) || empty($phone) || empty($service)) {
    echo json_encode(['success'=>false,'message'=>'Please fill all required fields.']);
    exit;
}

$errors   = [];
$smtp_log = [];

// ============================================================
// SMTP HELPER FUNCTIONS
// ============================================================
function smtp_read($sock) {
    $r = '';
    while ($line = fgets($sock, 512)) {
        $r .= $line;
        if (isset($line[3]) && $line[3] === ' ') break;
    }
    return $r;
}

function smtp_cmd($sock, $cmd, $expect, &$log) {
    fwrite($sock, $cmd);
    $r = smtp_read($sock);
    $log[] = '>>> ' . rtrim($cmd) . '   <<< ' . trim($r);
    if (substr($r, 0, 3) !== $expect) return "Expected $expect got: $r";
    return true;
}

function send_email($user, $pass, $to, $subject, $body, &$log) {
    $log[] = "Connecting smtp.gmail.com:587 → to: $to";
    $sock = @fsockopen('smtp.gmail.com', 587, $en, $es, 20);
    if (!$sock) return "Cannot connect to Gmail SMTP: $es ($en). Check internet/firewall.";
    stream_set_timeout($sock, 15);

    $r = smtp_read($sock); $log[] = 'Greeting: ' . trim($r);
    if (substr($r, 0, 3) !== '220') { fclose($sock); return "Bad greeting: $r"; }

    foreach ([["EHLO localhost\r\n",'250'],["STARTTLS\r\n",'220']] as [$c,$e]) {
        $res = smtp_cmd($sock, $c, $e, $log);
        if ($res !== true) { fclose($sock); return $res; }
    }

    if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        fclose($sock);
        return 'TLS failed. In XAMPP open php.ini, find ;extension=openssl, remove the ; and restart Apache.';
    }
    $log[] = 'TLS OK';

    $steps = [
        ["EHLO localhost\r\n",            '250'],
        ["AUTH LOGIN\r\n",                '334'],
        [base64_encode($user)."\r\n",     '334'],
        [base64_encode($pass)."\r\n",     '235'],
        ["MAIL FROM:<$user>\r\n",         '250'],
        ["RCPT TO:<$to>\r\n",             '250'],
        ["DATA\r\n",                      '354'],
    ];
    foreach ($steps as [$c,$e]) {
        $res = smtp_cmd($sock, $c, $e, $log);
        if ($res !== true) {
            fclose($sock);
            if (strpos($c, 'AUTH') !== false || $c === base64_encode($pass)."\r\n") {
                return 'Gmail auth failed. Check: (1) 2-Step Verification is ON, (2) App Password has no spaces.';
            }
            return $res;
        }
    }

    $msg  = "Date: " . date('r') . "\r\n";
    $msg .= "From: $user\r\nTo: $to\r\nSubject: $subject\r\n";
    $msg .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n";
    $msg .= $body . "\r\n.\r\n";
    fwrite($sock, $msg);
    $r = smtp_read($sock); $log[] = 'Send result: ' . trim($r);
    fwrite($sock, "QUIT\r\n"); fclose($sock);
    if (substr($r, 0, 3) !== '250') return "Gmail rejected message: $r";
    return true;
}

// ============================================================
// 1A. EMAIL TO YOU (Admin Notification)
// ============================================================
$admin_subject = "New Inquiry from $name | $company";
$admin_body = "
<html><body style='font-family:Arial,sans-serif;background:#f1f5f9;padding:20px;'>
<div style='max-width:580px;margin:auto;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;background:#fff;'>
  <div style='background:#0A1F5C;padding:22px;text-align:center;'>
    <h2 style='color:#fff;margin:0;'>&#128233; New Website Inquiry</h2>
    <p style='color:rgba(255,255,255,.7);margin:4px 0 0;'>$company</p>
  </div>
  <div style='padding:26px;'>
    <table style='width:100%;border-collapse:collapse;'>
      <tr><td style='padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:700;color:#0A1F5C;width:120px;'>Name</td><td style='padding:10px 0;border-bottom:1px solid #f1f5f9;'>$name</td></tr>
      <tr><td style='padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:700;color:#0A1F5C;'>Phone</td><td style='padding:10px 0;border-bottom:1px solid #f1f5f9;'>$phone</td></tr>
      <tr><td style='padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:700;color:#0A1F5C;'>Email</td><td style='padding:10px 0;border-bottom:1px solid #f1f5f9;'>$email</td></tr>
      <tr><td style='padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:700;color:#0A1F5C;'>Service</td><td style='padding:10px 0;border-bottom:1px solid #f1f5f9;'>$service</td></tr>
      <tr><td style='padding:10px 0;font-weight:700;color:#0A1F5C;'>Message</td><td style='padding:10px 0;'>$message</td></tr>
    </table>
    <div style='margin-top:20px;background:#fffbeb;border-left:4px solid #f59e0b;padding:12px 16px;border-radius:6px;'>
      <p style='margin:0;color:#92400e;font-size:13px;'>&#9889; Please respond to this inquiry within 24 hours.</p>
    </div>
  </div>
  <div style='background:#f8faff;padding:14px;text-align:center;font-size:12px;color:#94a3b8;'>
    From website contact form &bull; $company
  </div>
</div>
</body></html>";

$r1 = send_email($gmail_user, $gmail_password, $gmail_user, $admin_subject, $admin_body, $smtp_log);
if ($r1 !== true) $errors[] = "Admin email: $r1";

// ============================================================
// 1B. CONFIRMATION EMAIL TO CUSTOMER (only if they gave email)
// ============================================================
if (!empty($email)) {
    $confirm_subject = "Thank you for contacting $company!";
    $confirm_body = "
<html><body style='font-family:Arial,sans-serif;background:#f1f5f9;padding:20px;'>
<div style='max-width:580px;margin:auto;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;background:#fff;'>

  <!-- Header -->
  <div style='background:#0A1F5C;padding:30px;text-align:center;'>
    <h1 style='color:#fff;margin:0;font-size:24px;'>Thank You, $name! &#127881;</h1>
    <p style='color:rgba(255,255,255,0.8);margin:8px 0 0;font-size:15px;'>We have received your inquiry</p>
  </div>

  <!-- Body -->
  <div style='padding:30px;'>
    <p style='color:#1e293b;font-size:15px;margin:0 0 20px;'>
      Dear <strong>$name</strong>,<br><br>
      Thank you for reaching out to <strong>$company</strong>. We have successfully received your message and our team will get back to you within <strong>24 hours</strong>.
    </p>

    <!-- Inquiry Summary -->
    <div style='background:#f8faff;border:1px solid #e2e8f0;border-radius:8px;padding:20px;margin-bottom:24px;'>
      <h3 style='margin:0 0 14px;color:#0A1F5C;font-size:14px;text-transform:uppercase;letter-spacing:1px;'>Your Inquiry Summary</h3>
      <table style='width:100%;border-collapse:collapse;font-size:14px;'>
        <tr><td style='padding:7px 0;border-bottom:1px solid #e2e8f0;color:#64748b;width:110px;'>Service</td><td style='padding:7px 0;border-bottom:1px solid #e2e8f0;color:#1e293b;font-weight:600;'>$service</td></tr>
        <tr><td style='padding:7px 0;border-bottom:1px solid #e2e8f0;color:#64748b;'>Phone</td><td style='padding:7px 0;border-bottom:1px solid #e2e8f0;color:#1e293b;'>$phone</td></tr>
        <tr><td style='padding:7px 0;color:#64748b;'>Message</td><td style='padding:7px 0;color:#1e293b;'>$message</td></tr>
      </table>
    </div>

    <!-- What happens next -->
    <div style='background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:18px;margin-bottom:24px;'>
      <h3 style='margin:0 0 12px;color:#166534;font-size:14px;'>&#10003; What happens next?</h3>
      <ul style='margin:0;padding-left:18px;color:#166534;font-size:14px;line-height:1.8;'>
        <li>Our team will review your inquiry</li>
        <li>We will call or WhatsApp you within 24 hours</li>
        <li>You can also reach us directly anytime</li>
      </ul>
    </div>

    <!-- Contact info -->
    <div style='text-align:center;padding:16px;background:#fff7ed;border-radius:8px;border:1px solid #fed7aa;'>
      <p style='margin:0 0 6px;color:#9a3412;font-size:13px;font-weight:600;'>Need immediate help?</p>
      <p style='margin:0;font-size:15px;'>
        &#128222; <a href='tel:$company_phone' style='color:#0A1F5C;font-weight:700;text-decoration:none;'>$company_phone</a>
        &nbsp;&nbsp;|&nbsp;&nbsp;
        &#127760; <a href='http://$company_website' style='color:#0A1F5C;text-decoration:none;'>$company_website</a>
      </p>
    </div>
  </div>

  <!-- Footer -->
  <div style='background:#0A1F5C;padding:18px;text-align:center;'>
    <p style='color:rgba(255,255,255,0.9);margin:0;font-size:13px;'>
      This is an automated confirmation. Please do not reply to this email.<br>
      <span style='color:rgba(255,255,255,0.5);font-size:11px;'>&copy; " . date('Y') . " $company. All rights reserved.</span>
    </p>
  </div>

</div>
</body></html>";

    $r2 = send_email($gmail_user, $gmail_password, $email, $confirm_subject, $confirm_body, $smtp_log);
    if ($r2 !== true) $errors[] = "Customer confirmation email: $r2";
}

// ============================================================
// 2. WHATSAPP — UltraMsg
// ============================================================
$wa_msg = "*New Inquiry - $company*\n\n"
    . "Name: $name\nPhone: $phone\nEmail: $email\nService: $service\nMessage: $message\n\nPlease reply within 24 hours.";

$ch = curl_init("https://api.ultramsg.com/$ultramsg_instance/messages/chat");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query(['token'=>$ultramsg_token,'to'=>$whatsapp_to,'body'=>$wa_msg]),
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$wa_res  = curl_exec($ch);
$wa_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$wa_err  = curl_error($ch);
curl_close($ch);

$wa_data = json_decode($wa_res, true);
if (!empty($wa_err))               $errors[] = "WhatsApp cURL: $wa_err";
elseif ($wa_code !== 200)          $errors[] = "WhatsApp HTTP $wa_code: $wa_res";
elseif (!empty($wa_data['error'])) $errors[] = "WhatsApp API: " . $wa_data['error'];

// ============================================================
// 3. LOG
// ============================================================
$log_line = date('Y-m-d H:i:s') . " | $name | $phone | $email | $service | $message"
    . (count($errors) ? ' | ERR: ' . implode('; ', $errors) : ' | OK') . "\n";
file_put_contents(__DIR__ . '/inquiries.log', $log_line, FILE_APPEND | LOCK_EX);

// ============================================================
// 4. RESPONSE
// ============================================================
if (empty($errors)) {
    echo json_encode(['success'=>true, 'message'=>'Your message has been sent successfully!']);
} else {
    if ($debug_mode) {
        echo json_encode(['success'=>false, 'message'=>'Delivery failed.', 'debug_errors'=>$errors, 'smtp_log'=>$smtp_log, 'wa_response'=>$wa_res]);
    } else {
        echo json_encode(['success'=>true, 'message'=>'Inquiry received! We will contact you soon.']);
    }
}
?>
