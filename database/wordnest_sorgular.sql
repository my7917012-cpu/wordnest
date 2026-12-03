-- WordNest rapor ve kontrol sorgulari
-- Sorgulari phpMyAdmin'de wordnest veritabani seciliyken calistirin.

-- 1. Yonetim ozeti: kullanici, hikaye, bolum ve kategori sayilari
SELECT 'Kullanicilar' AS metrik, COUNT(*) AS toplam FROM kullanicilar
UNION ALL SELECT 'Hikayeler', COUNT(*) FROM hikayeler
UNION ALL SELECT 'Bolumler', COUNT(*) FROM bolumler
UNION ALL SELECT 'Kategoriler', COUNT(*) FROM kategoriler
UNION ALL SELECT 'Kitaplar', COUNT(*) FROM kitap_dosyalari;

-- 2. Hikayelerin yayin durumuna gore dagilimi
SELECT durum, COUNT(*) AS hikaye_sayisi
FROM hikayeler
GROUP BY durum
ORDER BY hikaye_sayisi DESC;

-- 3. En cok okunan hikayeler
SELECT h.id, h.baslik, u.kullanici_adi AS yazar, h.goruntulenme,
       COUNT(b.id) AS bolum_sayisi
FROM hikayeler AS h
LEFT JOIN kullanicilar AS u ON u.id = h.kullanici_id
LEFT JOIN bolumler AS b ON b.hikaye_id = h.id
GROUP BY h.id, h.baslik, u.kullanici_adi, h.goruntulenme
ORDER BY h.goruntulenme DESC, h.id DESC
LIMIT 10;

-- 4. Kategorilere gore hikaye ve kitap sayilari
SELECT k.id, k.kategori_adi,
       COUNT(DISTINCT h.id) AS hikaye_sayisi,
       COUNT(DISTINCT d.id) AS kitap_sayisi
FROM kategoriler AS k
LEFT JOIN hikayeler AS h ON h.kategori_id = k.id
LEFT JOIN kitap_dosyalari AS d ON d.kategori_id = k.id
GROUP BY k.id, k.kategori_adi
ORDER BY k.kategori_adi;

-- 5. Hikaye basina bolum sayisi
SELECT h.id, h.baslik, h.durum, COUNT(b.id) AS bolum_sayisi
FROM hikayeler AS h
LEFT JOIN bolumler AS b ON b.hikaye_id = h.id
GROUP BY h.id, h.baslik, h.durum
ORDER BY bolum_sayisi DESC, h.baslik;

-- 6. Kullanici rollerinin dagilimi
SELECT rol, COUNT(*) AS kullanici_sayisi
FROM kullanicilar
GROUP BY rol
ORDER BY rol;

-- 7. En son okuma ilerlemeleri (yonetim raporu)
SELECT g.id, u.kullanici_adi, COALESCE(k.baslik, h.baslik) AS eser,
       CASE WHEN g.kitap_id IS NOT NULL THEN 'Kitap' ELSE 'Hikaye' END AS eser_turu,
       g.son_sayfa, g.son_bolum_id, g.son_okuma_tarihi
FROM okuma_gecmisi AS g
JOIN kullanicilar AS u ON u.id = g.kullanici_id
LEFT JOIN kitap_dosyalari AS k ON k.id = g.kitap_id
LEFT JOIN hikayeler AS h ON h.id = g.hikaye_id
ORDER BY g.son_okuma_tarihi DESC
LIMIT 100;

-- 8. Islem kayitlarinin islem turu ve tabloya gore ozeti
SELECT islem, tablo_adi, COUNT(*) AS islem_sayisi,
       MAX(olusturma_tarihi) AS son_islem
FROM islem_kayitlari
GROUP BY islem, tablo_adi
ORDER BY son_islem DESC;

-- 9. Son 100 islem kaydi
SELECT l.id, l.olusturma_tarihi, l.actor_user_id,
       COALESCE(u.kullanici_adi, 'Misafir veya silinmis kullanici') AS aktor,
       l.islem, l.tablo_adi, l.kayit_id, l.ayrinti
FROM islem_kayitlari AS l
LEFT JOIN kullanicilar AS u ON u.id = l.actor_user_id
ORDER BY l.id DESC
LIMIT 100;

-- 10. Haftalik hikaye ve kitap ekleme raporu
SELECT DATE(olusturma_tarihi) AS gun, COUNT(*) AS hikaye_sayisi
FROM hikayeler
WHERE olusturma_tarihi >= CURRENT_DATE - INTERVAL 6 DAY
GROUP BY DATE(olusturma_tarihi)
ORDER BY gun;

SELECT DATE(eklenme_tarihi) AS gun, COUNT(*) AS kitap_sayisi
FROM kitap_dosyalari
WHERE eklenme_tarihi >= CURRENT_DATE - INTERVAL 6 DAY
GROUP BY DATE(eklenme_tarihi)
ORDER BY gun;

-- 11. Yetim kayit kontrolu. Her iki sonucun da sifir olmasi beklenir.
SELECT COUNT(*) AS sahipsiz_hikaye_sayisi
FROM hikayeler AS h
LEFT JOIN kullanicilar AS u ON u.id = h.kullanici_id
WHERE u.id IS NULL;

SELECT COUNT(*) AS hikayesiz_bolum_sayisi
FROM bolumler AS b
LEFT JOIN hikayeler AS h ON h.id = b.hikaye_id
WHERE h.id IS NULL;

-- 12. Kurulu stored procedure'leri listele
SELECT ROUTINE_NAME, ROUTINE_TYPE, CREATED, LAST_ALTERED
FROM information_schema.ROUTINES
WHERE ROUTINE_SCHEMA = DATABASE()
ORDER BY ROUTINE_TYPE, ROUTINE_NAME;

-- 13. Hikaye begeni ve yorum ozeti
SELECT h.id, h.baslik, COUNT(DISTINCT b.id) AS begeni_sayisi,
       COUNT(DISTINCT y.id) AS onayli_yorum_sayisi
FROM hikayeler h
LEFT JOIN begeniler b ON b.hikaye_id = h.id
LEFT JOIN yorumlar y ON y.hikaye_id = h.id AND y.durum = 'onaylandi'
GROUP BY h.id, h.baslik
ORDER BY begeni_sayisi DESC, onayli_yorum_sayisi DESC;

-- 14. En cok favorilenen kitaplar
SELECT k.id, k.baslik, k.yazar, c.kategori_adi, COUNT(f.kullanici_id) AS favori_sayisi
FROM kitap_dosyalari k
JOIN kategoriler c ON c.id = k.kategori_id
LEFT JOIN kitap_favorileri f ON f.kitap_id = k.id
GROUP BY k.id, k.baslik, k.yazar, c.kategori_adi
ORDER BY favori_sayisi DESC, k.baslik;

-- 15. Yazarlarin okunmamis mesaj sayilari
SELECT u.id, u.kullanici_adi, COUNT(m.id) AS okunmamis_mesaj
FROM kullanicilar u
LEFT JOIN yazar_mesajlari m ON m.alici_id = u.id AND m.okundu = 0
GROUP BY u.id, u.kullanici_adi
HAVING COUNT(m.id) > 0
ORDER BY okunmamis_mesaj DESC;

-- 16. Argo filtresinin engelledigi iceriklerin raporu
SELECT icerik_turu, COUNT(*) AS engellenen_gonderi,
       MAX(tarih) AS son_engelleme
FROM filtre_kayitlari
WHERE islem = 'engellendi'
GROUP BY icerik_turu
ORDER BY engellenen_gonderi DESC;
