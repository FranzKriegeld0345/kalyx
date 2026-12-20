# Kalyx sandbox

The test site at https://kalyx.bencebakos.hu. It uses the packages of this monorepo through
Composer path repositories (`../packages/*`), so it always runs the code in this checkout.

```bash
cd sandbox
cp .env.example .env
composer install
php -S 127.0.0.1:8080 -t public
```

On the server the whole monorepo lives in `/var/www/kalyx`; nginx serves only `sandbox/public`.
