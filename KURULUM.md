# OranLab 2 — Kurulum

## A) Otomatik yayın (önerilen)
1. Hosting al: cPanel, PHP 8.1+, MySQL, Cron Jobs, FTP.
2. GitHub'da özel (Private) bir depo aç, bu dosyaları içine koy (bunu Claude yapar).
3. Depo → Settings → Secrets and variables → Actions → şu 4 sırrı ekle: FTP_SERVER, FTP_USERNAME, FTP_PASSWORD, FTP_DIR.
4. İlk yükleme bitince tarayıcıda `siteadin.com/install.php` aç, kurulumu yap.
5. Bundan sonra her güncelleme 1-2 dakikada otomatik yayına girer. `config.php` ve `storage/` (veritabanı ayarı, önbellek) asla ezilmez.

## B) Elle kurulum
cPanel → Dosya Yöneticisi → zip'i yükle → Ayıkla → `install.php` aç.

## Kurulumdan sonra
1. Yönetim → Arşiv verisi → "İndir ve yükle" (son 5 sezon).
2. Yönetim → Genel & API → API-Football anahtarı ve planını gir.
3. Yönetim sayfasındaki cron komutunu cPanel → Cron Jobs'a ekle (her 5 dakika).
4. Üyeler → davet kodu oluştur, linki paylaş.

## Ücretsiz fikstür/sonuç: openfootball
- Kaynak: github.com/openfootball/football.json (CC0, anahtar gerekmez). Oran içermez.
- Sistem her aktif ligi 12 saatte bir kendiliğinden çeker (cron veya site ziyareti tetikler). Yönetim → Veri sayfasından elle de çekebilir, otomatiği kapatabilirsin.
- Oynanmış maçlar arşive eklenir; football-data arşivinde zaten olan maçların yalnız eksik skorları tamamlanır, oranlara dokunulmaz.
- Önümüzdeki 7 günün maçları listeye düşer. Oranı olmayan maçı tabloda seçince iddaa oranlarını elle yazarsın.
- API-Football aynı maçı getirince openfootball kopyası otomatik silinir.
