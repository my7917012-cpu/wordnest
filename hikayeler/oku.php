
<?php
session_start();

require_once __DIR__ . "/../config/baglanti.php";
require_once __DIR__ . "/../includes/argo_filtre.php";

// Hikâye ID kontrolü
$hikayeId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$hikayeId || $hikayeId < 1) {
    header("Location: ../index.php");
    exit;
}

// Hikâyeyi getir
$sorgu = $db->prepare("
    SELECT
        h.*,
        k.kullanici_adi,
        k.ad_soyad,
        ka.kategori_adi
    FROM hikayeler h
    INNER JOIN kullanicilar k ON h.kullanici_id = k.id
    LEFT JOIN kategoriler ka ON h.kategori_id = ka.id
    WHERE h.id = ?
    LIMIT 1
");

$sorgu->execute([$hikayeId]);
$hikaye = $sorgu->fetch();

// Hikâye bulunamadıysa
if (!$hikaye) {
    header("Location: ../index.php");
    exit;
}

// Taslak hikâyeleri sadece hikâyenin sahibi veya admin görebilir.
$girisYapanId = $_SESSION["kullanici_id"] ?? 0;
$adminMi = in_array(($_SESSION["rol"] ?? ""), ["admin", "root_admin"], true);
$sahibiMi = (int)$girisYapanId === (int)$hikaye["kullanici_id"];

$hikayeDurumu = mb_strtolower(trim((string) $hikaye["durum"]), "UTF-8");
if ($hikayeDurumu !== "onaylandi" && !$adminMi && !$sahibiMi) {
    header("Location: ../index.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$etkilesimHatasi = '';
$etkilesimMesaji = [
    'begeni' => 'Beğeni kaydedildi.',
    'puan' => 'Yıldız puanın kaydedildi.',
    'yorum' => 'Yorumun eklendi.',
    'mesaj' => 'Mesaj yazara gönderildi.',
    'yorum_silindi' => 'Yorum kaldırıldı.'
][(string) ($_GET['etkilesim'] ?? '')] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $actorId = (int) ($_SESSION['kullanici_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    if ($actorId < 1) {
        $etkilesimHatasi = 'Beğeni, puan, yorum ve mesaj için önce giriş yap.';
    } elseif (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $etkilesimHatasi = 'Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar dene.';
    } else {
        try {
            if ($action === 'like') {
                wnCallProcedure($db, 'sp_toggle_story_like', [$actorId, (int) $hikayeId]);
                header('Location: oku.php?id=' . (int) $hikayeId . '&etkilesim=begeni#etkilesimler');
                exit;
            } elseif ($action === 'rate') {
                $puan = filter_var($_POST['puan'] ?? null, FILTER_VALIDATE_INT);
                if ($puan === false || $puan < 1 || $puan > 5) {
                    $etkilesimHatasi = '1 ile 5 yıldız arasında puan seç.';
                } else {
                    wnCallProcedure($db, 'sp_rate_story', [$actorId, (int) $hikayeId, (int) $puan]);
                    header('Location: oku.php?id=' . (int) $hikayeId . '&etkilesim=puan#etkilesimler');
                    exit;
                }
            } elseif ($action === 'comment') {
                $yorum = trim((string) ($_POST['yorum'] ?? ''));
                if ($yorum === '' || mb_strlen($yorum, 'UTF-8') > 2000) {
                    $etkilesimHatasi = 'Yorum 1 ile 2000 karakter arasında olmalı.';
                } elseif (wordnestArgoVarMi($db, $actorId, 'yorum', $yorum)) {
                    $etkilesimHatasi = 'Yorumlarda argo ve hakaret kullanılamaz.';
                } else {
                    wnCallProcedure($db, 'sp_add_story_comment', [$actorId, (int) $hikayeId, $yorum]);
                    header('Location: oku.php?id=' . (int) $hikayeId . '&etkilesim=yorum#etkilesimler');
                    exit;
                }
            } elseif ($action === 'delete_comment') {
                wnCallProcedure($db, 'sp_delete_story_comment', [$actorId, (int) ($_POST['comment_id'] ?? 0)]);
                header('Location: oku.php?id=' . (int) $hikayeId . '&etkilesim=yorum_silindi#etkilesimler');
                exit;
            } elseif ($action === 'message_author') {
                $mesaj = trim((string) ($_POST['mesaj'] ?? ''));
                if ($sahibiMi) {
                    $etkilesimHatasi = 'Kendi hikâyene mesaj gönderemezsin.';
                } elseif ($mesaj === '' || mb_strlen($mesaj, 'UTF-8') > 2000) {
                    $etkilesimHatasi = 'Mesaj 1 ile 2000 karakter arasında olmalı.';
                } elseif (wordnestArgoVarMi($db, $actorId, 'yazar_mesaji', $mesaj)) {
                    $etkilesimHatasi = 'Mesajlarda argo ve hakaret kullanılamaz.';
                } else {
                    wnCallProcedure($db, 'sp_send_user_message', [$actorId, (int) $hikaye['kullanici_id'], (int) $hikayeId, $mesaj]);
                    header('Location: oku.php?id=' . (int) $hikayeId . '&etkilesim=mesaj#etkilesimler');
                    exit;
                }
            } else {
                $etkilesimHatasi = 'İşlem tanınmadı.';
            }
        } catch (Throwable $e) {
            error_log('WordNest story interaction failed: ' . $e->getMessage());
            $etkilesimHatasi = 'İşlem tamamlanamadı. Sayfayı yenileyip tekrar dene.';
        }
    }
}

$begeniSayisi = 0;
$begendi = false;
$ortalamaPuan = 0.0;
$puanSayisi = 0;
$kullaniciPuani = 0;
$yorumlar = [];
if ($hikayeDurumu === 'onaylandi') {
    $begeniSorgu = $db->prepare('SELECT COUNT(*) FROM begeniler WHERE hikaye_id = ?');
    $begeniSorgu->execute([(int) $hikayeId]);
    $begeniSayisi = (int) $begeniSorgu->fetchColumn();
    $puanOzet = $db->prepare('SELECT COALESCE(AVG(puan), 0), COUNT(*) FROM hikaye_puanlari WHERE hikaye_id = ?');
    $puanOzet->execute([(int) $hikayeId]);
    [$ortalamaPuan, $puanSayisi] = $puanOzet->fetch(PDO::FETCH_NUM);
    $ortalamaPuan = (float) $ortalamaPuan;
    $puanSayisi = (int) $puanSayisi;
    if ($girisYapanId) {
        $kullaniciPuaniSorgu = $db->prepare('SELECT puan FROM hikaye_puanlari WHERE hikaye_id = ? AND kullanici_id = ? LIMIT 1');
        $kullaniciPuaniSorgu->execute([(int) $hikayeId, (int) $girisYapanId]);
        $kullaniciPuani = (int) ($kullaniciPuaniSorgu->fetchColumn() ?: 0);
    }
    if ($girisYapanId) {
        $begendiSorgu = $db->prepare('SELECT COUNT(*) FROM begeniler WHERE hikaye_id = ? AND kullanici_id = ?');
        $begendiSorgu->execute([(int) $hikayeId, (int) $girisYapanId]);
        $begendi = (int) $begendiSorgu->fetchColumn() > 0;
    }
    $yorumSorgu = $db->prepare("SELECT y.id, y.kullanici_id, y.yorum, y.olusturma_tarihi, u.kullanici_adi, u.ad_soyad FROM yorumlar y JOIN kullanicilar u ON u.id = y.kullanici_id WHERE y.hikaye_id = ? AND y.durum = 'onaylandi' ORDER BY y.olusturma_tarihi DESC LIMIT 100");
    $yorumSorgu->execute([(int) $hikayeId]);
    $yorumlar = $yorumSorgu->fetchAll();
}

if ($hikayeDurumu === "onaylandi" && $girisYapanId && !$sahibiMi) {
    try {
        wnCallProcedure($db, 'sp_save_reading_progress', [
            (int) $girisYapanId,
            null,
            (int) $hikayeId,
            null,
            null
        ]);
    } catch (PDOException $e) {
        // Story reading remains available until the reading-history table is installed.
    }
}

// Görüntülenme sayısını artır
wnCallProcedure($db, 'sp_increment_story_views', [
    !empty($_SESSION['kullanici_id']) ? (int) $_SESSION['kullanici_id'] : null,
    (int) $hikayeId
]);

// Bölümleri getir
$bolumSorgu = $db->prepare("
    SELECT id, bolum_basligi, bolum_sirasi, olusturma_tarihi
    FROM bolumler
    WHERE hikaye_id = ?
    ORDER BY bolum_sirasi ASC
");

$bolumSorgu->execute([$hikayeId]);
$bolumler = $bolumSorgu->fetchAll();

function temizle($veri) {
    return htmlspecialchars((string)$veri, ENT_QUOTES, "UTF-8");
}

$kapak = $hikaye["kapak_resmi"] ?? "";
?>

<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= temizle($hikaye["baslik"]) ?> - WordNest</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #fffaf5;
    color: #333;
}

header {
    background: #ff6b00;
    color: white;
    padding: 20px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
}

header h1 {
    font-size: 24px;
}

.header-buttons {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.header-buttons a {
    text-decoration: none;
    padding: 11px 16px;
    border-radius: 9px;
    font-weight: bold;
    border: 2px solid white;
    transition: 0.2s;
}

.home-button {
    background: white;
    color: #e85d00;
}

.back-button {
    background: #e85d00;
    color: white;
}

.header-buttons a:hover {
    transform: translateY(-2px);
    opacity: 0.9;
}

.container {
    width: 90%;
    max-width: 950px;
    margin: 35px auto;
}

.story-card {
    background: white;
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.06);
}

.story-cover {
    width: 100%;
    max-height: 350px;
    object-fit: cover;
    border-radius: 12px;
    margin-bottom: 25px;
}

.story-title {
    color: #e85d00;
    font-size: 30px;
    margin-bottom: 15px;
    overflow-wrap: anywhere;
}

.story-info {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 20px;
    color: #777;
    font-size: 14px;
}

.info-item {
    background: #fff3e9;
    padding: 8px 12px;
    border-radius: 20px;
}

.story-description {
    color: #555;
    font-size: 16px;
    line-height: 1.8;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.chapter-section {
    margin-top: 30px;
    background: white;
    padding: 28px;
    border-radius: 16px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.06);
}

.chapter-section h2 {
    color: #e85d00;
    margin-bottom: 20px;
    font-size: 23px;
}

.chapter-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.chapter-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 17px;
    background: #fffaf5;
    border: 1px solid #ffe1cc;
    border-radius: 10px;
    text-decoration: none;
    color: #333;
    transition: 0.2s;
}

.chapter-item:hover {
    border-color: #ff6b00;
    transform: translateX(4px);
}

.chapter-name {
    font-weight: bold;
    overflow-wrap: anywhere;
}

.chapter-number {
    color: #e85d00;
    font-size: 13px;
    white-space: nowrap;
}

.empty-message {
    background: #fff3e9;
    padding: 20px;
    border-radius: 10px;
    color: #777;
    line-height: 1.6;
}

.status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    background: #fff0df;
    color: #e85d00;
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 15px;
}

.social-section{margin-top:24px;background:#fff;border:1px solid #f2e4d9;border-radius:16px;padding:24px;box-shadow:0 4px 18px rgba(0,0,0,.05)}
.social-section h2{color:#e85d00;margin:0 0 14px;font-size:22px}
.rating-form{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:10px 0 16px}.rating-form select{padding:9px;border:1px solid #dfd2c8;border-radius:7px;font:inherit;background:#fff}.rating-form button{border:0;border-radius:8px;background:#e85d00;color:#fff;padding:9px 12px;font-weight:bold;cursor:pointer}.rating-summary{margin:8px 0 10px;color:#76500b}.social-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.social-panel{background:#fffaf5;border:1px solid #ffe1cc;border-radius:12px;padding:18px}
.social-panel h3{margin:0 0 12px;color:#4a3930}
.social-form{display:grid;gap:10px;margin-top:12px}
.social-form textarea{width:100%;min-height:95px;padding:11px;border:1px solid #dfd2c8;border-radius:8px;font:inherit;resize:vertical}
.social-form button,.like-button,.comment-delete{width:max-content;max-width:100%;border:0;border-radius:8px;background:#e85d00;color:#fff;padding:10px 14px;font-weight:bold;cursor:pointer}
.like-button{margin:0 0 16px;background:#c84d00}
.comment-entry{padding:12px 0;border-top:1px solid #eee0d5;white-space:pre-wrap;overflow-wrap:anywhere}
.comment-meta{display:flex;justify-content:space-between;gap:12px;color:#75685f;font-size:13px;margin-bottom:6px}
.comment-delete{padding:6px 9px;background:#a52a2a;font-size:12px}
.social-notice{padding:10px 12px;border-radius:8px;margin:0 0 14px;background:#e7f5e9;color:#236a34}
.social-error{background:#fff0ed;color:#8d2715}
.social-login{color:#b84a00;font-weight:bold}
@media(max-width:700px){.social-section{padding:16px}.social-grid{grid-template-columns:1fr}.social-panel{padding:14px}.comment-meta{flex-direction:column}}

footer {
    text-align: center;
    padding: 25px;
    color: #999;
    font-size: 13px;
}

@media(max-width: 600px) {
    header {
        flex-direction: column;
        align-items: stretch;
    }

    header h1 {
        text-align: center;
        font-size: 21px;
    }

    .header-buttons {
        flex-direction: column;
    }

    .header-buttons a {
        text-align: center;
    }

    .container {
        width: 94%;
        margin: 20px auto;
    }

    .story-card,
    .chapter-section {
        padding: 20px;
    }

    .story-title {
        font-size: 24px;
    }

    .chapter-item {
        align-items: flex-start;
        flex-direction: column;
    }
}
</style>
<link rel="stylesheet" href="../assets/css/gece-modu.css">
<script>try{if(localStorage.getItem("wordnest-tema")==="gece")document.documentElement.setAttribute("data-wordnest-theme","gece")}catch(e){}</script>
<link rel="stylesheet" href="../assets/css/dil-degistir.css">
<script>try{if(localStorage.getItem("wordnest-dil")==="en"){document.documentElement.lang="en";document.documentElement.setAttribute("data-wordnest-language","en")}}catch(e){}</script>
    <link rel="stylesheet" href="../assets/css/site-compact.css">
</head>

<body>

<header>
    <h1>📚 WordNest</h1>

    <div class="header-buttons">
        <a href="../index.php" class="home-button">🏠 Ana Sayfaya Dön</a>
        <a href="hikayelerim.php" class="back-button">📖 Hikâyelerime Dön</a>
    </div>
</header>

<main class="container">

    <section class="story-card">

        <?php if (!empty($kapak)): ?>
            <img
                src="../<?= temizle($kapak) ?>"
                alt="<?= temizle($hikaye["baslik"]) ?>"
                class="story-cover"
            >
        <?php endif; ?>

        <?php if ($hikayeDurumu === "taslak"): ?>
            <span class="status">Taslak Hikâye</span>
        <?php elseif ($hikayeDurumu === "incelemede"): ?>
            <span class="status">Yönetici incelemesinde</span>
        <?php elseif ($hikayeDurumu === "reddedildi"): ?>
            <span class="status">Yayımlama reddedildi</span>
        <?php endif; ?>

        <h2 class="story-title">
            <?= temizle($hikaye["baslik"]) ?>
        </h2>

        <div class="story-info">

            <span class="info-item">
                ✍️ <a href="../kullanici/profil.php?id=<?= (int) $hikaye["kullanici_id"] ?>"><?= temizle($hikaye["ad_soyad"] ?: $hikaye["kullanici_adi"]) ?></a>
            </span>

            <span class="info-item">
                🏷️ <?= temizle($hikaye["kategori_adi"] ?? "Kategorisiz") ?>
            </span>

            <span class="info-item">
                📖 <?= count($bolumler) ?> Bölüm
            </span>

            <span class="info-item">
                👁️ <?= (int)$hikaye["goruntulenme"] + 1 ?> Görüntülenme
            </span>

        </div>

        <div class="story-description">
            <?= temizle($hikaye["aciklama"] ?: "Bu hikâye için henüz açıklama eklenmemiş.") ?>
        </div>

    </section>

    <?php if ($hikayeDurumu === 'onaylandi'): ?>
    <section class="social-section" id="etkilesimler">
        <h2>💬 Beğeni, yorum ve yazarla iletişim</h2>
        <?php if ($etkilesimMesaji !== ''): ?><p class="social-notice"><?= temizle($etkilesimMesaji) ?></p><?php endif; ?>
        <?php if ($etkilesimHatasi !== ''): ?><p class="social-notice social-error"><?= temizle($etkilesimHatasi) ?></p><?php endif; ?>
        <p><strong><?= $begeniSayisi ?></strong> kişi bu hikâyeyi beğendi.</p>
        <p class="rating-summary">⭐ <strong><?= number_format($ortalamaPuan, 1) ?>/5</strong> · <?= $puanSayisi ?> puan</p>
        <?php if ($girisYapanId): ?>
            <form class="rating-form" method="post">
                <input type="hidden" name="csrf_token" value="<?= temizle($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="rate">
                <label for="hikaye_puani">Hikâyeye yıldız ver:</label>
                <select id="hikaye_puani" name="puan" required>
                    <option value="">Puan seç</option>
                    <?php for ($yildiz = 5; $yildiz >= 1; $yildiz--): ?>
                        <option value="<?= $yildiz ?>" <?= $kullaniciPuani === $yildiz ? 'selected' : '' ?>><?= $yildiz ?> yıldız</option>
                    <?php endfor; ?>
                </select>
                <button type="submit">Puanı kaydet</button>
            </form>
        <?php endif; ?>
        <?php if ($girisYapanId): ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= temizle($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="like">
                <button class="like-button" type="submit"><?= $begendi ? '❤️ Beğeniyi geri al' : '🤍 Hikâyeyi beğen' ?></button>
            </form>
        <?php else: ?>
            <p><a class="social-login" href="../kullanici/giris.php">Beğenmek veya yorum yapmak için giriş yap.</a></p>
        <?php endif; ?>

        <div class="social-grid">
            <section class="social-panel">
                <h3>Yorumlar (<?= count($yorumlar) ?>)</h3>
                <?php if ($girisYapanId): ?>
                    <form class="social-form" method="post">
                        <input type="hidden" name="csrf_token" value="<?= temizle($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="comment">
                        <label for="yorum">Hikâye hakkında yorum yaz</label>
                        <textarea id="yorum" name="yorum" maxlength="2000" required></textarea>
                        <button type="submit">Yorumu gönder</button>
                    </form>
                <?php endif; ?>
                <?php if (!$yorumlar): ?><p>Henüz yorum yok.</p><?php endif; ?>
                <?php foreach ($yorumlar as $yorum): ?>
                    <article class="comment-entry">
                        <div class="comment-meta"><strong><?= temizle($yorum['ad_soyad'] ?: $yorum['kullanici_adi']) ?> · <?= temizle($yorum['olusturma_tarihi']) ?></strong>
                            <?php if ($girisYapanId && ((int) $yorum['kullanici_id'] === (int) $girisYapanId || $adminMi)): ?>
                                <form method="post" onsubmit="return confirm('Bu yorum silinsin mi?')"><input type="hidden" name="csrf_token" value="<?= temizle($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="delete_comment"><input type="hidden" name="comment_id" value="<?= (int) $yorum['id'] ?>"><button class="comment-delete" type="submit">Yorumu sil</button></form>
                            <?php endif; ?>
                        </div>
                        <?= temizle($yorum['yorum']) ?>
                    </article>
                <?php endforeach; ?>
            </section>

            <section class="social-panel">
                <h3>Yazarla iletişim</h3>
                <?php if ($girisYapanId && !$sahibiMi): ?>
                    <p>Mesajın yazarın WordNest gelen kutusuna gider.</p>
                    <form class="social-form" method="post">
                        <input type="hidden" name="csrf_token" value="<?= temizle($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="message_author">
                        <label for="yazara_mesaj">Mesajın</label>
                        <textarea id="yazara_mesaj" name="mesaj" maxlength="2000" required></textarea>
                        <button type="submit">Yazara mesaj gönder</button>
                    </form>
                <?php elseif ($sahibiMi): ?>
                    <p>Bu senin hikâyen. Okur mesajlarını <a class="social-login" href="../kullanici/mesajlar.php">gelen kutundan</a> görebilirsin.</p>
                <?php else: ?>
                    <p><a class="social-login" href="../kullanici/giris.php">Yazara mesaj göndermek için giriş yap.</a></p>
                <?php endif; ?>
            </section>
        </div>
    </section>
    <?php endif; ?>

    <section class="chapter-section">

        <h2>📚 Hikâyenin Bölümleri</h2>

        <?php if (count($bolumler) > 0): ?>

            <div class="chapter-list">

                <?php foreach ($bolumler as $bolum): ?>

                    <a
                        href="bolum_oku.php?id=<?= (int)$bolum["id"] ?>"
                        class="chapter-item"
                    >
                        <span class="chapter-name">
                            <?= temizle($bolum["bolum_basligi"]) ?>
                        </span>

                        <span class="chapter-number">
                            <?= (int)$bolum["bolum_sirasi"] ?>. Bölüm →
                        </span>
                    </a>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-message">
                Bu hikâyeye henüz bölüm eklenmemiş.
            </div>

        <?php endif; ?>

    </section>

</main>

<footer>
    © <?= date("Y") ?> WordNest - Keyifli okumalar!
</footer>

<script src="../assets/js/gece-modu.js"></script>
<script src="../assets/js/dil-degistir.js"></script>
</body>
</html>
