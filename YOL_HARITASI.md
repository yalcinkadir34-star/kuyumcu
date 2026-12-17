# Kuyumcu Atölye Uygulaması: Yol Haritası

> Bu dosya projenin **hafızasıdır**. Yapılan her geliştirme, alınan her karar ve
> sıradaki işler burada tutulur. Bir şey hatırlanmak istendiğinde önce bu dosya okunur.
> Her geliştirmeden sonra güncellenir ve commit edilir.

**Son güncelleme:** 30.09.2026
**Mevcut sürüm:** 0.4: Yedekleme (buton + günde 3 otomatik + Google Drive)

---

## 1. Proje Özeti

Web tabanlı kuyumcu atölyesi yönetim uygulaması. Amaç:

- Atölyenin kendi hesaplarını takip etmek (kasa, has altın, işçilik vb.)
- Kuyumcu atölyesindeki iş/hesap hareketlerini takip etmek
- Müşterilerin cari hesaplarını tutmak

> Detaylı özellikler kullanıcı tarafından ileride aktarılacak (bkz. Bölüm 5).

---

## 2. Teknik Altyapı (Kararlar)

| Konu | Karar | Not |
|---|---|---|
| Dil / Framework | **PHP 8.3 + Laravel 13** | Laravel 13.34 kuruldu |
| Veritabanı | **MySQL 8.4** | Veritabanı adı: `kuyumcu`, karakter seti `utf8mb4_turkish_ci` (Türkçe sıralama doğru çalışsın diye) |
| Arayüz | **Blade + Tailwind CSS 4** (Vite ile derleniyor) | Ek JS framework yok, sade tutuldu |
| Yerel ortam | **Laragon 8.7** (Windows) | PHP, MySQL, Composer, Node 22 içinde geliyor |
| Proje klasörü | `C:\laragon\www\kuyumcu` | Laragon otomatik olarak `http://kuyumcu.test` adresini açar |
| Versiyon kontrol | **Git + GitHub** | Her geliştirme ayrı commit ve GitHub'a push |
| GitHub deposu | [yalcinkadir34-star/kuyumcu](https://github.com/yalcinkadir34-star/kuyumcu) (Private) | Dal: `main` |
| Commit yazarı | Kadir &lt;yalcinkadir34@gmail.com&gt; | 30.09.2026'dan itibaren (ilk 2 commit eski e-postayla) |
| Saat dilimi | `Europe/Istanbul` | `.env` → `APP_TIMEZONE` |
| Dil | Türkçe (`APP_LOCALE=tr`) | |
| Oturum / Cache / Kuyruk | MySQL (database driver) | Ek servis (Redis vb.) gerekmez |

### Derlenmiş CSS/JS (`public/build`) neden git'te?
Normalde Laravel bu klasörü git'e koymaz, sunucuda `npm run build` yapılır. Paylaşımlı
hosting'lerde Node.js olmayabileceği için **derlenmiş dosyalar commit ediliyor**. Böylece
sunucuda sadece `git pull` + `composer install` yeterli olur.
➜ **Kural:** CSS/Blade/JS değiştiğinde commit öncesi `npm run build` çalıştırılmalı.

---

## 3. Yerel Geliştirme Ortamı

### Günlük çalıştırma (02.10.2026'dan itibaren otomatik)
- **Windows'a giriş yapınca sistem kendiliğinden açılır.** "Kuyumcu Sistem" görevi MySQL'i ve siteyi başlatır
  → **http://localhost:8000** (`scripts/sistemi-baslat.ps1`, görev kurulumu: `scripts/windows-baslangic-gorevi.ps1`)
- Elle başlatmak gerekirse: `powershell -ExecutionPolicy Bypass -File scripts\sistemi-baslat.ps1`
- Alternatif: Laragon → **Start All** → `http://kuyumcu.test` (MySQL zaten açıksa Laragon uyarı verebilir, zararsız)
- Veritabanını görmek için: Laragon → **Database** (HeidiSQL açılır, kullanıcı `root`, şifre boş)

### Windows görevleri (Görev Zamanlayıcı)
| Görev | Ne zaman | Ne yapar |
|---|---|---|
| **Kuyumcu Sistem** | Windows girişinde | MySQL + site (localhost:8000) başlatır, açıksa dokunmaz |
| **Kuyumcu Yedek** | Her gün 10:00, 15:00, 20:00 (kaçarsa açılınca) | `php artisan yedek:al` |
- İkisi de pencere açmadan (`conhost --headless`) çalışır
- Kaldırmak: `Unregister-ScheduledTask -TaskName "Kuyumcu Sistem" -Confirm:$false` (yedek için "Kuyumcu Yedek")

### Yönetici hesabı
- Kullanıcı adı ve ilk şifre `.env` dosyasında: `ADMIN_USERNAME` / `ADMIN_PASSWORD` (v0.10.1'den beri girişte sadece şifre sorulur)
- Hesap `php artisan db:seed` ile oluşturulur (varsa dokunmaz)
- `.env` git'e **gönderilmez**, şifre sadece yerelde durur

### Sık kullanılan komutlar
| Komut | Ne işe yarar |
|---|---|
| `php artisan migrate` | Yeni veritabanı tablolarını oluşturur |
| `php artisan migrate:fresh --seed` | ⚠️ Veritabanını **sıfırlar**, yöneticiyi yeniden oluşturur (sadece geliştirmede) |
| `php artisan test` | Otomatik testleri çalıştırır |
| `npm run build` | CSS/JS'i derler (commit öncesi) |
| `npm run dev` | Geliştirirken CSS/JS'i canlı derler |

---

## 4. Yapılanlar (Değişiklik Günlüğü)

### ✅ v0.1: Altyapı, Giriş, Ana Sayfa (29.09.2026)

**Ortam kurulumu**
- Laragon 8.7 (PHP 8.3.33, MySQL 8.4.3, Composer 2.10, Node 22) ve Git 2.55 winget ile kuruldu
- PHP `zip` eklentisi açıldı (Composer hızı için)
- Laravel 13 projesi `C:\laragon\www\kuyumcu` içinde oluşturuldu
- MySQL'de `kuyumcu` veritabanı açıldı (`utf8mb4_turkish_ci`)

**Veritabanı**
- `users` tablosu atölyeye uyarlandı:
  - `username` (benzersiz): giriş e-posta yerine **kullanıcı adı** ile yapılıyor
  - `email`: isteğe bağlı
  - `role`: `admin` (Yönetici) / `personel` (Personel)
  - `is_active`: pasif kullanıcı giriş yapamaz, oturumu açıksa atılır
  - `last_login_at`: son giriş zamanı
- Laravel'in standart tabloları: `sessions`, `cache`, `jobs`, `password_reset_tokens`
- `DatabaseSeeder`: `.env`'deki bilgilerle ilk yönetici hesabını oluşturur

**Giriş sistemi** (`/giris`)
- Kullanıcı adı + şifre, "Beni hatırla"
- Kaba kuvvet koruması: 1 dakikada 5 hatalı denemeden sonra geçici engel
- Pasif kullanıcı kontrolü (`EnsureUserIsActive` middleware, `active` takma adı)
- Çıkış (`POST /cikis`)
- Giriş yapmamış kullanıcı her sayfada `/giris`'e yönlendirilir

**Ana sayfa / Dashboard** (`/`)
- Yan menü (mobilde açılır/kapanır): Ana Sayfa, Cariler, Kasa, Atölye, Stok, Raporlar, Ayarlar
  - Henüz yapılmayan modüller "Yakında" etiketiyle pasif görünüyor
- Özet kartları (Toplam Cari, Kasa TL, Has Altın Bakiyesi, Bugünkü İşlemler): şimdilik boş, modüller gelince dolacak
- "Son Hareketler" alanı (boş durum) ve oturum bilgisi kartı
- Türkçe tarih, altın/koyu renk teması

**Testler** (`tests/Feature/AuthTest.php`: 9 test, hepsi geçiyor)
- Yönlendirme, başarılı/başarısız giriş, pasif kullanıcı, deneme sınırı, çıkış, dashboard görüntüleme

**Önemli dosyalar**
| Dosya | Görevi |
|---|---|
| `app/Http/Controllers/Auth/LoginController.php` | Giriş / çıkış |
| `app/Http/Controllers/DashboardController.php` | Ana sayfa verileri |
| `app/Http/Middleware/EnsureUserIsActive.php` | Pasif kullanıcıyı çıkarır |
| `app/Models/User.php` | Kullanıcı modeli, roller |
| `config/kuyumcu.php` | Uygulamaya özel ayarlar (ilk yönetici) |
| `routes/web.php` | Adresler |
| `resources/views/layouts/app.blade.php` | Ana şablon + yan menü |
| `resources/views/auth/login.blade.php` | Giriş sayfası |
| `resources/views/dashboard.blade.php` | Ana sayfa |
| `resources/css/app.css` | Tema renkleri (`gold-*` tonları) |

### ✅ GitHub bağlantısı (30.09.2026)
- Private depo oluşturuldu: `https://github.com/yalcinkadir34-star/kuyumcu`
- GitHub'ın otomatik README'si yerel README ile birleştirildi (yerel sürüm korundu)
- İlk push kullanıcı tarafından Git Bash'ten yapıldı. GitHub girişi Windows'a (Git Credential Manager) kaydedildi, sonraki push'lar otomatik
- Commit yazarı "Kadir &lt;yalcinkadir34@gmail.com&gt;" olarak ayarlandı (sadece bu projede)

### ✅ v0.2: Cari, Kasa ve Genel Bilanço (30.09.2026)

**Temel tasarım kararı: çok birimli hesap**
Kuyumculukta hesap sadece TL değil. Her cari ve kasa **her birim için ayrı bakiye** tutar.
Birimler `currencies` tablosunda: **TRY** (2 ondalık), **USD**, **EUR**, **HAS** (has altın, gram, 3 ondalık).
Yeni birim (ör. 22 ayar, gümüş) eklemek için tabloya satır eklemek yeterli.

**Hareket (işlem) mantığı**: tek tablo `transactions`
- Tutar her zaman pozitif. Cariye ve kasaya etkisi `account_direction` / `cash_direction` alanlarında (+1 / −1 / 0)
- Bakiye = `SUM(tutar × yön)`. Yönler hareket türünden **otomatik** hesaplanır (`app/Enums/TransactionType.php`)

| İşlem türü | Cari | Kasa | Örnek |
|---|---|---|---|
| Tahsilat | alacaklanır (borcu azalır) | + giriş | Müşteri borcunu ödedi |
| Ödeme | borçlanır | − çıkış | Tedarikçiye ödeme yaptık |
| Cari Borçlandırma | borçlanır | — | Veresiye satış, işçilik bedeli |
| Cari Alacaklandırma | alacaklanır | — | Cariden emanet/alış |
| Kasa Giriş | — | + giriş | Cari dışı gelir |
| Kasa Çıkış | — | − çıkış | Kira, fatura, gider |

**Bakiye yorumu (cari):** pozitif = **B (Borçlu)**, cari bize borçlu. Negatif = **A (Alacaklı)**, biz cariye borçluyuz.

**Hassasiyet:** Veritabanında `decimal(18,3)`. PHP'de hesaplar "binde bir" birimli tam sayılarla yapılıyor
(`app/Support/Amount.php`), yani kuruş/miligram kayması yok.
**Tutar girişi:** Türk biçimi, `1.250,50` / `2,5` / `12,345`. Belirsiz olan `1.500` reddedilir
(bin beş yüz mü, bir buçuk mu anlaşılmaz). Birimin ondalık sınırı kontrol edilir (TL'de en fazla 2 hane).

**Ekranlar**
- **Cariler** (`/cariler`): arama, tür/durum filtresi, her birim için bakiye sütunu (B/A işaretli)
- **Cari detay**: birim bazında bakiye kartları, hızlı işlem butonları, **cari ekstre**
  (tarih aralığı, devreden bakiye, yürüyen bakiye, dönem sonu bakiyesi)
- **Kasalar** (`/kasalar`): nakit/banka/POS, birim bazında mevcut, toplam satırı, kasa hareketleri ekstresi
  - Varsayılan olarak **Merkez Kasa** oluşturuldu
- **Hareketler** (`/hareketler`): tüm işlemler, filtreleme, düzenleme. İşlem formu türe göre cari/kasa alanlarını gösterip gizliyor
  - "Kaydet ve Yeni" ile art arda giriş yapılabiliyor
- **Ana sayfa:** aktif cari sayısı, kasa TL ve has mevcudu, bugünkü işlem sayısı, **Genel Bilanço**, son hareketler
  - **Genel Bilanço:** her birim için Kasa + Alacaklarımız − Borçlarımız = **Net Durum**

**Yetkiler**
- Cari/kasa/hareket ekleme ve düzenleme: tüm kullanıcılar
- Silme: sadece **Yönetici**. Hareketi olan cari/kasa silinemez, pasif yapılır

**Teknik**
- Yeni tablolar: `currencies`, `accounts`, `cash_registers`, `transactions`
- Adresler Türkçe: `/cariler/yeni`, `/cariler/5/duzenle` (`AppServiceProvider` → `resourceVerbs`)
- Türkçe doğrulama mesajları: `lang/tr/validation.php`, sayfalama: `lang/tr.json`
- Ortak CSS sınıfları (`.card`, `.btn`, `.input`, `.table`, `.badge`): `resources/css/app.css`
- Testler: `tests/Unit/AmountTest.php`, `tests/Feature/CariKasaTest.php` (toplam 38 test, hepsi geçiyor)

| Dosya | Görevi |
|---|---|
| `app/Enums/TransactionType.php` | İşlem türleri ve cari/kasa etkileri |
| `app/Support/Amount.php` | Tutar okuma/biçimlendirme, hassas hesap |
| `app/Support/Balances.php` | Cari/kasa bakiyeleri ve genel bilanço sorguları |
| `app/Support/Ledger.php` | Ekstre (devir + yürüyen bakiye) |
| `resources/views/partials/ledger.blade.php` | Cari ve kasa ekstresi tablosu |

### ✅ v0.3: Atölye / Fason İşçilik (30.09.2026)

**Kullanıcının anlattığı iş akışı**
- Firmalar döküm ürünlerini atölyeye getirir, atölye fason işçilik (cila vb.) yapar
- Ürün tartılır, **milyem ürüne ve müşteriye göre değişir** ve elle girilir (0,585 / 0,595 …)
  - Örnek: 200 gr × 0,585 = **117 gr has**
- İşlem (cila) sırasında ürün incelir ve **fire** verir. Ortalama %20 civarında ama kesin değer
  teslimde **tartılarak** girilir. Örnek: 200 → 160 gr, **40 gr fire**
- Ürün, fire vermiş haliyle ve belli bir **işçilik** ücretiyle firmaya geri gönderilir
- Fire tozları **aylık rafine/remat** edilerek bir kısmı geri kazanılır (henüz yapılmadı, bkz. Bölüm 5)

**Yapılanlar**
- **Atölyeye Giriş** (`/atolye/yeni`): firma, ürün, brüt gram, milyem, giriş tarihi
  - Has karşılığı formda canlı hesaplanır
  - Milyem `0,585`, `0.585` veya `585` olarak yazılabilir. Firmanın son milyemi otomatik önerilir
  - Fiş no otomatik: A00001, A00002…
- **Teslim (Çıkış)**: tartıdaki net gram, çıkış tarihi, işçilik
  - Fire gram, fire oranı (%), fire has ve çıkış has otomatik hesaplanır (canlı önizleme)
  - İşçilik iki şekilde girilebilir: **gram başı** (× çıkış gramı) veya **toplam tutar**
  - İşçilik birimi seçilebilir: TL / USD / EUR / **Has altın**
  - Firmanın son işçilik ayarı (tip, ücret, birim) teslim formuna otomatik gelir
  - Teslimde işçilik firmanın carisine **otomatik "Cari Borçlandırma"** olarak işlenir (belge no = fiş no)
  - Teslim bilgileri sonradan düzeltilebilir, cari kaydı da güncellenir
  - Yönetici teslimi geri alabilir, bu durumda işçilik cari kaydı silinir
- **Atölye listesi** (`/atolye`): Atölyede / Teslim edilen / Tümü sekmeleri, firma, tarih ve arama filtresi
  - Özet kartları: atölyedeki fiş sayısı ve gramı, atölyedeki has (emanet), bu ayın fire gramı, has karşılığı ve ortalama oranı
- Giriş bilgileri teslimden sonra düzeltilirse fire yeniden hesaplanır

**~~Varsayım: altın emanet, cariye has yazılmaz~~** → v0.3.1'de kullanıcı düzeltti, aşağıya bakın.

### ✅ v0.3.1: Atölye has hareketleri cariye işleniyor (01.10.2026)

**Kullanıcı geri bildirimi:** "Mustafa'nın carisine 26,25 gr × 0,595 ile giriş yaptım ama ona olan borcum artmadı, artması lazım."

**Cariye etkiler (hepsi otomatik, fişe bağlı):**
| Olay | Cari kaydı | Birim | Örnek (200 gr × 0,585, çıkış 160 gr) |
|---|---|---|---|
| Atölyeye giriş | Cari **Alacak** (firmaya borçlanırız) | HAS | 117,000 gr |
| Teslim | Cari **Borç** (geri verdiğimiz) | HAS | 93,600 gr |
| Fire, **firma üstlenirse** | Cari **Borç** | HAS | 23,400 gr, fiş için has bakiyesi 0 olur |
| Fire, **atölye üstlenirse** | kayıt yok | | 23,400 gr firmaya borcumuz kalır |
| İşçilik | Cari **Borç** | TL/döviz/HAS | 2.400 ₺ |

- Teslim formuna **"Fireyi kim üstleniyor? Firma / Atölye"** seçimi eklendi. Firmanın son seçimi hatırlanır, varsayılan: Firma
- Giriş düzenlenirse (gram, milyem, firma) cari kayıtları da güncellenir. Fiş silinirse kayıtları da silinir
- Teslim geri alınırsa teslim, fire ve işçilik kayıtları silinir, giriş kaydı kalır
- Fişe bağlı cari kayıtları **Hareketler ekranından düzenlenemez veya silinemez**, kullanıcı fişe yönlendirilir (tutarsızlık olmasın)
- **Genel bilançoya "Atölyede" sütunu** eklendi: atölyedeki ürünlerin has karşılığı varlık olarak sayılır
  (firmaya olan has borcuyla dengelenir). Net = Kasa + Atölyede + Alacaklar − Borçlar
- Migration, daha önce girilmiş fişleri otomatik olarak cariye işledi (Mustafa / A00001 → 15,619 gr has alacak)
- Yeni alanlar: `work_orders.in_transaction_id`, `out_transaction_id`, `fire_transaction_id`, `fire_bearer`
- Testler: 68 test, hepsi geçiyor

**Teknik**
- Yeni tablo: `work_orders`. Model: `app/Models/WorkOrder.php` (`deliver()`, `undeliver()`)
- Hesaplar: `app/Support/Workshop.php`. Milyem "on binde bir" tam sayıyla, gram "binde bir" tam sayıyla hesaplanıyor, yuvarlama hatası yok
- Veritabanında milyem `decimal(5,4)`, gramlar `decimal(12,3)`
- Testler: `tests/Unit/WorkshopTest.php`, `tests/Feature/AtolyeTest.php` (toplam 61 test, hepsi geçiyor)

> ⚠️ v0.3 ve v0.3.1'deki tek seferlik "teslim", "fire kaydı" ve "fireyi kim üstleniyor" yapısı
> v0.3.2'de **kaldırıldı**. Güncel mantık aşağıda.

### ✅ v0.3.2: Parçalı çıkış, fire cariye işlenmiyor (01.10.2026)

**Kullanıcı geri bildirimi:** "Sadece yapılan işlemin giriş-çıkışını yapacağız, fire işlemini yapmayacağız.
26,25 giriş oldu, 6,97 çıkış oldu, aradaki kalan atölyede kalacak."

**Güncel atölye mantığı**
- Bir giriş fişinden **birden fazla çıkış** yapılabilir (`work_order_deliveries` tablosu)
- **Giriş:** has karşılığı → cari **alacak** (firmaya has borçlanırız)
- **Her çıkış:** çıkan gramın has karşılığı → cari **borç**, işçilik → cari **borç**
- **Atölyede kalan** = giriş − çıkışlar. Firmaya o kadar has borcumuz devam eder
- **Fire cariye hiç işlenmez.** İş bitince "Fişi Kapat" denirse kalan miktar **sadece raporda** fire olarak görünür
  - Kapalı fiş yönetici tarafından tekrar açılabilir
- Çıkış, atölyede kalandan fazla olamaz. Giriş gramı, yapılmış çıkışların altına düşürülemez
- Yönetici bir çıkışı silebilir, bağlı cari kayıtları da silinir
- Milyem veya firma değiştirilirse giriş ve tüm çıkışların cari kayıtları yeniden hesaplanır
- Çıkış formunda işçilik varsayılanları firmanın son çıkışından gelir
- Fişe bağlı cari kayıtları Hareketler ekranından değiştirilemez, fişe yönlendirilir

**Ekranlar**
- Fiş detayı: Giriş | Has karşılığı | Çıkan | **Atölyede kalan** (kapalıysa **Fire**), çıkışlar tablosu, yeni çıkış formu
  (canlı önizleme: çıkan has, kalacak gram, işçilik), fişi kapat
- Atölye listesi: Atölyede / Tamamlanan / Tümü. Sütunlar: giriş, milyem, has, çıkan, kalan (%)
- Özet kartları: atölyede kalan gram ve has, bu ayın çıkışları, bu ay kapanan fişlerin firesi
- Bilanço "Atölyede" sütunu: açık fişlerde kalan has

**Veri dönüşümü (migration 2026_10_01_000002)**
- Eski tek seferlik teslimler çıkış kaydına dönüştürüldü, **fire cari kayıtları silindi**
- Kalanı olan fişler tekrar "atölyede" durumuna alındı
- Mustafa / A00001: 26,250 gr giriş, 6,970 gr çıkış, 19,280 gr atölyede. Has bakiyesi 53,546 gr (biz borçluyuz)
- Migration öncesi yerel veritabanı yedeği: `storage/app/yedek/kuyumcu-2026-10-01-oncesi.sql` (git'e gitmez)

**Teknik**
- Yeni: `app/Models/WorkOrderDelivery.php`, `app/Support/LinkedTransaction.php` (bağlı cari kaydı oluştur/güncelle/sil)
- `work_orders`'tan teslim, fire ve işçilik sütunları kaldırıldı, `closed_at` eklendi. Durumlar: `atolyede` | `tamamlandi`
- Adresler: `POST /atolye/{id}/cikis`, `DELETE /atolye/{id}/cikis/{cikis}`, `POST|DELETE /atolye/{id}/kapat`
- Testler: 65 test, hepsi geçiyor

### ✅ v0.3.3: İşçilik milyem olarak, ayar milyemine eklenir (01.10.2026)

**Kullanıcı geri bildirimi:** "Ürün 26,25 ile girdi, 0,010 işçilikle aldık, yani 0,595 ile aldık.
6,97 teslim ettik, 0,040 işçilikle, yani 0,625 ile teslim ettik. Has borcumuz 57,49 olmalı, neden fark var?"

**Hata:** Çıkışta hem `6,97 × 0,595 = 4,147` has çıkışı hem de ayrıca `6,97 × 0,625 = 4,356` has işçilik
düşülmüştü, yani işçilik **iki kez** sayılmıştı. Sistem 53,546 gösteriyordu, doğrusu 57,693.

**Güncel formül** (işçilik ayrı bir kayıt değil, milyemin içinde):
- **Giriş has** = giriş gramı × (ayar milyemi + giriş işçiliği) → 26,25 × (0,585 + 0,010) = **15,619** → cari **alacak**
- **Çıkış has** = çıkış gramı × (ayar milyemi + çıkış işçiliği) → 6,97 × (0,585 + 0,040) = **4,356** → cari **borç**
- Mustafa: 46,430 + 15,619 − 4,356 = **57,693 gr has** borcumuz
  - v0.3.4'te küsurat atma kuralı gelince 57,692 oldu (ilk bakiye 46,43)
- **Atölyede kalan** gram, bilançoda **ayar milyemiyle** (işçiliksiz) saf has olarak sayılır: 19,28 × 0,585 = 11,279

**Değişenler**
- Giriş formu: **Ayar milyemi** + **Giriş işçiliği (milyem)** alanları, canlı "hesap milyemi" ve has
  - Firmanın son girişindeki ayar ve işçilik otomatik önerilir
- Çıkış formu: gram + **Çıkış işçiliği (milyem)**. TL/döviz işçilik ve gram başı/toplam seçimi **kaldırıldı**
  - Varsayılan işçilik: bu fişin ya da firmanın son çıkışındaki işçilik milyemi
- İşçilik milyemi `0,040`, `0,04` veya `40` (binde) olarak yazılabilir. **0,200 üstü reddedilir**
  (ör. "0,40" yazılırsa uyarı verir, büyük ihtimalle 0,040 kastedilmiştir)
- Yeni alanlar: `work_orders.labor_purity_in`, `work_order_deliveries.labor_purity`.
  Kaldırılanlar: çıkıştaki `labor_basis`, `labor_rate`, `labor_total`, `labor_currency_id`, `labor_transaction_id`
- Yeni komut: `php artisan atolye:yeniden-hesapla` (tüm fişlerin has ve cari kayıtlarını güncel formülle yeniden hesaplar)
- Yerel veri düzeltmesi: A00001 → ayar 0,585, giriş işçiliği 0,010, çıkış işçiliği 0,040 (kullanıcının verdiği bilgi), ardından yeniden hesap
- Yedek: `storage/app/yedek/kuyumcu-2026-10-01-iscilik-oncesi.sql`
- Testler: 68 test, hepsi geçiyor. Kullanıcının örneği `test_kullanicinin_ornegi_iscilik_milyemle_hesaplanir`

### ✅ v0.3.4: Has hesabında küsurat atılır (01.10.2026)

**Kullanıcının verdiği doğru hesap:**
```
26,25 × 0,595 = 15,618   (giriş, 10 milyem işçilikle)
 6,97 × 0,625 =  4,356   (çıkış, 40 milyem işçilikle)
İlk bakiye 46,43 → 46,43 + 15,618 − 4,356 = 57,692
```
(Kullanıcı önce ilk bakiyeyi 46,23 dedi, sonra "yanlış oldu, 46,43 olmalı" diye düzeltti.)

**Kural: has hesabında binde birden sonrası atılır (aşağı yuvarlama, kuyumcu usulü)**
- 26,25 × 0,595 = 15,61875 → **15,618** (önceden 15,619'a yuvarlanıyordu)
- `Workshop::hasMilli()` ve formlardaki canlı önizleme (JS `hasOf`) aynı kuralı kullanıyor
- Sadece gram × milyem (has) hesabı için geçerli. TL tutarlarında normal yuvarlama devam ediyor

**Veri düzeltmesi (yerel)**
- Mustafa'nın elle girilmiş ilk kaydı **46,430** olarak kaldı (kısa süre 46,230 yapıldı, kullanıcı düzeltince geri alındı)
- `atolye:yeniden-hesapla` ile A00001 girişi 15,619 → 15,618
- Sonuç: Mustafa has bakiyesi **57,692 gr** (biz borçluyuz) = 46,43 + 15,618 − 4,356 ✓
- Yedek: `storage/app/yedek/kuyumcu-2026-10-01-yuvarlama-oncesi.sql`
- Testler: 68 test, hepsi geçiyor

### ✅ v0.4: Yedekleme ve Google Drive (01.10.2026)

**Kullanıcı istekleri:** "Google Drive bağlayacağız, yedek alacağız", "yedekleme butonu da koy, tıklayarak
yedek alayım", "günde 3 kere de kendin yedek al".

**Nasıl çalışıyor**
- Yedek = **sadece veritabanı** (mysqldump → zip). Kod GitHub'da, `.env` gizli olduğu için yedeklenmez
- Paket: `spatie/laravel-backup` (v10). Yerel yedekler: `storage/app/private/kuyumcu-yedek/kuyumcu-YYYY-MM-DD-HH-MM-SS.zip`
- Yerel temizlik (`backup:clean`): 7 gün hepsi, 30 gün günlük, 8 hafta haftalık, 12 ay aylık
- **Google Drive:** her yedek Drive'daki **"Kuyumcu Yedekleri"** klasörüne yüklenir, en yeni **90** yedek tutulur (~30 gün)
  - Drive API doğrudan HTTP ile kullanılıyor (Google kütüphanesi yok): `app/Services/GoogleDrive.php`
  - Yetki `drive.file`: uygulama sadece kendi oluşturduğu dosyaları görür
  - Bağlantı (refresh token) `settings` tablosunda **şifreli** saklanır
  - Drive'a yüklenemezse yedek yine yerelde kalır, hata geçmişte görünür
- **Buton:** üst çubukta **"Yedek Al"** (her sayfada) ve Yedekleme sayfasında **"Şimdi Yedek Al"**. Çift tıklamaya karşı kilitli
- **Otomatik:** her gün **10:00, 15:00, 20:00** (`config/kuyumcu.php` → `backup.times`), komut: `php artisan yedek:al`
  - Laravel zamanlaması `routes/console.php` içinde. **Tetikleyici gerekiyor:**
    - Windows (yerel): `scripts/windows-yedek-gorevi.ps1` → Görev Zamanlayıcı'ya "Kuyumcu Yedek" görevi (pencere açmadan)
    - Sunucu: cron'a `* * * * * cd /proje && php artisan schedule:run >> /dev/null 2>&1`
- **Yedekleme sayfası** (`/yedekleme`, sadece yönetici): son yedek, otomatik yedek saatleri, Drive durumu
  (bağlı hesap, klasörü aç, bağlantıyı kaldır), kurulum adımları, yedek geçmişi (indirme)
- Yeni tablolar: `settings` (anahtar-değer ayarlar), `backup_logs` (yedek geçmişi)
- Yeni `admin` middleware'i: sadece yöneticinin erişebildiği sayfalar

**Google Drive kurulumu (bir kerelik, kullanıcı yapacak):** Yedekleme sayfasında adım adım yazıyor
1. Google Cloud Console → yeni proje → Google Drive API'yi etkinleştir
2. OAuth izin ekranı: External, **Publish app** (yayınlanmazsa bağlantı 7 günde kopar)
3. OAuth istemcisi (Web application), yönlendirme adresi: `http://localhost:8000/yedekleme/google/callback`
   - Google `.test` adreslerini kabul etmez. Yerelde bağlanma işlemi **localhost:8000** üzerinden yapılmalı
   - Sunucuya taşınınca sunucu adresiyle yeni bir yönlendirme adresi eklenmeli
4. Client ID ve secret `.env` dosyasına: `GOOGLE_DRIVE_CLIENT_ID`, `GOOGLE_DRIVE_CLIENT_SECRET`
5. Yedekleme sayfasında "Google Drive'a Bağlan"

**Windows'a özgü düzeltme:** Web isteğinden çalışan mysqldump "Can't create TCP/IP socket (10106)" hatası veriyordu.
Symfony Process ortam değişkenlerini `$_SERVER` ile süzdüğü için `SystemRoot` alt işleme geçmiyordu.
`BackupService::ensureWindowsEnvironment()` bunu düzeltiyor.

**.env yeni anahtarlar:** `DB_DUMP_PATH` (Laragon: `C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin`, Linux'ta boş),
`GOOGLE_DRIVE_CLIENT_ID`, `GOOGLE_DRIVE_CLIENT_SECRET`

- Testler: `tests/Feature/YedeklemeTest.php` (Drive çağrıları sahte). Toplam 79 test, hepsi geçiyor

### ✅ Gerçek kullanıma geçiş (02.10.2026)
- Deneme verileri kullanıcının isteğiyle silindi (MUSTAFA carisi, 4 hareket, A00001/A00002 fişleri).
  Silmeden önceki yedek: `storage/app/yedek/kuyumcu-2026-10-02-mustafa-silinmeden-once.sql`
- **Bundan sonraki veriler gerçek.** Migration'larda veri dönüştürürken mutlaka önce yedek alınmalı
- "Kuyumcu Yedek" görevi kuruldu ve elle tetiklenerek denendi (otomatik yedek başarılı)
- "Kuyumcu Sistem" başlangıç görevi kuruldu: MySQL ve site kapalıyken görev ikisini de açtı (denendi)
- Henüz yapılmadı: Google Drive bağlantısı, şifre değiştirme ekranı

### ✅ v0.5: Müşteriye atölye çıkış fişi (02.10.2026)

**Kullanıcı isteği:** "Müşteriye bilgi amaçlı fiş vermek istiyoruz, atölyeden çıkan ürünlerde. Basit, anlaşılır, kolay olsun."

- Her çıkışın yanında **"Fiş"** butonu var. Yeni çıkış kaydedilince üstte **"Fişi Yazdır"** kutusu çıkar
- Fiş sayfası (`/atolye/{fiş}/cikis/{çıkış}/fis`) yeni sekmede açılır: **Yazdır** butonu ve boy seçimi
  - **Normal (A5)** ve **Fiş yazıcı (80 mm)** (`?boyut=80`). Yazdırırken tüm yazılar siyah basılır (termal yazıcı için)
- **Fiş içeriği:** firma adı, telefon, adres · fiş no (`A00001-1` = fiş no + çıkış sırası) · tarih · müşteri · ürün
  · **Giriş** (gram, milyem = ayar + işçilik, has) · **Çıkış** (gram, milyem, **has**) · bu çıkıştan sonra atölyede kalan
  · **Hesap durumu**: müşterinin güncel bakiyesi, müşteri gözünden ("Alacağınız" / "Borcunuz")
  · Teslim eden / Teslim alan imza alanı · "Bu fiş bilgi amaçlıdır."
- **Firma bilgileri** `.env` dosyasında: `FIRMA_ADI`, `FIRMA_TELEFON`, `FIRMA_ADRES` (`config/kuyumcu.php` → `firma`)
  - ⚠️ Kullanıcı kendi firma adını, telefonunu ve adresini vermeli (şimdilik "Kuyumcu Atölye")
- Testler: 82 test, hepsi geçiyor
- Önizleme notu: gerçek veriye dokunmamak için ayrı `kuyumcu_onizleme` veritabanı ve 8001 portu kullanıldı, sonra silindi.
  `artisan serve` alt sunucuya `DB_DATABASE` aktarmıyor, bu yüzden `php -S ... server.php` ve farklı `SESSION_COOKIE` gerekiyor

### ✅ v0.5.1: İşlemlerde saat:dakika:saniye (02.10.2026)

**Kullanıcı isteği:** "Cari ve atölye işlemlerinde tarihin yanında saat, dakika, saniye olsun. İşlem sırasını gün gün
değil saat-dakika-saniye sırasına göre görmek istiyorum."

- `transactions.date`, `work_orders.received_at`, `work_order_deliveries.delivered_at` artık **datetime**
- Formlarda **tarih + saat** seçici (`datetime-local`, saniyeli). Varsayılan: formun açıldığı an
- Listeler, ekstre, ana sayfa, atölye fişi detayı: `gg.aa.yyyy ss:dd:sn`. Müşteri fişinde `gg.aa.yyyy ss:dd`
- Ekstre ve listeler saate göre sıralanır (aynı saniyede eşitlikte kayıt sırası)
- Tarih filtrelerinde **bitiş günü tamamen dahil** (ör. bitiş 02.10 → 02.10 23:59:59'a kadar)
- Mevcut kayıtlar: saat, kaydın sisteme girildiği andan alındı (gün değişmedi)
- Yedek: `storage/app/yedek/kuyumcu-2026-10-02-saat-oncesi.sql`
- Testler: 84 test, hepsi geçiyor

### ✅ v0.5.2: Cari listesi sadeleşti (02.10.2026)
- **Kullanıcı isteği:** "Cari hesaplarda Tür, TL, Dolar, Euro kaldır, sadece müşteri ve has kısmı kalsın"
- Cari listesi (`/cariler`) sütunları: **Müşteri** (altında küçük yazıyla kod ve telefon) ve **Has (gr)**
- Tür filtresi kaldırıldı (durum filtresi ve arama duruyor)
- Diğer birimler veritabanında ve cari detayında (bakiye kartları, ekstre) duruyor, sadece listeden kaldırıldı

### ✅ v0.5.3: Atölye girişinde hızlı cari ekleme (02.10.2026)
- **Kullanıcı isteği:** "Atölye giriş kısmında firma yoksa oraya bir buton koy, cari ekle diye"
- Firma seçiminin yanında **"+ Yeni Cari"** butonu: formun içinde küçük bir alan açılır (ad + isteğe bağlı telefon)
  - **Ekle** (ya da Enter) → cari oluşturulur, listeye eklenir ve **otomatik seçilir**. Sayfadan çıkılmaz, girilen bilgiler kaybolmaz
  - Yeni cari türü "Müşteri", aktif. Diğer bilgiler sonra Cariler sayfasından düzenlenebilir
- Arka uç: `POST /cariler/hizli-ekle` (`accounts.quick-store`), JSON döner, ad zorunlu
- Testler: 86 test, hepsi geçiyor

---

## 5. Yapılacaklar

### ✅ v0.5.4: Müşteri fişi sadeleşti (02.10.2026)
- **Kullanıcı isteği:** "Fişte giriş gramına ihtiyaç yok. Fişte çıkış gramını ve müşterinin son bakiyesini göstereceğiz.
  Müşteri atölyeden çıkan ürünün gramını ve son durumunu görecek."
- Fişten **giriş bölümü** (gram, milyem, has) ve **atölyede kalan** satırı kaldırıldı
- Fiş içeriği: başlık, fiş no, tarih, müşteri, ürün · **ÇIKAN ÜRÜN** (gram, milyem, has) · **SON DURUM** · imza
- **Son durum = bu çıkıştan hemen sonraki bakiye** (`Balances::forAccountUntil`). Fiş sonradan tekrar yazdırılsa da
  aynı rakamı gösterir, araya giren işlemler fişi değiştirmez. Bakiye sıfırsa "Hesabınız kapalı (bakiye yok)"
- Testler: 86 test, hepsi geçiyor

### ✅ v0.5.5: Atölyede işçilik alanları kaldırıldı, milyem doğrudan girilir (02.10.2026)
- **Kullanıcı isteği:** "Atölye girişinde işçilik kutusunu kaldır, ben bunu milyem kısmından ayarlayabiliyorum."
  Çıkış için kullanıcıya soruldu: "Çıkışta da milyemi direkt yazayım" seçildi
- **Giriş:** tek alan **Milyem (işçilik dahil)**, ör. 0,595 → has = gram × milyem
- **Çıkış:** tek alan **Çıkış milyemi (işçilik dahil)**, ör. 0,625 → has = gram × çıkış milyemi
  - Varsayılan: bu fişin ya da firmanın son çıkış milyemi
- Giriş milyemi değişse de çıkışların has'ı değişmez (her çıkışın kendi milyemi var)
- Atölyede kalan has = kalan gram × giriş milyemi
- Veritabanı (migration `2026_10_02_000002`): `work_orders.purity` ← ayar + giriş işçiliği,
  yeni `work_order_deliveries.purity_out` ← ayar + çıkış işçiliği. `labor_purity_in` ve `labor_purity` kaldırıldı.
  **Has değerleri ve cari bakiyeleri birebir aynı kaldı** (önce/sonra karşılaştırıldı)
- Kaldırılan kod: `Workshop::parseLaborPurity`, `addPurity`, `laborMilli`, `WorkOrder::inPurity`, `WorkOrderDelivery::outPurity`
- Yedek: `storage/app/yedek/kuyumcu-2026-10-02-iscilik-kaldirma-oncesi.sql`
- Testler: 82 test, hepsi geçiyor

### ✅ v0.6: Ramat hesabı (02.10.2026)
- **Kullanıcının anlattığı işleyiş:** Müşteri ör. 50 gr 0,585 ile getirir, parça parça çıkılır (ör. 25 gr 0,625 ile).
  Çıkmayan kısım atölyede, **ramatta** kalır (50 gramda genelde 7-8 gr). Bu yüzden müşteriye has borcu sürekli artar.
  **Hesap müşteriyle hiç kapatılmaz**, ramat hesabı ayrı bir yerde görülür
  - Önce "has borcunu kapat" butonu düşünüldü, kullanıcı "hesap hiç kapatılmıyor" deyince **yapılmadı**
- **Ramat sayfası** (`/ramat`, menüde "Ramat"): sadece görüntüleme, kayıt değiştirmez
  - Özet: ramatta kalan gram (ve girişe oranı), ramattaki has, müşterilere toplam has borcu, fiş/müşteri sayısı
  - **Müşteri bazında tablo:** fiş sayısı, giren gr, çıkan gr, **ramat gr (%)**, ramat has, has borcu. Altta toplam
  - Müşteriye tıklayınca **fiş bazında detay** (her fişin giren, milyem, çıkan, ramat gr ve has değeri)
  - **Tarih aralığı** filtresi (fişin giriş tarihine göre)
  - Formüller: ramat gr = giriş − çıkışlar · ramat has = ramat gr × giriş milyemi · has borcu = giriş has − çıkış has
- Açık ve kapalı (tamamlanan) fişlerin hepsi dahil
- Yapılmadı (ileride istenirse): **ramat sonucu kaydı** (eritilen ramattan çıkan has ile beklenen karşılaştırması)
- Testler: `tests/Feature/RamatTest.php`. Toplam 85 test, hepsi geçiyor

### ✅ v0.6.1: "Fişi kapat" kaldırıldı (02.10.2026)
- **Kullanıcı:** "Fişi kapatmaya ihtiyacım yok. Müşteri sürekli ürün gönderdiği için borçlu kalıyorum,
  hesap hiç sıfır olmuyor. Fişi nasıl kapatacağım?"
- Fiş kapatma / tekrar açma özelliği, "Atölyede / Tamamlandı" durumu ve kapanış tarihi **tamamen kaldırıldı**
  - Veritabanı: `work_orders.status` ve `closed_at` silindi (migration `2026_10_02_000003`). Daha önce kapatılan 2 fiş normal fiş oldu
  - Atölye listesinde sekmeler kalktı, tüm fişler tek listede. "Kalan gr" sütunu → **"Ramat gr"**
  - Atölye özet kartları: ramatta kalan (oran + Ramat hesabına bağlantı), ramattaki has, bu ay giriş, bu ay çıkış
  - Fiş detayında "Atölyede kalan" → **"Ramatta kalan"**. Kalan > 0 olduğu sürece çıkış formu açık
  - Bilançodaki "Atölyede" sütunu artık tüm fişlerin ramatını sayıyor
- Cari bakiyeler değişmedi (önce/sonra karşılaştırıldı). Yedek: `storage/app/yedek/kuyumcu-2026-10-02-fis-kapatma-kaldirma-oncesi.sql`
- Testler: 85 test, hepsi geçiyor

### ✅ v0.7: Müşteri raporu, yıllık ya da tarih aralığı (02.10.2026)
- **Kullanıcı isteği:** "Müşteri bazlı rapor almak istiyorum. Yıllık bazda rapor almak istiyorum.
  Bunları müşteri talep ederse verebileyim."
- Menüde **Raporlar** açıldı → **Müşteri Raporu** (`/raporlar/musteri`). Cari detayında da **"Rapor"** butonu var
- Seçim: **müşteri + yıl** (varsayılan bu yıl; ilk hareketin yılından bu yıla kadar seçilebilir) ya da **özel tarih aralığı**
- **Yazdır** butonu: A4, yan menü ve üst çubuk yazdırılmaz (`print:hidden` ana şablona eklendi)
- **Rapor içeriği** (sadece has hesabı, müşteri gözünden):
  - Başlık: firma bilgileri, "Müşteri Hesap Raporu", dönem, düzenlenme tarihi, müşteri
  - Özet: **dönem başı** (devir), **atölyeye verilen** (has + ürün gramı), **size teslim edilen** (has + gram), **dönem sonu**
  - **Aylık özet** (yıllık raporda; Ocak–Aralık, verilen/teslim gram ve has, toplam)
  - **Hareket dökümü:** devreden bakiye satırı, her hareket (tarih saat, fiş no, açıklama, gram, milyem, verilen/teslim has,
    bakiye), dönem toplamı. Atölye hareketlerinde gram ve milyem fişten gelir; elle girilen cari hareketlerde boş
  - Bakiye dili: **"Alacağınız"** (atölye müşteriye borçlu) / **"Borcunuz"**
  - İmza alanları (firma ve müşteri), "bu rapor bilgi amaçlıdır" notu
- **Ramat bilgisi raporda yok** (atölyenin iç bilgisi)
- Teknik: `app/Http/Controllers/ReportController.php`, `resources/views/reports/customer.blade.php`
- Testler: `tests/Feature/RaporTest.php`. Toplam 89 test, hepsi geçiyor

### ✅ v0.8: Atölye girişi ve çıkışı ayrıldı, çıkış müşteriye yapılır (02.10.2026)
- **Kullanıcı:** "Atölye girişi için bir buton var, burada sadece giriş olacak. Atölye çıkışı için de ayrı buton olacak."
  + "Ürünü girdiğimde direk çıkış yapmıyorum. **Hangi fişten çıktığımın önemi yok.**"
- **Yeni yapı:** giriş ve çıkış birbirinden bağımsız
  - **Giriş** (`work_orders`, A00001…): müşteri, ürün, gram, milyem → cari alacak (değişmedi)
  - **Çıkış** (`work_order_deliveries`, **T00001…**): **müşteri**, ürün (isteğe bağlı), gram, çıkış milyemi, tarih, not → cari borç.
    Giriş fişine bağlı **değil**
  - **Ramat müşteri bazında:** müşterinin tüm girişleri − tüm çıkışları (`app/Support/WorkshopTotals.php`)
    - Ramat has = ramat gram × müşterinin ortalama giriş milyemi (giriş has / giriş gram)
  - Çıkış, müşterinin atölyede kalan toplam gramından fazla olamaz
  - Giriş düzenlenir/silinirse müşterinin girişleri çıkışlarının altına düşemez
- **Ekranlar**
  - Atölye üst kısmı (`work-orders/_header`): **Atölyeye Giriş** ve **Atölyeden Çıkış** butonları, özet kartları, **Girişler / Çıkışlar** sekmeleri
  - Girişler (`/atolye`): fiş, tarih, müşteri/ürün, gram, milyem, has
  - Çıkışlar (`/atolye/cikislar`): no, tarih, müşteri/ürün, gram, milyem, has, **Fiş** (müşteri fişi) ve sil (yönetici)
  - **Atölyeden Çıkış** (`/atolye/cikislar/yeni`): müşteri seçilince "atölyede kalan ürünü" ve son çıkış milyemi gelir; canlı has ve kalacak önizlemesi
  - Giriş fişi detayı: giriş bilgileri + müşterinin atölye durumu (toplam giriş, çıkış, ramat, has borcu) + "Bu Müşteriye Çıkış Yap"
  - Ramat sayfası: müşteri tablosu aynı; detayda müşterinin **giriş ve çıkışları** tarih sırasıyla ve **yürüyen ramat** ile
  - Müşteri fişi artık çıkış numarasıyla: `/atolye/cikislar/{çıkış}/fis` (fiş no = T00001)
  - Müşteri raporunda çıkış satırları "Teslim · ürün" ve T numarası ile
- **Veri dönüşümü** (migration `2026_10_02_000004`): mevcut çıkışlara müşteri ve ürün, bağlı oldukları fişten verildi;
  T00001–T00003 numaraları verildi; `work_order_id` kaldırıldı. Bakiyeler ve çıkış toplamları birebir aynı (önce/sonra kontrol)
  - Yedek: `storage/app/yedek/kuyumcu-2026-10-02-cikis-musteriye-oncesi.sql`
- Teknik: yeni `WorkshopDeliveryController`, `WorkshopDeliveryRequest`; `DeliverWorkOrderRequest` silindi;
  `WorkOrder`'dan fişe bağlı çıkış/kalan metotları kaldırıldı
- Testler: 87 test, hepsi geçiyor

### ✅ v0.8.1: Atölyede girişi olmayan müşteriye satış çıkışı (02.10.2026)
- **Kullanıcı:** "Atölyede girişi olmayan ama carisi kayıtlı olan kişiye çıkış yapabileyim. Bazen müşteri bana has altın
  veriyor, ben ürünü kendim işleyip satıyorum."
- Çıkışa **tür** eklendi (`work_order_deliveries.kind`):
  - **atolye** = "Atölyedeki ürününden": müşterinin getirdiği ürün. Ramattan düşer, müşterinin kalanını aşamaz
  - **satis** = "Kendi ürünüm (satış)": atölyenin kendi ürünü. **Ramatı etkilemez**, sınır yok
  - İki türde de has müşterinin carisine **borç** yazılır (cari açıklaması "Satış: …" / "Atölye çıkışı: …")
- Çıkış formunda **tüm aktif cariler** listelenir. Müşteri seçilince atölyede ürünü yoksa tür otomatik "satış" olur,
  varsa "atölye". Satışta "atölyede kalacak" kutusu gizlenir
- Çıkışlar listesinde satışlar **"Satış"** etiketiyle. Müşteri raporunda "Satış · ürün"
- Ramat toplamları, Ramat sayfası ve bilançodaki "Atölyede" sütunu **sadece atölye çıkışlarını** sayar
- Müşterinin verdiği has altın: Hareketler'den **Cari Alacaklandırma** (ya da kasaya girdiyse **Tahsilat**), birim Has
- Mevcut 3 çıkış "atolye" türünde. Yedek: `storage/app/yedek/kuyumcu-2026-10-02-cikis-turu-oncesi.sql`
- Testler: 90 test, hepsi geçiyor

### ✅ v0.8.2: Ürüne ayar yazınca milyem otomatik dolar (06.10.2026)
- **Kullanıcı isteği:** "Atölyeye ürün girerken ürün kısmına 14 ayar yazınca milyem direkt 0,585 olarak yazsın, ama
  değiştirebileyim. 8 ayar 0,333 · 18 ayar 0,750 · 22 ayar 0,916"
- Atölye giriş formunda **Ürün** kutusuna "14 ayar", "14ayar", "14 AYAR", "14k" gibi yazılınca **Milyem** dolar,
  altında "14 ayar → 0,585 (değiştirebilirsiniz)" ipucu çıkar
- **Elle değiştirilen milyem korunur:** kullanıcı milyem kutusuna yazdıktan sonra ürün yazısı onu değiştirmez.
  Düzenleme sayfasında mevcut milyem de korunur
- Üründe ayar yoksa önceki davranış: firmanın son giriş milyemi önerilir
- Tablo: `config/kuyumcu.php` → `ayar_milyem` (yeni ayar eklemek/değiştirmek için)
- Testler: 91 test, hepsi geçiyor

### ✅ v0.9: Tek çıkışta birden fazla satır (06.10.2026)
- **Kullanıcı isteği:** "Atölye çıkışında bir müşteriye birden fazla milyem türünde işlem yapıyoruz (0,585, 0,750, 0,333)
  veya iki ayrı 0,585 (işçilik farklı). Bunu tek işlemde yapmak istiyorum. Fişte de ayrı işlemler görünsün."
- **Yeni yapı:** `work_order_deliveries` = çıkış başlığı (no, müşteri, tür, tarih, not);
  **`work_order_delivery_lines`** = satırlar (ürün, gram, çıkış milyemi, has, cari kaydı)
  - Her satır müşterinin carisine **ayrı borç kaydı** (aynı T numarasıyla). Cari ekstrede satır satır görünür
  - Çıkış silinince tüm satırların cari kayıtları silinir
- **Çıkış formu:** satır tablosu (ürün, gram, milyem, satırın has'ı), **"+ Satır ekle"**, satır silme;
  yeni satıra önceki satırın milyemi gelir; altta toplam gram, toplam has, atölyede kalacak
  - Tamamen boş satırlar yok sayılır. Atölye çıkışında **satırların toplamı** müşterinin kalanını aşamaz
- **Müşteri fişi:** "ÇIKAN ÜRÜNLER" tablosu (ürün, gram, milyem, has) + toplam satırı; son durum en son satırdan sonraki bakiye
- Çıkışlar listesi: toplam gram, satır sayısı (üzerine gelince milyemler), toplam has, ürün adları
- Ramat detayı ve müşteri raporu satır satır gösterir
- **Veri dönüşümü** (migration `2026_10_06_000001`): mevcut 45 çıkış (LUCİS 44, mustafa 1) tek satırlı çıkışa taşındı.
  Bakiyeler ve çıkış toplamları birebir aynı (önce/sonra kontrol). Yedek: `storage/app/yedek/kuyumcu-2026-10-06-cok-satirli-cikis-oncesi.sql`
- Teknik: yeni model `WorkOrderDeliveryLine`; `WorkOrderDelivery::saveWithLines()`, `grossOutMilli()`, `hasOutMilli()`
- Testler: 93 test, hepsi geçiyor

### ✅ v0.9.1: Atölye girişinde ayarı tıklayarak seçme (06.10.2026)
- **Kullanıcı isteği:** "Atölye girişinde ürünü yazmak yerine tıklayarak seçmek istiyorum:
  8 ayar 0,333 · 10 ayar 0,417 · 14 ayar 0,585 · 18 ayar 0,750 · 22 ayar 0,916"
- Ürün kutusunun üstünde butonlar: **8 ayar · 10 ayar · 14 ayar · 18 ayar · 22 ayar** (yanında milyemi)
  - Tıklayınca ürüne "14 ayar" yazılır (ürün adında başka ayar varsa onun yerine, ek yazı korunur: "14 ayar bilezik")
    ve **milyem o ayarınkiyle dolar**; seçili buton altın renginde vurgulanır, imleç gram kutusuna geçer
  - Butonla seçim, elle yazılmış milyemin üzerine yazar (açık tercih). Milyem sonra yine elle değiştirilebilir
  - Yazarak girmek de çalışmaya devam ediyor (v0.8.2)
- **10 ayar → 0,417** tabloya eklendi (`config/kuyumcu.php` → `ayar_milyem`)
- Testler: 93 test, hepsi geçiyor

### ✅ v0.9.2: Fiş başlığı, imza alanı kaldırıldı, cari ekstrede MUTABIK (06.10.2026)
- **Kullanıcı isteği:** "Fişte Kuyumcu Atölye yazan yerde Kadir YALÇIN yazsın, karşı taraf fişin kimden geldiğini bilsin.
  Fişte Teslim alan / Teslim eden kısmını sil. Cari ekstrede Borç Alacak Bakiye yanına MUTABIK butonu koy;
  işaretlediğimde altında minik şekilde tarih yazsın, ileride problem olursa şu tarihte mutabık kalmışız diyebilelim."
- **Fiş başlığı:** `.env` → `FIRMA_ADI="Kadir YALÇIN"` (müşteri fişi ve müşteri raporu başlığı). Büyük harfe çevirme kaldırıldı,
  ad yazıldığı gibi görünür. ⚠️ Sunucuya taşınırken sunucunun `.env` dosyasına da yazılmalı
- **Müşteri fişinden** "Teslim Eden / Teslim Alan" imza alanları kaldırıldı (müşteri raporunda imza alanları duruyor)
- **MUTABIK** (sadece cari ekstrede, Bakiye'nin yanında "Mutabakat" sütunu):
  - Her satırda **MUTABIK** butonu → onay sonrası işaretlenir; yeşil "✓ MUTABIK" ve altında **küçük tarih-saat**
  - Üzerine gelince işaretleyen kullanıcı görünür. Tekrar basmak ilk tarihi değiştirmez
  - İşareti **sadece yönetici** kaldırabilir (✕). Fişe bağlı (atölye) kayıtlar da işaretlenebilir
  - Veritabanı: `transactions.reconciled_at`, `reconciled_by`. Rotalar: `POST|DELETE /hareketler/{id}/mutabik`
- Testler: 96 test, hepsi geçiyor

### ✅ v0.9.3: Yedekler Google Drive masaüstü klasörüne, sistem hızlandı (06.10.2026)
- **Google Drive:** Google Cloud'da "Publish app" butonu pasif kaldı (yayın için internet adresi + gizlilik sayfası isteniyor).
  Kullanıcı **Google Drive masaüstü programını** kurdu; yedekler artık onun klasörüne kopyalanıyor, Drive programı internete yüklüyor
  - `.env` → `GOOGLE_DRIVE_KLASORU="G:/Drive'ım/Kuyumcu Yedekleri"` (config: `kuyumcu.backup.drive_klasoru`)
  - Doluysa API bağlantısı yerine klasör kullanılır; klasörde en yeni 90 yedek tutulur (`drive_keep`), eskileri silinir
  - G: yoksa (Drive programı kapalı) yedek yine bilgisayarda alınır, Drive sütununda "Yüklenemedi" + sebep görünür
  - Yedekleme sayfasında Drive kartı "Masaüstü klasörü" ve klasör yolunu gösterir; Google Cloud kurulum adımları gizlenir
  - "Kuyumcu Yedek" görevi kullanıcının oturumunda (Interactive) çalıştığı için G: sürücüsünü görüyor. Gerçek yedekle denendi ✓
  - Testlerde `phpunit.xml` → `GOOGLE_DRIVE_KLASORU=""` (testler gerçek Drive klasörüne dokunmaz)
- **Hız** (kullanıcı: "program biraz yavaş çalışıyor"):
  - PHP **OPcache açıldı** (Laragon `php.ini`: `zend_extension=opcache`, `opcache.enable_cli=1`, realpath cache).
    Sayfa süresi ~700 ms → ~100 ms. Yedek: `php.ini.yedek-20261006` (aynı klasörde)
  - `localhost` her istekte ~200 ms bekliyordu (tarayıcı önce IPv6 `::1`'i dener). `sistemi-baslat.ps1` artık
    `artisan serve` yerine **iki PHP sunucusu** başlatır: `127.0.0.1:8000` ve `[::1]:8000` (kök: `public/`)
  - Sayfalar ölçüldü: veritabanı sorguları az ve hızlı (sayfa başına 5–15 sorgu, <30 ms), N+1 sorunu yok
  - ⚠️ PHP sürümü değişirse (Laragon güncellemesi) OPcache yeni `php.ini`'de tekrar açılmalı
- Testler: 98 test, hepsi geçiyor

### ✅ v0.9.4: Fiş sadece 80 mm, atölye giriş/çıkışında ses (09.10.2026)
- **Fiş:** kullanıcı sadece fiş yazıcısını (80 mm) kullanıyor. "Normal (A5)" seçeneği ve `?boyut=` parametresi kaldırıldı,
  fiş her zaman 80 mm (`@page { size: 80mm auto }`)
- **Ses** (kullanıcı: "ürün girişi ve çıkışı olduğunda bir ses olsun ki işlemin gerçekleştiğini anlayabileyim"):
  - Atölye girişi kaydedilince **yükselen** iki nota, çıkışı kaydedilince **alçalan** iki nota çalar
  - Ses dosyası yok, tarayıcıda üretilir (Web Audio, `resources/js/app.js` → `playSound`)
  - Sunucu `->with('ses', 'giris'|'cikis')` gönderir, `components/flash` sayfaya `data-sound` koyar; sadece bir kez çalar
  - Tarayıcı sesi engellerse sayfadaki ilk tıklamada çalar. Bilgisayarın sesi açık olmalı
- Testler: 99 test, hepsi geçiyor

### ✅ v0.9.5: Fiş doğrudan fiş yazıcısından çıkar (09.10.2026)
- **Kullanıcı isteği:** "Yazdır'a basınca başka ekrana yönlendiriyor, buna gerek yok, direkt fiş yazıcıdan çıksın"
- Çıkışlar listesindeki **Fiş** ve **Fişi Yazdır** butonları artık yeni sekme açmıyor: fiş gizli bir çerçevede yüklenip
  aynı sayfadan yazdırılıyor (`data-print-receipt`, `resources/js/app.js`). Ctrl+tık ile fiş sayfası yine açılabilir
- Chrome'un yazdırma önizlemesi web sayfasından kapatılamaz. Bunun için **masaüstü kısayolu "Kuyumcu Atölye"**:
  Chrome'u ayrı profille (`%LOCALAPPDATA%\KuyumcuAtolye\Chrome`), `--kiosk-printing` ve `--app=http://localhost:8000` ile açar
  → önizleme çıkmaz, fiş Windows'un **varsayılan yazıcısına** basılır (şu an varsayılan: **TP80NB** fiş yazıcısı)
  - Kısayolu yeniden oluşturmak: `powershell -ExecutionPolicy Bypass -File scripts\masaustu-kisayolu.ps1`
  - ⚠️ Varsayılan yazıcı değişirse fiş o yazıcıya gider. Ayrı profil olduğu için ilk açılışta programa bir kez giriş yapılır
- Testler: 99 test, hepsi geçiyor

### ✅ v0.9.6: Fiş iki nüsha (09.10.2026)
- **Kullanıcı isteği:** "Fişe bastığımda 2 adet fiş çıksın, birisi bana birisi müşteriye"
- Fiş sayfası aynı fişi iki kez basar: **(Müşteri Nüshası)** ve **(Atölye Nüshası)**. Başlığın altında nüsha adı yazar
- Nüshalar arasında sayfa sonu (`break-after-page`) var: yazıcı ikisini ayrı fiş olarak basar (tek yazdırma işi)
- Testler: 99 test, hepsi geçiyor

### ✅ v0.9.7: İki nüsha ayrı ayrı kesilir (09.10.2026)
- **Sorun:** "Fişi makine kesmedi, tek parça verdi". TP80NB sürücüsü tek yazdırma işindeki sayfaları birleştirip sadece en sonda kesiyor
  (sürücünün kesme ayarı Windows'tan okunamıyor)
- **Çözüm:** iki nüsha **iki ayrı yazdırma işi** olarak gönderiliyor: önce `?nusha=musteri`, sonra `?nusha=atolye`
  gizli çerçevede yüklenip sırayla yazdırılır. Yazıcı her işin sonunda keser
  - Fiş sayfasındaki **Yazdır** butonu da aynı yolu kullanır (fiş sayfası artık `app.js` yüklüyor)
  - Çift tıklamada fiş iki kez basılmasın diye yazdırma sürerken yeni tıklama yok sayılır
  - Ekranda (parametresiz) iki nüsha alt alta görünmeye devam eder
- Testler: 99 test, hepsi geçiyor

### ✅ v0.9.8: Fişte toplam gram gösterilmez (09.10.2026)
- İki nüsha ayrı kesilerek basıldı ✓ (kullanıcı fotoğrafla doğruladı)
- **Kullanıcı isteği:** "Toplam yazan yerde 220 gram var, ayarlar farklı olduğu için toplam ağırlık görünmesin, sadece has görünsün"
- Fişin Toplam satırında artık sadece **toplam has** var; satırlardaki gramlar duruyor
- Testler: 100 test, hepsi geçiyor

### ✅ v0.9.9: Girişler listesinde sil tuşu (30.10.2026)
- **Kullanıcı isteği:** "Programda girişi sil tuşu olsun"
- Atölye → Girişler listesinde her satırın sonunda çöp kutusu (sadece **Yönetici**), çıkışlar listesindekiyle aynı
- Onay sorar; silinince carideki giriş kaydı da silinir. Çıkışı yapılmış giriş, kalan çıkışların altına düşecekse silinmez (mevcut kural)
- Düzenleme sayfasındaki "Fişi Sil" de duruyor
- Testler: 100 test, hepsi geçiyor

### ✅ v0.9.10: Atölye çıkışında ayar butonları (03.11.2026)
- **Kullanıcı isteği:** girişteki 8/10/14/18/22 ayar butonları çıkışta da olsun
- Çıkış formunda her satırın ürün kutusunun üstünde ayar butonları: tıklayınca ürüne "14 ayar" yazılır, milyem kutusu o ayarın milyemiyle (0,585) dolar, imleç grama geçer
- Milyem sonra elle değiştirilebilir (işçilik eklemek için). Ürüne elle "14 ayar" yazılınca da ilgili buton vurgulanır
- Ortak JS: `ayarPatternOf`, `withAyar` (giriş ve çıkış formu aynısını kullanıyor)
- Testler: 100 test, hepsi geçiyor

### ✅ v0.9.11: Çıkışlar listesinde satır satır gram (03.11.2026)
- **Kullanıcı isteği:** "T00276'da ekranda 23,07 ve 10,26'yı görmek istiyorum" (fişte görünüyordu, listede sadece 33,330 vardı)
- Çok satırlı çıkışta Gram, Milyem ve Has sütunlarında her satır alt alta, altında çizgiyle toplam. Tek satırlı çıkış eskisi gibi tek değer
- "Satır" (adet) sütunu kaldırıldı, yerine **Milyem** sütunu
- Testler: 100 test, hepsi geçiyor

### ✅ v0.10: Ekran kilidi ve şifre değiştirme (03.11.2026)
- **Kullanıcı isteği:** "Programda şifre olsun, her gelen insan işlemleri görüyor" · "Şifreyi ben belirleyeyim" · "Klavyede bir şeye basınca ekran kapansın, şifre istesin"
- Sorun: "Beni hatırla" işaretliyken tarayıcı yıllarca girişli kalıyordu
- **Kilit ekranı** (`/kilit`): kullanıcının kendi giriş şifresiyle açılır, açılınca kalınan sayfaya dönülür. Ekranda hiçbir veri görünmez. "Farklı kullanıcıyla giriş yap" ile çıkış
  - **2 dakika** hiç işlem yapılmazsa kilitlenir (`KILIT_DAKIKA`, config/kuyumcu.php → `kilit_dakika`; ilk 5 dk idi, kullanıcı isteğiyle 2). Hem tarayıcıda (fare/klavye) hem sunucuda (`EnsureSessionUnlocked`, `unlocked` middleware) kontrol
  - **Kullanıcı geri bildirimi:** "Niye ekran kilitlenmedi?" → tarayıcıdaki kilit kodu tek bir `setTimeout` idi ve `app.js`'in sonundaydı (önceki kodlardan biri hata verse hiç çalışmazdı; uyku/ekran kapanmasında da zamanlayıcı durabiliyordu). Kilit kodu dosyanın **başına** alındı; süre gerçek saatle 5 sn'de bir, ayrıca sekmeye/pencereye dönüşte ve ilk fare/klavye hareketinde kontrol ediliyor. Geçici bir sayfayla tarayıcıda denendi: boşta kalınca ve Esc ile kilit sayfasına geçiyor ✓
  - **Esc** tuşu (ya da F4) veya üst çubuktaki **Kilitle** tuşu ekranı hemen kilitler. Önce sadece F4 vardı; dizüstünde Fn gerektirdiği için kullanıcı isteğiyle Esc eklendi
  - 5 hatalı denemeden sonra 1 dakika bekletir. Kilitliyken AJAX istekleri 423 döner
- **"Beni hatırla" kaldırıldı**; `SESSION_EXPIRE_ON_CLOSE=true` (tarayıcı kapanınca çıkış). Eski hatırlama çereziyle açılan oturum da kilit ekranına düşer
- **Şifre değiştir** (`/sifre`): üst çubukta kullanıcı adına tıklayınca. Mevcut şifre + yeni şifre (en az 4 karakter) + tekrar
- Not: kilitlenince yarım kalmış, kaydedilmemiş form kaybolur (5 dk hiç dokunulmamışsa)
- **Kullanıcı geri bildirimi:** "Şifreyi kayıt etmişim, otomatik Enter deyince açılıyor" → giriş, kilit ve şifre değiştirme ekranlarındaki şifre kutuları `type="text"` + `data-secret` (CSS `-webkit-text-security: disc`, nokta görünür), `autocomplete="off"`. Chrome bunları şifre alanı saymadığı için ne doldurur ne de kaydetmeyi önerir. Daha önce Chrome'a kaydedilmiş şifreyi kullanıcı Chrome ayarlarından silmeli
- Testler: 109 test, hepsi geçiyor (`KilitTest` eklendi)

### ✅ v0.10.1: Girişte kullanıcı adı kaldırıldı, sadece şifre (04.11.2026)
- **Kullanıcı isteği:** "Kullanıcı adını iptal et, sadece şifre kalsın"
- Giriş ekranında tek kutu: **Şifre**. Şifre hangi aktif kullanıcıya aitse o giriş yapar (birden fazla tutarsa en eski kullanıcı)
- `username` sütunu veritabanında duruyor (kullanıcı ayırt etmek ve ileride personel için); sadece girişte sorulmuyor
- Hatalı deneme sınırı artık IP başına: 5 hatadan sonra 1 dakika bekletir
- Testler: 110 test, hepsi geçiyor (`AuthTest` sadece şifreyle girişe göre güncellendi)

### ✅ v0.11: Şifre tamamen kaldırıldı (05.11.2026)
- **Kullanıcı isteği:** "Programda şifreyi iptal et" → soruldu, cevap: **tamamen kaldır** (giriş, ekran kilidi, şifre değiştirme)
- Program açılınca doğrudan ana sayfa gelir: `LogInAutomatically` ara katmanı (`auto-login`) oturum yoksa **ilk aktif kullanıcıyla** (en eski kayıt, şu an `admin`) otomatik giriş yapar. `auth` kontrolünden önce çalışması için öncelik listesine eklendi (`bootstrap/app.php`)
- Aktif kullanıcı yoksa 503 "Programda aktif kullanıcı yok" der (`php artisan db:seed` ile hesap açılır)
- Kaldırılanlar: giriş (`/giris`), kilit (`/kilit`), şifre değiştirme (`/sifre`), çıkış (`/cikis`) sayfaları ve tuşları; 2 dk boşta kilitlenme, Esc/F4 kısayolu; `EnsureSessionUnlocked`, `KILIT_DAKIKA` ayarı, `KilitTest`
- `users` tablosu, roller (yönetici/personel) ve işlemlerde "kim yaptı" kaydı duruyor; ileride şifre geri istenirse v0.10 commit'inden geri alınabilir
- ⚠️ Masaya gelen herkes programı açabilir (kullanıcı bunu bilerek seçti)
- Testler: 97 test, hepsi geçiyor (`AuthTest` otomatik girişe göre yeniden yazıldı)

### ✅ v0.12: Atölye giriş ve çıkışında müşterinin bakiyesi ekranda (06.11.2026)
- **Kullanıcı isteği:** "Her giriş çıkışta bakiyeyi ekranda görmek istiyorum" · "Gram, milyem, has yazan kısımda bakiyeyi de göster"
- **Formda:** müşteri seçilince altında "Güncel bakiye: 130,163 gr alacaklı" (tüm birimler, `Balances::textsForAccounts`)
- **Gram/milyem/has kutusunda:** "Şu anki bakiye" ve **"Kaydedince bakiye"** canlı hesaplanır (`Balances::hasForAccounts`, JS `balanceOf`/`balanceLabel`). Giriş has kadar alacak yazar (bakiye azalır), çıkış has kadar borç yazar (artar). Giriş düzenlenirken o girişin eski hası önce geri eklenir
- **Kaydedince:** sayfanın üstünde büyük sarı kutu, müşterinin güncel bakiyesi (borçlu/alacaklı) (`session('bakiye_cari')` → `x-bakiye-ozet`, flash bileşeninde). Giriş, giriş düzenleme ve çıkış kaydında çıkar
- Tarayıcıda denendi (kayıt atmadan): LUCİS 130,163 alacaklı → 10 gr × 0,585 çıkışta 124,313, girişte 136,013 ✓
- Testler: 100 test, hepsi geçiyor

### ✅ v0.13: Ramat hesabında ayar bazında tablo (05.12.2026)
- **Kullanıcı sorusu:** "Ramat hesabında altın ayarını neden göremiyorum?" → Ramat sayfası 8/14/18 ayarın gramlarını tek kalemde topluyordu
- Ramat sayfasına **"Ayar bazında ramat"** tablosu: her ayar için giren gr, çıkan gr, ramat gr (%), ramat has
  - Müşteri seçiliyse sadece o müşterinin ayarları; tarih aralığı filtresi de uygulanır
  - Ayar **ürün adından** okunur ("14 AYAR", "18 ayar yüzük", "22k"); adda ayar yoksa **milyeme en yakın ayar**
    (`Workshop::ayarOf`, tablo `config/kuyumcu.php` → `ayar_milyem`). Bulunamazsa "Ayarı belirsiz"
  - Hesap: `WorkshopTotals::byAyar()`; satış çıkışları yine hariç. Ramat has = ayarın ramat gramı × o ayarın ortalama giriş milyemi
- Gerçek veriyle kontrol: 8 + 14 + 18 ayar toplamı genel toplamla aynı (giriş 8.927,960 gr, ramat 1.437,520 gr)
- ⚠️ Fark edilen olası yazım hatası (dokunulmadı, kullanıcıya soruldu): **MİNAS T00165** (24.10.2026) 14 ayar 3,41 gr, milyem **0,0615**
  (muhtemelen 0,615) → has 0,209 yazılmış, doğrusu 2,097 olurdu
- Testler: 102 test, hepsi geçiyor

### ✅ v0.13.1: Ramatta kalan has: satış ve has altın dahil, gerçek ayar milyemiyle (05.12.2026)
- **Kullanıcı isteği:** "Yaptığım işte ramatta kalan hası görmek istiyorum; satış oluyor ama ramatım sonuçta değişiyor"
- **Kullanıcının seçimleri:** satışta müşterinin verdiği has altın ramata **giriş** sayılır; çıkan ürünün hası **ayarın gerçek milyemiyle**
  düşülür (14 ayar 0,615 ile çıksa da 0,585) → işçilik farkı ramata karışmaz
- **Ramatta kalan has** (`WorkshopTotals::realHas`, müşteri bazında):
  `+ atölye girişleri (gram × ayar milyemi) + teslim alınan has altın − verilen has altın − atölye çıkışları − satış çıkışları (gram × ayar milyemi)`
  - Satış satırı ayar milyeminden düşük milyemle çıktıysa (ör. ALTINAY "döküm" 0,015) sadece işçilik alınmıştır, altın müşterinindir → düşülmez
  - Gerçek milyem: `Workshop::realPurity()` (ayar ürün adından, yoksa milyemden)
- **Has altın işareti:** `transactions.ramat` (boolean). Hareket formunda "Fiziksel has altın (ramata işlenir)" kutusu; sadece Has gr + cari ile kaydedilir.
  Alacak yönü = müşteriden alındı, borç yönü = müşteriye verildi. Devir/düzeltme işaretlenmez. Cari ekstrede "Has altın · ramat" etiketi
  - **Kullanıcı bilgisi:** ALTINAY 44,670 = **devir** (işaretsiz), 110 ve 60 = müşteriden alınan has ödemesi → **işaretlendi** (id 11, 714)
  - Yedek: `storage/app/yedek/kuyumcu-2026-12-05-ramat-isareti-oncesi.sql`
- **Ramat sayfası:** "Ramattaki has" kartı → **Ramatta kalan has**; müşteri tablosunda "Ramatta kalan has" sütunu (üzerine gelince döküm);
  sadece satış yapılan müşteri (ALTINAY) de listede; ayar tablosunda ramat has = ramat gram × ayar milyemi
- İlk sonuç (05.12.2026): toplam **790,014 has**. LUCİS 349,560 · MUSTAFA 225,009 · MİNAS 209,160 · ALEYNA 14,188 · ALTINAY −7,903
  (ALTINAY eksi: devirdeki has altın sistem öncesi verilmiş, işaretsiz)
- Bilançodaki "Atölyede" sütunu eski hesapla (ramat gram × ortalama giriş milyemi) duruyor, değiştirilmedi
- Testler: 104 test, hepsi geçiyor

### ✅ v0.14: Atölye girişler/çıkışlar müşteri isimleriyle açılır (05.12.2026)
- **Kullanıcı isteği:** "Atölye girişlerinde müşterilere yapılan işlemler karışık görünüyor. Giriş ve çıkışlarda sadece isimler olsun,
  üzerine tıkladığımda yapılan işlemleri göreyim"
- **Girişler** ve **Çıkışlar** sekmeleri önce sadece **müşteri isimlerini** kart olarak listeler (ada göre; altında işlem sayısı ve son tarih)
  - İsme tıklayınca `?cari=ID` ile o müşterinin işlemleri açılır; üstte "← Tüm müşteriler" ve müşteri adı
  - Arama kutusuna yazılınca (fiş no, ürün, müşteri) doğrudan işlem listesi gelir; tarih filtresi isim listesine de uygulanır
  - Eski "Tüm müşteriler" açılır listesi kaldırıldı
  - Ortak: `App\Support\WorkshopCustomers::list()`, `work-orders/_customers`, `work-orders/_filters`
- Çıkış kaydı/silme ve giriş silme sonrası o müşterinin listesine dönülür
- Atölye üstündeki "Ramattaki has" kartı → **Ramatta kalan has** (Ramat sayfasıyla aynı hesap, `realHas`)
  - Bilançodaki "Atölyede" hâlâ eski hesapla (ramat gram × ortalama giriş milyemi)
- Testler: 105 test, hepsi geçiyor

### ✅ v0.15: Müşteri raporu PDF indir (05.12.2026)
- **Kullanıcı isteği:** "Müşteri raporlarında Yazdır'a tıklayınca direkt makineden çıkıyor (istediğimiz bu), ama müşteriye göndermek için
  rapor lazım oluyor, gönderemiyorum. Bir buton ekle, indirebileyim"
- Müşteri raporunda **PDF İndir** butonu (Yazdır'ın yanında): aynı müşteri ve dönemle `GET /raporlar/musteri/pdf` → dosya iner
  (ör. `aleyna-hesap-raporu-2026.pdf`), WhatsApp/e-posta ile gönderilebilir
- Paket: **barryvdh/laravel-dompdf** (dompdf 3.1). Şablon: `reports/customer-pdf.blade.php` (dompdf Tailwind tanımadığı için sade CSS,
  Türkçe için DejaVu Sans). İçerik ekrandaki raporla aynı (özet, aylık özet, hareket dökümü, imza alanları)
  - Yazı tipi alt kümesi gömülür (`isFontSubsettingEnabled`): dosya 885 KB → 32–64 KB
  - Veri hazırlama ortak: `ReportController::customerData()` (sayfa ve PDF)
- ⚠️ `composer audit`: laravel/framework ve bazı symfony paketlerinde güvenlik uyarıları var (dompdf'le ilgisiz) → güncelleme ayrıca yapılmalı
- Testler: 107 test, hepsi geçiyor

### ✅ v0.16: İşçilik sayfası, müşteri bazında işçilik kazancı (05.12.2026)
- **Kullanıcı isteği:** "Bütün yapılan işlemlerden kazanılan işçiliği müşteri müşteri görmek istiyorum; yan menüye ekle"
- Yan menüde **İşçilik** (Atölye'nin altında), `GET /iscilik` (`LaborController`, hesap `App\Support\Labor`)
  - **Alınan işçilik** (çıkış): gram × (çıkış milyemi − ayar milyemi). Satışta milyem ayarın altındaysa (ALTINAY 0,015) altın müşterinin, milyemin tamamı işçilik
  - **Verilen işçilik** (giriş): gram × (giriş milyemi − ayar milyemi), ör. 0,595 ile alınan 14 ayar → 0,010
  - **Net** = alınan − verilen. Müşteriler nete göre sıralı; tıklayınca ayar ayar döküm (ortalama işçilik milyemiyle); tarih aralığı filtresi
- İlk sonuç (tüm zamanlar, 05.12.2026): net **192,248 has** (alınan 214,159 − verilen 21,911).
  MİNAS 91,581 · LUCİS 51,620 · MUSTAFA 29,626 · ALTINAY 16,656 · ALEYNA 2,765
  - MİNAS'ta T00165 yazım hatası (0,0615) işçiliği yaklaşık −1,8 has etkiliyor (kullanıcıya bildirildi)
- Testler: 109 test, hepsi geçiyor

### ✅ v0.16.1: Atölye girişler ve çıkışlar listesinde Bakiye sütunu (05.12.2026)
- **Kullanıcı isteği (fiş fotoğrafıyla):** "Fişin en altındaki 73,422'yi gram, milyem, has yazan yerin sağına sütun olarak ekle; hem girişte hem çıkışta"
- Her satırda o işlemden **hemen sonraki has bakiyesi** (fişteki "Son durum" ile aynı; B = borçlu, A = alacaklı).
  Çok satırlı çıkışta toplam satırı hizasında. `Balances::hasAfterTransactions()` (tarih + id sırasıyla yürüyen bakiye)
- Not: aynı sütun 06.11.2026'da v0.12.1 olarak eklenip geri alınmıştı (o zaman liste müşterileri karışık gösteriyordu);
  v0.14'ten beri liste müşteri müşteri açıldığı için yeniden eklendi
- Kontrol: MİNAS T00452 → 73,422 A (fişle aynı)
- Testler: 110 test, hepsi geçiyor

### ✅ v0.16.2: İşçilikte alınan/verilen kullanıcının hesabına göre (05.12.2026)
- **Kullanıcı itirazı:** "MUSTAFA'daki işçilik doğru değil. Giren 2016,61, çıkan 1633,33; aradaki farka 10 milyem işçilik veriyorum,
  383,28 × 0,010 = 3,832 has. Sen nasıl 21 küsur çıkardın?"
- Eski gösterim: verilen işçilik **bütün giren gramlar** × 0,010 (21,911), alınan ise ayarın gerçek milyemine göre (51,537). Net aynıydı (29,626) ama ayrım yanlıştı
- **Yeni (kullanıcının hesabı):**
  - **Alınan** = çıkan gram × (çıkış milyemi − giriş milyemi): 0,595 ile girip 0,625 ile çıkan → 0,030
  - **Verilen** = (giren − çıkan gram) × girişte verilen işçilik: sadece ramatta kalan gramlar
  - Giriş milyemi: müşterinin o ayardaki girişlerinin ortalaması (ayar ayar). Net değişmez
- Sayfada "Giren gr" sütunu; müşteri dökümünde "Giriş işçiliği" (ortalama) sütunu
- MUSTAFA sonucu: alınan **33,808**, verilen **4,182**, net **29,626**. Kullanıcının 3,832'sinden fark: 14 ayarda A00234/A00293 0,625 ile
  (73,16 gr), A00049/A00212 0,585 ile girilmiş → 14 ayar ortalama giriş işçiliği 0,0115 (düz 0,010 ile 3,833 çıkıyor). Kullanıcıya soruldu
- Testler: 111 test, hepsi geçiyor (kullanıcının örneği test olarak eklendi: 2016,61 / 1633,33 → verilen 3,832)

### ✅ v0.16.3: İşçilikte iade girişleri oranı bozmaz (05.12.2026)
- **Kullanıcı bilgisi:** "A00293 doğru: müşteri işçiliği beğenmedi, 0,625 ile girdik ve geri çıktık" (iade)
- Giriş işçiliği artık ortalama değil, müşterinin o ayarda **en çok gramla kullandığı** giriş işçiliği (MUSTAFA 14 ayar: 0,595 → 0,010).
  İade gibi tek tük farklı girişler oranı bozmaz. Verilen = ramatta kalan gram × bu işçilik; net = çıkış fazlası − giriş fazlası (değişmez), alınan = net + verilen
- MUSTAFA: alınan **33,458** · verilen **3,832** (kullanıcının hesabıyla aynı) · net **29,626**
- **Kullanıcı bilgisi (koçan):** dökümden gelen ürünler koçanla gelir; koçanlar kesilip müşteriye **girişteki milyemle** (ör. 0,595) geri verilir,
  bunda kazanç yoktur. MUSTAFA'nın girişle aynı milyemle çıkışları (14 ayar 0,595, 18 ayar 0,760, 8 ayar 0,343; ~503 gr) bu koçanlardır, doğru.
  Hesap bunlara 0 işçilik yazıyor (çıkış − giriş milyemi). Kullanıcının beklediği ~52 has, ayar milyemine göre brüt hesaptı (0,625 − 0,585); net 29,626 doğru
- Test: kullanıcının örneğine iade senaryosu eklendi (71,24 gr 0,625 girip 0,625 çıkınca verilen 3,832 ve net aynı kalır)
- Testler: 111 test, hepsi geçiyor

### ✅ v0.16.4: Girişlerde satır bakiyesi kaldırıldı, üstte güncel bakiye (05.12.2026)
- **Kullanıcı sorusu:** "LUCİS'te mal girdikten sonra 295,96 olacak, sen nasıl 380 küsur çıkarıyorsun?" A00347 (04.12 15:30) girişten
  hemen sonraki bakiye 382,415; iki çıkış (T00455, T00456, 15:49) sonra 295,962. Kullanıcı giriş + çıkışı tek iş gibi düşünüyor;
  girişler listesindeki ara bakiye kafa karıştırıyor (6 Kasım'daki geri almanın da muhtemel sebebi)
- **Kullanıcının onayladığı öneri:**
  - **Girişler** listesinden Bakiye sütunu **kaldırıldı**
  - **Çıkışlar** listesinde Bakiye sütunu **kalıyor** (fişteki "Son durum" ile aynı)
  - İki listede de müşteri adının yanında **"Güncel bakiye"** (en son işlemden sonra, `work-orders/_filters`)
- Testler: 111 test, hepsi geçiyor

### ✅ v0.17: Atölye giriş ve çıkışında Düzelt butonu (11.12.2026)
- **Kullanıcı isteği:** "Atölyeden ürün çıkarken bazen yanlışlıkla Enter'a basıyorum, işlemi silip tekrar yapmak zorunda kalıyorum;
  giriş ve çıkışa düzeltme butonu koyalım". **Enter tuşu değiştirilmedi** (kullanıcı: "kayıt etsin Enter tuşu, onu değiştirme")
- **Çıkışlar** listesinde her satırda **Düzelt** → `GET /atolye/cikislar/{id}/duzelt`, `PUT /atolye/cikislar/{id}`
  - Yeni çıkış formu satırları dolu açılır (ürün, gram, milyem, tür, tarih, not); satır eklenip silinebilir
  - Kaydedince eski satırlar ve cari kayıtları silinir, yenileri yazılır; **çıkış numarası aynı kalır** (`saveWithLines` düzeltmeyi de yapar)
  - Kalan kontrolü: bu çıkışın eski gramı müşterinin kalanına geri sayılır; önizlemede de eski has/gram geri eklenir (`data-own-*`)
  - Kayıttan sonra müşterinin çıkışlarına dönülür, fiş yazdırma kutusu çıkar
  - ⚠️ Düzeltilen çıkışın cari satırlarındaki MUTABIK işareti yeni kayıtlara taşınmaz
- **Girişler** listesinde her satırda **Düzelt** (mevcut giriş düzeltme ekranına gider); silme yine sadece yönetici
- Testler: 113 test, hepsi geçiyor

### ✅ v0.17.1: 24 ayar (0,995) ayar tablosuna eklendi (17.12.2026)
- **Kullanıcı sorusu:** "Neden hakan adlı müşteriye 4,65 işçilik ödemişim?" Ödenmemişti: 24 ayar girişi (A00381, 58,870 gr × 0,995)
  tabloda 24 ayar olmadığı için en yakın ayar 22 (0,916) sayılıyor, 58,870 × 0,079 = 4,650 verilen işçilik görünüyordu
- `config/kuyumcu.php` → `ayar_milyem`: **24 => 0,995** (kullanıcı onayladı). Giriş ve çıkış formlarına 24 ayar butonu da geldi
- Sonuç: HAKAN alınan 9,426 · verilen 0 · net **9,426** (önce 4,775). Ramatta da artık 24 ayar olarak sayılır. Cari bakiyeler değişmedi
- Testler: 114 test, hepsi geçiyor

### ✅ v0.18: Müşteriye özel giriş milyemi (17.12.2026)
- **Kullanıcı isteği:** "Bir cariye mahsus girişleri 10 milyem yukarısına girmemiz gerekiyor. Mustafa carisi: 0,585 yerine 0,595,
  0,750 yerine 0,760 hazır şekilde gelsin"
- Cari kartında **Atölye giriş işçiliği (milyem)** alanı (`accounts.entry_labor_milyem`, varsayılan 0, en fazla 80). **MUSTAFA = 10**
- Atölye **giriş** formunda o müşteri seçilince ayar butonları ve milyem özel gelir: 8→0,343 · 10→0,427 · 14→0,595 · 18→0,760 · 22→0,926.
  **24 ayar (0,995) değişmez.** Müşteri değişince milyem de değişir; elle yazılan milyeme dokunulmaz
  - `Workshop::entryPurities()`, `data-account-purities` (`resources/js/app.js`)
- Sadece giriş formunun önerisi değişti: eski kayıtlar, çıkış formu, ramat ve işçilik hesapları aynı
- Yedek: `storage/app/yedek/kuyumcu-2026-12-17-giris-iscilik-oncesi.sql`
- Testler: 115 test, hepsi geçiyor

### 🧪 Deneme carileri
- **`halit` (C00005, id 6)** ve **`kadir` (C00006, id 7)** kullanıcının **deneme** carileridir
- **02.10.2026: ikisi de sıfırlandı** (kullanıcı: "deneme olarak halit ve kadir hesabını kullandık, bunları sıfırla").
  Tüm hareketleri, atölye girişleri (7) ve çıkışları (6) silindi; **cari kartları duruyor**, bakiyeleri 0.
  Kasa hareketi yoktu. Sıfırlamadan sonra sistemde hiç atölye girişi/çıkışı kalmadı
  - Yedek: `storage/app/yedek/kuyumcu-2026-10-02-halit-kadir-sifirlama-oncesi.sql`
- **06.10.2026: `halit` tekrar sıfırlandı** (kullanıcı: "Halit carisi deneme olarak kullanıldı, buradaki işlemleri sıfırla").
  1 atölye girişi (A00033), 1 çıkış (T00046, 3 satır) ve 4 hareket silindi; bakiye 0. Kart duruyor
  - Yedek: `storage/app/yedek/kuyumcu-2026-10-06-halit-sifirlama-oncesi.sql`
- **09.10.2026: `halit` yine sıfırlandı** (kullanıcı: "halitte yapılan işlemleri sil, onlar denemeydi").
  Giriş A00042 (8 ayar, 100 gr), çıkış T00055 ve 2 hareket silindi; bakiye 0
  - Yedek: `storage/app/yedek/kuyumcu-2026-10-09-halit-sifirlama-oncesi.sql`
- **09.10.2026 (2): `halit` yine sıfırlandı.** Girişler A00043, A00044, çıkış T00058 (2 satır) ve 4 hareket silindi; bakiye 0
  - Yedek: `storage/app/yedek/kuyumcu-2026-10-09-halit-sifirlama-oncesi-2.sql`
- **05.12.2026: ALTINAY carisindeki TL hareketi silindi** (kullanıcı: "altınaydaki caride TL var, bunu sil"). Tek kayıt: id 833,
  24.11.2026 13:49 cari alacak 0,55 TL (kasasız; 1 dk sonra aynı tutar has olarak girilmiş). ALTINAY'da artık sadece has (17,368 A)
  - Yedek: `storage/app/yedek/kuyumcu-2026-12-05-altinay-tl-silme-oncesi.sql`
- Tekrar "sil/sıfırla" denirse: önce yedek, sonra aynı yöntem (çıkışlar → girişler → kalan hareketler, model üzerinden)
- Diğer cariler **gerçek veridir**, dokunulmaz

### ⏳ Sıradaki: kullanıcıdan özellik detayları bekleniyor
Aşağıdaki modüller menüde yer tutucu olarak var. Kapsamları kullanıcıyla netleştirilecek.
Kuyumculuk sektörü için **öneri** niteliğindeki başlıklar:

- [x] **Cariler**: müşteri/tedarikçi kartları; TL, döviz ve **has altın** bazında bakiye; cari ekstre (v0.2)
- [x] **Kasa**: TL / döviz / altın kasaları, tahsilat-ödeme hareketleri (v0.2)
- [ ] Kasalar arası virman (transfer)
- [ ] Döviz/altın bozdurma (bir birimden diğerine çevirme)
- [ ] Cari ekstre yazdırma / PDF
- [x] **Atölye**: fason iş emirleri: giriş (gram, milyem, has), çıkış (tartı, fire), işçilik → cari (v0.3)
- [ ] **Fire geri kazanımı (aylık rafine/remat)**: dönemsel fire toplamı, rafineden geri alınan has girişi, kazanım oranı
- [x] Firma bazında has hesabı: giriş, teslim ve fire cariye işleniyor (v0.3.1)
- [x] Parçalı teslim (bir girişin birkaç seferde çıkışı) (v0.3.2)
- [ ] Atölye fişi yazdırma (giriş/teslim fişi)
- [x] **Google Drive'a otomatik yedek** + yedek butonu + günde 3 otomatik yedek (v0.4)
  - [x] Drive bağlandı: Google Drive masaüstü klasörü üzerinden (v0.9.3)
  - [x] Windows Görev Zamanlayıcı görevi kuruldu ve denendi (02.10.2026)
- [ ] Yedekten geri yükleme ekranı (şimdilik: zip'teki .sql dosyası HeidiSQL ile içe aktarılır)
- [ ] **Stok**: ürün/hammadde, gram ve ayar bazında takip
- [ ] **Raporlar**: günlük özet, cari bakiye listesi, has altın durumu
- [ ] **Ayarlar**: kullanıcı yönetimi (personel ekleme, pasif etme, şifre değiştirme), firma bilgileri, altın kurları
- [x] Dashboard kartlarını gerçek verilerle doldurmak (v0.2)

### 🚀 Sunucuya taşıma (ileride)
- [ ] Sunucu tipine karar ver (paylaşımlı hosting / VPS)
- [ ] Sunucuda: `git clone` → `composer install --no-dev --optimize-autoloader`
- [ ] `.env` oluştur (`APP_ENV=production`, `APP_DEBUG=false`, gerçek DB bilgileri, güçlü `ADMIN_PASSWORD`)
- [ ] `php artisan key:generate` → `php artisan migrate --force` → `php artisan db:seed --force`
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- [ ] Cron: `* * * * * cd /proje && php artisan schedule:run >> /dev/null 2>&1` (otomatik yedek için şart)
- [ ] Sunucuda `mysqldump` kurulu olmalı. `.env` → `DB_DUMP_PATH` boş bırakılabilir
- [ ] Google Cloud OAuth istemcisine sunucu adresiyle yönlendirme adresi ekle: `https://ALANADI/yedekleme/google/callback`
- [ ] Web sunucusunun kök dizini `public/` klasörü olmalı
- [ ] HTTPS (SSL) aktif edilmeli
- [ ] Güncelleme akışı: `git pull` → `composer install --no-dev` → `php artisan migrate --force` → cache komutları

---

## 6. Çalışma Kuralları

1. Her geliştirme sonrası bu dosya güncellenir (Bölüm 4'e yeni sürüm, Bölüm 5'ten tamamlananlar işaretlenir).
2. Her geliştirme ayrı bir git commit'i olarak kaydedilir ve GitHub'a push edilir, commit mesajları Türkçe.
3. CSS/Blade/JS değişikliğinden sonra commit öncesi `npm run build`.
4. Yeni özellik = yeni migration (eski migration dosyaları sunucuya çıktıktan sonra **değiştirilmez**).
5. Parasal ve gram değerler için `decimal` kullanılır (`float` değil); yuvarlama hatası olmasın.
6. Commit öncesi `php artisan test` geçmeli.
