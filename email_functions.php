<?php
// email_functions.php - PHPMailer Manual Installation Version

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Manual include (NO Composer needed)
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

function sendEmail($to, $subject, $message, $isHTML = true) {
    $mail = new PHPMailer(true);
    
    try {
        // Enable verbose debug output (remove in production)
        $mail->SMTPDebug = 2; // 0 = off, 1 = client, 2 = client and server
        $mail->Debugoutput = function($str, $level) {
            error_log("PHPMailer Debug [$level]: $str");
        };
        
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'pesolagunalosbanos@gmail.com';
        $mail->Password   = 'qbjvwtkekmfvnali'; // App password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Disable SSL verification for localhost (ONLY for testing)
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Recipients
        $mail->setFrom('pesolagunalosbanos@gmail.com', 'WorkerHub Admin');
        $mail->addAddress($to);
        $mail->addReplyTo('pesolagunalosbanos@gmail.com', 'WorkerHub Support');
        
        // Content
        $mail->isHTML($isHTML);
        $mail->Subject = $subject;
        $mail->Body    = $message;
        $mail->AltBody = strip_tags($message);
        
        $mail->send();
        error_log("Email sent successfully to: $to");
        return true;
        
    } catch (Exception $e) {
        error_log("Email Error: {$mail->ErrorInfo}");
        error_log("Full Exception: " . $e->getMessage());
        return false;
    }
}

function getEmailTemplate($type, $data) {
    $baseStyle = "
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 20px; color: #666; font-size: 12px; }
            .success { color: #28a745; }
            .danger { color: #dc3545; }
            .info-box { background: white; padding: 15px; border-left: 4px solid #667eea; margin: 20px 0; }
        </style>
    ";
    
    switch($type) {
        case 'worker_approved':
            return "
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset='UTF-8'>
                    {$baseStyle}
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>🎉 Congratulations!</h1>
                        </div>
                        <div class='content'>
                            <h2 class='success'>Your Worker Application Has Been Approved!</h2>
                            <p>Dear <strong>{$data['name']}</strong>,</p>
                            <p>Great news! Your application as a worker on WorkerHub has been reviewed and <strong>approved</strong>.</p>
                            
                            <div class='info-box'>
                                <h3>What's Next?</h3>
                                <ul>
                                    <li>You can now log in to your worker account</li>
                                    <li>Complete your profile to attract more clients</li>
                                    <li>Start browsing available job opportunities</li>
                                    <li>Connect with clients in your area</li>
                                </ul>
                            </div>
                            
                            <p style='text-align: center;'>
                                <a href='http://localhost/capstone/login_worker.php' class='button'>Login to Your Account</a>
                            </p>
                            
                            <p><strong>Your Login Credentials:</strong></p>
                            <p>Username: <strong>{$data['username']}</strong><br>
                            Password: <em>Use the password you created during registration</em></p>
                            
                            <p>Welcome to the WorkerHub community! We're excited to have you on board.</p>
                            
                            <p>Best regards,<br>
                            <strong>The WorkerHub Team</strong></p>
                        </div>
                        <div class='footer'>
                            <p>© 2025 WorkerHub. All rights reserved.</p>
                            <p>If you have any questions, contact us at pesolagunalosbanos@gmail.com</p>
                        </div>
                    </div>
                </body>
                </html>
            ";
            
        case 'worker_rejected':
            return "
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset='UTF-8'>
                    {$baseStyle}
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>Application Status Update</h1>
                        </div>
                        <div class='content'>
                            <h2 class='danger'>Application Not Approved</h2>
                            <p>Dear <strong>{$data['name']}</strong>,</p>
                            <p>Thank you for your interest in joining WorkerHub as a worker.</p>
                            
                            <p>After careful review of your application, we regret to inform you that we are unable to approve your account at this time.</p>
                            
                            <div class='info-box'>
                                <h3>Possible Reasons:</h3>
                                <ul>
                                    <li>Incomplete or unclear documentation</li>
                                    <li>Missing required certifications</li>
                                    <li>Information verification issues</li>
                                    <li>Duplicate account detected</li>
                                </ul>
                            </div>
                            
                            <h3>What You Can Do:</h3>
                            <p>If you believe this was an error or would like to reapply with updated information, please contact our support team.</p>
                            
                            <p style='text-align: center;'>
                                <a href='mailto:pesolagunalosbanos@gmail.com' class='button'>Contact Support</a>
                            </p>
                            
                            <p>We appreciate your understanding and wish you the best in your future endeavors.</p>
                            
                            <p>Best regards,<br>
                            <strong>The WorkerHub Team</strong></p>
                        </div>
                        <div class='footer'>
                            <p>© 2025 WorkerHub. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";
            
        case 'client_approved':
            return "
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset='UTF-8'>
                    {$baseStyle}
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>🎉 Welcome to WorkerHub!</h1>
                        </div>
                        <div class='content'>
                            <h2 class='success'>Your Client Account Has Been Approved!</h2>
                            <p>Dear <strong>{$data['name']}</strong>,</p>
                            <p>Congratulations! Your client account has been successfully approved.</p>
                            
                            <div class='info-box'>
                                <h3>You Can Now:</h3>
                                <ul>
                                    <li>Post job requests and find skilled workers</li>
                                    <li>Browse verified worker profiles</li>
                                    <li>Communicate directly with workers</li>
                                    <li>Manage your bookings and payments</li>
                                    <li>Rate and review workers</li>
                                </ul>
                            </div>
                            
                            <p style='text-align: center;'>
                                <a href='http://localhost/capstone/login_client.php' class='button'>Login to Your Account</a>
                            </p>
                            
                            <p><strong>Your Login Credentials:</strong></p>
                            <p>Username: <strong>{$data['username']}</strong><br>
                            Password: <em>Use the password you created during registration</em></p>
                            
                            <p>Thank you for choosing WorkerHub. We're here to help you find the perfect workers for your needs!</p>
                            
                            <p>Best regards,<br>
                            <strong>The WorkerHub Team</strong></p>
                        </div>
                        <div class='footer'>
                            <p>© 2025 WorkerHub. All rights reserved.</p>
                            <p>Need help? Contact us at pesolagunalosbanos@gmail.com</p>
                        </div>
                    </div>
                </body>
                </html>
            ";
            
        case 'client_rejected':
            return "
                <!DOCTYPE html>
                <html>
                <head>
                    <meta charset='UTF-8'>
                    {$baseStyle}
                </head>
                <body>
                    <div class='container'>
                        <div class='header'>
                            <h1>Application Status Update</h1>
                        </div>
                        <div class='content'>
                            <h2 class='danger'>Application Not Approved</h2>
                            <p>Dear <strong>{$data['name']}</strong>,</p>
                            <p>Thank you for your interest in joining WorkerHub as a client.</p>
                            
                            <p>Unfortunately, we are unable to approve your account at this time.</p>
                            
                            <div class='info-box'>
                                <h3>Common Reasons for Rejection:</h3>
                                <ul>
                                    <li>Incomplete verification documents</li>
                                    <li>Unclear or invalid ID photos</li>
                                    <li>Missing required clearances</li>
                                    <li>Information mismatch</li>
                                </ul>
                            </div>
                            
                            <h3>Need Assistance?</h3>
                            <p>If you'd like to discuss this decision or reapply with corrected information, please reach out to our support team.</p>
                            
                            <p style='text-align: center;'>
                                <a href='mailto:pesolagunalosbanos@gmail.com' class='button'>Contact Support</a>
                            </p>
                            
                            <p>We apologize for any inconvenience and appreciate your understanding.</p>
                            
                            <p>Best regards,<br>
                            <strong>The WorkerHub Team</strong></p>
                        </div>
                        <div class='footer'>
                            <p>© 2025 WorkerHub. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";
            
        default:
            return "";
    }
}
?>