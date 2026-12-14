# ExpertHealth

A clinical decision support prototype for healthcare staff in Kebbi State, Nigeria. It combines built-in safety checks, a database-driven rule engine, a reviewed reference library and the Intelligent Health Expert, an assistant that uses OpenAI. The interface does not name the provider or model.

> **Academic prototype.** This is not a validated medical device and it does not diagnose. The seeded rules and reference documents are illustrative and have not been clinically reviewed. Use synthetic data only.

## What it does

| Role                   | Can do                                                                                                                                                             |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| Super administrator    | Manage all users, facilities, the catalogue, rules, reference documents and role permissions. View aggregate reports and audit logs. Cannot open clinical records. |
| Facility administrator | Manage users and details for their assigned facility, and create custom roles for that facility. Users in those roles remain facility-scoped.                      |
| Custom roles           | Roles that administrators create, such as Nurse, Clinician or Records officer, each with the permissions they choose. Templates help with common jobs.             |
| Healthcare staff       | Register patients in their own facility, record findings and test results, see alerts and matched rules, and ask the Intelligent Health Expert.                    |
| Staff with sign-off    | Also record the final decision, complete, amend and release visits, and review rules and documents written by others.                                              |
| Patient                | Read and print their own released summaries.                                                                                                                       |

Safety checks and rules always run first and do not depend on the AI. If the AI is off, slow or returns something invalid, the visit carries on with rule results.

## Requirements

- PHP 8.4 or newer with Composer
- Node.js 22 or newer with npm
- MySQL 8 or newer (checked on MySQL 9.3). SQLite also works for a quick local start.

## Set up

1. Create a database called `experthealth`.
2. Install and configure:

    ```bash
    composer install
    npm install
    cp .env.example .env
    php artisan key:generate
    ```

3. Edit `.env`. Set the `DB_` values. Add your OpenAI key if you have one.
4. Create the tables and demo data:

    ```bash
    php artisan migrate --seed
    ```

`migrate:fresh --seed` deletes everything in the database and starts again.

## Run

```bash
composer dev
```

This starts the web server, queue worker, log viewer and Vite together. Open the address it prints.

To run the parts separately, use `php artisan serve` and `npm run dev` in two terminals.

## Build

```bash
npm run build
```

For a server, follow [Installing on a server](docs/deployment.md). Also run `php artisan optimize`. After any change to `.env`, run `php artisan optimize:clear` and then `php artisan optimize` again, because cached settings ignore `.env`. Set `APP_ENV=production` and `APP_DEBUG=false`, and serve the site over HTTPS. Demo accounts, rules and patients are never seeded in production.

## Demo accounts

All use the password `password`.

| Email                 | Role                                                    |
| --------------------- | ------------------------------------------------------- |
| `admin@demo.test`     | Administrator                                           |
| `clinician@demo.test` | Staff with sign-off, Gwadangaji Demo Clinic             |
| `nurse@demo.test`     | Staff without sign-off, Gwadangaji Demo Clinic          |
| `argungu@demo.test`   | Staff with sign-off, Kanta Demo Health Centre           |
| `yauri@demo.test`     | Staff with sign-off, Riverside Demo Primary Health Care |
| `patient@demo.test`   | Patient, Aisha Bello                                    |

## AI settings

The server reads these from `.env`. The key never reaches the browser, logs or error messages.

| Setting                      | Default  | Meaning                                                                                                               |
| ---------------------------- | -------- | --------------------------------------------------------------------------------------------------------------------- |
| `OPENAI_API_KEY`             | empty    | Without it the app runs on rules only.                                                                                |
| `OPENAI_MODEL`               | empty    | Required together with the key. `.env.example` uses `gpt-6.2-astra`. The model must support strict structured output. |
| `OPENAI_ENABLED`             | `true`   | Set to `false` to switch the assistant off.                                                                           |
| `OPENAI_TIMEOUT`             | `30`     | Seconds before a request is abandoned.                                                                                |
| `OPENAI_MAX_OUTPUT_TOKENS`   | `3000`   | Limit for one answer.                                                                                                 |
| `OPENAI_REASONING_EFFORT`    | `low`    | Lower is faster. Leave it empty for a model that does not accept it.                                                  |
| `OPENAI_REQUESTS_PER_MINUTE` | `12`     | Per user.                                                                                                             |
| `OPENAI_REQUESTS_PER_DAY`    | `200`    | Per user.                                                                                                             |
| `OPENAI_DAILY_OUTPUT_TOKENS` | `150000` | Per user.                                                                                                             |
| `CLINICAL_DEMO_RULES`        | `true`   | Set to `false` so that only reviewed, activated rules match.                                                          |

The assistant's name, setting, scope, reply length, limits and withheld wording are in `config/assistant.php`. Its instructions are in `resources/prompts/assistant.md`, and its messages to staff in `lang/en/assistant.php`.

After editing `.env` or these files, run `php artisan config:clear`.

## Tests and checks

```bash
php artisan test          # automated tests, no network and no real key
composer lint:check       # PHP style
composer types:check      # PHP static analysis
npm run check             # frontend format and lint
npm run types:check       # Vue and TypeScript types
```

Tests use an in-memory SQLite database and a fake AI client. They stop with an error if settings are cached, because a cached configuration would point them at your real database. Run `php artisan config:clear` if you see that message.

## Evaluation

```bash
php artisan evaluation:run                          # rules only, free
php artisan evaluation:run --modes=rules,ai,hybrid  # sends synthetic cases to OpenAI
```

The protocol and the actual results are in [docs/evaluation.md](docs/evaluation.md).

## Documentation

- [Diagrams](docs/diagrams.md): architecture, use cases, data model, activity and sequence
- [Evaluation](docs/evaluation.md): protocol, results and what they do not show
- [Privacy and data handling](docs/privacy.md): what leaves the application, retention and deletion
- [Limitations and deviations](docs/limitations.md): known limits, remaining work and differences from the plan
- [Installing on a server](docs/deployment.md): Ubuntu, Nginx, PHP-FPM, MySQL and HTTPS, step by step

## Where things are

| Path                      | Contents                                                     |
| ------------------------- | ------------------------------------------------------------ |
| `app/Services/Clinical`   | Facts, safety checks and the rule engine                     |
| `app/Services/AI`         | Context, retrieval, OpenAI client, validation and assessment |
| `app/Services/Evaluation` | Academic comparison of the three approaches                  |
| `app/Policies`            | Who may see and change what                                  |
| `config/clinical.php`     | Built-in safety checks and thresholds                        |
| `database/seeders`        | Catalogue, demo rules, demo documents and demo visits        |
| `resources/js/pages`      | Vue pages                                                    |
| `routes/api.php`          | REST API                                                     |
