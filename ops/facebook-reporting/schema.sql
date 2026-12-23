CREATE TABLE IF NOT EXISTS cloakr_fb_state (
    id INTEGER PRIMARY KEY CHECK (id=1),
    started_at TEXT NOT NULL,
    updated_at TEXT,
    has_token INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS cloakr_fb_import (
    campaign_id INTEGER PRIMARY KEY,
    meta_id TEXT NOT NULL UNIQUE,
    request_id TEXT NOT NULL, date_from TEXT NOT NULL, date_to TEXT NOT NULL,
    status TEXT NOT NULL, error TEXT,
    fetched_from TEXT, fetched_to TEXT, fetched_at TEXT, link_clicks INTEGER
);
CREATE TABLE IF NOT EXISTS cloakr_traffic_quality (
    campaign_id INTEGER NOT NULL,
    day TEXT NOT NULL, source TEXT NOT NULL, assessed INTEGER NOT NULL,
    suspected INTEGER NOT NULL CHECK(suspected BETWEEN 0 AND assessed),
    PRIMARY KEY(campaign_id,day)
);
