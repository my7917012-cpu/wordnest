
<?php
session_start();

require_once __DIR__ . "/../config/baglanti.php";
require_once __DIR__ . "/../includes/argo_filtre.php";

$bolumId = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($bolumId <= 0) {
    header("Location: ../index.php");
    exit;
}

/* BÖLÜM VE HİKÂYE BİLGİLERİNİ GETİR */
$sorgu = $db->prepare(
    "SELECT
        b.id AS bolum_id,
        b.bolum_basligi,
        b.icerik,
        b.bolum_sirasi,
        h.id AS hikaye_id,
        h.kullanici_id AS yazar_id,
        h.baslik AS hikaye_basligi,
        h.durum,
        h.kullanici_id AS hikaye_sahibi_id,
        k.kullanici_adi,
        k.ad_soyad
     FROM bolumler b
     INNER JOIN hikayeler h ON b.hikaye_id = h.id
     INNER JOIN kullanicilar k ON h.kullanici_id = k.id
     WHERE b.id = ?
     LIMIT 1"
);

$sorgu->execute([$bolumId]);
$bolum = $sorgu->fetch();

if (!$bolum) {
    header("Location: ../index.php");
    exit;
}

/* TASLAK HİKÂYELERİ SADECE SAHİBİ VE ADMİN OKUYABİLİR */
$girisYapildi = isset($_SESSION["kullanici_id"]);

$adminMi = $girisYapildi &&
    in_array(($_SESSION["rol"] ?? ""), ["admin", "root_admin"], true);

$sahibiMi = $girisYapildi &&
    (int) $_SESSION["kullanici_id"] ===
    (int) $bolum["hikaye_sahibi_id"];

$bolumDurumu = mb_strtolower(trim((string) $bolum["durum"]), "UTF-8");
if ($bolumDurumu !== "onaylandi" && !$sahibiMi && !$adminMi) {
    header("Location: ../index.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$yorumHatasi = '';
$yorumMesaji = (string) ($_GET['yorum'] ?? '') === 'eklendi' ? 'Bölüm yorumun eklendi.' : '';
$actorId = (int) ($_SESSION['kullanici_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'chapter_comment') {
    if ($actorId < 1) {
        $yorumHatasi = 'Yorum yazmak için önce giriş yap.';
    } elseif (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $yorumHatasi = 'Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar dene.';
    } else {
        $yorumMetni = trim((string) ($_POST['yorum'] ?? ''));
        if ($yorumMetni === '' || mb_strlen($yorumMetni, 'UTF-8') > 2000) {
            $yorumHatasi = 'Yorum 1 ile 2000 karakter arasında olmalı.';
        } elseif (wordnestArgoVarMi($db, $actorId, 'bolum_yorumu', $yorumMetni)) {
            $yorumHatasi = 'Yorumlarda argo veya hakaret kullanılamaz.';
        } else {
            try {
                wnCallProcedure($db, 'sp_add_chapter_comment', [$actorId, (int) $bolum['bolum_id'], $yorumMetni]);
                header('Location: bolum_oku.php?id=' . (int) $bolum['bolum_id'] . '&yorum=eklendi#bolum-yorumlari');
                exit;
            } catch (Throwable $e) {
                error_log('WordNest chapter comment failed: ' . $e->getMessage());
                $yorumHatasi = 'Yorum eklenemedi. Sayfayı yenileyip tekrar dene.';
            }
        }
    }
}
$bolumYorumlari = [];
if ($bolumDurumu === 'onaylandi') {
    $yorumSorgu = $db->prepare("SELECT y.id, y.kullanici_id, y.yorum, y.olusturma_tarihi, u.kullanici_adi, u.ad_soyad FROM yorumlar y JOIN kullanicilar u ON u.id = y.kullanici_id WHERE y.bolum_id = ? AND y.durum = 'onaylandi' ORDER BY y.olusturma_tarihi DESC LIMIT 100");
    $yorumSorgu->execute([(int) $bolum['bolum_id']]);
    $bolumYorumlari = $yorumSorgu->fetchAll();
}
if ($bolumDurumu === "onaylandi" && $girisYapildi && !$sahibiMi) {
    try {
        wnCallProcedure($db, 'sp_save_reading_progress', [
            (int) $_SESSION['kullanici_id'],
            null,
            (int) $bolum['hikaye_id'],
            null,
            (int) $bolum['bolum_id']
        ]);
    } catch (PDOException $e) {
        // Chapter reading remains available until the reading-history table is installed.
    }
}

$hikayeId = (int) $bolum["hikaye_id"];
$bolumSirasi = (int) $bolum["bolum_sirasi"];

/* ÖNCEKİ BÖLÜM */
$oncekiSorgu = $db->prepare(
    "SELECT id
     FROM bolumler
     WHERE hikaye_id = ?
       AND bolum_sirasi < ?
     ORDER BY bolum_sirasi DESC
     LIMIT 1"
);

$oncekiSorgu->execute([$hikayeId, $bolumSirasi]);
$oncekiBolum = $oncekiSorgu->fetch();

/* SONRAKİ BÖLÜM */
$sonrakiSorgu = $db->prepare(
    "SELECT id
     FROM bolumler
     WHERE hikaye_id = ?
       AND bolum_sirasi > ?
     ORDER BY bolum_sirasi ASC
     LIMIT 1"
);

$sonrakiSorgu->execute([$hikayeId, $bolumSirasi]);
$sonrakiBolum = $sonrakiSorgu->fetch();

$bolumIcerigi = $bolum["icerik"] ?? "";
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($bolum["bolum_basligi"]) ?> - WordNest
    </title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Georgia, "Times New Roman", serif;
            background: #fffaf5;
            color: #333;
        }

        header {
            background: #ff6b00;
            padding: 18px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            font-family: Arial, sans-serif;
        }

        header h1 {
            color: white;
            font-size: 27px;
        }

        .nav-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .nav-buttons a {
            text-decoration: none;
            padding: 11px 16px;
            border-radius: 9px;
            font-weight: bold;
            border: 2px solid white;
            transition: 0.2s;
        }

        .home-btn {
            background: white;
            color: #e85d00;
        }

        .back-btn {
            background: #e85d00;
            color: white;
        }

        .nav-buttons a:hover {
            opacity: 0.85;
            transform: translateY(-2px);
        }

        .container {
            width: 90%;
            max-width: 850px;
            margin: 40px auto;
        }

        .hikaye-bilgisi {
            text-align: center;
            margin-bottom: 30px;
        }

        .hikaye-bilgisi a {
            color: #e85d00;
            text-decoration: none;
            font-size: 16px;
            font-weight: bold;
        }

        .hikaye-bilgisi a:hover {
            text-decoration: underline;
        }

        .hikaye-adi {
            color: #777;
            font-size: 15px;
            margin-top: 12px;
        }

        .bolum-karti {
            background: white;
            padding: 45px 50px;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.06);
            border: 1px solid #f2e4d9;
        }

        .bolum-numarasi {
            color: #ff6b00;
            text-align: center;
            font-family: Arial, sans-serif;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .bolum-basligi {
            text-align: center;
            color: #333;
            font-size: 30px;
            line-height: 1.4;
            margin-bottom: 20px;
            overflow-wrap: anywhere;
        }

        .yazar {
            text-align: center;
            color: #888;
            font-family: Arial, sans-serif;
            font-size: 14px;
            margin-bottom: 30px;
        }

        .ayrac {
            width: 65px;
            height: 3px;
            background: #ff6b00;
            margin: 0 auto 35px;
            border-radius: 5px;
        }

        .bolum-icerik {
            font-size: 19px;
            line-height: 2;
            color: #444;
            overflow-wrap: anywhere;
            white-space: normal;
        }

        .yorumlar-karti{margin-top:28px;background:#fff;border:1px solid #f2e4d9;border-radius:14px;padding:25px;font-family:Arial,sans-serif;box-shadow:0 4px 18px rgba(0,0,0,.05)}
        .yorumlar-karti h2{color:#e85d00;font-size:22px;margin-bottom:14px}
        .yorum-form{display:grid;gap:10px;margin:14px 0 20px}
        .yorum-form textarea{width:100%;min-height:100px;padding:12px;border:1px solid #dfd2c8;border-radius:8px;font:inherit;resize:vertical}
        .yorum-form button{width:max-content;border:0;border-radius:8px;background:#e85d00;color:white;padding:11px 16px;font-weight:bold;cursor:pointer}
        .yorum-uyari{padding:10px 12px;border-radius:8px;margin:0 0 12px;background:#e7f5e9;color:#236a34}
        .yorum-hata{background:#fff0ed;color:#8d2715}
        .yorum-satiri{padding:14px 0;border-top:1px solid #eee0d5;white-space:pre-wrap;overflow-wrap:anywhere}
        .yorum-meta{color:#75685f;font-size:13px;margin-bottom:7px}
        .yorum-giris{color:#b84a00;font-weight:bold}        .bolum-navigasyon {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 30px;
            font-family: Arial, sans-serif;
        }

        .bolum-navigasyon a,
        .bolum-navigasyon span {
            display: inline-block;
            padding: 13px 20px;
            border-radius: 9px;
            text-decoration: none;
            font-weight: bold;
            text-align: center;
        }

        .onceki {
            background: #fff0e5;
            color: #e85d00;
        }

        .sonraki {
            background: #ff6b00;
            color: white;
        }

        .pasif {
            background: #eee;
            color: #999;
        }

        .bolum-navigasyon a:hover {
            opacity: 0.85;
        }

        .alt-bilgi {
            text-align: center;
            color: #999;
            font-family: Arial, sans-serif;
            font-size: 13px;
            margin-top: 30px;
            margin-bottom: 30px;
        }

        @media (max-width: 600px) {
            header {
                flex-direction: column;
                align-items: stretch;
            }

            header h1 {
                text-align: center;
            }

            .nav-buttons {
                flex-direction: column;
            }

            .nav-buttons a {
                text-align: center;
            }

            .container {
                width: 94%;
                margin: 25px auto;
            }

            .bolum-karti {
                padding: 28px 20px;
            }

            .bolum-basligi {
                font-size: 25px;
            }

            .bolum-icerik {
                font-size: 17px;
                line-height: 1.9;
            }

            .yorumlar-karti{margin-top:28px;background:#fff;border:1px solid #f2e4d9;border-radius:14px;padding:25px;font-family:Arial,sans-serif;box-shadow:0 4px 18px rgba(0,0,0,.05)}
        .yorumlar-karti h2{color:#e85d00;font-size:22px;margin-bottom:14px}
        .yorum-form{display:grid;gap:10px;margin:14px 0 20px}
        .yorum-form textarea{width:100%;min-height:100px;padding:12px;border:1px solid #dfd2c8;border-radius:8px;font:inherit;resize:vertical}
        .yorum-form button{width:max-content;border:0;border-radius:8px;background:#e85d00;color:white;padding:11px 16px;font-weight:bold;cursor:pointer}
        .yorum-uyari{padding:10px 12px;border-radius:8px;margin:0 0 12px;background:#e7f5e9;color:#236a34}
        .yorum-hata{background:#fff0ed;color:#8d2715}
        .yorum-satiri{padding:14px 0;border-top:1px solid #eee0d5;white-space:pre-wrap;overflow-wrap:anywhere}
        .yorum-meta{color:#75685f;font-size:13px;margin-bottom:7px}
        .yorum-giris{color:#b84a00;font-weight:bold}        .bolum-navigasyon {
                flex-direction: column;
            }

            .bolum-navigasyon a,
            .bolum-navigasyon span {
                width: 100%;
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

    <div class="nav-buttons">
        <a href="../index.php" class="home-btn">
            🏠 Ana Sayfaya Dön
        </a>

        <a href="oku.php?id=<?= $hikayeId ?>" class="back-btn">
            📖 Hikâyeye Geri Dön
        </a>
    </div>
</header>

<div class="container">

    <div class="hikaye-bilgisi">

        <a href="oku.php?id=<?= $hikayeId ?>">
            <?= htmlspecialchars($bolum["hikaye_basligi"]) ?>
        </a>

        <p class="hikaye-adi">
            ✍️ Yazar:
            <a href="../kullanici/profil.php?id=<?= (int) $bolum["yazar_id"] ?>"><?= htmlspecialchars($bolum["ad_soyad"] ?: $bolum["kullanici_adi"]) ?></a>
        </p>

    </div>

    <article class="bolum-karti">

        <p class="bolum-numarasi">
            <?= $bolumSirasi ?>. BÖLÜM
        </p>

        <h2 class="bolum-basligi">
            <?= htmlspecialchars($bolum["bolum_basligi"]) ?>
        </h2>

        <p class="yazar">
            WordNest Hikâye Okuma Sayfası
        </p>

        <div class="ayrac"></div>

        <div class="bolum-icerik"><?=
            nl2br(htmlspecialchars($bolumIcerigi), false)
        ?></div>

    </article>

    <?php if ($bolumDurumu === 'onaylandi'): ?>
    <section class="yorumlar-karti" id="bolum-yorumlari">
        <h2>💬 Bu bölümün yorumları (<?= count($bolumYorumlari) ?>)</h2>
        <?php if ($yorumMesaji !== ''): ?><p class="yorum-uyari"><?= htmlspecialchars($yorumMesaji, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <?php if ($yorumHatasi !== ''): ?><p class="yorum-uyari yorum-hata"><?= htmlspecialchars($yorumHatasi, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <?php if ($actorId > 0): ?>
            <form class="yorum-form" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="chapter_comment">
                <label for="yorum">Bu bölüm hakkında yorum yaz</label>
                <textarea id="yorum" name="yorum" maxlength="2000" required></textarea>
                <button type="submit">Yorumu gönder</button>
            </form>
        <?php else: ?>
            <p><a class="yorum-giris" href="../kullanici/giris.php">Yorum yazmak için giriş yap.</a></p>
        <?php endif; ?>
        <?php if (!$bolumYorumlari): ?><p>Bu bölümde henüz yorum yok.</p><?php endif; ?>
        <?php foreach ($bolumYorumlari as $yorum): ?>
            <article class="yorum-satiri">
                <div class="yorum-meta"><strong><?= htmlspecialchars($yorum['ad_soyad'] ?: $yorum['kullanici_adi'], ENT_QUOTES, 'UTF-8') ?></strong> · <?= htmlspecialchars($yorum['olusturma_tarihi'], ENT_QUOTES, 'UTF-8') ?></div>
                <?= htmlspecialchars($yorum['yorum'], ENT_QUOTES, 'UTF-8') ?>
            </article>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <div class="bolum-navigasyon">

        <?php if ($oncekiBolum): ?>

            <a
                href="bolum_oku.php?id=<?= (int) $oncekiBolum["id"] ?>"
                class="onceki"
            >
                ← Önceki Bölüm
            </a>

        <?php else: ?>

            <span class="pasif">
                İlk Bölüm
            </span>

        <?php endif; ?>

        <?php if ($sonrakiBolum): ?>

            <a
                href="bolum_oku.php?id=<?= (int) $sonrakiBolum["id"] ?>"
                class="sonraki"
            >
                Sonraki Bölüm →
            </a>

        <?php else: ?>

            <span class="pasif">
                Son Bölüm
            </span>

        <?php endif; ?>

    </div>

    <p class="alt-bilgi">
        ❤️ WordNest'te keyifli okumalar!
    </p>

</div>

<script src="../assets/js/gece-modu.js"></script>
<script src="../assets/js/dil-degistir.js"></script>
</body>
</html>

