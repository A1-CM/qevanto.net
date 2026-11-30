# Qevanto

Qevanto is a Laravel application targeting PHP 8.4. The repository includes a cPanel production deployment workflow based on the A1-CM deployment toolkit.

## Product and workspace guide

Qevanto is an AgentOps workspace for teams that need a clear record of agent configurations, workflow definitions, execution evidence, and evaluation results. The current product organizes records; it does **not** execute agents or workflows and does not connect to model providers.

### Visitor journey

- The public site introduces the product on `/`, gives the full workflow and capability story on `/product`, and describes target users on `/use-cases`.
- `/pricing` presents Starter, Team, and Enterprise access paths with a monthly/annual comparison control. The control is informational: final prices, plan limits, billing terms, and paid checkout are not configured. Early-access visitors can explore the product or contact the team.
- `/blog` and `/blog/{slug}` provide the article index and SEO metadata. Five launch articles are seeded by migration. Site administrators can edit article content and publication metadata in Site content.
- `/contact` collects a request, applies rate limiting and Turnstile verification, and notifies the configured business inbox. Production submissions fail closed if Turnstile is unavailable or invalid.
- Registration, login, email verification, password recovery, logout, Google sign-in (when configured), and invitation acceptance lead into the workspace.

### First workspace workflow

1. Create a workspace and invite teammates with the role that matches their work.
2. Add agent profiles. Record responsibilities, capabilities, model/tool references, notes, and version changes as metadata; these values are not executed.
3. Define and version workflows, stages, assignments, dependencies, and completion notes. Assignment and dependency references are checked against the active workspace.
4. Record execution evidence manually or import it from CSV. Qevanto labels the source and stores the provided outcomes, timestamps, duration, and resource details; a record does not mean Qevanto ran the work.
5. Create evaluation suites and cases, then record outcomes and optional numeric scores against the relevant agent or execution. Review comparisons, issues, and the activity log with the team.

The dashboard and module pages include empty states for new workspaces. Reports use only recorded information: averages include numeric scores, missing scores remain unscored, and duration is available only where timing was provided. Evaluation periods use the recorded evaluation date. Scores and recommendations never update other records automatically.

### Workspace access

| Role | Main write access |
| --- | --- |
| Owner | All product records, workspace settings, and member access |
| Admin | Product records, workspace settings, and member access |
| AI Engineer | Agent profiles, workflow definitions, execution evidence, and issue creation |
| Workflow Manager | Workflow definitions, execution/task records, and issue follow-up |
| Evaluator | Evaluation suites, cases and results, and issue creation |
| Viewer | Read-only workspace access |

Workspace pages and mutations are scoped to the signed-in user's current workspace. The application checks membership and role on write routes, including when a request supplies a record identifier.

### Public content, privacy, and integrations

- Testimonials appear on the homepage only after an administrator has approved and published them. No sample customer quotes are seeded.
- The public assistant uses the approved product FAQ and page links. When `GROQ_API_KEY` is configured it can answer product questions through Groq; otherwise it uses its built-in responses. It must not claim access to workspace data or imply that Qevanto runs agents.
- Cookie preferences store the visitor's choice. No analytics provider is installed, so accepting optional analytics does not currently load an analytics service.
- Google sign-in is hidden unless credentials are configured. Account linking requires a stable Google subject and verified identity claims; accounts without sufficient verification use local email verification.
- Subscription records are prepared for future lifecycle handling, but no provider checkout, signed webhook processing, or plan-entitlement enforcement is active. Configure commercial terms and a supported payment provider before enabling paid subscriptions.
- Contact recipient details, Google, Turnstile, and Groq credentials are provided through the production environment. Never put live credentials in source control.

## Development checks

Run the application checks from the repository root:

```sh
php artisan test
npm run build
./vendor/bin/pint --dirty --format agent
```

These commands check automated application behavior, compile the frontend assets, and format changed PHP files. They do not verify production cPanel configuration or replace a browser review of the public pages and workspace at desktop and mobile widths.

## Launch readiness

### Early-access release

- [ ] Configure the `production` GitHub environment with the cPanel variables and secrets listed below.
- [ ] Set the production database, mail transport, admin email, and contact inbox. Add Turnstile keys before accepting contact submissions; contact protection fails closed in production.
- [ ] Add Google OAuth credentials only if Google sign-in should be available. Add the Groq key only if the public assistant should use the hosted model; it has a built-in fallback.
- [ ] Set the `qevanto.net` domain to PHP 8.4 in cPanel and configure the scheduler cron shown below.
- [ ] Run the deployment workflow and review its PHP 8.4 health check, then visit the public pages and exercise registration, email verification, contact protection, and the workspace at desktop and mobile widths.
- [ ] Publish only business contact details and customer testimonials that have been explicitly approved. The site has no fabricated testimonials.

The deploy workflow runs on pushes to `main`, so pushing that branch starts a production deployment. Use the manual rollback workflow if a release needs to be reverted.

### Paid checkout

Paid checkout remains disabled until the contracting entity, supported markets, plan limits, monthly and annual prices, currencies, cancellation/refund terms, and payment provider account are confirmed. After those choices, implement and verify hosted checkout, subscription lifecycle actions, signed idempotent webhooks, entitlements, and billing/renewal views together before enabling payment CTAs.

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
