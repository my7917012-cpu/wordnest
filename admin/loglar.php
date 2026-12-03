<?php
session_start();
require_once __DIR__ . '/../config/baglanti.php';

if (!isset($_SESSION['kullanici_id']) || !in_array(($_SESSION['rol'] ?? ''), ['admin', 'root_admin'], true)) {
    header('Location: ../kullanici/giris.php');
    exit;
}

$kayitlar = $db->query(
    'SELECT l.id, l.actor_user_id, u.kullanici_adi, l.islem, l.tablo_adi,
            l.kayit_id, l.ayrinti, l.olusturma_tarihi
     FROM islem_kayitlari l
     LEFT JOIN kullanicilar u ON u.id = l.actor_user_id
     ORDER BY l.id DESC
     LIMIT 200'
)->fetchAll(PDO::FETCH_ASSOC);

function wnLogEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>İşlem Kayıtları - WordNest</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { background: #fff8f2; color: #302a26; font-family: Arial, sans-serif; margin: 0; }
        header { align-items: center; background: #ff6b00; color: white; display: flex; gap: 16px; justify-content: space-between; padding: 18px 5%; }
        header h1 { font-size: 22px; margin: 0; }
        header a { background: white; border-radius: 8px; color: #bf4f00; font-weight: 700; padding: 10px 14px; text-decoration: none; }
        main { margin: 28px auto; max-width: 1280px; padding: 0 18px; }
        .aciklama { color: #6f625a; margin: 0 0 18px; }
        .tablo-kapsayici { background: white; border-radius: 12px; box-shadow: 0 6px 24px #49210012; overflow-x: auto; }
        table { border-collapse: collapse; min-width: 850px; width: 100%; }
        th, td { border-bottom: 1px solid #eee7e2; padding: 12px 14px; text-align: left; vertical-align: top; }
        th { background: #fff2e8; color: #7b370b; font-size: 13px; }
        td { font-size: 13px; line-height: 1.45; }
        .ayrinti { max-width: 440px; overflow-wrap: anywhere; }
        .bos { color: #776d66; padding: 24px; text-align: center; }
    </style>
    <link rel="stylesheet" href="../assets/css/site-compact.css">
</head>
<body>
<header>
    <h1>WordNest işlem kayıtları</h1>
    <a href="panel.php">Yönetim paneline dön</a>
</header>
<main>
    <p class="aciklama">En son 200 veritabanı işlemi. Kayıtlar oturum açma, hikâye ve bölüm yönetimi, kitap işlemleri ve profil değişikliklerini içerir.</p>
    <div class="tablo-kapsayici">
        <?php if (!$kayitlar): ?>
            <p class="bos">Henüz işlem kaydı yok.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>Zaman</th><th>Kullanıcı</th><th>İşlem</th><th>Tablo</th><th>Kayıt</th><th>Ayrıntı</th></tr></thead>
                <tbody>
                <?php foreach ($kayitlar as $kayit): ?>
                    <tr>
                        <td><?= wnLogEscape($kayit['olusturma_tarihi']) ?></td>
                        <td><?= wnLogEscape($kayit['kullanici_adi'] ?: ($kayit['actor_user_id'] ? 'Silinmiş kullanıcı #' . $kayit['actor_user_id'] : 'Misafir')) ?></td>
                        <td><?= wnLogEscape($kayit['islem']) ?></td>
                        <td><?= wnLogEscape($kayit['tablo_adi']) ?></td>
                        <td><?= wnLogEscape($kayit['kayit_id']) ?></td>
                        <td class="ayrinti"><?= wnLogEscape($kayit['ayrinti']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</main>
</body>
</html>