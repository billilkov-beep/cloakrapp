"""Load a completed daily aggregate traffic-quality report; no visitor records."""
import argparse
import csv
from datetime import date, datetime, timezone
from pathlib import Path
import sqlite3


def import_rows(db, file):
    rows = csv.DictReader(file)
    if rows.fieldnames != ["campaign_id", "day", "source", "assessed", "suspected"]:
        raise ValueError("Expected campaign_id,day,source,assessed,suspected")
    count = 0
    today = datetime.now(timezone.utc).date()
    with db:
        for row in rows:
            day = date.fromisoformat(row["day"])
            source = row["source"].strip()
            cid, assessed, suspected = (int(row[key]) for key in ("campaign_id", "assessed", "suspected"))
            if day >= today or not 1 <= len(source) <= 100 or not 0 <= suspected <= assessed:
                raise ValueError("Use a completed reporting day, source label and valid counts.")
            if not db.execute("SELECT 1 FROM campaigns WHERE id=? AND is_archived=0", (cid,)).fetchone():
                raise ValueError("Unknown campaign.")
            db.execute("INSERT OR REPLACE INTO cloakr_traffic_quality VALUES(?,?,?,?,?)",
                       (cid, day.isoformat(), source, assessed, suspected))
            count += 1
    return count


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("database", type=Path)
    parser.add_argument("csv_file", type=Path)
    args = parser.parse_args()
    with args.csv_file.open(encoding="utf-8-sig", newline="") as f:
        db = sqlite3.connect(args.database.resolve().as_uri() + "?mode=rw", uri=True)
        print("Daily reports imported:", import_rows(db, f))
