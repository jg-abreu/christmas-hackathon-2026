# Decisions

| Date | Decision | Why |
| --- | --- | --- |
| 2026-12-17 | I'm building **Auditoria Noturna**: a women's safety audit of streets, done on the phone, that turns what the group finds into requests to the city and checks the result with a re-audit. I also considered a monthly data brief per police district (ISP-RJ data), a scam checker and a guide to official reporting channels. | It fits the weights in `avaliacao.md` best. It adapts a method UN-Habitat and UN Women already use (creativity), has a clear audience and a way to measure the benefit (impact), works in any city through a config file and the Open311 standard (scalability), and the main path fits by 12/20. |
| 2026-12-17 | Mobile-first web app with Java 21, Spring Boot 3, Thymeleaf and PostgreSQL. | It's my stack, and server-side pages save me from building a separate front-end in 4 days. |
| 2026-12-17 | Hosting on my HostGator VPS with Docker Compose. | The rules require apps on HostGator, and a VPS runs the Spring Boot jar. |
| 2026-12-17 | No personal data, no photos, no accounts, no stored routes. Demo data is made up and labeled. | Real personal data disqualifies the project, and photos can show faces and plates. |
| 2026-12-17 | Left out: sending requests to the city automatically, crime data, a fancy map, a native app, AI. | I'd rather deliver something small and finished than something big and half done. |
