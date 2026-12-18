-- No personal data: an audit has no names and no accounts,
-- and a point only stores a place, a category and a short note.
create table audit (
    id             uuid primary key,
    area_name      varchar(120) not null,
    walked_at      timestamp    not null,
    participants   integer      not null check (participants between 1 and 50),
    previous_id    uuid references audit (id),
    created_at     timestamp    not null,
    finished_at    timestamp
);

create table point (
    id          uuid primary key,
    audit_id    uuid         not null references audit (id) on delete cascade,
    category    varchar(40)  not null,
    severity    integer      not null check (severity between 1 and 3),
    latitude    double precision,
    longitude   double precision,
    reference   varchar(200),
    note        varchar(500),
    created_at  timestamp    not null,
    constraint point_has_place check (
        (latitude is not null and longitude is not null) or reference is not null
    )
);

create index point_audit_idx on point (audit_id);
create index audit_previous_idx on audit (previous_id);
