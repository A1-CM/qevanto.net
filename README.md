# Qevanto

Qevanto is a Laravel application targeting PHP 8.4. The repository includes a cPanel production deployment workflow based on the A1-CM deployment toolkit.

## Local setup

```sh
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
php artisan migrate
php artisan serve
```

## Production deployment

Pushing to `main` runs `.github/workflows/deploy-cpanel.yml`. Both deployment and manual rollback use the GitHub Actions environment named `production`. Configure the cPanel values in that environment before the first deployment.

Required production secrets:

- `CPANEL_API_TOKEN`
- `MAIL_HOST`

Optional production secrets:

- `APP_ENV_EXTRA` for additional single-line Laravel environment values
- `TOOLKIT_READ_TOKEN` if the `A1-CM/.github` repository is private and the default Actions token cannot read it

Production variables:

- `CPANEL_HOST`
- `CPANEL_USERNAME`
- `CPANEL_HOME` (absolute cPanel home path)
- `CPANEL_DOMAIN` (defaults to `qevanto.net`)
- `CPANEL_PUBLIC_DIR` (defaults to `auto`)
- `CPANEL_DB_NAME` and `CPANEL_DB_USER` (optional; the toolkit can create them)
- `DB_HOST` and `DB_PORT` (optional; defaults to `localhost` and `3306`)
- `MAIL_PORT` and `MAIL_SCHEME` (optional)
- `CPANEL_HEALTH_PATH` (optional; defaults to `/up`)
- `CPANEL_ALLOW_INDEX_REPLACE` (optional; defaults to `false`)

The deployment workflow builds assets, installs production Composer dependencies, and deploys through a pinned A1-CM toolkit revision. Use the `Roll back Qevanto on cPanel` workflow to restore one of the retained releases.
