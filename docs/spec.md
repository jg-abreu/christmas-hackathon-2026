# Spec: Auditoria Noturna

What I'm building for the hackathon, what's in and what's out. Code starts after this is merged.

## 1. Problem

A lot of people change their routine because they're afraid of walking around at night, and women most of all: in a 2026 survey, 83% of women said they avoid going out at night ([Instituto Patrícia Galvão and Instituto Locomotiva, via Brasil de Fato](https://www.brasildefato.com.br/2026/09/16/violencia-muda-rotina-e-escolhas-de-98-das-mulheres-brasileiras/)). Part of that fear comes from the street itself: a broken streetlight, a blind corner, a bus stop with nobody around. The city can fix that part. In New York, a randomized experiment found fewer serious nighttime crimes where more lighting was installed ([Chalfin et al., NBER w25798](https://www.nber.org/papers/25798)).

There's already a method for finding these problems: the women's safety audit. METRAC created it in Toronto, and UN-Habitat and UN Women spread it ([UN-Habitat](https://unhabitat.org/knowledge/publications/womens-safety-audit-what-works-and-where), [UN Women](https://www.unwomen.org/en/articles/explainer/how-to-make-a-city-safer-for-women-and-girls)). A group walks an area at night with a checklist and writes down what's wrong. It's done on paper, though, so what they find rarely turns into a request the city can act on, and nobody goes back to check if anything changed.

## 2. Who it's for

- Groups that run the audit: women's collectives, residents' associations, school communities.
- The city services that get the request: street lighting, public works, transport.

## 3. Main path (done by 12/20)

1. Create an audit: area, date and time, number of people. No names, no accounts.
2. Walk and mark points: the phone's location (or a typed reference), a checklist category, severity from 1 to 3, and a short note.
3. Finish: the app shows the status of each checklist item ("Bom", "Atenção", "Crítico" or "Não avaliado") and a report you can print. (Changed on 2026-12-21: there used to be a score from 0 to 10; see docs/decisions.md.)
4. Generate the request: one ready-to-send text per responsible service (lighting goes to the lighting service, and so on). The group sends it through the city's own channel.
5. Re-audit: a new audit of the same area links to the first one, and the report shows before and after for each item.

On top of that, the points are exposed through Open311 GeoReport v2 (`services.json` and `requests.json`), so any city system that speaks the standard can read them.

## 4. Checklist

Based on the women's safety audit items from UN-Habitat: lighting, visibility (sightlines, hiding spots), people around, getting help, signs, transport, maintenance. It lives in a config file (`checklist.yml`), with each item pointing to the service responsible for it. Another city or group can change it without touching the code.

## 5. Data

- No personal data. No accounts, no names, no photos, no stored routes, only the points the group decides to mark.
- Notes go through validation: anything that looks like a CPF, a phone number or a car plate is rejected, with a message saying why.
- The demo data is made up and labeled as such in the app and in the docs. I won't present it as a real audit.
- If I can, I'll run one real audit on my street, in a group, recording places only.

## 6. Format and stack

- Mobile-first web app, since the audit happens on a phone in the street.
- PHP 8.4, Laravel 13, Blade (server-side pages, no separate front-end), MySQL in production and SQLite for development and tests.
- I started in Java 21 with Spring Boot 3 on 12/17 and moved to Laravel on 12/18, when it turned out my HostGator plan is shared hosting with no Java (see `decisions.md`). I'll declare the libraries, templates and AI I used in the README.

## 7. Hosting

HostGator's shared "Plano P" with cPanel: PHP, MySQL and AutoSSL. The app runs at the plan's temporary address (`*.meusitehostgator.com.br`), which already has HTTPS, and the browser only gives location over HTTPS. A GitHub Actions workflow builds the app with its dependencies, sends it over SSH and runs the migrations: the code goes to `~/auditoria` and `public/` goes to `public_html`.

Update 12/19: HostGator's proxy for the temporary address never reached the server, so the plan's primary domain is now `auditoria.joaoabreu.dev`, still hosted on the same HostGator plan (see `decisions.md`).

Update 12/20: the deploy now runs by itself after CI passes on main, instead of by hand.

## 8. How to know it helps

- The before and after status of each item in the same area, after a re-audit.
- How many requests were generated and, when a group reports back, how many got an answer.

These are what a group would track after the event. I'm not claiming anyone used it for real during the hackathon.

## 9. What's out

- Photos (they can show faces and plates).
- Login, accounts, profiles.
- Sending the request to the city automatically.
- Crime data or a crime map.
- A fancy map. At most a simple Leaflet view, and only if there's time.
- Native app, AI features, notifications.

## 10. Risks

| Risk | What I'll do |
| --- | --- |
| Location needs HTTPS | Caddy + Let's Encrypt on `auditoria.joaoabreu.dev` on day 3; if it fails, the user types a reference |
| Someone writes personal data in a note | Validate notes and show a warning |
| Someone walks alone at night because of the app | The app and the docs say audits are done in groups, like the method says |
| Time: solo, 4 days | Main path first; Open311 and re-audit only after steps 1 to 4 work |

## 11. Schedule

| Day | Goal |
| --- | --- |
| 12/17 | Spec approved, project skeleton, checklist file, data model |
| 12/18 | Audit and points, scoring, report |
| 12/19 | Request text, re-audit comparison, deploy on the VPS with HTTPS |
| 12/20 | Open311, demo data, fixes, real audit if I can |
| 12/21 | README, the four answers, bibliography, pitch, final checklist, submission |
