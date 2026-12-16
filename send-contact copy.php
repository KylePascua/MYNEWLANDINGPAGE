<?php
require_once __DIR__ . '/Mail/mailer.php';

header('Content-Type: text/plain; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$name    = trim($_POST['name'] ?? '');
$email   = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$subject = trim($_POST['subject'] ?? '') ?: 'New message';
$message = trim($_POST['message'] ?? '');

if (!$name || !$email || !$message) {
    http_response_code(400);
    exit('Please fill in your name, a valid email, and a message.');
}

$safeName    = htmlspecialchars($name);
$safeEmail   = htmlspecialchars($email);
$safeSubject = htmlspecialchars($subject);
$safeMessage = nl2br(htmlspecialchars($message));

$html = "<p><strong>Name:</strong> $safeName<br>
         <strong>From Email:</strong> $safeEmail<br>
         <strong>Subject:</strong> $safeSubject</p>
         <p>$safeMessage</p>";

$text = "Name: $name\nFrom Email: $email\nSubject: $subject\n\n$message";

$sent = cso_send_mail(
    'garitnorte00@gmail.com',     // SK inbox that receives messages
    'SK Garit Norte',
    '[SK Website] ' . $subject,
    $html,
    $text
);

if ($sent) {
    echo 'Thank you! Your message has been sent.';
} else {
    http_response_code(500);
    echo 'Sorry, the message could not be sent. Please try again later.';
}