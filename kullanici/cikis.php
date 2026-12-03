
<?php
session_start();
require_once __DIR__ . "/../config/baglanti.php";
if (!empty($_SESSION['kullanici_id'])) {
    wnCallProcedure($db, 'sp_record_user_event', [
        (int) $_SESSION['kullanici_id'],
        'LOGOUT',
        'Oturum kapatildi'
    ]);
}

// Oturumdaki tüm bilgileri temizle
$_SESSION = [];

// Oturum çerezini sil
if (ini_get("session.use_cookies")) {
    $parametreler = session_get_cookie_params();

    setcookie(
        session_name(),
        "",
        time() - 42000,
        $parametreler["path"],
        $parametreler["domain"],
        $parametreler["secure"],
        $parametreler["httponly"]
    );
}

// Oturumu tamamen kapat
session_destroy();

// Ana sayfaya yönlendir
header("Location: ../index.php");
exit;
