# Decisions

| Date | Decision | Why |
| --- | --- | --- |
| 2026-12-17 | I'm building Auditoria Noturna: a women's safety audit of streets, done on the phone, that turns what the group finds into requests to the city and checks the result with a re-audit. I also considered a monthly data brief per police district (ISP-RJ data), a scam checker and a guide to official reporting channels. | It fits the weights in `avaliacao.md` best. It adapts a method UN-Habitat and UN Women already use (creativity), has a clear audience and a way to measure the benefit (impact), works in any city through a config file and the Open311 standard (scalability), and the main path fits by 12/20. |
| 2026-12-17 | Mobile-first web app with Java 21, Spring Boot 3, Thymeleaf and PostgreSQL. | It's my stack, and server-side pages save me from building a separate front-end in 4 days. |
| 2026-12-17 | Hosting on my HostGator VPS with Docker Compose. | The rules require apps on HostGator, and a VPS runs the Spring Boot jar. |
| 2026-12-17 | No personal data, no photos, no accounts, no stored routes. Demo data is made up and labeled. | Real personal data disqualifies the project, and photos can show faces and plates. |
| 2026-12-17 | Left out: sending requests to the city automatically, crime data, a fancy map, a native app, AI. | I'd rather deliver something small and finished than something big and half done. |
| 2026-12-17 | Build and test everything locally first, deploy at the end: a minimal deploy on the VPS around 12/19, the final one on 12/20. | Location from the phone needs HTTPS, so testing on a real street depends on the domain. And a fresh VPS (DNS, Docker, certificate) can eat hours I won't have on the 21st. |
| 2026-12-17 | Spring Boot 3.5.16, the latest 3.x, instead of Boot 4. | The spec says Boot 3 and I know it well. No time to learn what changed in 4. |
| 2026-12-17 | Screens and messages in Portuguese; code, commits and docs in English. | The people doing the audits are community groups in Rio. |
| 2026-12-17 | Severity goes from 1 to 3: "incomoda", "preocupa", "evito passar". | Easy to pick on a phone in the street, and three levels are enough for a score. |
| 2026-12-17 | Each checklist category points to a city body reached through Rio's 1746 line. A `checklist.yml` next to the jar replaces the whole list. | Rio is where I can test it. The file lets another city use the app without code changes. |
| 2026-12-17 | The note filter rejects anything that looks like a CPF, phone number, e-mail or car plate, even if that means some false alarms. | A false alarm costs the group a rewrite. A miss would put someone's data on a public request. |
