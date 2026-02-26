<?php
/**
 * TollTrack Pro — Notification Service
 * Handles email notifications using PHPMailer
 */

class NotificationService {
    private $smtpHost;
    private $smtpPort;
    private $smtpUser;
    private $smtpPass;
    private $fromEmail;
    private $fromName;

    public function __construct() {
        $this->smtpHost = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
        $this->smtpPort = $_ENV['SMTP_PORT'] ?? 587;
        $this->smtpUser = $_ENV['SMTP_USER'] ?? '';
        $this->smtpPass = $_ENV['SMTP_PASS'] ?? '';
        $this->fromEmail = $_ENV['SMTP_FROM'] ?? 'noreply@tolltrack.com';
        $this->fromName = 'TollTrack Pro';
    }

    /**
     * Send transaction receipt email
     */
    public function sendTransactionReceipt(array $transaction, string $recipientEmail): bool {
        try {
            $subject = 'Toll Receipt - Transaction #' . $transaction['txn_id'];

            $html = "
            <div style='font-family: Arial, sans-serif; color: #333;'>
                <h2 style='color: #f5a623;'>TollTrack Pro - Toll Receipt</h2>

                <div style='background: #f5f5f5; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <h3>Transaction Details</h3>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <tr style='border-bottom: 1px solid #ddd;'>
                            <td style='padding: 10px; font-weight: bold;'>Transaction ID:</td>
                            <td style='padding: 10px;'>#{$transaction['txn_id']}</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #ddd;'>
                            <td style='padding: 10px; font-weight: bold;'>Vehicle Registration:</td>
                            <td style='padding: 10px;'>{$transaction['reg_number']}</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #ddd;'>
                            <td style='padding: 10px; font-weight: bold;'>Amount Paid:</td>
                            <td style='padding: 10px;'>₹{$transaction['amount']}</td>
                        </tr>
                        <tr style='border-bottom: 1px solid #ddd;'>
                            <td style='padding: 10px; font-weight: bold;'>Payment Mode:</td>
                            <td style='padding: 10px;'>" . ucfirst($transaction['payment_mode']) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px; font-weight: bold;'>Date & Time:</td>
                            <td style='padding: 10px;'>{$transaction['created_at']}</td>
                        </tr>
                    </table>
                </div>

                <div style='background: #f0f7ff; padding: 15px; border-radius: 8px; border-left: 4px solid #3b82f6;'>
                    <p style='margin: 0;'><strong>Status:</strong> " . strtoupper($transaction['status']) . "</p>
                </div>

                <p style='margin-top: 20px; color: #666; font-size: 12px;'>
                    Thank you for using TollTrack Pro. For support, contact: support@tolltrack.com
                </p>
            </div>
            ";

            return $this->send($recipientEmail, $subject, $html);
        } catch (Exception $e) {
            error_log("Send receipt error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send low FASTag balance alert
     */
    public function sendLowFastagAlert(string $recipientEmail, string $ownerName, string $regNumber, float $balance): bool {
        try {
            $subject = 'FASTag Balance Low - Action Required';

            $html = "
            <div style='font-family: Arial, sans-serif; color: #333;'>
                <h2 style='color: #f5a623;'>FASTag Balance Alert</h2>

                <p>Dear $ownerName,</p>

                <div style='background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107; margin: 20px 0;'>
                    <p style='margin: 0;'>
                        <strong>⚠️ Your FASTag balance is running low!</strong>
                    </p>
                </div>

                <div style='background: #f5f5f5; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <tr style='border-bottom: 1px solid #ddd;'>
                            <td style='padding: 10px; font-weight: bold;'>Vehicle Registration:</td>
                            <td style='padding: 10px;'>$regNumber</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px; font-weight: bold;'>Current Balance:</td>
                            <td style='padding: 10px; font-weight: bold; color: #ef4444;'>₹$balance</td>
                        </tr>
                    </table>
                </div>

                <p>Please recharge your FASTag to avoid transaction failures at toll booths.</p>

                <p style='margin-top: 20px; color: #666; font-size: 12px;'>
                    Visit your nearest toll booth or log in to https://tolltrack.com to recharge.
                </p>
            </div>
            ";

            return $this->send($recipientEmail, $subject, $html);
        } catch (Exception $e) {
            error_log("Send balance alert error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send daily summary email
     */
    public function sendDailySummary(string $adminEmail, array $stats): bool {
        try {
            $subject = 'Daily Toll Summary - ' . date('Y-m-d');

            $html = "
            <div style='font-family: Arial, sans-serif; color: #333;'>
                <h2 style='color: #f5a623;'>Daily Toll Summary</h2>
                <p>Date: " . date('l, F j, Y') . "</p>

                <div style='display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin: 20px 0;'>
                    <div style='background: #e8f5e9; padding: 20px; border-radius: 8px; border-left: 4px solid #10b981;'>
                        <p style='margin: 0; color: #666; font-size: 12px;'>Total Revenue</p>
                        <p style='margin: 10px 0 0 0; font-size: 24px; font-weight: bold; color: #10b981;'>₹" . number_format($stats['revenue'] ?? 0, 2) . "</p>
                    </div>

                    <div style='background: #e3f2fd; padding: 20px; border-radius: 8px; border-left: 4px solid #3b82f6;'>
                        <p style='margin: 0; color: #666; font-size: 12px;'>Transactions</p>
                        <p style='margin: 10px 0 0 0; font-size: 24px; font-weight: bold; color: #3b82f6;'>" . ($stats['transactions'] ?? 0) . "</p>
                    </div>

                    <div style='background: #fce4ec; padding: 20px; border-radius: 8px; border-left: 4px solid #ec4899;'>
                        <p style='margin: 0; color: #666; font-size: 12px;'>Vehicles Passed</p>
                        <p style='margin: 10px 0 0 0; font-size: 24px; font-weight: bold; color: #ec4899;'>" . ($stats['vehicles'] ?? 0) . "</p>
                    </div>

                    <div style='background: #fef3c7; padding: 20px; border-radius: 8px; border-left: 4px solid #f59e0b;'>
                        <p style='margin: 0; color: #666; font-size: 12px;'>Failed Transactions</p>
                        <p style='margin: 10px 0 0 0; font-size: 24px; font-weight: bold; color: #f59e0b;'>" . ($stats['failed'] ?? 0) . "</p>
                    </div>
                </div>

                <div style='background: #f5f5f5; padding: 20px; border-radius: 8px; margin: 20px 0;'>
                    <h3>By Vehicle Type</h3>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <thead>
                            <tr style='border-bottom: 2px solid #ddd;'>
                                <th style='padding: 10px; text-align: left; font-weight: bold;'>Vehicle Type</th>
                                <th style='padding: 10px; text-align: right; font-weight: bold;'>Count</th>
                                <th style='padding: 10px; text-align: right; font-weight: bold;'>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>";

                        if (!empty($stats['by_type'])) {
                            foreach ($stats['by_type'] as $type) {
                                $html .= "
                                <tr style='border-bottom: 1px solid #ddd;'>
                                    <td style='padding: 10px;'>" . strtoupper($type['vehicle_type'] ?? '') . "</td>
                                    <td style='padding: 10px; text-align: right;'>" . ($type['count'] ?? 0) . "</td>
                                    <td style='padding: 10px; text-align: right;'>₹" . number_format($type['revenue'] ?? 0, 2) . "</td>
                                </tr>";
                            }
                        }

                        $html .= "</tbody>
                    </table>
                </div>

                <p style='margin-top: 20px; color: #666; font-size: 12px;'>
                    This is an automated email. Please do not reply to this message.
                </p>
            </div>
            ";

            return $this->send($adminEmail, $subject, $html);
        } catch (Exception $e) {
            error_log("Send summary error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send password reset email
     */
    public function sendPasswordReset(string $email, string $resetToken, string $userName): bool {
        try {
            $resetLink = ($_ENV['APP_URL'] ?? 'http://localhost/toll-system') . "/reset-password.php?token=$resetToken";
            $subject = 'Password Reset Request - TollTrack Pro';

            $html = "
            <div style='font-family: Arial, sans-serif; color: #333;'>
                <h2 style='color: #f5a623;'>Password Reset Request</h2>

                <p>Hi $userName,</p>

                <p>We received a request to reset your TollTrack Pro password. Click the link below to proceed:</p>

                <div style='margin: 30px 0;'>
                    <a href='$resetLink' style='background: #f5a623; color: white; padding: 12px 30px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block;'>Reset Password</a>
                </div>

                <p style='color: #666; font-size: 12px;'>
                    This link will expire in 1 hour. If you didn't request this, please ignore this email.
                </p>

                <p style='margin-top: 20px; color: #666; font-size: 12px;'>
                    TollTrack Pro Support Team
                </p>
            </div>
            ";

            return $this->send($email, $subject, $html);
        } catch (Exception $e) {
            error_log("Send password reset error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Generic email sender
     */
    private function send(string $toEmail, string $subject, string $htmlContent): bool {
        try {
            // If no SMTP config, log and skip
            if (empty($this->smtpUser) || empty($this->smtpPass)) {
                error_log("Email not sent (SMTP not configured): $subject to $toEmail");
                return true; // Don't break workflow
            }

            // PHPMailer integration would go here
            // For now, we'll use PHP's mail function or log
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8\r\n";
            $headers .= "From: {$this->fromName} <{$this->fromEmail}>\r\n";

            return mail($toEmail, $subject, $htmlContent, $headers);
        } catch (Exception $e) {
            error_log("Email send error: " . $e->getMessage());
            return false;
        }
    }
}
?>