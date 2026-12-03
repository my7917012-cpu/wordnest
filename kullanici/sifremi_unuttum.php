<?php
session_start();
require_once __DIR__ . '/../config/baglanti.php';
require_once __DIR__ . '/../config/email_sender.php';

if (empty($_SESSION['wn_csrf'])) {
    $_SESSION['wn_csrf'] = bin2hex(random_bytes(32));
}

$email = trim($_POST['email'] ?? '');
$hata = '';
$bilgi = '';
$islem = $_POST['islem'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals($_SESSION['wn_csrf'], $csrf)) {
        $hata = 'Oturum doğrulanamadı. Sayfayı yenileyip tekrar dene.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Geçerli bir e-posta adresi yaz.';
    } elseif ($islem === 'kod_gonder') {
        // Account existence is not disclosed: show the same response for every valid email.
        $bilgi = 'Bu e-posta kayıtlıysa 6 haneli kod gönderildi. Kod 1 dakika geçerlidir. Yeni kod istemeden önce 1 dakika bekle.';
        $sorgu = $db->prepare('SELECT id, ad_soyad, email FROM kullanicilar WHERE email = ? AND durum = 1 LIMIT 1');
        $sorgu->execute([$email]);
        $uye = $sorgu->fetch();

        if ($uye) {
            $kod = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $kodHash = password_hash($kod, PASSWORD_DEFAULT);
            try {
                wnCallProcedure($db, 'sp_store_password_reset_code', [$email, $kodHash]);
                wordnestSendPasswordResetCode($uye['email'], $uye['ad_soyad'], $kod);
            } catch (Throwable $e) {
                try {
                    wnCallProcedure($db, 'sp_clear_password_reset_code', [$email, $kodHash]);
                } catch (Throwable $clearError) {
                    error_log('WordNest reset kodu temizlenemedi: ' . $clearError->getMessage());
                }
                error_log('WordNest sifre yenileme e-postasi gonderilemedi: ' . $e->getMessage());
                $bilgi = '';
                $hata = 'E-posta gönderilemedi. Gmail gönderim hatası kayda alındı; biraz sonra yeniden dene.';
            }
        }
    } elseif ($islem === 'sifre_yenile') {
        $kod = trim((string) ($_POST['kod'] ?? ''));
        $sifre = (string) ($_POST['sifre'] ?? '');
        $sifreTekrar = (string) ($_POST['sifre_tekrar'] ?? '');

        if (!preg_match('/^\d{6}$/', $kod)) {
            $hata = 'Kod 6 rakamdan oluşmalı.';
        } elseif (strlen($sifre) < 6) {
            $hata = 'Yeni şifre en az 6 karakter olmalı.';
        } elseif ($sifre !== $sifreTekrar) {
            $hata = 'Şifreler birbiriyle uyuşmuyor.';
        } else {
            $sorgu = $db->prepare(
                'SELECT sifre_sifirlama_hash,
                        (sifre_sifirlama_son_tarih > NOW()) AS kod_suresi_devam,
                        sifre_sifirlama_deneme
                 FROM kullanicilar WHERE email = ? AND durum = 1 LIMIT 1'
            );
            $sorgu->execute([$email]);
            $reset = $sorgu->fetch();

            $kodGecerli = $reset
                && !empty($reset['sifre_sifirlama_hash'])
                && (int) $reset['kod_suresi_devam'] === 1
                && (int) $reset['sifre_sifirlama_deneme'] < 5
                && password_verify($kod, $reset['sifre_sifirlama_hash']);

            if (!$kodGecerli) {
                wnCallProcedure($db, 'sp_record_password_reset_failure', [$email]);
                $hata = 'Kod yanlış, süresi dolmuş veya çok fazla deneme yapıldı. Yeni kod isteyebilirsin.';
            } else {
                try {
                    wnCallProcedure($db, 'sp_reset_password', [
                        $email,
                        $reset['sifre_sifirlama_hash'],
                        password_hash($sifre, PASSWORD_DEFAULT)
                    ]);
                    $bilgi = 'Şifren yenilendi. Yeni şifrenle giriş yapabilirsin.';
                    $email = '';
                } catch (Throwable $e) {
                    wnCallProcedure($db, 'sp_record_password_reset_failure', [$email]);
                    $hata = 'Kod yanlış, süresi dolmuş veya daha önce kullanılmış. Yeni kod isteyebilirsin.';
                }
            }
        }
    } else {
        $hata = 'İşlem seçilemedi. Sayfayı yenileyip tekrar dene.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Şifremi Unuttum - WordNest</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/gece-modu.css">
    <link rel="stylesheet" href="../assets/css/dil-degistir.css">
    <style>
        body{margin:0;min-height:100vh;background:#fff5ec;font-family:Arial,sans-serif;display:grid;place-items:center;padding:20px;box-sizing:border-box}
        .kutu{width:100%;max-width:520px;background:#fff;padding:32px;border-radius:16px;box-shadow:0 10px 35px rgba(0,0,0,.08);box-sizing:border-box}
        h1{text-align:center;margin:0 0 8px;color:#302a26}.aciklama{text-align:center;color:#666;line-height:1.5;margin:0 0 22px}
        .bolum{padding:18px 0;border-top:1px solid #eee}.bolum h2{font-size:18px;margin:0 0 8px;color:#302a26}
        label{display:block;font-weight:bold;margin:14px 0 7px;color:#333}input{width:100%;box-sizing:border-box;padding:13px;border:1px solid #ddd;border-radius:8px;font-size:16px}
        button{width:100%;margin-top:14px;padding:13px;border:0;border-radius:8px;background:#f07824;color:#fff;font-weight:bold;font-size:16px;cursor:pointer}
.wordnest-dil-dugmesi{position:fixed!important;top:12px!important;left:14px!important;width:58px!important;max-width:58px!important;height:34px!important;margin:0!important;padding:6px 10px!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;box-sizing:border-box!important}
        @media(max-width:600px){.wordnest-dil-dugmesi{top:8px!important;left:8px!important;width:54px!important;max-width:54px!important;height:32px!important}}
        .mesaj{padding:12px;border-radius:8px;margin:14px 0;text-align:center;line-height:1.5}.hata{background:#ffe6e6;color:#a00}.bilgi{background:#e5f8e9;color:#247a36}
        .alt{text-align:center;margin:20px 0 0}.alt a{color:#e85d00;font-weight:bold}
    </style>
    <link rel="stylesheet" href="../assets/css/site-compact.css">
</head>
<body>
<main class="kutu">
    <h1>Şifremi Unuttum</h1>
    <p class="aciklama">E-posta adresine gönderilen 6 haneli kodla şifreni yenile. Kod 1 dakika geçerlidir.</p>
    <?php if ($hata !== ''): ?><div class="mesaj hata"><?= htmlspecialchars($hata, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($bilgi !== ''): ?><div class="mesaj bilgi"><?= htmlspecialchars($bilgi, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

    <form method="post" class="bolum">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['wn_csrf'], ENT_QUOTES, 'UTF-8') ?>">
        <h2>1. Yenileme kodunu iste</h2>
        <label for="email_kod">E-posta adresin</label>
        <input id="email_kod" type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" autocomplete="email" required>
        <button type="submit" name="islem" value="kod_gonder">6 haneli kod gönder</button>
    </form>

    <form method="post" class="bolum">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['wn_csrf'], ENT_QUOTES, 'UTF-8') ?>">
        <h2>2. Kodu girip yeni şifre belirle</h2>
        <label for="email_yenile">E-posta adresin</label>
        <input id="email_yenile" type="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" autocomplete="email" required>
        <label for="kod">E-postadaki 6 haneli kod</label>
        <input id="kod" type="text" name="kod" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
        <label for="sifre">Yeni şifre</label>
        <input id="sifre" type="password" name="sifre" minlength="6" autocomplete="new-password" required>
        <label for="sifre_tekrar">Yeni şifreyi tekrar yaz</label>
        <input id="sifre_tekrar" type="password" name="sifre_tekrar" minlength="6" autocomplete="new-password" required>
        <button type="submit" name="islem" value="sifre_yenile">Şifremi yenile</button>
    </form>

    <p class="alt"><a href="giris.php">Giriş sayfasına dön</a></p>
</main>
<script src="../assets/js/gece-modu.js"></script>
<script src="../assets/js/dil-degistir.js"></script>
</body>
</html>
