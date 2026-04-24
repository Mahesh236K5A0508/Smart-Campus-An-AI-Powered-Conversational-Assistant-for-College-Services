<?php
// ============================================================
// send_feedback.php
// Home page feedback form handler
// Saves to feedback table + sends HTML email
// ============================================================

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
date_default_timezone_set('Asia/Kolkata');

include 'includes/db.php';

error_log("[home_feedback] FILE LOADED - METHOD: " . $_SERVER['REQUEST_METHOD']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "<script>window.location.href='home.php';</script>";
    exit;
}

// ── 1. Get form data ──────────────────────────────────────────
$name    = trim($_POST['name']    ?? '');
$email   = trim($_POST['email']   ?? '');
$mobile  = trim($_POST['mobile']  ?? '');
$branch  = trim($_POST['branch']  ?? '');
$message = trim($_POST['message'] ?? '');

if (empty($name) || empty($message)) {
    echo "<script>alert('Name and Message are required.'); window.history.back();</script>";
    exit;
}
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "<script>alert('Please enter a valid email address.'); window.history.back();</script>";
    exit;
}

// ── 2. Save to DB ─────────────────────────────────────────────
$stmt = $conn->prepare(
    "INSERT INTO feedback (name, email, mobile, branch, message)
     VALUES (?, ?, ?, ?, ?)"
);
if (!$stmt) {
    error_log("[home_feedback] ❌ DB prepare failed: " . $conn->error);
    echo "<script>alert('Database error. Please try again.'); window.history.back();</script>";
    exit;
}
$stmt->bind_param("sssss", $name, $email, $mobile, $branch, $message);
if (!$stmt->execute()) {
    error_log("[home_feedback] ❌ DB insert failed: " . $stmt->error);
    echo "<script>alert('Error submitting. Please try again.'); window.history.back();</script>";
    $stmt->close();
    exit;
}
$stmt->close();
error_log("[home_feedback] ✅ Saved to DB | Name: {$name}");

// ── 3. Get recipient email ────────────────────────────────────
$recipient_email = '';

$q = $conn->query(
    "SELECT extra_data FROM homepage_content 
     WHERE section_name = 'contact_form' LIMIT 1"
);
if ($q) {
    $row = $q->fetch_assoc();
    if ($row && !empty($row['extra_data'])) {
        $extra = json_decode($row['extra_data'], true);
        if (!empty($extra['recipient_email'])) {
            $recipient_email = trim($extra['recipient_email']);
        }
    }
}

if (empty($recipient_email)) {
    $recipient_email = '236k5a0507@idealtech.edu.in';
    error_log("[home_feedback] ⚠️ Using fallback email: {$recipient_email}");
}

// ── 4. Build HTML email ───────────────────────────────────────
$submission_time = date('d M Y, h:i A');
$name_safe    = htmlspecialchars($name,    ENT_QUOTES, 'UTF-8');
$email_safe   = htmlspecialchars($email,   ENT_QUOTES, 'UTF-8');
$mobile_safe  = htmlspecialchars($mobile,  ENT_QUOTES, 'UTF-8');
$branch_safe  = htmlspecialchars($branch,  ENT_QUOTES, 'UTF-8');
$message_safe = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));

$table_html = "
<table border='1' cellpadding='0' cellspacing='0'
  style='border-collapse:collapse;width:100%;font-family:Arial,sans-serif;font-size:14px;'>
  <thead>
    <tr style='background-color:#023059;color:#ffffff;'>
      <th style='text-align:left;padding:10px 14px;width:30%;'>Field</th>
      <th style='text-align:left;padding:10px 14px;'>Response</th>
    </tr>
  </thead>
  <tbody>
    <tr style='background:#f4f8fc;'>
      <td style='padding:9px 14px;font-weight:600;color:#023059;border-bottom:1px solid #dde4ed;'>Name</td>
      <td style='padding:9px 14px;color:#333;border-bottom:1px solid #dde4ed;'>{$name_safe}</td>
    </tr>
    <tr style='background:#ffffff;'>
      <td style='padding:9px 14px;font-weight:600;color:#023059;border-bottom:1px solid #dde4ed;'>Email</td>
      <td style='padding:9px 14px;color:#333;border-bottom:1px solid #dde4ed;'>{$email_safe}</td>
    </tr>
    <tr style='background:#f4f8fc;'>
      <td style='padding:9px 14px;font-weight:600;color:#023059;border-bottom:1px solid #dde4ed;'>Mobile</td>
      <td style='padding:9px 14px;color:#333;border-bottom:1px solid #dde4ed;'>{$mobile_safe}</td>
    </tr>
    <tr style='background:#ffffff;'>
      <td style='padding:9px 14px;font-weight:600;color:#023059;border-bottom:1px solid #dde4ed;'>Branch</td>
      <td style='padding:9px 14px;color:#333;border-bottom:1px solid #dde4ed;'>{$branch_safe}</td>
    </tr>
    <tr style='background:#f4f8fc;'>
      <td style='padding:9px 14px;font-weight:600;color:#023059;'>Message</td>
      <td style='padding:9px 14px;color:#333;'>{$message_safe}</td>
    </tr>
  </tbody>
</table>";

$email_body = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='margin:0;padding:0;background:#f0f4f8;font-family:Arial,sans-serif;'>
  <table width='100%' cellpadding='0' cellspacing='0'
         style='background:#f0f4f8;padding:30px 0;'>
    <tr><td align='center'>
      <table width='620' cellpadding='0' cellspacing='0'
             style='background:#fff;border-radius:8px;
                    border:1px solid #d0d9e4;overflow:hidden;'>
        <tr>
          <td style='background:#023059;padding:22px 28px;'>
            <h2 style='color:#fff;margin:0;font-size:20px;'>
              &#128203; New Feedback from Website
            </h2>
            <p style='color:#a0bcd8;margin:4px 0 0;font-size:13px;'>
              Received on {$submission_time} (IST)
            </p>
          </td>
        </tr>
        <tr>
          <td style='padding:24px 28px;'>
            <p style='margin:0 0 16px;color:#444;font-size:14px;'>
              A visitor submitted the feedback form. Details below:
            </p>
            {$table_html}
            <p style='margin:20px 0 0;font-size:12px;color:#999;
                      border-top:1px solid #eee;padding-top:14px;'>
              Sent to <strong>{$recipient_email}</strong>.
              Do not reply directly to this email.
            </p>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>";

// ── 5. Send email ─────────────────────────────────────────────
$host         = $_SERVER['HTTP_HOST'];
$from_address = 'no-reply@' . $host;
$subject_line = '=?UTF-8?B?' . base64_encode(
    'New Feedback from ' . $name . ' - ' . date('d M Y')
) . '?=';

$eol      = "\r\n";
$headers  = "MIME-Version: 1.0{$eol}";
$headers .= "Content-Type: text/html; charset=UTF-8{$eol}";
$headers .= "From: Website Feedback <{$from_address}>{$eol}";
$headers .= "Reply-To: {$email}{$eol}";
$headers .= "X-Mailer: PHP/" . phpversion() . "{$eol}";
$headers .= "X-Priority: 1{$eol}";
$headers .= "Importance: High{$eol}";

$mail_sent = @mail(
    $recipient_email,
    $subject_line,
    $email_body,
    $headers,
    "-f {$from_address}"
);

if ($mail_sent) {
    error_log("[home_feedback] ✅ Email sent → {$recipient_email} | Name: {$name}");
} else {
    error_log("[home_feedback] ❌ mail() failed → {$recipient_email}");
}

// ── 6. Redirect back to home ──────────────────────────────────
echo "<script>
    alert('Message sent successfully! Thank you for your feedback.');
    window.location.href = 'home.php';
</script>";
exit;
?>