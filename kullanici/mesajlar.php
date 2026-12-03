<?php
session_start();
require_once __DIR__ . '/../config/baglanti.php';
require_once __DIR__ . '/../includes/argo_filtre.php';

$kullaniciId = (int) ($_SESSION['kullanici_id'] ?? 0);
if ($kullaniciId < 1) {
    header('Location: giris.php');
    exit;
}
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$hata = '';
$bilgi = (string) ($_GET['gonderildi'] ?? '') === '1' ? 'Mesaj gönderildi.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $hata = 'Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar dene.';
    } else {
        try {
            if (($_POST['action'] ?? '') === 'mark_read') {
                wnCallProcedure($db, 'sp_mark_user_message_read', [$kullaniciId, (int) ($_POST['message_id'] ?? 0)]);
                header('Location: mesajlar.php');
                exit;
            }
            if (($_POST['action'] ?? '') === 'reply') {
                $aliciId = (int) ($_POST['recipient_id'] ?? 0);
                $mesaj = trim((string) ($_POST['mesaj'] ?? ''));
                if ($aliciId < 1 || $aliciId === $kullaniciId || $mesaj === '' || mb_strlen($mesaj, 'UTF-8') > 2000) {
                    $hata = 'Yanıt 1 ile 2000 karakter arasında olmalı.';
                } elseif (wordnestArgoVarMi($db, $kullaniciId, 'mesaj', $mesaj)) {
                    $hata = 'Mesajlarda argo ve hakaret kullanılamaz.';
                } else {
                    wnCallProcedure($db, 'sp_send_user_message', [$kullaniciId, $aliciId, null, $mesaj]);
                    header('Location: mesajlar.php?gonderildi=1');
                    exit;
                }
            } else {
                $hata = 'İşlem tanınmadı.';
            }
        } catch (Throwable $e) {
            error_log('WordNest inbox action failed: ' . $e->getMessage());
            $hata = 'Mesaj işlemi tamamlanamadı. Tekrar dene.';
        }
    }
}

$sorgu = $db->prepare('SELECT m.id, m.gonderen_id, m.alici_id, m.hikaye_id, m.mesaj, m.okundu, m.olusturma_tarihi,
        g.kullanici_adi AS gonderen_adi, a.kullanici_adi AS alici_adi, h.baslik AS hikaye_basligi
    FROM yazar_mesajlari m
    JOIN kullanicilar g ON g.id = m.gonderen_id
    JOIN kullanicilar a ON a.id = m.alici_id
    LEFT JOIN hikayeler h ON h.id = m.hikaye_id
    WHERE m.gonderen_id = ? OR m.alici_id = ?
    ORDER BY m.olusturma_tarihi DESC, m.id DESC LIMIT 100');
$sorgu->execute([$kullaniciId, $kullaniciId]);
$mesajlar = $sorgu->fetchAll();
$bildirimSorgu = $db->prepare('SELECT COUNT(*) FROM bildirimler WHERE kullanici_id = ? AND okundu = 0');
$bildirimSorgu->execute([$kullaniciId]);
$okunmamisBildirimSayisi = (int) $bildirimSorgu->fetchColumn();
function mesajTemizle($deger): string { return htmlspecialchars((string) $deger, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mesajlarım - WordNest</title>
    <link rel="stylesheet" href="../assets/css/gece-modu.css"><link rel="stylesheet" href="../assets/css/dil-degistir.css">
    <style>
        *{box-sizing:border-box}body{margin:0;background:#fffaf5;color:#302820;font-family:Arial,sans-serif}.ust{background:#ff6b00;color:#fff;padding:16px 5%;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.ust a{color:#fff;font-weight:bold;text-decoration:none}.kutu{width:92%;max-width:850px;margin:28px auto 55px}.mesaj-kart{background:#fff;border:1px solid #f1e3d8;border-radius:13px;padding:18px;margin:14px 0}.mesaj-kart.gelen{border-left:4px solid #e85d00}.mesaj-kart.giden{border-left:4px solid #8c9aa5}.mesaj-meta{display:flex;justify-content:space-between;gap:12px;color:#6f625a;font-size:13px}.mesaj-metni{white-space:pre-wrap;overflow-wrap:anywhere;line-height:1.6;margin:12px 0}.yanit-form{display:grid;gap:9px;margin-top:12px}.yanit-form textarea{min-height:75px;padding:10px;border:1px solid #d9cec4;border-radius:8px;font:inherit}.yanit-form button,.okundu-btn{width:max-content;border:0;border-radius:7px;padding:9px 12px;background:#e85d00;color:#fff;font-weight:bold;cursor:pointer}.uyari{padding:11px;border-radius:8px;background:#e8f7e9;color:#216e38}.uyari.hata{background:#ffe9e9;color:#a12e2e}.bos{background:white;border-radius:12px;padding:20px;color:#776d65}
        html[data-wordnest-theme="gece"] body{background:#171615;color:#eee}html[data-wordnest-theme="gece"] .mesaj-kart,html[data-wordnest-theme="gece"] .bos{background:#262321;color:#eee;border-color:#45403b}html[data-wordnest-theme="gece"] .mesaj-meta{color:#d4cbc3}html[data-wordnest-theme="gece"] .yanit-form textarea{background:#1b1917;color:#eee;border-color:#514a44}
        @media(max-width:600px){.mesaj-meta{flex-direction:column}.mesaj-kart{padding:14px}}
    </style>
    <script>try{if(localStorage.getItem('wordnest-tema')==='gece')document.documentElement.setAttribute('data-wordnest-theme','gece');if(localStorage.getItem('wordnest-dil')==='en'){document.documentElement.lang='en';document.documentElement.setAttribute('data-wordnest-language','en')}}catch(e){}</script>
    <link rel="stylesheet" href="../assets/css/site-compact.css">
</head>
<body>
<header class="ust"><strong>✉️ WordNest Mesajlarım</strong><nav><a href="bildirimler.php">🔔 Bildirimler<?= $okunmamisBildirimSayisi ? ' (' . $okunmamisBildirimSayisi . ')' : '' ?></a> · <a href="profil.php">Profilim</a> · <a href="../index.php">Ana Sayfa</a></nav></header>
<main class="kutu">
    <h1>Gelen ve giden mesajlar</h1>
    <?php if ($bilgi !== ''): ?><p class="uyari"><?= mesajTemizle($bilgi) ?></p><?php endif; ?>
    <?php if ($hata !== ''): ?><p class="uyari hata"><?= mesajTemizle($hata) ?></p><?php endif; ?>
    <?php if (!$mesajlar): ?><p class="bos">Henüz mesajın yok. Bir hikâyenin sayfasından yazarına mesaj gönderebilirsin.</p><?php endif; ?>
    <?php foreach ($mesajlar as $m): $gelen = (int) $m['alici_id'] === $kullaniciId; ?>
        <article class="mesaj-kart <?= $gelen ? 'gelen' : 'giden' ?>">
            <div class="mesaj-meta"><strong><?= $gelen ? 'Kimden: ' . mesajTemizle($m['gonderen_adi']) : 'Kime: ' . mesajTemizle($m['alici_adi']) ?></strong><span><?= mesajTemizle($m['olusturma_tarihi']) ?> · <?= $gelen ? ((int) $m['okundu'] ? 'Okundu' : 'Yeni mesaj') : 'Gönderildi' ?></span></div>
            <?php if (!empty($m['hikaye_basligi'])): ?><p>Hikâye: <a href="../hikayeler/oku.php?id=<?= (int) $m['hikaye_id'] ?>"><?= mesajTemizle($m['hikaye_basligi']) ?></a></p><?php endif; ?>
            <div class="mesaj-metni"><?= mesajTemizle($m['mesaj']) ?></div>
            <?php if ($gelen && !(int) $m['okundu']): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= mesajTemizle($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="mark_read"><input type="hidden" name="message_id" value="<?= (int) $m['id'] ?>"><button class="okundu-btn" type="submit">Okundu olarak işaretle</button></form><?php endif; ?>
            <?php if ($gelen): ?><details><summary>Yanıtla</summary><form class="yanit-form" method="post"><input type="hidden" name="csrf_token" value="<?= mesajTemizle($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="reply"><input type="hidden" name="recipient_id" value="<?= (int) $m['gonderen_id'] ?>"><label for="yanit_<?= (int) $m['id'] ?>">Yanıtın</label><textarea id="yanit_<?= (int) $m['id'] ?>" name="mesaj" maxlength="2000" required></textarea><button type="submit">Yanıtı gönder</button></form></details><?php endif; ?>
        </article>
    <?php endforeach; ?>
</main>
<script src="../assets/js/gece-modu.js"></script><script src="../assets/js/dil-degistir.js"></script>
</body>
</html>
