# Understanding the project: Auditoria Noturna

[← Project README](../README.md)

## 1. What made me build this project?

I wanted to work on a part of public safety that ordinary people can actually change. Most projects in this theme go after crime data, and I considered one myself: a monthly brief per police district from ISP-RJ's open data. I dropped it because that data is per district and per month, not per street, so it says little about where to put a streetlight, and a crime map mostly ends up pointing at poor neighborhoods ([decisions.md](decisions.md), 2026-12-17).

What I kept coming back to is fear changing how people live. In a 2026 survey by Instituto Patrícia Galvão and Instituto Locomotiva, 83% of Brazilian women said they avoid going out at night and 69% said they change their usual routes because of violence. 42% said they feel not safe at all at bus stops and stations (B1). That's a lot of people giving up part of the city every night.

Some of that fear comes from the street itself: a dark stretch, a bus stop with nobody around, a corner you can't see past. The city can fix those things, and fixing them seems to help beyond the feeling. In New York, a randomized experiment that added lighting to public housing developments found serious nighttime outdoor crimes fell by at least 36% (B2).

There's already a good method for finding these problems. The women's safety audit was created by METRAC in Toronto in 1989: a group walks an area with a checklist and notes what makes it feel unsafe, and the findings go to the people who can change the place. UN-Habitat documented its use in cities around the world (B3), and UN Women's Safe Cities initiative uses similar "exploratory walks" (B4). But it runs on paper. The findings rarely turn into a request a city service can act on, and nobody goes back to check whether anything changed. That gap is what I built for.

## 2. What is the social impact?

**Who it's for.** The people who run the walk: women's collectives, residents' associations, school communities, and also anyone who walks the same route home every night and wants to record it ("no meu trajeto"). On the other side are the city services that get the requests: street lighting, upkeep and sidewalks, transport, the regional administration, public order.

**What changes for them.** Today a group that does a safety walk ends with notes on paper. With the app, the same walk ends with:

- a status for each item (good, needs attention, critical), which makes "this street is bad" concrete;
- one request text per responsible body, ready to paste into the city's channel (in Rio, the 1746 service, which already has specific requests such as repairing a broken streetlight, B6);
- points tagged "confirmado" when another audit found the same problem, which makes a request harder to dismiss;
- a re-audit that shows, criterion by criterion, whether things got better;
- a place in the public panel of its neighborhood and in the report the project e-mails the city every Monday, so the group doesn't have to file anything itself.

All of it without accounts, names or photos. Audits are private until the group sends them to the weekly report, because a public list of dark, empty streets would help exactly the people the audit is about ([decisions.md](decisions.md), 2026-12-18).

**How it can grow.** I see four steps, and the app already handles the first three without changes:

- *More streets in the same neighborhood.* Anyone opens the site and starts an audit, with no account and no install. When someone types a street that already has a published audit, the form offers to compare with it, so walks by different groups on the same street add up instead of starting over. Problems found by more than one audit get the "confirmado" tag.
- *More neighborhoods in Rio.* Street suggestions cover the whole city, and every request already names the right 1746 service. A residents' association or a school can run its own walks and share only the link.
- *The city itself.* Every Monday the server e-mails one report with what's still open, split by city body and neighborhood, with how many days each problem has been open. I think a line like "Rioluz: 12 lights out in Tijuca, the oldest open for 39 days" (a made-up example) is harder to set aside than forty separate requests. During the evaluation it goes only to a test address of mine. Published points also come out through Open311 GeoReport v2, an open standard for non-emergency city service requests (B5). A city system that reads it gets the points without anyone building an integration. The locations are rounded to about 100 m and the notes are left out.
- *Other cities and institutions.* Another city edits one file, [config/checklist.php](../config/checklist.php), with its own categories, questions and city bodies, and points the street search at its own area in `.env`. The code is open and runs on the cheapest shared hosting plan, so a collective or a university extension project can host its own copy.

**How to check the impact.** These are the numbers a group would follow after the event, and the app produces most of them:

- the status of each item and the number of marks in the same area before and after a re-audit (shown in the report);
- how many problems from the first audit were marked again and how many weren't found;
- how many requests were generated and, when the group reports back, how many got an answer from the city.

I'm not claiming anyone has used it for real yet. During the hackathon I only tested it with made-up data.

## 3. How does it work?

**Main path.**

1. **Create an audit.** Area, date and time, number of people, and whether it's a group walk or your own route. No account and no names. The app gives the group a secret edit link. If someone already published an audit of that street, the form offers to compare the new walk with it, so a group that lost the old link doesn't start from zero.
2. **Walk and mark points.** The form asks one thing per screen (what, how bad, where, a note), because it's used on a phone, at night, while walking. Each point has the phone's location or a typed reference ("em frente ao nº 120"), one of eight checklist categories (lighting and visibility, people around, getting help, signs, transport, sidewalk and accessibility, harassment, upkeep), a severity from 1 ("incomoda") to 3 ("evito passar") and a short note. I wrote the checklist questions myself from the audit criteria in B3.
3. **Finish.** Before closing the audit, the group answers one question for each item nobody marked, with three answers worded for that item (for people around: "Movimentado", "Pouca gente" or "Vazio"), or "Não sei dizer". Without it, an item nobody marked would look perfect, when it might just be empty and scary. Marked items aren't asked again. Each item then gets a status. A marked item is "Crítico" when one of its marks is "Evito passar" and "Atenção" otherwise. An item nobody marked takes the answer: "Crítico" for the worst, "Atenção" for the middle one, "Bom" for the good one and "Não avaliado" for "Não sei dizer". There's no overall grade: problems of different kinds don't cancel each other out. The report can be printed and shows a map of the points.
4. **Requests and the weekly report.** The report groups the points by the city body responsible and writes one request for each, with a button that copies it and opens the right 1746 service. Tapping "Mandar para o relatório da semana" puts the audit in the public panel of its neighborhood (`/painel`) and in the report the server e-mails the city every Monday at 9h (`/relatorios` shows each week).
5. **Re-audit.** "Refazer esta auditoria" starts a new walk of the same area. The new report compares the two: a point counts as seen again when it's in the same category within 30 m, or has the same reference.

**Technologies and why.** PHP 8.4 with Laravel 13, Blade pages rendered on the server, and MySQL. I'm a Java and Spring developer and started there, but my HostGator plan turned out to be shared hosting with no Java, and the rules require HostGator. So on 18/12 I moved to Laravel, which runs on that plan and keeps the same structure: controllers, validation, migrations and tests ([decisions.md](decisions.md), 2026-12-18). The map uses Leaflet and OpenStreetMap tiles, following OSM's tile usage policy (B7). Street suggestions in the area field come from Photon, a search engine for OpenStreetMap data, through the app's own server, so the visitor's IP never goes to a third party (B8). GitHub Actions runs 157 tests on SQLite and MySQL and, when they pass on main, deploys to HostGator over SSH.

**Data.** The app has no external data source. Everything comes from what a group records on the walk. No personal data is stored: no accounts, names, photos, routes or IPs, and notes that look like a CPF, phone number, e-mail or car plate are rejected. The example the reviewers see ("Ver um exemplo") is a made-up street, generated by `php artisan demo:load`, with no coordinates and a banner on every page saying it's fictitious. The screenshots also use made-up data.

**Against misuse.** Without accounts, someone could flood the app with fake reports. To make that hard, each audit can only be edited with its secret link (a hashed key in a cookie), each visitor has rate limits keyed on a hash of the IP, forms carry a hidden field that only bots fill in, and there are plausibility limits: at most 100 points, a walk date within the last 30 days, and GPS points no more than 2 km apart. The "confirmado" tag also gives more weight to problems seen by more than one audit.

**What works and what doesn't yet.** The whole path above works and is covered by tests. The limits I know about:

- the app can't open 1746 requests by itself (that needs a gov.br login), and during the evaluation the weekly e-mail goes to a test address, not to the city;
- the status rule is my own and hasn't been validated with real groups;
- a re-audit can't say a problem was fixed, only that it wasn't marked again;
- the city bodies in the checklist are Rio's;
- location needs HTTPS.

## 4. Pitch

**Video (up to 1min30):** LINK PENDING. I'm recording it and the link goes here before submission.

## Bibliography

### B1 — Segurança das Mulheres: Percepção da Sociedade Brasileira sobre Violência

- **Author or institution:** Instituto Patrícia Galvão and Instituto Locomotiva (with support from Uber), as reported by Brasil de Fato, republishing Agência Brasil
- **Published:** 2026-09-16 (presented at the 20th Encontro do Fórum Brasileiro de Segurança Pública). Fieldwork 22 to 30 April 2026, 1,500 people aged 16+, online, margin of error 2.8 points.
- **Link:** https://www.brasildefato.com.br/2026/09/16/violencia-muda-rotina-e-escolhas-de-98-das-mulheres-brasileiras/
- **Accessed:** 2026-12-19
- **Information used:** 83% of women avoid going out at night, 69% change their usual routes, 42% feel not safe at all at bus stops and stations.
- **Where:** Question 1 and the README's "About the project".

### B2 — Reducing Crime Through Environmental Design: Evidence from a Randomized Experiment of Street Lighting in New York City

- **Author or institution:** Aaron Chalfin, Benjamin Hansen, Jason Lerner and Lucie Parker. National Bureau of Economic Research, Working Paper 25798.
- **Published:** 2019
- **Link:** https://www.nber.org/papers/w25798 (summary: https://www.nber.org/digest/jul19/bright-lights-fewer-serious-crimes-new-york-city-projects)
- **Accessed:** 2026-12-19
- **Information used:** after lighting was added to public housing developments chosen at random, serious nighttime outdoor crimes fell; the conservative estimate, counting nearby areas, is at least 36%.
- **Where:** Question 1, as evidence that fixing the street can matter beyond the feeling of safety.

### B3 — Women's Safety Audits: What Works and Where?

- **Author or institution:** Melanie Lambrick and Kathryn Travers, Women in Cities International, for the UN-Habitat Safer Cities Programme
- **Published:** 2008
- **Link:** https://unhabitat.org/knowledge/publications/womens-safety-audit-what-works-and-where (PDF: https://peacewomen.org/sites/default/files/wps_womensafetyaudits_unhabitat_0.pdf)
- **Accessed:** 2026-12-19
- **Information used:** the audit was created by METRAC in Toronto in 1989; how it works (a group walking an area and noting what makes it feel unsafe); the factors it looks at, such as lighting, signs and the design of paths; and the kinds of changes cities made after audits.
- **Where:** Questions 1 and 3, the checklist in `config/checklist.php`, and the README.

### B4 — How to make a city safer for women and girls

- **Author or institution:** UN Women
- **Published:** 2026-07-10
- **Link:** https://www.unwomen.org/en/articles/explainer/how-to-make-a-city-safer-for-women-and-girls
- **Accessed:** 2026-12-19
- **Information used:** the Safe Cities and Safe Public Spaces initiative (since 2011) uses "women's exploratory walks" to find where women feel unsafe.
- **Where:** Question 1.

### B5 — GeoReport v2

- **Author or institution:** Open311
- **Link:** https://wiki.open311.org/GeoReport_v2/
- **Accessed:** 2026-12-19
- **Information used:** the standard for non-emergency, location-based city service requests: the `services` and `requests` endpoints and the `open` and `closed` statuses.
- **Where:** Question 2 (scalability) and the Open311 feed in the app.

### B6 — Reparo de luminária (Central 1746)

- **Author or institution:** Prefeitura do Rio de Janeiro, carioca.rio service portal
- **Link:** https://carioca.rio/servicos/reparo-de-lampada-apagada/
- **Accessed:** 2026-12-19
- **Information used:** Rio's 1746 service takes specific requests for city problems, such as repairing a streetlight that's out.
- **Where:** Question 2 and the city bodies in `config/checklist.php`.

### B7 — Tile Usage Policy

- **Author or institution:** OpenStreetMap Foundation
- **Link:** https://operations.osmfoundation.org/policies/tiles/
- **Accessed:** 2026-12-19
- **Information used:** websites must send a valid Referer and show the "© OpenStreetMap contributors" attribution on the map.
- **Where:** Question 3 and the map in the report (see [decisions.md](decisions.md), 2026-12-19).

### B8 — Photon API and the OpenStreetMap license

- **Author or institution:** komoot (Photon) and the OpenStreetMap Foundation (data license)
- **Link:** https://github.com/komoot/photon/blob/master/docs/api-v1.md and https://www.openstreetmap.org/copyright
- **Accessed:** 2026-12-20
- **Information used:** the search parameters (`bbox`, `layer=street`, `limit`), that the public server at photon.komoot.io is fine for occasional searches, and that OpenStreetMap data is under the ODbL and needs the "© OpenStreetMap contributors" credit.
- **Where:** Question 3 and the street suggestions on the new audit form (see [decisions.md](decisions.md), 2026-12-20).

### B9 — Denunciar e buscar ajuda a vítimas de violência contra mulheres (Ligue 180)

- **Author or institution:** Ministério das Mulheres, Governo Federal (gov.br)
- **Link:** https://www.gov.br/pt-br/servicos/denunciar-e-buscar-ajuda-a-vitimas-de-violencia-contra-mulheres
- **Accessed:** 2026-12-20
- **Information used:** Ligue 180 is the national line for women in situations of violence and for anyone reporting it, free and open 24 hours a day.
- **Where:** the "Presenciou ou sofreu um crime?" box on the walk screen and the report (see [decisions.md](decisions.md), 2026-12-20).

### B10 — Fazer denúncia: Disque Denúncia

- **Author or institution:** Governo do Estado do Rio de Janeiro, service page on gov.br
- **Link:** https://www.gov.br/en/state-services/servico_estadual?id=17313
- **Accessed:** 2026-12-20
- **Information used:** Disque Denúncia takes anonymous reports in the state of Rio at (21) 2253-1177.
- **Where:** the same box.

### B11 — Aplicativo 190RJ

- **Author or institution:** Governo do Estado do Rio de Janeiro, service page on gov.br
- **Link:** https://www.gov.br/en/state-services/servico_estadual?id=16412
- **Accessed:** 2026-12-20
- **Information used:** 190 is how people call the Polícia Militar do Rio de Janeiro for help.
- **Where:** the same box.
