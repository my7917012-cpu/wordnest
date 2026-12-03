
<?php
session_start();
require_once __DIR__ . "/config/baglanti.php";
$girisYapildi = isset($_SESSION["kullanici_id"]);
$adminMi = $girisYapildi && in_array(($_SESSION["rol"] ?? ""), ["admin", "root_admin"], true);
$okunmamisBildirimSayisi = 0;
if ($girisYapildi) {
    $bildirimSayisiSorgu = $db->prepare('SELECT COUNT(*) FROM bildirimler WHERE kullanici_id = ? AND okundu = 0');
    $bildirimSayisiSorgu->execute([(int) $_SESSION['kullanici_id']]);
    $okunmamisBildirimSayisi = (int) $bildirimSayisiSorgu->fetchColumn();
}
$kategoriEmojileri = [
    "Macera" => "🗺️", "Romantik" => "❤️", "Bilim Kurgu" => "🚀",
    "Gizem" => "🔍", "Fantastik" => "🧙", "Polisiye" => "🕵️",
    "Korku" => "👻", "Dram" => "🎭", "Komedi" => "😂", "Tarih" => "🏛️",
    "Genç Kurgu" => "🎒", "Toplumsal edebiyat" => "🌍"
];

// Kategorileri getir
$kategoriSorgu = $db->query("
    SELECT * FROM kategoriler
    ORDER BY kategori_adi ASC
");
$kategoriler = $kategoriSorgu->fetchAll();

// Son eklenen yayınlanmış hikâyeler: en yeniden eskiye.
$yeniSorgu = $db->query("
    SELECT h.*, k.kullanici_adi, ka.kategori_adi
    FROM hikayeler h
    LEFT JOIN kullanicilar k ON h.kullanici_id = k.id
    LEFT JOIN kategoriler ka ON h.kategori_id = ka.id
    WHERE LOWER(TRIM(h.durum)) = 'onaylandi'
    ORDER BY h.olusturma_tarihi DESC, h.id DESC
    LIMIT 8
");
$yeniHikayeler = $yeniSorgu->fetchAll();

// Popülerlik: beğeni sayısı + yıldız puanlarının ağırlıklı katkısı.
$populerSorgu = $db->query("
    SELECT h.*, k.kullanici_adi, ka.kategori_adi,
           COALESCE(b.begeni_sayisi, 0) AS begeni_sayisi,
           COALESCE(p.ortalama_puan, 0) AS ortalama_puan,
           COALESCE(p.puan_sayisi, 0) AS puan_sayisi
    FROM hikayeler h
    LEFT JOIN kullanicilar k ON h.kullanici_id = k.id
    LEFT JOIN kategoriler ka ON h.kategori_id = ka.id
    LEFT JOIN (
        SELECT hikaye_id, COUNT(*) AS begeni_sayisi FROM begeniler GROUP BY hikaye_id
    ) b ON b.hikaye_id = h.id
    LEFT JOIN (
        SELECT hikaye_id, AVG(puan) AS ortalama_puan, COUNT(*) AS puan_sayisi FROM hikaye_puanlari GROUP BY hikaye_id
    ) p ON p.hikaye_id = h.id
    WHERE LOWER(TRIM(h.durum)) = 'onaylandi'
    ORDER BY (COALESCE(b.begeni_sayisi, 0) + COALESCE(p.puan_sayisi, 0) * COALESCE(p.ortalama_puan, 0) / 5) DESC,
             COALESCE(p.ortalama_puan, 0) DESC, COALESCE(b.begeni_sayisi, 0) DESC,
             h.goruntulenme DESC, h.olusturma_tarihi DESC
    LIMIT 4
");
$populerHikayeler = $populerSorgu->fetchAll();
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WordNest - Hikayelerin Dünyası</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/site-compact.css">
    <link rel="stylesheet" href="assets/css/gece-modu.css">
    <link rel="stylesheet" href="assets/css/dil-degistir.css">
</head>
<body>

<header class="ust-menu">
    <div class="container menu-icerik">

        <a href="index.php" class="logo">
            <span>Word</span>Nest
        </a>

        <nav class="ana-menu">
            <a href="index.php" class="aktif">Ana Sayfa</a>
            <a href="hikayeler/liste.php">Hikayeler</a>
            <a href="#kategoriler">Kategoriler</a>
        </nav>

        <div class="menu-butonlar">
            <?php if ($girisYapildi): ?>
                <?php if ($adminMi): ?><a href="admin/panel.php" class="giris-buton">Yönetim Paneli</a><?php endif; ?>
                <a href="kullanici/bildirimler.php" class="giris-buton">🔔 Bildirimler<?= $okunmamisBildirimSayisi ? ' (' . $okunmamisBildirimSayisi . ')' : '' ?></a>
                <a href="kullanici/profil.php" class="giris-buton">Profilim</a>
                <a href="kullanici/cikis.php" class="kayit-buton">Çıkış Yap</a>
            <?php else: ?>
                <a href="kullanici/giris.php" class="giris-buton">Giriş Yap</a>
                <a href="kullanici/kayit.php" class="kayit-buton">Kayıt Ol</a>
            <?php endif; ?>
        </div>

    </div>
</header>

<main>

    <section class="hero">
        <div class="container hero-icerik">

            <div class="hero-yazi">
                <span class="hero-etiket">WORDNEST'E HOŞ GELDİN</span>

                <h1>
                    Her hikayenin<br>
                    <span>bir dünyası var.</span>
                </h1>

                <p>
                    <?php if ($girisYapildi): ?>
                        WordNest'e hoş geldin! Yeni hikâyeleri keşfet veya kendi yazdıklarına devam et.
                    <?php else: ?>
                        Yeni dünyalar keşfet, birbirinden güzel hikayeleri oku ve kendi hikâyeni yazmaya başla.
                    <?php endif; ?>
                </p>

                <div class="hero-butonlar">
                    <a href="hikayeler/liste.php" class="ana-buton">
                        Hikayeleri Keşfet
                    </a>

                    <?php if ($girisYapildi): ?>
                        <a href="hikayeler/hikayelerim.php" class="ikincil-buton">Hikâyelerim</a>
                    <?php else: ?>
                        <a href="kullanici/kayit.php" class="ikincil-buton">Yazar Ol</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="hero-gorsel">
                <div class="kitap-kart">
                    <div class="kitap-emoji">📚</div>
                    <h3>Hayal Et.</h3>
                    <h3>Yaz.</h3>
                    <h3>Keşfet.</h3>
                    <p>Her kelime yeni bir başlangıçtır.</p>
                </div>
            </div>

        </div>
    </section>

    <section class="kategori-bolumu" id="kategoriler">
        <div class="container">

            <div class="bolum-baslik">
                <div>
                    <span class="ust-baslik">KEŞFET</span>
                    <h2>Kategoriler</h2>
                </div>
            </div>

            <div class="kategori-listesi">

                <?php if (count($kategoriler) > 0): ?>

                    <?php foreach ($kategoriler as $kategori): ?>

                        <a href="hikayeler/liste.php?kategori=<?php echo $kategori['id']; ?>"
                           class="kategori-karti">

                            <span><?php echo $kategoriEmojileri[$kategori["kategori_adi"]] ?? "📚"; ?></span>

                            <h3>
                                <?php echo htmlspecialchars($kategori['kategori_adi']); ?>
                            </h3>

                        </a>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="bos-mesaj">Henüz kategori eklenmemiş.</p>

                <?php endif; ?>

            </div>

        </div>
    </section>

    <section class="hikaye-bolumu">
        <div class="container">

            <div class="bolum-baslik">
                <div>
                    <span class="ust-baslik">OKURLARIN SEÇİMİ</span>
                    <h2>Popüler Hikayeler</h2>
                </div>

                <a href="hikayeler/liste.php" class="tumunu-gor">
                    Tümünü Gör →
                </a>
            </div>

            <div class="hikaye-listesi">

                <?php if (count($populerHikayeler) > 0): ?>

                    <?php foreach ($populerHikayeler as $hikaye): ?>

                        <a href="hikayeler/oku.php?id=<?php echo $hikaye['id']; ?>"
                           class="hikaye-karti">

                            <div class="hikaye-kapak">

                                <?php if (!empty($hikaye['kapak_resmi'])): ?>

                                    <img
                                        src="<?php echo htmlspecialchars($hikaye['kapak_resmi']); ?>"
                                        alt="<?php echo htmlspecialchars($hikaye['baslik']); ?>"
                                    >

                                <?php else: ?>

                                    <div class="kapak-yok">📖</div>

                                <?php endif; ?>

                            </div>

                            <div class="hikaye-bilgi">

                                <span class="hikaye-kategori">
                                    <?php echo htmlspecialchars($hikaye['kategori_adi'] ?? 'Genel'); ?>
                                </span>

                                <h3>
                                    <?php echo htmlspecialchars($hikaye['baslik']); ?>
                                </h3>

                                <p>
                                    <?php
                                    echo htmlspecialchars(
                                        mb_strimwidth($hikaye['aciklama'] ?? '', 0, 90, '...')
                                    );
                                    ?>
                                </p>

                                <div class="hikaye-yazar">
                                    ✍️ <?php echo htmlspecialchars($hikaye['kullanici_adi']); ?>
                                </div>
                                <div class="hikaye-puan">
                                    ❤️ <?php echo (int) $hikaye['begeni_sayisi']; ?>
                                    · ⭐ <?php echo number_format((float) $hikaye['ortalama_puan'], 1); ?>/5
                                    (<?php echo (int) $hikaye['puan_sayisi']; ?>)
                                </div>

                            </div>

                        </a>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="bos-mesaj">Henüz yayınlanmış hikaye bulunmuyor.</p>

                <?php endif; ?>

            </div>

        </div>
    </section>

    <section class="hikaye-bolumu yeni-hikayeler">
        <div class="container">

            <div class="bolum-baslik">
                <div>
                    <span class="ust-baslik">WORDNEST'TE YENİ</span>
                    <h2>Son Eklenen Hikayeler</h2>
                </div>
            </div>

            <div class="hikaye-listesi">

                <?php if (count($yeniHikayeler) > 0): ?>

                    <?php foreach ($yeniHikayeler as $hikaye): ?>

                        <a href="hikayeler/oku.php?id=<?php echo $hikaye['id']; ?>"
                           class="hikaye-karti">

                            <div class="hikaye-kapak">

                                <?php if (!empty($hikaye['kapak_resmi'])): ?>

                                    <img
                                        src="<?php echo htmlspecialchars($hikaye['kapak_resmi']); ?>"
                                        alt="<?php echo htmlspecialchars($hikaye['baslik']); ?>"
                                    >

                                <?php else: ?>

                                    <div class="kapak-yok">📚</div>

                                <?php endif; ?>

                            </div>

                            <div class="hikaye-bilgi">

                                <span class="hikaye-kategori">
                                    <?php echo htmlspecialchars($hikaye['kategori_adi'] ?? 'Genel'); ?>
                                </span>

                                <h3>
                                    <?php echo htmlspecialchars($hikaye['baslik']); ?>
                                </h3>

                                <p>
                                    <?php
                                    echo htmlspecialchars(
                                        mb_strimwidth($hikaye['aciklama'] ?? '', 0, 90, '...')
                                    );
                                    ?>
                                </p>

                                <div class="hikaye-yazar">
                                    ✍️ <?php echo htmlspecialchars($hikaye['kullanici_adi']); ?>
                                </div>

                            </div>

                        </a>

                    <?php endforeach; ?>

                <?php else: ?>

                    <p class="bos-mesaj">Henüz hikaye eklenmemiş.</p>

                <?php endif; ?>

            </div>

        </div>
    </section>

    <?php if (!$girisYapildi): ?>
    <section class="yazar-cagrisi">
        <div class="container yazar-icerik">
            <div>
                <span>YAZARLIĞA İLK ADIMINI AT</span>
                <h2>Kendi hikâyeni yazmaya hazır mısın?</h2>
                <p>Hayal gücünü kelimelere dök, hikâyeni WordNest topluluğuyla paylaş.</p>
            </div>
            <a href="kullanici/kayit.php" class="ana-buton">Hemen Katıl</a>
        </div>
    </section>
    <?php endif; ?>

</main>

<footer class="alt-bilgi">
    <div class="container footer-icerik">

        <a href="index.php" class="logo">
            <span>Word</span>Nest
        </a>

        <p>Hikayelerin buluştuğu yer.</p>

        <p class="telif">
            © <?php echo date("Y"); ?> WordNest. Tüm hakları saklıdır.
        </p>

    </div>
</footer>

<script src="assets/js/gece-modu.js"></script>
<script src="assets/js/dil-degistir.js"></script>
</body>
</html>
