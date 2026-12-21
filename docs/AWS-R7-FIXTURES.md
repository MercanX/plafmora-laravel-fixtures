# Plafmora 0.7.0 R7 — AWS kabul hazırlığı ve örnek proje senaryoları

Bu belge, `plafmora-laravel-fixtures` deposunun R7 AWS kabulünde
(Plafmora deposundaki `docs/V0.7.0-AWS-PLAN.md`, R7 bölümü) nasıl
kullanılacağını anlatır. Madde numaraları (P1, L5, N4, M6, B11…) o plandaki
numaralardır. Bu belgedeki hiçbir sonuç "geçti" değildir; beklenen sonuçtur.

## 1. Temel kurallar

- AWS'deki mevcut sitelere (Build A, Build B ve öncekiler) dokunulmaz. Bütün
  denemeler aşağıdaki **üç yeni sitede** yapılır.
- Ürün işlemleri (site ekleme, kaynak, ENV, yayın, onay, bakım, süreçler)
  **panelden** yapılır. Terminal yalnız panelde olmayan işler (`process add`
  gibi CLI maddeleri, `--json` çıktısı) ve teknik denetimler (`ps`,
  `systemctl`, `journalctl`, `state.json`, `mysql`) içindir.
- Plafmora'da veritabanı modülü yoktur: veritabanı ve kullanıcılar elle,
  `scripts/db/` betikleriyle hazırlanır (bölüm 4).
- Migration'lar **yalnız** `plf_fx_*` deneme veritabanlarında çalışır. Her
  migration denemesinden önce anlık görüntü alınır.
- Depoda gerçek parola veya anahtar yoktur. `CHANGE_ME…` yer tutucuları
  sunucuda rastgele değerle değiştirilir; değerler hiçbir rapora, ekrana
  görüntüsüne veya loga kopyalanmaz. `FIXTURE_SECRET` uydurma bir değerdir.

## 2. Depo düzeni

```
src/process      Process Manager sitesi (düz PHP, web klasörü public)
src/laravel11    Laravel 11 projesi (composer.json + composer.lock)
src/laravel10    Laravel 10 projesi (composer.json + composer.lock)
scenarios/       senaryo katmanları ve plan.tsv (hangi dal neyden oluşur)
scripts/         make-branches.sh, advance.sh, db/
docs/            bu belge
```

Her senaryo ayrı bir Git dalıdır; proje dalın **kökündedir**. Dal içeriği
`src/<taban>` + sırasıyla katmanlar + `RELEASE` dosyasıdır (dal adı).
`RELEASE` ana sayfada ve süreç loglarında görünür; böylece hangi sürümün
yayında olduğu her zaman okunur.

### Canlı dallar ve ilerletme

Siteler senaryo dallarını değil, **canlı dalları** izler: `proc/live` ve
`l11/live`. Bir senaryoyu siteye getirmek için:

```bash
scripts/advance.sh l11/live l11/new-migration
git push origin l11/live
```

Bu, canlı dalın üstüne senaryonun içeriğini tek yeni commit olarak koyar
(geliştiricinin push'u gibi). `RELEASE` = `<senaryo> @ <zaman>`; aynı
senaryo iki kez ilerletilse de yeni sürüm olur. Sitenin dalı hiç
değiştirilmez, otomatik yayın (L16, N8) da bu push ile denenir. Temele dönmek:
`scripts/advance.sh l11/live l11/base`.

## 3. Siteler, alan adları, PHP

| Site (öneri ad) | Tür | Dal | Web klasörü | PHP | Alan adı |
|---|---|---|---|---|---|
| `fx-proc` | PHP (düz) | `proc/live` | `public` | 8.3 (P9'da 8.2) | gerekmez (127.0.0.1 yeterli) |
| `fx-l11` | Laravel | `l11/live` | `public` | 8.3 | **gerekli**: DNS'i sunucuya yönelen bir alt alan adı (public HTTPS; L5, L10, M6, PL8, PL9) |
| `fx-l10` | Laravel | `l10/base` | `public` | 8.2 | gerekmez |

Toplam 3 site, en az 1 alan adı. Depo private; her site deploy key ile okur
(Plafmora'nın verdiği anahtar GitHub'da depoya "Deploy key", yalnız okuma).

**PHP sürümleri:** Remi 8.3 ve 8.2.

**PHP eklentileri** (site PHP'sinde, `php<XY> -m` ile bakılır):
`ctype curl dom fileinfo filter mbstring openssl pdo pdo_mysql session
tokenizer xml` (Laravel), `pcntl posix` (worker zaman aşımı, düzgün SIGTERM;
W1'de hangi Remi paketinin verdiği doğrulanacak), `pdo_sqlite` (yalnız
L11/B15). B16'da `pcntl` bilerek eksik bırakılır.

**Not:** `composer.lock` dosyalarında Composer'ın bildirdiği güvenlik
uyarıları var (eski Laravel 10/11 sürümleri). Bu siteler yalnız deneme
içindir; gerçek veri konmaz, kabul bitince kapatılır.

## 4. Veritabanı hazırlığı (elle)

| Veritabanı | Kullanıcı | Kullanan |
|---|---|---|
| `plf_fx_main` | `plf_fx_main` | `fx-l11` (varsayılan ve `fixture_main` bağlantısı) |
| `plf_fx_second` | `plf_fx_second` | `fx-l11`, `l11/multi-connection` |
| `plf_fx_l10` | `plf_fx_l10` | `fx-l10` |

1. MySQL/MariaDB `127.0.0.1:3306`'da çalışıyor olmalı.
2. `scripts/db/prepare.sql` içindeki üç `CHANGE_ME_…` sunucuda rastgele
   parolayla değiştirilip root olarak çalıştırılır. Dosyanın değiştirilmiş
   kopyası iş bitince silinir.
3. Betikler depodan sunucuya kopyalanır (ör. `/root/fx-db/`).
4. Anlık görüntü: `snapshot.sh <ad>` (`/root/plafmora-fixture-db/<ad>.sql`,
   yalnız root okur). Geri yükleme: `restore.sh <ad> --yes` — yalnız
   `plf_fx_*` veritabanlarını siler ve yeniden yükler; kullanıcılar kalır.
   MySQL root parolalıysa `MYSQL_OPTS="--defaults-extra-file=/root/.my.cnf"`.

Önerilen görüntüler: `empty` (hazırlıktan hemen sonra), `base` (L5'ten sonra,
temel migration'lar uygulanmış), gerekirse senaryo öncesi ek görüntüler.

## 5. ENV değişkenleri

Değerler panelden (Git yayını → ENV) girilir; burada yalnız adlar ve
örnek/biçim vardır.

**fx-l11 (sürekli):** `APP_KEY` (L3'te Plafmora üretir; elle yazılmaz),
`APP_NAME=PlafmoraFixture`, `APP_ENV=production`, `APP_DEBUG=false`,
`APP_URL=https://<l11 alan adı>`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`,
`DB_PORT=3306`, `DB_DATABASE=plf_fx_main`, `DB_USERNAME=plf_fx_main`,
`DB_PASSWORD=<hazırlıktaki parola>`, `QUEUE_CONNECTION=database`,
`SESSION_DRIVER=file`, `CACHE_STORE=file`,
`FIXTURE_SECRET=<uydurma, 8+ karakter>`.

**fx-l11 (yalnız ilgili senaryoda; sonra kaldırılır):**

| Değişken | Senaryo |
|---|---|
| `FIXTURE_PRINT_SECRET=1` | P2, B3: `bin/loop.php` gizli değeri yazar |
| `FIXTURE_SLOW_SCHEDULE=1` | W7: zamanlanmış görev 75 sn sürer |
| `FIXTURE_CONFIG_CLOSURE=1` | M4 (bakım): config önbelleği oluşturulamaz |
| `CUSTOM_DB_HOST=<herhangi>` | B2-M3: onaydan sonra ENV değişimi |
| `DB_CONNECTION=fixture_main` + `FIXTURE_DB_HOST/PORT/DATABASE/USERNAME/PASSWORD` | özel bağlantı adı |
| `FIXTURE2_DB_HOST/PORT/DATABASE/USERNAME/PASSWORD` | çoklu bağlantı (`plf_fx_second`) |
| `DB_CONNECTION=sqlite`, `DB_DATABASE` silinir | L11, B15 |
| `APP_MAINTENANCE_DRIVER=cache` | B12 |
| `APP_DEBUG=true` | L14 |

**fx-proc:** `FIXTURE_SECRET=<uydurma>`, P2'de `FIXTURE_PRINT_SECRET=1`, S10
ve P3'te `FIXTURE_OTHER_ROOT=<fx-l11 sitesinin kök klasörü>` (yolu `site
show` gösterir; kopyalanırken rapora yazılmaz).

**fx-l10:** `APP_KEY` (Plafmora üretir), `APP_ENV=production`,
`APP_DEBUG=false`, `DB_*` (`plf_fx_l10`).

## 6. Senaryo dalları

`scenarios/plan.tsv` tam listedir. Her dalın `scenarios/<katman>/README.md`
dosyası ne değiştirdiğini anlatır.

### 6.1 Process Manager (fx-proc veya fx-l11)

`bin/` betikleri hem `proc/*` hem bütün `l11/*` dallarında vardır.

| Betik | Ne yapar | Madde |
|---|---|---|
| `loop.php` | 5 sn'de bir satır; pcntl varsa SIGTERM'de düzgün çıkar; `FIXTURE_PRINT_SECRET=1` iken gizli değeri stdout/stderr'e yazar | P1, P2, P4, P6, P8, P10, PL19, B1 |
| `periodic.php` | tek satır yazıp çıkar | P11 |
| `periodic-slow.php` | 70 sn sürer | P11 (sonraki çalışma atlanır) |
| `fail.php` | `exit(1)` | P7 |
| `spawn.php` | iki alt süreç açar | durdurulunca alt süreç kalmamalı |
| `sigterm-ignore.php` | SIGTERM'i yok sayar (pcntl) | durdurma süresi sonunda öldürülmeli |
| `limits-mem.php` | saniyede 32 MiB, en çok 1 GiB | bellek sınırı |
| `limits-cpu.php` | 120 sn meşgul döngü | işlemci sınırı (`process set --cpu`, B14) |
| `limits-tasks.php` | en çok 200 alt süreç | görev sayısı sınırı |
| `env.php` | gizli değeri 5 sn'de bir stdout/stderr'e yazar | P2, B3 |
| `isolation.php` | kullanıcı kimliği ve yasak yollar/soketler; her satır `denied` olmalı | P3, S10 |

| Dal | Başlangıç | Beklenen |
|---|---|---|
| `proc/base` | yeni site | yayın; `bin/loop.php` süreci site kullanıcısıyla çalışır (P1) |
| `proc/next` | `proc/base` yayında, süreç çalışıyor | süreç yeni sürüm klasöründe (`/proc/<PID>/cwd`), eski sürüm kalır (P4) |
| `proc/broken` | `proc/next` yayında | yayın başarısız; süreç PID'i ve sürümü değişmez (P5). Düz PHP sitesi bu sürümü kabul ederse P5 `fx-l11` + `l11/broken-composer` ile yapılır ve sonuç yazılır |

### 6.2 Laravel 11 (fx-l11)

Temel projede: ana sayfa (sürüm, `APP_NAME`, PHP/Laravel sürümü, veritabanı
erişimi, önbellek durumu), `/up`, `/fixture/storage-write` (kalıcı
`storage/app/public` içine satır ekler), `/storage/fixture-hits.txt`,
`/fixture/dispatch` (veritabanı kuyruğuna iş; `?secret=1` gizli değeri yazar,
`?sleep=N` N sn sürer, en çok 600), `/fixture/queue-restart` (W11),
`/fixture/events` (web, iş ve zamanlayıcı kayıtları), `App\Jobs\FixtureJob`,
`routes/console.php` içinde dakikalık görev, `fixture_events` migration'ı.

Bütün migration senaryolarında başlangıç: `base` görüntüsü geri yüklenmiş,
`l11/live` = `l11/base` yayında, bekleyen migration yok. Bitişte: görüntü
geri yüklenir, `l11/live` temele ilerletilip yayınlanır (bölüm 8).

| # | Senaryo | Dal / sunucu işlemi | Beklenen | Madde |
|---|---|---|---|---|
| 1 | Migration'sız yayın | `l11/no-migration` | logda "no migration is pending", yayında | L5 |
| 2 | Yeni bekleyen migration | `l11/new-migration` | geçişten önce durur; liste ve `--pretend` SQL'i, 12 karakterlik kod; eski sürüm çalışır | L6, N1, PL11 |
| 3 | Başarılı migration | 2'den sonra kod + alan adı + "yedek alındı" ile uygula | uygulanır, yeni sürüm yayında, kayıtta `migrated` / `db_changes` `applied` | N2, N3, N5, PL12 |
| 4 | Başarısız migration | `l11/failing-migration`, uygula | geçiş yok; "uygulanan kalır, geri alınmadı, bekleyen 1"; veritabanı değişmedi | N6 |
| 5 | Kısmi değişiklikten sonra hata | `l11/partial-failure`, uygula; sonra geri dönüş | yayın durur, "kısmen değiştirmiş olabilir"; `db_changes` `failed`; `fixture_partial` tablosu var; geri dönüş "hepsi temiz bitmedi" der | M6 |
| 6 | Uzun migration adı | `l11/long-name` (98 karakter) | liste okunur, kod verilir | M1 |
| 7 | Durum çıktısında beklenmeyen satır | `l11/status-noise` | yayın durur (`migrate_unread`); "bekleyen yok" sayılmaz | M2 |
| 8 | Özel bağlantı adı | `l11/custom-connection` + ENV `DB_CONNECTION=fixture_main`, `FIXTURE_DB_*` | liste okunur, kod verilir, uygula ile `plf_fx_main`'e uygulanır | — (ek) |
| 9 | Çoklu bağlantı | `l11/multi-connection` + `FIXTURE2_DB_*` | bekleyen 1; uygulanınca tablo `plf_fx_second`'da, kayıt `plf_fx_main.migrations`'da | — (ek) |
| 10 | Config önbelleği bağlantı | `l11/config-cache-link` (Git'te bağlantı; Laravel `config:cache` onu silip düz dosya yazdığı için proje `view:cache` sırasında bağlantıyı yeniden kurar) | kod verilmez, uygulanmaz (`migrate_target_unknown`); "uygulamadan yayınla" ile yayın sürer | B2-M4 |
| 11 | Onaydan sonra ENV değişimi | 2'den sonra ENV'ye `CUSTOM_DB_HOST` ekle (veya `DB_DATABASE`/parola değiştir), eski kodla uygula | ret (`migrate_changed`), yeni kod | B2-M3, B7 |
| 12 | Onaydan sonra config önbelleği değişimi | `l11/config-cache-moves`, kodla uygula | ret (`migrate_target_moved`), uygulanmaz | B2-M5 |
| 13 | Uygulamadan yayın | `l11/new-migration`, "uygulamadan yayınla" / `--skip-migrations` | yayında, uyarıyla; veritabanı değişmedi. Sonra aynı commit kodla uygulanır (`--force` gerekmez) | L7, N10 |
| 14 | Migration sonrası geri dönüş | 3'ten sonra panelden geri dönüş | yayında uyarı (`rollback_db`), veritabanı değişmez; sayı `db_changes`'tan | N7, B10, S8 |
| 15 | Onaydan sonra ikinci migration | 2'den sonra `l11/new-migration-2` ilerlet+push, eski kodla uygula | uygulanmaz; yeni kod (`migrate_changed`) | N4 |
| 16 | Uzun migration, iptal / broker öldürme | `l11/slow-migration`, uygula; 120 sn içinde yayını durdur (M7) veya broker'ı öldür (B9) | M7: `db_changes` `stopped`, `migrated_not_live_unknown`; B9: `running` kalır, geri dönüş "kaç değişiklik bilinmiyor" | B2-M7, B9 |
| 17 | Otomatik yayınla migration'lı commit | otomatik yayın açık; `l11/new-migration` ilerlet+push | yayın durur, uygulanmaz, commit yeniden denenmez; kod oluşur | L16, N8 |
| 18 | Tablosuz yeni veritabanı | `empty` görüntüsü + `l11/base` ilk yayın | önizleme yok; kodla uygula ile tablolar oluşur | N9 |
| 19 | Veritabanı kapalı | `systemctl stop mysqld` (veya `mariadb`), yayın | "migration durumu okunamadı", geçiş yok; sonra servis açılır | L8 |
| 20 | Migration denetimi kapalı | `site laravel <id> --migration-check off` | denetim atlanır, logda not | L9 |

**Senaryo 3'te dikkat:** onay kodu ENV'nin ve sürümdeki
`bootstrap/cache/config.php` dosyasının özetine bağlıdır. Laravel'in
config önbelleğinde sürüm klasörünün tam yolu bulunur. Kodla uygulama yeni
bir sürüm klasöründe hazırlanıyorsa doğru kod da her seferinde
`migrate_changed` ile reddedilebilir. Böyle olursa N5 "geçmedi" yazılır ve
yayın engeli olarak bildirilir (örnek proje hazırlanırken doğrulanmadı).

Laravel hata ve yaşam döngüsü senaryoları:

| Senaryo | Dal / sunucu işlemi | Beklenen | Madde |
|---|---|---|---|
| Bozuk `composer.json` | `l11/broken-composer` | yayın başarısız; eski sürüm ve süreç PID'leri kalır | P5, S7 |
| Eksik/uyumsuz bağımlılık, eksik eklenti | `l11/bad-dependency` (`ext-fixture_missing`) | Composer platform denetiminde durur; eski sürüm yayında | S7 |
| Gerçek `public/storage` klasörü | `l11/public-storage-dir` | yayın durur, açık mesaj | L12 |
| SQLite | `l11/sqlite` + `DB_CONNECTION=sqlite` | önce durur; `--add-file database/database.sqlite` ile geçer; kalıcı dosya iken "klasörü kalıcı yapın" notu | L11, B15 |
| Kalıcı storage | temel; `/fixture/storage-write`, panelden `storage/app/public`'e dosya yükle, yeni yayın | dosya ve satırlar kalır; `/storage/<dosya>` açılır | L1, L10 |
| APP_KEY koruması | sunucu: APP_KEY'siz yayın, üret, ikinci üretim, sil/değiştir | L2–L4, PL5'teki gibi; değer hiçbir yerde görünmez | L2–L4, PL5 |
| Başarısızlıkta eski sürüm | yukarıdaki herhangi bir başarısız dal | yayındaki sürüm (`RELEASE`) değişmez | S7 |
| Laravel'den türe geçiş | sunucu: tür "PHP", yeniden yayın; sonra yine "Laravel" | worker ve scheduler durur, kayıtları kalır; `process start` ret | B11 |
| Worker/scheduler yaşam döngüsü | sunucu: `process add … --kind laravel-worker/-scheduler`, `/fixture/dispatch`, yeni yayın, ENV değişimi, kapat/aç, PHP değiştir | W2–W13, PL13–PL17'deki gibi | W, PL |
| Uzun zamanlanmış görev | `FIXTURE_SLOW_SCHEDULE=1` + ayarları uygula | sonraki dakika atlanır, üst üste binmez | W7 |
| İş zaman aşımı | `/fixture/dispatch?sleep=200` (zaman aşımı 120) | pcntl varken iş sonlandırılır, worker yeniden başlar | W12 |
| Uygulamadan `queue:restart` | `/fixture/queue-restart` | worker çıkar, 5 sn sonra döner | W11 |
| Bozuk config (closure) | `FIXTURE_CONFIG_CLOSURE=1`, sonra `--action cache` / "Önbellek oluştur" | hata; önbellekler kaldırılır, site önbelleksiz çalışır. Bayrak açıkken normal yayın da config önbelleğinde durur; deneme sonrası kaldırılır | M4 (bakım) |
| Bakım modu | sunucu: down (gizli adres), bakımda yayın, up | M6–M9, PL9, PL10'daki gibi | M6–M10 |
| Eksik PHP eklentisi | sunucu: worker'lı sitede PHP sürümünü değiştirip `pcntl`'i eksik bırak | sağlık sayfasında eklenti uyarısı | B16, W3 |

### 6.3 Laravel 10 (fx-l10)

| Dal | Beklenen | Madde |
|---|---|---|
| `l10/base` | `APP_KEY` üretildikten sonra yayın başarılı; ilk yayında bekleyen migration'lar kodla uygulanır; `/up` yok, logda 404 notu | L15 |

## 7. Kabul sırası (dal/commit sırası)

1. `scripts/make-branches.sh`, `git push origin --all` (bir kez).
2. Veritabanı hazırlığı, `snapshot.sh empty`.
3. **R7.P** `fx-proc`: `proc/live`=`proc/base` ile ilk yayın → P1–P3, süreçler
   (`loop`, `env`, `isolation`, `periodic*`, `fail`, `spawn`, `limits-*`) →
   `advance proc/live proc/next` (P4) → `advance proc/live proc/broken` (P5)
   → geri dönüş (P6) → `advance proc/live proc/base` (düzeltme) → P7–P14.
4. **R7.L** `fx-l11`: tür Laravel (L1) → APP_KEY'siz yayın (L2) → üret (L3, L4)
   → ilk yayın = senaryo 18 (N9) → kodla uygula → yeniden yayın (L5) →
   `snapshot.sh base` → L6–L16 (senaryolar 1, 2, 13, 19, 20, 17; SQLite,
   public/storage, APP_DEBUG, APP_NAME + geri dönüş).
5. **R7.N + R7.B2**: senaryolar 2–16 sırayla; her biri arasında bölüm 8.
6. **R7.M**: temel yayında; M1–M13, bozuk config bayrağı.
7. **R7.W**: worker ve scheduler, `/fixture/dispatch`, W7, W11, W12.
8. **R7.PL**: panelde aynı site; PL11/PL12 için senaryo 2.
9. **R7.B1**: P, N, W siteleriyle; B3 (`env.php`/`loop.php`), B9 (senaryo 16),
   B10 (senaryo 14), B11 (tür değişimi), B12, B15 (SQLite), B16.
10. **L15** `fx-l10` herhangi bir zamanda.
11. **R7.S** en son (bölüm 10'daki sınırlarla).

## 8. Senaryolar arası temizlik

1. Süren yayın yoksa: `restore.sh base --yes` (veya senaryo öncesi görüntü).
2. Senaryonun ENV değişkenlerini panelden kaldır, ayarları uygula.
3. `scripts/advance.sh l11/live l11/base`, `git push origin l11/live`,
   panelden yayın; logda "no migration is pending" görülmeli.
4. Senaryo süreçlerini (deneme betikleri) kaldır; worker/scheduler kalabilir.
5. Kısmi senaryodan (5, 16) sonra geri yükleme zorunludur: Plafmora
   veritabanını geri almaz.

Bitişte (proje sahibinin onayıyla): siteler silinir, `plf_fx_*`
veritabanları ve kullanıcıları silinir, `/root/plafmora-fixture-db` silinir,
GitHub'daki deploy key'ler kaldırılır. Bu silmeler ayrı onay ister.

## 9. Kabul maddesi → senaryo eşlemesi

| Bölüm | Örnek projenin karşıladığı | Sunucu/işlem tarafı |
|---|---|---|
| R7.P | P1–P7, P11 betikleri; P4/P5 dalları | P8–P10, P12–P14 (komut ve sunucu işlemleri; betik olarak `loop.php` yeterli) |
| R7.L | L5–L7, L10–L13, L15, L16 | L1–L4, L8, L9, L14 (ENV ve sunucu işlemleri) |
| R7.M | M4 (closure bayrağı), M2'deki ilk sayfa ve `/up` | M1–M13'ün geri kalanı temel siteyle |
| R7.W | iş sınıfı, dakikalık görev, W7, W11, W12 | W1–W6, W8–W10, W13, W14 |
| R7.PL | PL11, PL12 (senaryo 2), PL19 (`loop.php` Laravel sitesinde) | diğerleri panel işlemi |
| R7.N | N1–N10 (senaryolar 2–4, 13–15, 17, 18) | N11 (izin listesi denetimi) |
| R7.B1 | B3, B9, B10, B15 | B1, B2, B4–B8, B11–B14, B16 |
| R7.B2 | M1–M7 (senaryolar 5, 6, 7, 10, 11, 12, 16) | M8 (panel ve `state.json` gözlemi) |
| R7.S | S6–S8, S10 için siteler ve betikler | S1–S5, S9, S11–S14 |

## 10. Örnek projeyle karşılanamayan maddeler

- **S1, S2, S3:** 0.6.0 / 0.5.1 kurulu ayrı sunucu ve Plesk'li sunucu gerekir.
- **S4, S5:** Plafmora sürüm geri dönüşü; proje dosyası gerekmez.
- **S12:** sunucuda bir Docker uygulaması gerekir (mevcut olan izlenir, değiştirilmez).
- **S14:** sürüm teslim listesi, proje sahibince.
- **B4:** eski 0.7.0 deneme paketinden yükseltme; paket işi.
- **W1:** Remi paketlerinin hangi eklentiyi verdiği sunucuda doğrulanır.
- **M5 (bakım) Redis:** örnek proje dosya önbelleği kullanır; Redis'te
  `cache:clear` denenmez.
- **S6 (statik, Composer'lı PHP, ön yüz derlemeli site):** bu depo yalnız düz
  PHP ve Laravel içerir; diğer türler R3–R6 siteleriyle (Build A/B) kanıtlıdır.
- R6'dan açık kalan maddeler (R6.5, R6.6, R6.7) bu depoya bağlı değildir.
