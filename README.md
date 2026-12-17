# Auditoria Noturna

My entry for the Papo de Dev RJ Christmas Hackathon 2026 (theme: public safety).

A group walks a street at night and marks what makes it feel unsafe: a broken street light, a blind corner, an isolated bus stop. The app turns those points into a score for the area and a request for each city body that can fix them. A few months later the group walks the same street again and compares.

It follows the women's safety audit method created by METRAC and promoted by UN-Habitat and UN Women. The spec is in [docs/spec.md](docs/spec.md) and the decisions in [docs/decisions.md](docs/decisions.md).

Work in progress. The full README (answers, bibliography, AI use) comes before submission on 2026-12-21.

## Running locally

You need Java 21 and PostgreSQL 16. With Docker:

```sh
docker compose up -d db
./mvnw spring-boot:run
```

Then open http://localhost:8080. The database defaults to `localhost:5432/auditoria` with user and password `auditoria`; override them with `DATABASE_URL`, `DATABASE_USERNAME` and `DATABASE_PASSWORD`.

Tests run against the same database, so keep it up:

```sh
./mvnw test
```

Location from the phone only works over HTTPS or on localhost. Without it, a point can use a typed reference instead.

## Adapting the checklist

The categories, their questions and the city body each one goes to live in [src/main/resources/checklist.yml](src/main/resources/checklist.yml). Put a `checklist.yml` next to the jar to replace it for another city or group, no code changes needed.

## Stack

Java 21, Spring Boot 3.5, Thymeleaf, PostgreSQL, Flyway.
