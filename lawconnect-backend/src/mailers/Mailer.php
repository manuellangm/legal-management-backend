<?php
require_once __DIR__ . '/../config/vendor/autoload.php'; // PHPMailer
require_once __DIR__ . '/Template.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Mailer
{
    private $mail;

    public function __construct()
    {
        $this->mail = new PHPMailer(true);

        try {
            //Server settings
            $this->mail->isSMTP();
            $this->mail->Host       = $_ENV['MAIL_HOST'];
            $this->mail->SMTPAuth   = true;
            $this->mail->Username   = $_ENV['MAIL_USERNAME'];
            $this->mail->Password   = $_ENV['MAIL_PASSWORD'];
            $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mail->Port       = $_ENV['MAIL_PORT'];

            $this->mail->setFrom($_ENV['MAIL_FROM_ADDRESS'], $_ENV['MAIL_FROM_NAME']);
        } catch (Exception $e) {
            echo "Mailer Error: " . $e->getMessage();
        }
    }

    public function send($toEmail, $toName, $subject, $body)
    {
        try {
            $this->mail->addAddress($toEmail, $toName);
            $this->mail->isHTML(true);
            $this->mail->Subject = $subject;
            $this->mail->Body    = $body;

            $this->mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Mail could not be sent. Error: {$this->mail->ErrorInfo}");
            return false;
        }
    }

    // Convenience methods
    public function sendResetPassword($toEmail, $toName, $resetLink)
    {
        $subject = "Password Reset Request";
        $body = Template::resetPassword($toName, $resetLink);
        return $this->send($toEmail, $toName, $subject, $body);
    }

    public function sendVerificationCode($toEmail, $toName, $code)
    {
        $subject = "Verification Code";
        $body = Template::verificationCode($toName, $code);
        return $this->send($toEmail, $toName, $subject, $body);
    }
}
