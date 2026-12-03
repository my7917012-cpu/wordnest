<?php
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . "/../vendor/autoload.php";

function wordnestSmtpSettings(): array
{
    // The original XAMPP install keeps credentials outside htdocs at C:/xampp/wordnest_mail.php.
    // Prefer that existing private config, then allow the project-local config as a fallback.
    $settingsPath = 'C:/xampp/wordnest_mail.php';
    if (!is_file($settingsPath)) {
        $settingsPath = __DIR__ . '/wordnest_mail.php';
    }
    $settings = is_file($settingsPath) ? require $settingsPath : [];
    if (!is_array($settings)) {
        $settings = [];
    }
    $username = getenv('WORDNEST_SMTP_USERNAME');
    $password = getenv('WORDNEST_SMTP_APP_PASSWORD');
    if ($username !== false && $username !== '') $settings['username'] = $username;
    if ($password !== false && $password !== '') $settings['app_password'] = $password;
    return $settings;
}

function wordnestRequireSmtpSettings(): array
{
    $settings = wordnestSmtpSettings();
    if (empty($settings['username']) || filter_var($settings['username'], FILTER_VALIDATE_EMAIL) === false
        || empty($settings['app_password']) || stripos((string) $settings['app_password'], 'your-') === 0) {
        throw new RuntimeException('Gmail SMTP ayarları yapılandırılmamış.');
    }
    return $settings;
}

function wordnestSendVerificationCode(string $recipientEmail, string $recipientName, string $code): void
{
    $settings = wordnestRequireSmtpSettings();
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = "smtp.gmail.com";
    $mail->SMTPAuth = true;
    $mail->Username = $settings["username"];
    $mail->Password = str_replace(" ", "", $settings["app_password"]);
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = "UTF-8";
    $mail->setFrom($settings["username"], "WordNest");
    $mail->addAddress($recipientEmail, $recipientName);
    $mail->isHTML(true);
    $mail->Subject = "WordNest e-posta doğrulama kodu";
    $safeName = htmlspecialchars($recipientName, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    $mail->Body = "<p>Merhaba {$safeName},</p><p>WordNest üyeliğini tamamlamak için doğrulama kodun:</p><p style=\"font-size:28px;font-weight:bold;letter-spacing:6px\">{$code}</p><p>Bu kod 10 dakika geçerlidir. Bu isteği sen yapmadıysan bu e-postayı yok sayabilirsin.</p>";
    $mail->AltBody = "WordNest doğrulama kodun: {$code}. Bu kod 10 dakika geçerlidir.";
    $mail->send();
}

function wordnestSendPasswordResetCode(string $recipientEmail, string $recipientName, string $code): void
{
    $settings = wordnestRequireSmtpSettings();

    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $settings['username'];
    $mail->Password = str_replace(' ', '', $settings['app_password']);
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->CharSet = 'UTF-8';
    $mail->setFrom($settings['username'], 'WordNest');
    $mail->addAddress($recipientEmail, $recipientName);
    $mail->isHTML(true);
    $mail->Subject = 'WordNest şifre yenileme kodun';
    $safeName = htmlspecialchars($recipientName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $mail->Body = '<p>Merhaba ' . $safeName . ',</p>'
        . '<p>Şifreni yenilemek için aşağıdaki kodu WordNest ekranına gir:</p>'
        . '<p style="font-size:30px;font-weight:bold;letter-spacing:7px">' . $code . '</p>'
        . '<p>Bu kod yalnızca 1 dakika geçerlidir ve tek kullanımlıktır. Bu isteği sen yapmadıysan bu e-postayı yok say.</p>';
    $mail->AltBody = 'WordNest şifre yenileme kodun: ' . $code . '. Kod yalnızca 1 dakika geçerlidir ve tek kullanımlıktır.';
    $mail->send();
}
