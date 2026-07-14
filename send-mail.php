<?php
/**
 * send-mail.php
 * Handles the enquiry form submission from index.html and sends it via PHPMailer.
 *
 * Setup:
 * 1. Place the PHPMailer library in ./phpmailer/  (src/PHPMailer.php, src/SMTP.php, src/Exception.php)
 *    Download: https://github.com/PHPMailer/PHPMailer  (use the /src folder)
 * 2. Fill in your SMTP credentials below.
 * 3. Update $toEmail to the address that should receive enquiries.
 */

require 'phpmailer/src/Exception.php';
require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: text/html; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html');
    exit;
}

// ---- Collect & sanitize form fields ----
function clean($value) {
    return htmlspecialchars(trim($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$name    = clean($_POST['name']    ?? '');
$phone   = clean($_POST['phone']   ?? '');
$email   = clean($_POST['email']   ?? '');
$city    = clean($_POST['city']    ?? '');
$service = clean($_POST['service'] ?? '');
$message = clean($_POST['message'] ?? '');

// ---- Basic validation ----
$errors = [];
if ($name === '')  $errors[] = 'Name is required.';
if ($phone === '') $errors[] = 'Phone number is required.';
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
if ($city === '')  $errors[] = 'City is required.';
if ($service === '') $errors[] = 'Please select a service.';

if (!empty($errors)) {
    http_response_code(422);
    echo '<h2>There was a problem with your submission</h2><ul>';
    foreach ($errors as $e) echo '<li>' . $e . '</li>';
    echo '</ul><p><a href="index.html">Go back</a></p>';
    exit;
}

// =====================================================
// CONFIGURE THESE BEFORE GOING LIVE
// =====================================================
$smtpHost     = 'smtp.gmail.com';       // e.g. smtp.gmail.com / smtp.hostinger.com
$smtpUser     = 'careservicet@gmail.com';    // SMTP login username
$smtpPass     = 'cvlj orsl hxrr sqyv';        // SMTP login password
$smtpPort     = 587;                         // 587 (TLS) or 465 (SSL)
$smtpSecure   = PHPMailer::ENCRYPTION_STARTTLS;

$fromEmail    = 'careservicet@gmail.com';    // Must usually match/authorize with your SMTP account
$fromName     = 'The Baby Care Services';
$toEmail      = 'careservicet@gmail.com'; // Where enquiries should land
$toName       = 'Tiny Steps Care Team';
// =====================================================

$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->isSMTP();
    $mail->Host       = $smtpHost;
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtpUser;
    $mail->Password   = $smtpPass;
    $mail->SMTPSecure = $smtpSecure;
    $mail->Port       = $smtpPort;

    // Recipients
    $mail->setFrom($fromEmail, $fromName);
    $mail->addAddress($toEmail, $toName);
    $mail->addReplyTo($email, $name);

    // Content
    $mail->isHTML(true);
    $mail->Subject = 'New Enquiry: ' . $service . ' - ' . $name;
    $mail->Body    = "
        <h2>New Website Enquiry</h2>
        <table cellpadding='6' cellspacing='0' border='0'>
            <tr><td><strong>Name:</strong></td><td>{$name}</td></tr>
            <tr><td><strong>Phone:</strong></td><td>{$phone}</td></tr>
            <tr><td><strong>Email:</strong></td><td>{$email}</td></tr>
            <tr><td><strong>City:</strong></td><td>{$city}</td></tr>
            <tr><td><strong>Service Required:</strong></td><td>{$service}</td></tr>
            <tr><td><strong>Message:</strong></td><td>" . nl2br($message ?: '-') . "</td></tr>
        </table>
    ";
    $mail->AltBody = "New Enquiry\nName: {$name}\nPhone: {$phone}\nEmail: {$email}\nCity: {$city}\nService: {$service}\nMessage: {$message}";

    $mail->send();

    header('Location: thank-you.html');
    exit;

} catch (Exception $e) {
    http_response_code(500);
    echo '<h2>Sorry, your enquiry could not be sent.</h2>';
    echo '<p>Mailer Error: ' . $mail->ErrorInfo . '</p>';
    echo '<p><a href="index.html">Go back and try again</a></p>';
}