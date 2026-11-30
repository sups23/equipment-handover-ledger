CREATE TABLE IF NOT EXISTS clubs (id INTEGER PRIMARY KEY, name TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS members (
    id INTEGER PRIMARY KEY, club_id INTEGER NOT NULL REFERENCES clubs,
    name TEXT NOT NULL, role TEXT NOT NULL CHECK(role IN ('custodian','borrower'))
);
CREATE TABLE IF NOT EXISTS kits (
    id INTEGER PRIMARY KEY, club_id INTEGER NOT NULL REFERENCES clubs,
    name TEXT NOT NULL, contents TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS loans (
    id INTEGER PRIMARY KEY, club_id INTEGER NOT NULL REFERENCES clubs, kit_id INTEGER NOT NULL REFERENCES kits,
    borrower_id INTEGER NOT NULL REFERENCES members, state TEXT NOT NULL
        CHECK(state IN ('awaiting','confirmed','review','closed')),
    snapshot TEXT NOT NULL, returned TEXT
);
CREATE UNIQUE INDEX IF NOT EXISTS active_loan ON loans(kit_id) WHERE state <> 'closed';
CREATE TABLE IF NOT EXISTS events (
    id INTEGER PRIMARY KEY, loan_id INTEGER NOT NULL REFERENCES loans, actor_id INTEGER NOT NULL REFERENCES members,
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ','now')),
    detail TEXT NOT NULL
);
CREATE TRIGGER IF NOT EXISTS immutable_events_update BEFORE UPDATE ON events
BEGIN SELECT RAISE(ABORT,'Events are append-only'); END;
CREATE TRIGGER IF NOT EXISTS immutable_events_delete BEFORE DELETE ON events
BEGIN SELECT RAISE(ABORT,'Events are append-only'); END;
INSERT OR IGNORE INTO clubs VALUES (1,'North Photo Club'),(2,'River Film Club');
INSERT OR IGNORE INTO members VALUES (1,1,'Sam','custodian'),(2,1,'Ari','borrower'),(3,2,'Jules','custodian'),(4,2,'Lee','borrower');
INSERT OR IGNORE INTO kits VALUES (1,1,'Field camera kit','{"Camera":1,"Battery":2}'),(2,2,'Interview kit','{"Recorder":1,"Cable":2}');
