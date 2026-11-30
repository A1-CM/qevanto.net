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
- `APP_ENV_EXTRA` with the Qevanto application settings listed below

Additional secrets for production sign-in, contact protection, and the assistant are supplied through `APP_ENV_EXTRA`:

```dotenv
QEVANTO_ADMIN_EMAILS=admin@example.com
QEVANTO_CONTACT_TO_EMAIL=team@example.com
QEVANTO_CONTACT_RETENTION_DAYS=180
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://qevanto.net/auth/google/callback
TURNSTILE_SITE_KEY=...
TURNSTILE_SECRET_KEY=...
GROQ_API_KEY=...
GROQ_MODEL=openai/gpt-oss-20b
```

`QEVANTO_ADMIN_EMAILS` controls protected site content administration. Contact requests go to `QEVANTO_CONTACT_TO_EMAIL`, falling back to the first configured admin email. Contact submissions are pruned after the configured number of days (180 by default). Turnstile must be configured for production contact submissions. Google credentials enable Google sign-in; Groq enables the public product assistant.

The retention command is registered with Laravel's scheduler. Add a cPanel cron job to run every minute. The deployment toolkit uses versioned release directories, so this command reads the active release path from the managed document-root `index.php` and continues to work after deploys and rollbacks. Replace the example path with the actual cPanel document-root path:

```cron
* * * * * /usr/local/bin/ea-php84 "$(/usr/bin/awk -F"'" '/^\$release = / {print $2; exit}' /home/CPANEL_USERNAME/PUBLIC_DOCUMENT_ROOT/index.php)/artisan" schedule:run >/dev/null 2>&1
```

Optional production secrets:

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

The deployment workflow builds assets, installs production Composer dependencies, and deploys through a pinned A1-CM toolkit revision. The toolkit runs forced Laravel migrations before activating the release. Use the `Roll back Qevanto on cPanel` workflow to restore one of the retained releases.

The GitHub Actions runner uses PHP 8.4. Set the production `qevanto.net` domain to PHP 8.4 (`ea-php84`) in cPanel MultiPHP Manager as well. The deployment health check now rejects a live runtime other than PHP 8.4, even though the pinned toolkit's migration precheck accepts PHP 8.3 and newer.
