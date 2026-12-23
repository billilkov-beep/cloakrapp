"""Import campaign-level Meta Insights using a read-only credential."""
import argparse
from datetime import date, datetime, timezone
import json
import os
from pathlib import Path
import re
import sqlite3
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode
from urllib.request import HTTPRedirectHandler, Request, build_opener


def now():
    return datetime.now(timezone.utc).isoformat(timespec="seconds")


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args):
        return None


def meta_clicks(campaign, start, end, token, transport=None):
    if not re.fullmatch(r"[1-9][0-9]{4,29}", campaign):
        raise ValueError("Invalid Meta campaign ID.")
    date.fromisoformat(start)
    date.fromisoformat(end)
    params = urlencode({"fields": "campaign_id,inline_link_clicks", "level": "campaign",
                        "time_range": json.dumps({"since": start, "until": end})})
    request = Request(f"https://graph.facebook.com/v27.0/{campaign}/insights?{params}",
                      headers={"Authorization": "Bearer " + token})
    try:
        opener = transport or build_opener(NoRedirect()).open
        with opener(request, timeout=12) as response:
            payload = json.load(response)
    except HTTPError as error:
        if error.code == 429 or error.code >= 500:
            raise ValueError("Meta is temporarily unavailable. Retry the import.") from None
        raise ValueError("Meta rejected access. Check the campaign ID and ads_read permission.") from None
    except (URLError, TimeoutError, OSError):
        raise ValueError("Could not reach Meta. Retry the import.") from None
    rows = payload.get("data") if isinstance(payload, dict) else None
    if rows == [] and not payload.get("paging", {}).get("next"):
        return None
    if not isinstance(rows, list) or len(rows) != 1 or payload.get("paging", {}).get("next"):
        raise ValueError("Meta returned an unexpected report.")
    row = rows[0]
    if not isinstance(row, dict) or row.get("campaign_id") != campaign:
        raise ValueError("Meta returned a different campaign.")
    number = str(row.get("inline_link_clicks", ""))
    if not re.fullmatch(r"[0-9]{1,18}", number):
        raise ValueError("Meta did not return a link-click count for this period.")
    return int(number)


def sync(db, token, fetch=meta_clicks):
    with db:
        db.execute("UPDATE cloakr_fb_state SET updated_at=?, has_token=? WHERE id=1", (now(), bool(token)))
    if not token:
        return
    jobs = db.execute("""SELECT campaign_id,meta_id,date_from,date_to,request_id
                         FROM cloakr_fb_import WHERE status='queued' ORDER BY rowid LIMIT 5""").fetchall()
    for cid, meta, start, end, rid in jobs:
        try:
            count = fetch(meta, start, end, token)
            with db:
                db.execute("""UPDATE cloakr_fb_import SET status=?,error=NULL,fetched_from=?,
                           fetched_to=?,fetched_at=?,link_clicks=? WHERE campaign_id=? AND request_id=?""",
                           ("no_data" if count is None else "ready", start, end, now(), count, cid, rid))
        except (ValueError, TypeError):
            # Never log tokens or raw responses. Keep the last successful snapshot.
            with db:
                db.execute("""UPDATE cloakr_fb_import SET status='error',
                           error='Import failed. Check campaign access, ads_read and reporting dates, then retry.'
                           WHERE campaign_id=? AND request_id=?""", (cid, rid))


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("database", type=Path)
    parser.add_argument("--install", action="store_true")
    args = parser.parse_args()
    db = sqlite3.connect(args.database.resolve().as_uri() + "?mode=rw", uri=True, timeout=8)
    if args.install:
        db.executescript(Path(__file__).with_name("schema.sql").read_text())
        with db:
            db.execute("INSERT OR IGNORE INTO cloakr_fb_state(id,started_at) VALUES(1,?)", (now(),))
    sync(db, os.environ.get("CLOAKR_META_ADS_TOKEN", "").strip())


if __name__ == "__main__":
    main()
