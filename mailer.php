<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

function send_registration_email($toEmail, $name)
{
    $mail = new PHPMailer(true);
    $mail->SMTPDebug = 0; // Disable debug output
    $mail->Debugoutput = 'html'; // Output debug as HTML

    try {
        $mail->isSMTP();

        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        // YOUR GMAIL
        $mail->Username = 'lesyeuxerica@gmail.com';

        // GOOGLE APP PASSWORD
        $mail->Password = 'mnwfhvmmxgxeiopf';

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('lesyeuxerica@gmail.com', 'KindleStore');
        $mail->addAddress($toEmail, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Welcome to KindleStore';

        $mail->Body = "
            <h2>Welcome to KindleStore</h2>
            <p>Hello {$name},</p>
            <p>Your account has been successfully created.</p>
            <p>Thank you for registering with KindleStore.</p>
        ";

        if ($mail->send()) {
            return true;
        }

    } catch (Exception $e) {
        die ("Mailer Error: {$mail->ErrorInfo}");
    }
}

function send_order_email($toEmail, $name, $orderId, $totalAmount)
{
    $mail = new PHPMailer(true);
    $mail->SMTPDebug = 0; // Disable debug output
    $mail->Debugoutput = 'html'; // Output debug as HTML

    try {
        $mail->isSMTP();

        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        // YOUR GMAIL
        $mail->Username = 'lesyeuxerica@gmail.com';

        // GOOGLE APP PASSWORD
        $mail->Password = 'mnwfhvmmxgxeiopf';

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('lesyeuxerica@gmail.com', 'KindleStore');
        $mail->addAddress($toEmail, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Order Confirmation';

        $mail->Body = "
            <h2>Order Confirmation</h2>
            <p>Hello {$name},</p>
            <p>Your order has been placed successfully.</p>
            <p>Order ID: {$orderId}</p>
            <p>Total Amount: \${$totalAmount}</p>
            <p>Thank you for shopping with KindleStore!</p>
        ";

        if ($mail->send()) {
            return true;
        }
        
    } catch (Exception $e) {
        die ("Mailer Error: {$mail->ErrorInfo}");
    }
}