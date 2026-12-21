# Auditoria Noturna

**Papo de Dev RJ Christmas Hackathon 2026**  
**Theme:** Public safety  
**Participant:** João Abreu  
**Area:** Back-end  
**Format:** Web application  
**Pitch:** video of up to 1min30, link in [docs/perguntas-projeto.md](docs/perguntas-projeto.md#4-pitch)  
**Profile for the announcement, if I win:** https://joaoabreu.dev

## About the project

Lots of women change their routine because they're afraid of the street at night: in a 2026 survey, 83% said they avoid going out at night and 69% change their usual routes ([B1](docs/perguntas-projeto.md#b1--segurança-das-mulheres-percepção-da-sociedade-brasileira-sobre-violência)). Part of that fear comes from things the city can fix, like a dark stretch of street, a bus stop with nobody around or a wall nobody can see behind.

Auditoria Noturna is a phone web app for the women's safety audit, a method METRAC created in Toronto in 1989 and UN-Habitat documented and spread ([B3](docs/perguntas-projeto.md#b3--womens-safety-audits-what-works-and-where)). A group walks an area at night, or someone records the route they already take home, and marks what makes it feel unsafe. The app turns those points into a status per checklist item (good, needs attention, critical), a report, and one ready-to-send request for each city body that can fix them. When the group sends the audit to the weekly report, it joins a public panel by neighborhood, and every Monday the project e-mails the city one report with everything still open, split by city body and neighborhood. The next month, the group walks the same area again and the report shows before and after.

What I delivered: the whole path, from creating an audit to the re-audit comparison and the weekly report to the city, plus anti-abuse protection, an Open311 GeoReport v2 feed for city systems, a map, a fictitious example for reviewers, daily backups and an SSH deploy to HostGator.

The four answers (motivation, social impact, how it works, pitch) and the bibliography are in [docs/perguntas-projeto.md](docs/perguntas-projeto.md).

## Access

**Application on HostGator:** https://auditoria.joaoabreu.dev  
**Source code:** https://github.com/jg-abreu/christmas-hackathon-2026

## Submitted version

**Version:** the `submission` tag, https://github.com/jg-abreu/christmas-hackathon-2026/tree/submission (the same commit is linked in the submission email).

That commit is what runs on HostGator. I won't change the code, the site or these documents after the email, and the repository stays public from 21 to 25/12/2026.

## Features

- Create an audit with no account and no names: the area (with street suggestions for Rio as you type), the date and time, and whether it's a group walk ("em grupo") or someone's own route ("no meu trajeto", with a warning not to stop or take detours).
- If the street already has a published audit, the form says so and offers to compare the new walk with it. The street name doesn't have to match exactly: "henrique costa" finds "Rua Professor Henrique Costa".
- Before starting, a short "Como funciona" says what to do at each step, and the marking page says what to mark and that marking nothing is fine. Mark points during the walk, one question per screen so it's quick on a phone at night: the checklist category, a severity from 1 to 3, the phone's location or a typed reference, and a short note. Notes that look like a CPF, phone number, e-mail or car plate are rejected.
- Before finishing, the group answers one question for each checklist item nobody marked (for lighting: "Bem iluminado", "Escuro em alguns trechos" or "Escuro", or "Não sei dizer"). Marked items aren't asked again: their marks already say how they were. So a street the group found dark shows up as critical even with nothing marked, and a re-audit shows how it changed.
- Finish the walk and see each item as "Bom", "Atenção" or "Crítico" (or "Não avaliado"), a printable report, and one request per city body (Rio's 1746 services by default).
- Redo the audit later and see before and after per criterion, which points showed up again and which weren't found this time.
- Points marked by more than one audit are tagged "confirmado".
- A map of the GPS points in the report (Leaflet and OpenStreetMap).
- Each audit has a neighborhood ("Bairro"), filled in from the street suggestion when there is one.
- An audit stays private while the group walks. Finishing it ("Concluir e mandar") sends it to the weekly report and the panel, and the group can take it off again.
- A public panel by neighborhood (`/painel`) shows, for each neighborhood, the streets audited, the critical items and the open marks, with how many days each one has been open. A mark stays open until a re-audit of the same street stops marking it.
- A weekly report for the city (`/relatorios`): every Monday at 9h the server sends one e-mail with last week's new audits and everything still open, split by city body and then by neighborhood. Each sent week is recorded so it never goes out twice. During the hackathon evaluation it only goes to a test address of mine.
- Published points are available through Open311 GeoReport v2 (read-only JSON), with coordinates rounded to about 100 m.
- Protection against fake reports: a secret edit link per audit, rate limits per visitor, a honeypot field, and plausibility limits (100 points, a 30-day date window, points within 2 km of each other).
- No crime reports: the walk screen and the report point to 190, 180 and Disque Denúncia instead ([B9–B11](docs/perguntas-projeto.md#b9--denunciar-e-buscar-ajuda-a-vítimas-de-violência-contra-mulheres-ligue-180)).
- A fictitious example ("Ver um exemplo") so reviewers can see a finished report without walking anywhere.
- Daily database backup on the server.

| Home | New audit | Marking points | Report |
| --- | --- | --- | --- |
| ![Home page](docs/images/01-home.png) | ![New audit form with street suggestions](docs/images/02-new-audit.png) | ![An audit in progress, one question per screen](docs/images/03-marking-points.png) | ![Report with the status of each item and the requests](docs/images/04-report.png) |

| Panel by neighborhood | One neighborhood | Weekly report | Sending to the report |
| --- | --- | --- | --- |
| ![Panel with one card per neighborhood](docs/images/10-panel.png) | ![A neighborhood's streets and open marks](docs/images/11-panel-neighborhood.png) | ![The weekly report split by city body](docs/images/12-weekly-report.png) | ![The last step, "Concluir e mandar", which sends the audit to the weekly report](docs/images/13-send-to-weekly-report.png) |

All the screenshots use made-up data. More in [docs/images](docs/images).

## Technologies

- PHP 8.4 and Laravel 13 (Blade pages rendered on the server, no separate front-end)
- MySQL in production, SQLite in development and tests
- PHPUnit 12: 113 tests, run by GitHub Actions on SQLite and on MySQL 8
- Leaflet 1.9.4 with OpenStreetMap tiles
- Street suggestions from Photon by komoot (OpenStreetMap data, ODbL), called by the server
- GitHub Actions for CI and for the deploy over SSH
- HostGator shared hosting ("Plano P", cPanel)

### Use of AI, libraries and templates

The rules allow AI, libraries and templates as long as they're declared, so here it is.

- **AI:** I built this with Claude Code (Anthropic's Claude Opus model) as a pair programmer. Claude proposed a shortlist of ideas and I picked this one. I wrote the scope rules and made the calls recorded in [docs/decisions.md](docs/decisions.md): what's in and out, the stack change, privacy, the anti-abuse rules. Claude wrote most of the code, the tests and first drafts of the docs. I reviewed and merged every pull request myself, and the commits are under my name.
- **Template:** the app started from the official Laravel 13 application skeleton.
- **Libraries:** Laravel and its default packages (see [composer.json](composer.json)), and Leaflet, copied into `public/vendor/leaflet`.
- **Font:** Inter Tight by The Inter Project Authors, under the SIL Open Font License ([public/fonts/OFL.txt](public/fonts/OFL.txt)), served from `public/fonts`.
- Nothing here comes from a project of mine started before 16/12. I began on 17/12 in Spring Boot and moved to Laravel on 18/12 (see the decisions log).

## Running and testing

You need PHP 8.3 or newer with the `pdo_sqlite`, `mbstring` and `intl` extensions, and Composer.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate

# optional: the fictitious example behind the "Ver um exemplo" button
# set APP_DEMO=true in .env first, otherwise this does nothing
php artisan demo:load

php artisan serve
```

Then open http://localhost:8000. Location from the phone only works over HTTPS or on localhost. Without it, a point can use a typed reference instead. The "Ver um exemplo" button only shows up with `APP_DEMO=true` and after `php artisan demo:load` has run. On the server, the deploy runs it.

Tests use an in-memory SQLite database:

```sh
php artisan test
```

## Suggested path for reviewers

1. Open the site and tap **"Ver um exemplo (dados fictícios)"**. That's a made-up street with a first audit and a re-audit a month later. The banner at the top says it's fictitious. Scroll the report: the status of each item, before and after, the requests to each city body, and which problems showed up again.
2. Go back home and tap **"Nova auditoria"**. Choose "no meu trajeto", fill in a made-up area and save. Keep the edit link the app shows.
3. Add three or four points. If your browser won't share location, type a reference like "em frente ao nº 100". Try a note with a phone number: the app refuses it and says why.
4. Finish the audit ("Concluir e mandar"). Fill in a made-up neighborhood when you create it. Finishing opens the report and the request texts and already puts the audit in the panel and in this week's report.
5. Open **Painel por bairro** at the top of the page: your neighborhood and the fictitious one are there. Then **Relatórios da semana** for the report e-mailed to the city each Monday (the example is in the week of 14/12).
6. Open `/open311/v2/requests.json` to see the published points the way a city system would read them, and `/open311/v2/services.json` for the categories.
7. From the finished report, tap "Refazer esta auditoria" to start a re-audit of the same area.

Everything you create here is test data. The example in step 1 is the only data that ships with the app, and it's fictitious.

## Configuration and environment variables

Every variable is listed with its purpose in [.env.example](.env.example). No real credentials are in the repository: `.env` lives only on the server.

| Variable | Required | What it does |
| --- | --- | --- |
| `APP_KEY` | yes | Encrypts cookies and keys the rate limiter. Generate with `php artisan key:generate`. |
| `APP_ENV`, `APP_DEBUG`, `APP_URL` | yes | In production: `production`, `false` and the `https://` address. |
| `DB_*` | in production | The MySQL database and user created in cPanel. Locally, SQLite needs no setup. |
| `APP_DEMO` | no | `true` turns on the fictitious example. Default `false`. |
| `LIMIT_AUDITS_PER_HOUR`, `LIMIT_WRITES_PER_MINUTE` | no | Rate limits per visitor. Defaults 10 and 30. |
| `LIMIT_STREET_SEARCHES_PER_MINUTE` | no | Street suggestion requests per visitor. Default 60. |
| `PHOTON_URL`, `PHOTON_BBOX`, `PHOTON_CITY` | no | Where street suggestions come from and the area they're limited to. Defaults: the public Photon server, a box around the city of Rio and `Rio de Janeiro`. |
| `PHOTON_CONNECT_TIMEOUT`, `PHOTON_TIMEOUT` | no | Seconds to connect (DNS included) and to get the whole answer. Defaults 2 and 3. After a failure the app leaves Photon alone for a minute. |
| `WEEKLY_REPORT_TO` | no | Comma-separated addresses that get the weekly report. Empty means nothing is sent. During the hackathon evaluation it's only a test address of mine. |
| `MAIL_*` | for the weekly report | SMTP of the cPanel mailbox the report is sent from. Locally `MAIL_MAILER=log` writes the e-mail to the log. |
| `TRUSTED_PROXIES` | no | Proxy ranges allowed to send `X-Forwarded-For`. Empty means trust none. |

The limiter keys on a hash of the IP made with `APP_KEY` and no IP is stored with an audit. If the site sits behind a proxy that isn't in `TRUSTED_PROXIES`, every visitor shows up with the proxy's IP and they all share one limit.

### Deploying to HostGator

The account is shared hosting with cPanel, so there's no Docker, but it has SSH on port 2222. The [Deploy workflow](.github/workflows/deploy.yml) runs by itself after CI passes on main, so every merged PR goes live, and I can still start it by hand. It installs the dependencies without dev packages, sends the app to `~/auditoria` and `public/` to `~/public_html` over SSH, and runs [release.sh](.github/scripts/release.sh) on the server: migrations, `optimize`, the demo data and the backup cron job. `.env` and `storage/` stay where they are between deploys.

It needs these repository secrets: `SSH_HOST`, `SSH_PORT`, `SSH_USER`, `SSH_KEY` (the private half of a key made only for deploys, with the public half authorized in cPanel under SSH Access) and `SSH_KNOWN_HOSTS` (the output of `ssh-keyscan -p 2222 <host>`). Plain `php` on the server is 8.3, so the workflow calls cPanel's PHP 8.4 at `/opt/cpanel/ea-php84/root/usr/bin/php`. The repository variable `PHP_BIN` overrides that path.

Once, on the server: create the MySQL database and user in cPanel, then create `~/auditoria/.env` from `.env.example` with the MySQL details and an `APP_KEY`. The workflow stops if that file is missing.

### Backups

`php artisan backup:database` writes a gzipped SQL dump to `storage/app/backups/` and keeps the last 7. It's plain PHP, not `mysqldump`, so it works on shared hosting. The deploy installs a cron job that runs it every day at 04:00 server time. To restore, import the file in phpMyAdmin, or run `gunzip -c backup-....sql.gz | mysql <database>`.

### Weekly report

`php artisan reports:weekly` prints the report of the last full week (Monday to Sunday, Brasília time), and `--week=2026-51` picks another one. With `--send` it e-mails it to `WEEKLY_REPORT_TO` and records the week in the `weekly_reports` table, so it never goes out twice. The deploy installs a cron job that runs `--send` every hour: the report goes out on Monday from 9h, and if that run fails the next hour tries again. A week with nothing published and nothing open sends nothing. The same reports are public at `/relatorios`.

### Open311

Published audits can be read through [Open311 GeoReport v2](https://wiki.open311.org/GeoReport_v2/), in JSON only:

- `GET /open311/v2/services.json`: one service per checklist category
- `GET /open311/v2/requests.json`: points from published audits, filterable by `service_code`, `service_request_id`, `status`, `start_date` and `end_date`
- `GET /open311/v2/requests/{id}.json`: a single point

Coordinates are rounded to three decimals, and notes and typed references are left out. Every point has the status `open`, because the app can't know when the city fixed something.

### Adapting the checklist to another city

The categories, their questions and the city body each one goes to live in [config/checklist.php](config/checklist.php). Edit that file to use the app in another city or with another group. Nothing else needs to change.

## Project layout

```text
README.md
docs/
  perguntas-projeto.md   the four answers and the bibliography
  decisions.md           every decision, with date and reason
  spec.md                the spec I wrote before the code
  images/                screenshots (fictitious data)
app/                     controllers, models, report logic (Reports/), helpers (Support/)
config/checklist.php     the audit checklist and the city bodies
resources/views/         Blade pages (in Portuguese)
routes/web.php           pages and the Open311 endpoints
tests/                   PHPUnit tests
.github/                 CI, deploy workflow and the release script
```

## Limitations and next steps

- The app can't open requests in the city's 1746 by itself: that needs a gov.br login. So the group can copy each request into 1746, and the project sends the city one weekly e-mail. During the evaluation that e-mail goes to a test address of mine; sending it to a real city address needs the city to agree to receive it.
- A published audit from before the "Bairro" field has no neighborhood, so it stays out of the panel and the weekly report.
- The status of each item is my own rule ("Crítico" when the group gave the worst answer or someone marked "Evito passar", "Atenção" for the middle answer or any other mark). There's no overall grade on purpose: a dark street and a broken sidewalk don't cancel each other out, and a number like 6,8 looks more precise than a few people's impressions on one night. It helps compare the same area over time, not different neighborhoods, and it hasn't been validated with audit groups.
- A re-audit can't tell whether a problem was fixed, only whether the group marked it again.
- The default city bodies and channels are Rio's. Another city has to edit `config/checklist.php`.
- No real audit has been run with the app yet. Everything shown is test or fictitious data.
- Location only works over HTTPS, and the map depends on OpenStreetMap's tile servers.
- Street suggestions use komoot's public Photon server, which is meant for occasional use and has no uptime promise. Answers are cached for a day. If Photon is slow or down, the app gives up within 3 seconds, skips it for a minute and the field is plain text again. With more traffic I'd run my own Photon instance.

Next, I'd like to run real audits with a residents' association or a women's collective, write a short guide for running the walk safely, and talk to the city about reading the Open311 feed.
