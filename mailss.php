<?php

require_once __DIR__ . '/admin/system/env.php';

function iciuk_h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function iciuk_mail_redirect(string $alertMessage, string $path): void
{
    $safeMsg = json_encode($alertMessage, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    $safePath = json_encode($path, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    echo '<script>alert(' . $safeMsg . '); window.location.href=' . $safePath . ';</script>';
    exit();
}

if (!isset($_POST['contact'])) {
    exit();
}

$name = trim((string) ($_POST['name'] ?? ''));
$email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
$phone = trim((string) ($_POST['phone'] ?? ''));
$mobile = trim((string) ($_POST['mobile'] ?? ''));
$requirement = trim((string) ($_POST['requirment'] ?? ''));
$employees = trim((string) ($_POST['numberofemployees'] ?? ''));
$query = trim((string) ($_POST['query'] ?? ''));
$responseKey = trim((string) ($_POST['g-recaptcha-response'] ?? ''));

if ($name === '' || $email === false || $responseKey === '') {
    iciuk_mail_redirect('Verification Failed', 'contact_us.php');
}

$secretKey = env('RECAPTCHA_SECRET_KEY', '');
$verifyUrl = 'https://www.google.com/recaptcha/api/siteverify?' . http_build_query([
    'secret' => $secretKey,
    'response' => $responseKey,
]);
$context = stream_context_create(['http' => ['timeout' => 15]]);
$rawResponse = @file_get_contents($verifyUrl, false, $context);
$response = $rawResponse ? json_decode($rawResponse) : null;

if (!$response || empty($response->success)) {
    iciuk_mail_redirect('Verification Failed', 'contact_us.php');
}

$subject = 'Contact Us';
$toEmail = env('MAIL_TO', 'webdesignfivedesign@gmail.com');
$fromEmail = env('MAIL_FROM', 'noreply@ici-uk.com');

$mailheader = "MIME-Version: 1.0\r\n";
$mailheader .= "Content-type:text/html;charset=UTF-8\r\n";
$mailheader .= 'From: ' . $fromEmail . "\r\n";
$mailheader .= 'Reply-To: ' . $email . "\r\n";

$body = '';
$body .= 'Name :- ' . iciuk_h($name) . '<br>';
$body .= 'Contact Person :- ' . iciuk_h($phone) . '<br>';
$body .= 'Email :- ' . iciuk_h((string) $email) . '<br>';
$body .= 'Mobile No. :- ' . iciuk_h($mobile) . '<br>';
$body .= 'Describe your requirement :- ' . iciuk_h($requirement) . '<br>';
$body .= 'Number of Employees :- ' . iciuk_h($employees) . '<br>';
$body .= 'Query :- ' . iciuk_h($query) . '<br>';

if (mail($toEmail, $subject, $body, $mailheader)) {
    iciuk_mail_redirect('Thank you ' . $name . ' your message was sent', 'contact_us.php');
}

iciuk_mail_redirect('Mail Not send', 'contact_us.php');