# Spec: Auditoria Noturna

Status: draft for review, 2026-12-17. Written before any code, as the project's rule asks.

## 1. Problem

Many people, women above all, change their routine because they are afraid of walking in public spaces at night: dark streets, blind corners, isolated bus stops ([FBSP, Visível e Invisível 2025](https://forumseguranca.org.br/wp-content/uploads/2025/03/visiveleinvisivel-2025-infografico.pdf)). Part of that risk comes from the physical space and can be fixed by the city (lighting, pruning, visibility). Better street lighting was linked to fewer serious nighttime outdoor crimes in a randomized experiment in New York City ([Chalfin et al., NBER w25798](https://www.nber.org/papers/25798)).

Communities already have a method to find these problems: the **women's safety audit**, created by METRAC in Toronto and promoted by UN-Habitat and UN Women ([UN-Habitat](https://unhabitat.org/knowledge/publications/womens-safety-audit-what-works-and-where), [UN Women](https://www.unwomen.org/en/articles/explainer/how-to-make-a-city-safer-for-women-and-girls)). A group walks an area at night with a checklist. Done on paper, the findings rarely become a request the city can act on, and nobody checks later whether anything changed.

## 2. Audience

- **Primary:** community groups that run the audit: women's collectives, residents' associations, school communities.
- **Secondary:** the city services that receive the request (street lighting, public works, transport).

## 3. Main path (must be done by 2026-12-20)

1. **Create an audit:** area name, date and time, number of participants. No names, no accounts.
2. **Walk and mark points:** for each problem, the phone's location (or a typed reference), a checklist category, a severity from 1 to 3 and a short note.
3. **Finish:** the app computes a score per checklist criterion and an overall score (0 to 100), and shows a printable report.
4. **Generate the request:** one formal request text per responsible body (e.g. lighting → street lighting service), ready to copy and send through the city's own channel.
5. **Re-audit:** a new audit of the same area is linked to the first one, and the report shows the before/after score per criterion.

The Open311 GeoReport v2 read endpoints (`services.json`, `requests.json`) expose the points so any city system that speaks the standard can read them.

## 4. Checklist

Adapted from the women's safety audit criteria (UN-Habitat): lighting, visibility (sightlines, hiding spots), people around, ability to get help, signs and orientation, transport, maintenance. It lives in a configuration file (`checklist.yml`), with each category mapped to a responsible body, so another city or group adapts it without changing code.

## 5. Data

- **No personal data.** No accounts, no names, no photos, no stored routes: only the points a group chooses to mark.
- Notes are validated: text that looks like a CPF, phone number or car plate is rejected with a message explaining why.
- **Demo data is fictitious**, labeled as such in the app and the docs, and never presented as a real audit.
- Optionally, one real audit of a street walked by João in a group, recording places only.

## 6. Format and stack

- Web application, mobile-first, so the audit can be done on a phone in the street.
- Java 21, Spring Boot 3, Thymeleaf (server-rendered pages, no separate front-end), PostgreSQL, Flyway.
- Project generated from start.spring.io on 2026-12-17; libraries, templates and AI use declared in the README.

## 7. Hosting

HostGator VPS (bought for the event), Docker Compose with the app and PostgreSQL, behind a reverse proxy. To check: the VPS stays active until 2026-12-25, and HTTPS (needed for the browser's location API) with a domain or a free certificate.

## 8. How the benefit is verified

- Before/after score of the same area after a re-audit.
- Number of requests generated and, when a group reports back, how many were answered.
- These are the indicators a group would track after the event; no real adoption is claimed during the hackathon.

## 9. Out of scope

- Photos (risk of faces and plates).
- Login, accounts, user profiles.
- Sending the request automatically to the city.
- Crime data or any crime map.
- A rich map (at most a simple Leaflet view, only if time allows).
- Native app, AI features, notifications.

## 10. Risks

| Risk | Mitigation |
| --- | --- |
| Location API needs HTTPS | Set up HTTPS on day 3; fallback is a typed reference |
| Personal data slipping into notes | Note validation plus a visible warning |
| Encouraging someone to walk alone at night | The app and docs say audits are done in groups, following the method |
| Time (solo, 4 days) | Main path first; Open311 and re-audit only after steps 1 to 4 work |

## 11. Schedule

| Day | Goal |
| --- | --- |
| 17/12 | Spec approved, project skeleton, checklist file, data model |
| 18/12 | Audit and points, scoring, report |
| 19/12 | Request text, re-audit comparison, deploy on the VPS with HTTPS |
| 20/12 | Open311 endpoints, demo data, fixes, real audit if possible |
| 21/12 | README, four answers, bibliography, pitch, checklist review, submission by João |
