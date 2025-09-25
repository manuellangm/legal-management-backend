<?php
class Template
{
    // Generate a simple HTML email template
    public static function resetPassword($name, $resetLink)
    {
        return "
        <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
                    .container { background-color: #fff; padding: 20px; border-radius: 8px; }
                    a.button { background-color: #007bff; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <h2>Hello {$name},</h2>
                    <p>You requested to reset your password. Click the button below to reset it:</p>
                    <p><a href='{$resetLink}' class='button'>Reset Password</a></p>
                    <p>This link will expire in 1 hour.</p>
                    <p>If you didn't request this, please ignore this email.</p>
                </div>
            </body>
        </html>
        ";
    }

    public static function verificationCode($name, $code)
    {
        return "
        <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
                    .container { background-color: #fff; padding: 20px; border-radius: 8px; }
                    .code { font-size: 24px; font-weight: bold; background-color: #eee; padding: 10px; display: inline-block; border-radius: 5px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <h2>Hello {$name},</h2>
                    <p>Your verification code is:</p>
                    <p class='code'>{$code}</p>
                    <p>Please enter this code to verify your account.</p>
                </div>
            </body>
        </html>
        ";
    }
}
