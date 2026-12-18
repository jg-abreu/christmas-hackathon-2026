-- Without accounts, whoever holds the secret edit link can change an audit.
-- Only a SHA-256 hash of the key is stored.
alter table audit add column edit_key_hash varchar(64);
alter table audit add column published_at timestamp;
