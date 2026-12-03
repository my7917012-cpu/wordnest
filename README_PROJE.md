# WordNest Web Projesi

WordNest, kullanıcıların hikâye yazıp yayımladığı, hikâye ve kitap okuduğu bir PHP/MariaDB uygulamasıdır. Yönetim paneli kategori, kitap, hikâye ve kullanıcı işlemlerini yönetir.

## Kullanılan teknolojiler

- PHP ve Apache (XAMPP)
- MariaDB/MySQL ve phpMyAdmin
- HTML, CSS ve JavaScript
- PHPMailer ile e-posta doğrulaması
- Composer ile bağımlılık yönetimi
- `smalot/pdfparser` ile PDF metni okuma

Bağımlılık sürümleri `composer.lock` dosyasında sabitlenmiştir.

## Yerel kurulum

1. XAMPP Control Panel'de Apache ve MySQL hizmetlerini başlat.
2. Projeyi `C:\xampp\htdocs\wordnest` konumuna kopyala.
3. `database/wordnest_schema_ve_prosedurler.sql` dosyasını phpMyAdmin'de içe aktar. Bu dosya tablo yapıları, stored procedure'ler ve `islem_kayitlari` tablosunu kurar. Dosyada gerçek kullanıcı verileri yoktur.
4. `composer install` komutunu proje klasöründe çalıştır.
5. E-posta doğrulaması veya şifre yenileme kullanılacaksa Gmail ayarlarını XAMPP kurulumunda `C:\xampp\wordnest_mail.php` dosyasında tutabilir ya da proje içindeki `config/wordnest_mail.example.php` dosyasını `config/wordnest_mail.php` olarak kopyalayabilirsin. Gmail adresi ve Google uygulama şifresi gerekir. Gizli ayar dosyası kaynak paketine alınmaz. Alternatif olarak `WORDNEST_SMTP_USERNAME` ve `WORDNEST_SMTP_APP_PASSWORD` ortam değişkenlerini tanımla.
6. Veritabanı ayarlarını `WORDNEST_DB_HOST`, `WORDNEST_DB_NAME`, `WORDNEST_DB_USER` ve `WORDNEST_DB_PASSWORD` ortam değişkenleriyle değiştirebilirsin. Varsayılan ayarlar yerel XAMPP içindir.
7. Tarayıcıdan `http://localhost/wordnest/index.php` adresini aç.

## Veritabanı işlemleri ve loglar

Uygulama ekleme, değiştirme ve silme işlemlerini `CALL sp_...` ile stored procedure'lere gönderir. Her başarılı veri değişikliği `islem_kayitlari` tablosuna tarih, işlem türü, hedef tablo, kayıt kimliği ve güvenli ayrıntı bilgisiyle yazılır. Kullanıcı giriş ve çıkışları da kaydedilir.

Giriş sayfasındaki **Şifremi Unuttum** akışı, Gmail üzerinden 6 haneli kod yollar. Kodun özeti veritabanında saklanır, 60 saniye sonra geçersiz olur, başarılı kullanımda silinir ve en fazla 5 yanlış denemeye izin verir. Kod istekleri, hatalı denemeler, e-posta gönderim hataları ve başarılı yenileme `islem_kayitlari` tablosuna yazılır. SMTP ayarı yoksa e-posta ulaşmaz; `config/wordnest_mail.php` dosyasını yerel olarak oluşturup Google uygulama şifresini eklemek gerekir.

Yönetim panelindeki **İşlem Kayıtları** bölümü en son 200 kaydı gösterir. Raporlama ve kontrol sorguları `database/wordnest_sorgular.sql` dosyasındadır.

## Okur ve yazar özellikleri

- Yönetici panelindeki **Kitap Yönetimi** PDF veya TXT yükler; dosya türünü, boyutunu ve okunabilir metnini kontrol eder, yinelenen kitap kaydını engeller.
- Okurlar yayımlanmış hikâyeleri beğenebilir ve yorum yazabilir. Yorum sahibi veya yönetici yorum silebilir.
- Okur, hikâye sayfasından yazara mesaj gönderebilir. Yazar profilindeki **Mesajlarım** gelen kutusundan okuyabilir ve yanıtlayabilir.
- Okurlar kitapları kitaplıkta veya okuma sayfasında favoriye ekleyip profillerinde listeleyebilir.
- Argo ve hakaret filtresi hikâye, bölüm, profil, kitap bilgisi ve yüklenen kitap metniyle yorum ve mesajları denetler. Engellenen gönderimler `filtre_kayitlari` ve `islem_kayitlari` tablolarına kaydedilir. Ek yasaklı kelimeler `yasakli_kelimeler` tablosundan yönetilebilir.

Bu özelliklerin yazma işlemleri `sp_toggle_story_like`, `sp_add_story_comment`, `sp_delete_story_comment`, `sp_toggle_book_favorite`, `sp_send_user_message`, `sp_mark_user_message_read` ve `sp_log_profanity_block` stored procedure'leri üzerinden yürür.

## Kaynak kod haritası

| Konum | Görev |
|---|---|
| `index.php` | Ana sayfa ve öne çıkan hikâyeler |
| `hikayeler/` | Hikâye oluşturma, bölüm yönetimi ve okuma |
| `kitaplar.php`, `kitap_oku.php` | Kitap arşivi ve okuyucu |
| `kullanici/` | Kayıt, giriş, e-posta doğrulama, şifre yenileme ve profil |
| `admin/` | Yönetim paneli ve işlem kayıtları |
| `config/` | Veritabanı bağlantısı ve e-posta gönderimi |
| `database/` | Veritabanı yapısı, stored procedure'ler ve rapor sorguları |
| `assets/` | CSS ve JavaScript |
| `uploads/` | Kullanıcının yüklediği dosyalar ve görseller |

## Teslim paketi

Kaynak tesliminde `.git`, `vendor`, yerel yedek klasörleri, yüklenen kullanıcı dosyaları, XAMPP/phpMyAdmin bileşenleri ve gizli e-posta ayarları ayrı tutulmalıdır. Composer bağımlılıkları `composer install` ile yeniden kurulur. SQL teslim dosyası şema ve yordamları içerir, canlı veritabanındaki kişisel kayıtları içermez.

## Yayın

`localhost` adresi yalnızca yerel bilgisayarda çalışır. İnternetten erişim için PHP ve MariaDB destekleyen bir hosting, alan adı, canlı ortam veritabanı ve SMTP ayarı gerekir. Canlıya geçmeden önce yönetici parolaları, veritabanı kullanıcısı ve `HTTPS` ayarları yayın ortamına göre yapılandırılmalıdır.
