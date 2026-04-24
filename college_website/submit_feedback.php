<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
date_default_timezone_set('Asia/Kolkata');

include 'includes/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit;
}

if (empty($_POST['section_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Section ID missing.']);
    exit;
}

$section_id = (int) $_POST['section_id'];
$ip_address = $_SERVER['REMOTE_ADDR'] ?? '';

// ── Get form_title + recipient_email using bind_result ────────
$form_title      = '';
$recipient_email = '';

$q = $conn->prepare(
    "SELECT form_title, recipient_email
     FROM section_feedback_form
     WHERE page_section_id = ?
       AND (is_deleted = 0 OR is_deleted IS NULL)
     LIMIT 1"
);
if ($q) {
    $q->bind_param("i", $section_id);
    $q->execute();
    $q->bind_result($db_form_title, $db_recipient_email);
    if ($q->fetch()) {
        $form_title      = trim($db_form_title      ?? '');
        $recipient_email = trim($db_recipient_email ?? '');
    }
    $q->close();
}

if (empty($recipient_email)) {
    $domain          = preg_replace('/^www\./i', '', $_SERVER['SERVER_NAME'] ?? 'localhost');
    $recipient_email = 'admin@' . $domain;
    error_log("[submit_feedback] ⚠️ No recipient_email for section_id={$section_id}. Using: {$recipient_email}");
}

// ── Get category names using bind_result ──────────────────────
$category_ids = [];
foreach ($_POST as $key => $val) {
    if (strpos($key, 'field_') === 0) {
        $cid = (int) str_replace('field_', '', $key);
        if ($cid > 0) $category_ids[] = $cid;
    }
}

$category_map = [];
if (!empty($category_ids)) {
    $placeholders = implode(',', array_fill(0, count($category_ids), '?'));
    $types        = str_repeat('i', count($category_ids));
    $cs = $conn->prepare(
        "SELECT id, category_name FROM grievance_categories WHERE id IN ($placeholders)"
    );
    if ($cs) {
        $cs->bind_param($types, ...$category_ids);
        $cs->execute();
        $cs->bind_result($cat_id_res, $cat_name_res);
        while ($cs->fetch()) {
            $category_map[(int)$cat_id_res] = $cat_name_res;
        }
        $cs->close();
    }
}

// ── Build display pairs ───────────────────────────────────────
$display_pairs = [];
$has_value     = false;

foreach ($_POST as $key => $value) {
    if ($key === 'section_id') continue;

    $value = trim((string) $value);

    if (strpos($key, 'field_') === 0) {
        $cid   = (int) str_replace('field_', '', $key);
        $label = $category_map[$cid] ?? ucwords(str_replace('_', ' ', $key));
    } else {
        $label = ucwords(str_replace('_', ' ', $key));
    }

    if (stripos($label, 'email') !== false && !empty($value)) {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
            exit;
        }
    }

    $display_pairs[] = [
        'label' => htmlspecialchars($label, ENT_QUOTES, 'UTF-8'),
        'value' => htmlspecialchars($value, ENT_QUOTES, 'UTF-8'),
    ];

    if (!empty($value)) $has_value = true;
}

if (!$has_value) {
    echo json_encode(['status' => 'error', 'message' => 'Please fill in the form before submitting.']);
    exit;
}

// ── Save to feedback_submissions ──────────────────────────────
// Columns: id, section_id, form_title, submission_data, submission_date, ip_address
$raw_data = json_encode($_POST);

$stmt = $conn->prepare(
    "INSERT INTO feedback_submissions (section_id, form_title, submission_data, ip_address)
     VALUES (?, ?, ?, ?)"
);

if (!$stmt) {
    error_log("[submit_feedback] ❌ DB prepare failed: " . $conn->error);
    echo json_encode(['status' => 'error', 'message' => 'Database error. Please try again.']);
    exit;
}

$stmt->bind_param("isss", $section_id, $form_title, $raw_data, $ip_address);

if (!$stmt->execute()) {
    error_log("[submit_feedback] ❌ DB insert failed: " . $stmt->error);
    echo json_encode(['status' => 'error', 'message' => 'Could not save submission. Please try again.']);
    exit;
}

$stmt->close();
error_log("[submit_feedback] ✅ Saved to DB | Section: {$section_id} | Form: {$form_title}");

// ── Build email table ─────────────────────────────────────────
$table_rows = '';
foreach ($display_pairs as $i => $pair) {
    $bg = ($i % 2 === 0) ? '#f4f8fc' : '#ffffff';
    $table_rows .= "
    <tr style='background-color:{$bg};'>
      <td style='padding:9px 14px;font-weight:600;color:#023059;
                 border-bottom:1px solid #dde4ed;vertical-align:top;
                 white-space:nowrap;width:30%;'>{$pair['label']}</td>
      <td style='padding:9px 14px;color:#333;border-bottom:1px solid #dde4ed;'>
        " . nl2br($pair['value']) . "
      </td>
    </tr>";
}

$table_html = "
<table border='1' cellpadding='0' cellspacing='0'
  style='border-collapse:collapse;width:100%;font-family:Arial,sans-serif;font-size:14px;'>
  <thead>
    <tr style='background-color:#023059;color:#ffffff;'>
      <th style='text-align:left;padding:10px 14px;width:30%;'>Field</th>
      <th style='text-align:left;padding:10px 14px;'>Response</th>
    </tr>
  </thead>
  <tbody>{$table_rows}</tbody>
</table>";

$submission_time = date('d M Y, h:i A');
$form_title_safe = htmlspecialchars($form_title, ENT_QUOTES, 'UTF-8');

$email_body = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='margin:0;padding:0;background:#f0f4f8;font-family:Arial,sans-serif;'>
  <table width='100%' cellpadding='0' cellspacing='0' style='background:#f0f4f8;padding:30px 0;'>
    <tr><td align='center'>
      <table width='620' cellpadding='0' cellspacing='0'
             style='background:#fff;border-radius:8px;border:1px solid #d0d9e4;overflow:hidden;'>
        <tr>
          <td style='background:#023059;padding:22px 28px;'>
            <h2 style='color:#fff;margin:0;font-size:20px;'>&#128203; New Feedback Submission</h2>
            <p style='color:#a0bcd8;margin:4px 0 0;font-size:15px;font-weight:600;'>{$form_title_safe}</p>
            <p style='color:#a0bcd8;margin:4px 0 0;font-size:13px;'>
              Received on {$submission_time} (IST) &nbsp;&middot;&nbsp; Section ID: {$section_id}
            </p>
          </td>
        </tr>
        <tr>
          <td style='padding:24px 28px;'>
            <p style='margin:0 0 16px;color:#444;font-size:14px;'>
              A visitor submitted the <strong>{$form_title_safe}</strong> form. Details below:
            </p>
            {$table_html}
            <p style='margin:20px 0 0;font-size:12px;color:#999;
                      border-top:1px solid #eee;padding-top:14px;'>
              Sent to <strong>{$recipient_email}</strong> as set in your admin panel.
              Do not reply directly to this email.
            </p>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>";

// ── Send email ────────────────────────────────────────────────
$domain       = preg_replace('/^www\./i', '', $_SERVER['SERVER_NAME'] ?? 'localhost');
$from_address = 'no-reply@' . $domain;
$from_name    = 'Website Feedback';
$subject_line = '=?UTF-8?B?' . base64_encode(
    'New Feedback: ' . ($form_title ?: 'Submission') . ' - ' . date('d M Y')
) . '?=';

$eol      = "\r\n";
$headers  = "MIME-Version: 1.0{$eol}";
$headers .= "Content-Type: text/html; charset=UTF-8{$eol}";
$headers .= "From: {$from_name} <{$from_address}>{$eol}";
$headers .= "Reply-To: {$recipient_email}{$eol}";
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
    error_log("[submit_feedback] ✅ Email sent → {$recipient_email} | Form: {$form_title}");
} else {
    error_log("[submit_feedback] ❌ mail() failed → To:{$recipient_email} | From:{$from_address}");
}

echo json_encode([
    'status'  => 'success',
    'message' => 'Your feedback has been submitted successfully.',
]);
exit;
?>