<?php
session_start();
require_once __DIR__ . '/../config/baglanti.php';
$kullaniciId = (int) ($_SESSION['kullanici_id'] ?? 0);
if ($kullaniciId < 1) { header('Location: giris.php'); exit; }
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$hata = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $hata = 'Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar dene.';
    } else {
        try {
            if (($_POST['action'] ?? '') === 'mark_all') {
                wnCallProcedure($db, 'sp_mark_all_notifications_read', [$kullaniciId]);
            } elseif (($_POST['action'] ?? '') === 'mark_read') {
                wnCallProcedure($db, 'sp_mark_notification_read', [$kullaniciId, (int) ($_POST['notification_id'] ?? 0)]);
            }
            header('Location: bildirimler.php'); exit;
        } catch (Throwable $e) { error_log('WordNest notification action failed: ' . $e->getMessage()); $hata = 'Bildirim güncellenemedi. Tekrar dene.'; }
    }
}
$sorgu = $db->prepare('SELECT id, mesaj, tur, hedef_url, okundu, tarih FROM bildirimler WHERE kullanici_id = ? ORDER BY tarih DESC, id DESC LIMIT 100');
$sorgu->execute([$kullaniciId]);
$bildirimler = $sorgu->fetchAll(PDO::FETCH_ASSOC);
$okunmamisSayisi = count(array_filter($bildirimler, static fn($b) => (int) $b['okundu'] === 0));
function bildirimTemizle($deger): string { return htmlspecialchars((string) $deger, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bildirimler - WordNest</title>
    <link rel="stylesheet" href="../assets/css/gece-modu.css"><link rel="stylesheet" href="../assets/css/dil-degistir.css"><link rel="stylesheet" href="../assets/css/site-compact.css">
    <style>
        *{box-sizing:border-box}body{margin:0;background:#fffaf5;color:#302820;font-family:Arial,sans-serif}.ust{background:#ff6b00;color:#fff;padding:16px 5%;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.ust a{color:#fff;font-weight:bold;text-decoration:none}.kutu{width:92%;max-width:850px;margin:30px auto 60px}.kutu h1{font-size:27px;margin:0 0 8px}.aciklama{color:#776d65;margin:0 0 20px}.toplu-form{margin:0 0 18px}.bildirim{background:#fff;border:1px solid #f1e3d8;border-radius:12px;padding:17px;margin:12px 0;display:flex;justify-content:space-between;align-items:flex-start;gap:14px}.bildirim.yeni{border-left:5px solid #e85d00;background:#fffaf5}.bildirim-icerik{min-width:0}.bildirim-icerik p{margin:0 0 8px;line-height:1.5;overflow-wrap:anywhere}.bildirim-meta{font-size:12px;color:#8a7d73}.bildirim a{color:#b84a00;font-weight:bold;text-decoration:none}.bildirim-form button,.toplu-form button{border:0;border-radius:7px;background:#e85d00;color:#fff;padding:9px 12px;font-weight:bold;cursor:pointer;white-space:nowrap}.uyari{background:#ffe9e9;color:#a12e2e;padding:12px;border-radius:8px}.bos{background:#fff;border-radius:12px;padding:22px;color:#776d65}.bildirim-navigasyon{display:flex;gap:16px;flex-wrap:wrap}.bildirim-navigasyon a{color:#fff}
        html[data-wordnest-theme="gece"] body{background:#171615;color:#eee}html[data-wordnest-theme="gece"] .bildirim,html[data-wordnest-theme="gece"] .bos{background:#262321;color:#eee;border-color:#45403b}html[data-wordnest-theme="gece"] .bildirim.yeni{background:#302a25}html[data-wordnest-theme="gece"] .aciklama,html[data-wordnest-theme="gece"] .bildirim-meta{color:#d4cbc3}
        @media(max-width:600px){.ust{align-items:flex-start;flex-direction:column}.bildirim{flex-direction:column;padding:14px}.bildirim-form button{width:100%}}
    </style>
    <script>try{if(localStorage.getItem('wordnest-tema')==='gece')document.documentElement.setAttribute('data-wordnest-theme','gece');if(localStorage.getItem('wordnest-dil')==='en'){document.documentElement.lang='en';document.documentElement.setAttribute('data-wordnest-language','en')}}catch(e){}</script>
</head>
<body>
<header class="ust"><strong>🔔 WordNest Bildirimleri</strong><nav class="bildirim-navigasyon"><a href="profil.php">Profilim</a><a href="../index.php">Ana Sayfa</a></nav></header>
<main class="kutu">
    <h1>Bildirimler</h1>
    <p class="aciklama">Beğeni, yıldız, yorum ve yeni mesaj haberlerin burada görünür. <?= $okunmamisSayisi ?> okunmamış bildirimin var.</p>
    <?php if ($hata !== ''): ?><p class="uyari"><?= bildirimTemizle($hata) ?></p><?php endif; ?>
    <?php if ($okunmamisSayisi > 0): ?><form class="toplu-form" method="post"><input type="hidden" name="csrf_token" value="<?= bildirimTemizle($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="mark_all"><button type="submit">Bütün bildirimleri okundu yap</button></form><?php endif; ?>
    <?php if (!$bildirimler): ?><div class="bos">Henüz bildirimin yok.</div><?php endif; ?>
    <?php foreach ($bildirimler as $b): ?>
        <article class="bildirim <?= (int) $b['okundu'] === 0 ? 'yeni' : '' ?>">
            <div class="bildirim-icerik"><p><?= (int) $b['okundu'] === 0 ? '🔔 ' : '✓ ' ?><?= bildirimTemizle($b['mesaj']) ?></p><span class="bildirim-meta"><?= bildirimTemizle($b['tarih']) ?></span>
                <?php if (!empty($b['hedef_url'])): ?><p><a href="<?= bildirimTemizle($b['hedef_url']) ?>">İlgili sayfayı aç →</a></p><?php endif; ?>
            </div>
            <?php if ((int) $b['okundu'] === 0): ?><form class="bildirim-form" method="post"><input type="hidden" name="csrf_token" value="<?= bildirimTemizle($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="mark_read"><input type="hidden" name="notification_id" value="<?= (int) $b['id'] ?>"><button type="submit">Okundu</button></form><?php endif; ?>
        </article>
    <?php endforeach; ?>
</main>
<script src="../assets/js/gece-modu.js"></script><script src="../assets/js/dil-degistir.js"></script>
</body>
</html>