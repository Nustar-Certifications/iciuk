<?php

require_once __DIR__ . '/admin/system/env.php';
require_once __DIR__ . '/admin/system/db.php';
require_once __DIR__ . '/admin/includes/contact_enquiry_helpers.php';

function iciuk_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function iciuk_contact_redirect(string $status, array $extra = []): void
{
    $params = array_merge(['contact_status' => $status], $extra);
    $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    header('Location: contact_us.php?' . $query);
    exit();
}

if (!isset($_POST['contact'])) {
    exit();
}

$name = trim((string) ($_POST['name'] ?? ''));
$emailRaw = trim((string) ($_POST['email'] ?? ''));
$email = $emailRaw !== '' ? filter_var($emailRaw, FILTER_VALIDATE_EMAIL) : false;
$phone = trim((string) ($_POST['phone'] ?? ''));
$mobile = trim((string) ($_POST['mobile'] ?? ''));
$requirement = trim((string) ($_POST['requirment'] ?? ''));
$query = trim((string) ($_POST['query'] ?? ''));

if ($name === '' || $email === false) {
    iciuk_contact_redirect('error', ['reason' => 'required']);
}

$savedId = contact_enquiry_insert($con, [
    'name' => $name,
    'mobile' => $mobile,
    'email' => ($email !== false && $email !== '') ? (string) $email : '',
    'requirement' => $requirement,
    'message' => contact_enquiry_build_message($phone, '', $query),
]);

if ($savedId === false) {
    iciuk_contact_redirect('error', ['reason' => 'save']);
}

$subject = 'ICI UK — New contact enquiry';
$toEmail = env('MAIL_TO', 'webdesignfivedesign@gmail.com');
$fromEmail = env('MAIL_FROM', 'noreply@ici-uk.com');

$mailheader = "MIME-Version: 1.0\r\n";
$mailheader .= "Content-type:text/html;charset=UTF-8\r\n";
$mailheader .= 'From: ICI UK Enquiries <' . $fromEmail . ">\r\n";
$mailheader .= 'Reply-To: ' . $email . "\r\n";

$body = '<h2 style="color:#0d2d8c;margin:0 0 1rem;">New enquiry from contact form</h2>';
$body .= '<p><strong>Company / name:</strong> ' . iciuk_h($name) . '</p>';
$body .= '<p><strong>Contact person:</strong> ' . iciuk_h($phone !== '' ? $phone : '—') . '</p>';
$body .= '<p><strong>Email:</strong> ' . iciuk_h((string) $email) . '</p>';
$body .= '<p><strong>Mobile:</strong> ' . iciuk_h($mobile !== '' ? $mobile : '—') . '</p>';
$body .= '<p><strong>Certification / service:</strong> ' . iciuk_h($requirement !== '' ? $requirement : '—') . '</p>';
$body .= '<p><strong>Query:</strong><br>' . nl2br(iciuk_h($query !== '' ? $query : '—')) . '</p>';

@mail($toEmail, $subject, $body, $mailheader);

iciuk_contact_redirect('success', ['name' => $name]);