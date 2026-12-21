# plafmora-laravel-fixtures

Plafmora 0.7.0 R7 AWS kabulü için örnek projeler: Process Manager sitesi,
Laravel 11 ve Laravel 10 projeleri ve her kabul senaryosu için ayrı bir Git
dalı. Bu depo yalnız deneme içindir; gerçek parola, anahtar veya veri
içermez.

- Ne nerede, hangi senaryo neyi dener, sunucu hazırlığı ve temizlik:
  [docs/AWS-R7-FIXTURES.md](docs/AWS-R7-FIXTURES.md)
- Dal listesi: [scenarios/plan.tsv](scenarios/plan.tsv)

## GitHub'a yükleme (proje sahibi, bir kez)

Depo **private** açılır (ör. `plafmora-laravel-fixtures`, boş; README,
lisans veya .gitignore eklemeden). Sonra bu klasörde, Git Bash ile:

```bash
git init -b main
git add -A
git commit -m "Plafmora R7 acceptance fixtures"
scripts/make-branches.sh
git remote add origin git@github.com:<hesap>/plafmora-laravel-fixtures.git
git push -u origin main
git push origin --all
```

`make-branches.sh` dalları yalnız commit'lenmiş `main` içeriğinden kurar;
çalışma klasörüne ve indekse dokunmaz, hiçbir şey göndermez. Yeniden
çalıştırmak güvenlidir: içeriği aynı dal "unchanged" kalır, farklı olan
"DIFFERS" ile olduğu gibi bırakılır. `main`'de bir senaryo değiştiyse:

```bash
scripts/make-branches.sh --rebuild --only 'l11/*'
git push --force-with-lease origin 'refs/heads/l11/*:refs/heads/l11/*'
```

`*/live` dalları (sitelerin izlediği dallar) bir kez kurulduktan sonra
yeniden kurulmaz; yalnız `scripts/advance.sh` ile ilerler.

Her site GitHub'da kendi **deploy key**'ini (yalnız okuma) alır.

## Senaryoyu siteye getirmek

```bash
scripts/advance.sh l11/live l11/new-migration
git push origin l11/live
```

Ardından panelden yayın (otomatik yayın açıksa push yeterli).

## Yerelde çalıştırma (isteğe bağlı)

Projelerde `vendor/` yoktur; `composer install` ile kurulur. Laravel 11 ve 10
kilit dosyaları PHP 8.2 için çözülmüştür.
