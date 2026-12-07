<?php

require_once __DIR__ . '/env_loader.php';

function configure_hustle_smtp(\PHPMailer\PHPMailer\PHPMailer $mailer)
{
    $required = ['SMTP_HOST', 'SMTP_PORT', 'SMTP_ENCRYPTION', 'SMTP_FROM_EMAIL', 'SMTP_AUTH'];

    foreach ($required as $key) {
        if (!isset($_ENV[$key]) || trim($_ENV[$key]) === '') {
            smtp_configuration_error($mailer, "Missing required environment variable: {$key}");
        }
    }

    $port = filter_var($_ENV['SMTP_PORT'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]);

    if ($port === false) {
        smtp_configuration_error($mailer, 'SMTP_PORT must be a valid port number.');
    }

    $smtp_auth = filter_var($_ENV['SMTP_AUTH'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    if ($smtp_auth === null) {
        smtp_configuration_error($mailer, 'SMTP_AUTH must be true or false.');
    }

    if ($smtp_auth) {
        foreach (['SMTP_USERNAME', 'SMTP_PASSWORD'] as $key) {
            if (!isset($_ENV[$key]) || trim($_ENV[$key]) === '') {
                smtp_configuration_error($mailer, "Missing required environment variable: {$key}");
            }
        }
    }

    $mailer->isSMTP();
    $mailer->Host = $_ENV['SMTP_HOST'];
    $mailer->SMTPAuth = $smtp_auth;
    $mailer->Username = $_ENV['SMTP_USERNAME'] ?? '';
    $mailer->Password = $_ENV['SMTP_PASSWORD'] ?? '';
    $mailer->SMTPSecure = $_ENV['SMTP_ENCRYPTION'];
    $mailer->Port = $port;
}

function smtp_configuration_error(\PHPMailer\PHPMailer\PHPMailer $mailer, $message)
{
    $mailer->ErrorInfo = $message;
    throw new \PHPMailer\PHPMailer\Exception($message);
}
