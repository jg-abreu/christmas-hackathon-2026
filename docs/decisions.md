# Decisions

| Date | Decision | Why |
| --- | --- | --- |
| 2026-12-17 | Idea: **Auditoria Noturna**, a digital women's safety audit of streets that turns findings into requests to the city and checks them with a re-audit. Chosen over "Pauta do Conselho" (ISP data brief per police district), a scam checker and a reporting-channel guide. | Best expected fit for the weights in `avaliacao.md`: an adaptation of a recognized UN-Habitat/UN Women method (creativity 30%), a clear audience with a way to verify the benefit (impact 25%), a configurable checklist and the Open311 standard (scalability 20%), and a short main path that fits by 2026-12-20. |
| 2026-12-17 | Format: mobile-first web app; Java 21, Spring Boot 3, Thymeleaf, PostgreSQL. | João's stack; server-rendered pages avoid a separate front-end within 4 days. |
| 2026-12-17 | Hosting: João's HostGator VPS, Docker Compose. | Rules require apps on HostGator; a VPS runs the Spring Boot jar. |
| 2026-12-17 | Data: no personal data, no photos, no accounts, no stored routes; demo data fictitious and labeled. | Real personal data disqualifies; photos can show faces and plates. |
| 2026-12-17 | Out of scope: automatic sending to the city, crime data, rich map, native app, AI. | Keep the main path finishable; a small finished project scores higher than a large unfinished one. |
