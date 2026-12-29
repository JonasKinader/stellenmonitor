# Stellenmonitor

A self-hosted job monitor built with Laravel. It searches several job platforms on a schedule, stores every job once (no duplicates) and shows them in a dark list + detail view where you can track your applications. New jobs are sent to Telegram.

> 🇩🇪 Deutsche Kurzfassung weiter unten.

![Job list with detail view](docs/screenshots/overview.png)

## Features

- **Multiple job platforms** behind one interface (`JobSource`), currently:
  - [Bundesagentur für Arbeit](https://www.arbeitsagentur.de/jobsuche/) (search by keyword, location and radius)
  - [Arbeitnow](https://www.arbeitnow.com) (filtered locally by keyword)
- **No duplicates:** every job is stored once per platform (`updateOrCreate` on source + external id)
- **Scheduled search:** all keywords run automatically at configurable times (default 07:00 and 12:00)
- **"Neu abrufen" button** to fetch new jobs right away; the search runs after the response, so the page does not wait
- **Status tracking:** new → interesting → applied → answer, shown as tabs with counts and as progress steps
- **Junior tab and badge:** jobs with "Junior" in the title are easy to spot
- **Work mode detection:** on site, hybrid, home office or remote
- **Filters:** text search, platform and work mode
- **Telegram notification** with the new jobs after every fetch
- **Last fetch info** in the header, so you can see that the scheduler is running

| Detail view | Junior tab |
| --- | --- |
| ![Detail view](docs/screenshots/detail.png) | ![Junior tab](docs/screenshots/junior.png) |

<sub>Screenshots show sample data.</sub>

Example Telegram message after a fetch:

```
3 neue Stellen gefunden:

• Junior Softwareentwickler PHP / Laravel (m/w/d) (Nordlicht Software GmbH)
• Junior Developer Web (m/w/d) (Pixelwerk Agentur)
• Softwareentwickler Backend (m/w/d) (Datenfluss Systems GmbH)

http://stellenmonitor.test
```

## Tech stack

- PHP 8.4, Laravel 13
- SQLite
- Blade, Tailwind CSS 4, Livewire Flux (dropdowns), Vite
- Laravel Scheduler
- Docker (planned for the home server: web + scheduler container)

## How it works

```
Scheduler / button
      │
      ▼
jobs:fetch-all ──► jobs:fetch {keyword} ──► every JobSource
                                               ├─ ArbeitsagenturSource
                                               └─ ArbeitnowSource
                                                       │
                                                       ▼
                                          FoundJob (DTO) ──► job_listings (SQLite)
                                                       │
                                                       ▼
                                             Telegram: "3 new jobs"
```

Each platform is one class that implements `App\JobSources\JobSource`:

```php
interface JobSource
{
    public function name(): string;

    /** @return FoundJob[] */
    public function search(string $keyword, string $location, int $radius): array;
}
```

All sources are tagged `job-sources` in the `AppServiceProvider`, so adding a new platform means writing one class and registering it. Nothing else changes.

## Local setup

Requirements: PHP 8.4, Composer, Node.js (or [Laravel Herd](https://herd.laravel.com)).

```bash
git clone https://github.com/JonasKinader/stellenmonitor.git
cd stellenmonitor

composer install
npm install

cp .env.example .env
php artisan key:generate

touch database/database.sqlite
php artisan migrate
```

Fill in the values in `.env` (see [Configuration](#configuration)), then:

```bash
npm run dev             # CSS/JS with hot reload
php artisan serve       # or use Herd: http://stellenmonitor.test
php artisan jobs:fetch-all
```

## Configuration

All settings live in `.env`:

| Variable | Example | Meaning |
| --- | --- | --- |
| `JOB_SEARCH_KEYWORDS` | `"Softwareentwickler,Junior Developer"` | Comma separated, every keyword is one search. Use quotes if a keyword has spaces. |
| `JOB_SEARCH_LOCATION` | `73463` | Postal code or city |
| `JOB_SEARCH_RADIUS` | `50` | Radius in km (Bundesagentur only) |
| `JOB_SEARCH_TIMES` | `07:00,12:00` | When the scheduler runs (Europe/Berlin) |
| `ARBEITSAGENTUR_URL` / `ARBEITSAGENTUR_KEY` | see [Job platforms](#job-platforms) | Bundesagentur API |
| `ARBEITNOW_URL` / `ARBEITNOW_MAX_PAGES` | see [Job platforms](#job-platforms), `3` | Arbeitnow API, number of pages to load |
| `TELEGRAM_BOT_TOKEN` / `TELEGRAM_CHAT_ID` | | Optional. Empty = no notification |

### Job platforms

The API addresses are not part of the repository, so you add them to your `.env` yourself:

```
ARBEITSAGENTUR_URL=https://rest.arbeitsagentur.de/jobboerse/jobsuche-service
ARBEITSAGENTUR_KEY=jobboerse-jobsuche

ARBEITNOW_URL=https://www.arbeitnow.com/api/job-board-api
ARBEITNOW_MAX_PAGES=3
```

- **Bundesagentur für Arbeit:** the key `jobboerse-jobsuche` is the public key that the official job search website uses as well. Only version `v6` of the API answers, older versions return `403`.
- **Arbeitnow:** no key needed. The API has no search, so the app loads the newest jobs page by page and filters them by keyword itself. `ARBEITNOW_MAX_PAGES` limits how many pages are loaded per keyword.

### Telegram

1. Open [@BotFather](https://t.me/BotFather) in Telegram, send `/newbot` and copy the token.
2. Send any message to your new bot.
3. Open `https://api.telegram.org/bot<TOKEN>/getUpdates` and copy `chat.id`.
4. Put both values into `.env`.

## Commands

```bash
php artisan jobs:fetch-all                        # all configured keywords
php artisan jobs:fetch "Laravel" 73463 --radius=30  # one single search
php artisan schedule:list                         # show planned runs
php artisan schedule:work                         # run the scheduler locally
```

## Docker

> 🚧 Work in progress

The goal is two containers from one image ([serversideup/php](https://serversideup.net/open-source/docker-php/) with Nginx):

- **web**: the website on port `8080`, runs migrations on start
- **scheduler**: `php artisan schedule:work`

The SQLite database is stored in a Docker volume, so jobs and status survive updates.

```bash
cp .env.docker.example .env.docker   # fill in APP_KEY and the other values
docker compose up -d --build
```

Then open http://localhost:8080.

## Data sources and notes

- The Bundesagentur für Arbeit API is not officially documented. It is used the same way as the public job search website. Use it responsibly.
- Arbeitnow asks for a link back to their site. Every job from Arbeitnow links to the original posting and to arbeitnow.com.
- Platforms without a public API (StepStone, Indeed, LinkedIn) are intentionally not included, because scraping is against their terms.
- This project is not affiliated with any of the platforms.

## Roadmap

- [x] Multiple job platforms
- [x] Web UI with status tracking
- [x] Scheduler and refresh button
- [x] Telegram notification
- [ ] Docker setup for the home server
- [ ] Feature tests
- [ ] Notes per job
- [ ] Hide companies (e.g. recruiting agencies)
- [ ] More platforms (e.g. Adzuna)

---

## 🇩🇪 Deutsch

Ein selbst gehosteter Stellenmonitor mit Laravel. Er durchsucht mehrere Jobbörsen nach einem Zeitplan, speichert jede Stelle nur einmal und zeigt alles in einer dunklen Listen- und Detailansicht, in der man den Bewerbungsstatus pflegt. Neue Stellen kommen per Telegram aufs Handy.

**Funktionen:** Bundesagentur für Arbeit und Arbeitnow über ein gemeinsames Interface, keine Duplikate, automatische Suche zu festen Uhrzeiten, „Neu abrufen“-Knopf, Status mit Reitern und Verlauf, eigener Junior-Reiter, Erkennung von Remote/Hybrid/Vor Ort, Filter, Telegram-Benachrichtigung.

**Lokal starten:** siehe [Local setup](#local-setup). Alle Einstellungen stehen in der `.env`, siehe [Configuration](#configuration).

**Docker:** in Arbeit, Ziel ist der eigene Homeserver mit einem Web- und einem Scheduler-Container.
