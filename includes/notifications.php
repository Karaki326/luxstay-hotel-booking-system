<?php
$_autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($_autoload)) {
    require_once $_autoload;
}

function send_notification(PDO $pdo, int $user_id, string $title, string $message): bool
{
    $stmt = $pdo->prepare(
        'INSERT INTO notifications (user_id, title, message, is_read, created_at)
         VALUES (:user_id, :title, :message, 0, NOW())'
    );
    $stmt->execute([
        ':user_id' => $user_id,
        ':title' => $title,
        ':message' => $message,
    ]);

    try {
        $userStmt = $pdo->prepare('SELECT email, name FROM users WHERE id = :id LIMIT 1');
        $userStmt->execute([':id' => $user_id]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        if ($user && !empty($user['email']) && class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;

            $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
            $mail->addAddress($user['email'], $user['name']);

            $mail->isHTML(true);
            $mail->Subject = $title;
            $mail->Body = '
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 0; }
  .container { max-width: 600px; margin: 30px auto; background: #ffffff; border-radius: 8px; overflow: hidden; }
  .header { background: #1a1a2e; padding: 24px 32px; }
  .header h1 { color: #c9a96e; margin: 0; font-size: 24px; }
  .body { padding: 32px; color: #333; line-height: 1.6; }
  .footer { background: #f4f4f4; padding: 16px 32px; text-align: center; font-size: 12px; color: #888; }
</style>
</head>
<body>
  <div class="container">
    <div class="header"><h1>LuxStay Hotel</h1></div>
    <div class="body">
      <h2 style="color:#1a1a2e;">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2>
      <p>' . nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')) . '</p>
      <p style="margin-top:24px;">Thank you for choosing LuxStay.</p>
    </div>
    <div class="footer">&copy; ' . date('Y') . ' LuxStay Hotel. All rights reserved.</div>
  </div>
</body>
</html>';
            $mail->AltBody = strip_tags($message);
            $mail->send();
        }
    } catch (\Exception $e) {
        app_log_exception($e, 'Notification email send failed', [
            'user_id' => $user_id,
            'title' => $title,
        ]);
    }

    return true;
}

function get_unread_count(PDO $pdo, int $user_id): int
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = 0'
    );
    $stmt->execute([':user_id' => $user_id]);
    return (int) $stmt->fetchColumn();
}

function get_recent_notifications(PDO $pdo, int $user_id, int $limit = 5): array
{
    $stmt = $pdo->prepare(
        'SELECT id, title, message, is_read, created_at
         FROM notifications
         WHERE user_id = :user_id
         ORDER BY created_at DESC
         LIMIT :lim'
    );
    $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
