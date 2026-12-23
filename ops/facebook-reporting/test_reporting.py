import csv
from io import BytesIO, StringIO
import json
from pathlib import Path
import sqlite3
import unittest
from urllib.parse import parse_qs, urlparse

from import_quality import import_rows
from report import meta_clicks, sync


class ReportingTest(unittest.TestCase):
    def setUp(self):
        self.db = sqlite3.connect(":memory:")
        self.db.executescript(Path(__file__).with_name("schema.sql").read_text())
        self.db.executescript("""CREATE TABLE campaigns(id INTEGER PRIMARY KEY,is_archived INTEGER);
            INSERT INTO campaigns VALUES(1,0); INSERT INTO cloakr_fb_state(id,started_at) VALUES(1,'today');
            INSERT INTO cloakr_fb_import(campaign_id,meta_id,date_from,date_to,request_id,status)
            VALUES(1,'123456','2025-01-01','2025-01-31','job','queued');""")

    def reply(self, payload):
        def transport(request, timeout):
            url = urlparse(request.full_url)
            self.assertEqual((url.scheme,url.netloc,url.path), ('https','graph.facebook.com','/v27.0/123456/insights'))
            self.assertEqual(request.get_header('Authorization'), 'Bearer test')
            self.assertNotIn('test', request.full_url)
            self.assertEqual(json.loads(parse_qs(url.query)['time_range'][0])['until'], '2025-01-31')
            return BytesIO(json.dumps(payload).encode())
        return meta_clicks('123456','2025-01-01','2025-01-31','test',transport)

    def test_counts_and_empty(self):
        self.assertEqual(self.reply({'data':[{'campaign_id':'123456','inline_link_clicks':'0'}]}), 0)
        self.assertIsNone(self.reply({'data':[]}))
        self.assertEqual(self.reply({'data':[{'campaign_id':'123456','inline_link_clicks':'42'}]}), 42)

    def test_invalid_replies(self):
        for payload in [{}, {'data':[{'campaign_id':'9999','inline_link_clicks':'8'}]},
                        {'data':[{'campaign_id':'123456'}]}, {'data':[], 'paging':{'next':'unused'}}]:
            with self.assertRaises(ValueError):
                self.reply(payload)

    def test_wait_error_and_retry(self):
        sync(self.db,'',lambda *args: self.fail('request without credential'))
        row = lambda: self.db.execute('SELECT status,link_clicks FROM cloakr_fb_import').fetchone()
        self.assertEqual(row(),('queued',None))
        sync(self.db,'test',lambda *args: 42)
        self.assertEqual(row(),('ready',42))
        self.db.execute("UPDATE cloakr_fb_import SET status='queued'")
        def fail(*args): raise ValueError('failed')
        sync(self.db,'test',fail)
        self.assertEqual(row(),('error',42))

    def test_stale_job(self):
        def supersede(*args):
            self.db.execute("UPDATE cloakr_fb_import SET request_id='new'")
            return 99
        sync(self.db,'test',supersede)
        self.assertEqual(self.db.execute('SELECT status,link_clicks FROM cloakr_fb_import').fetchone(),('queued',None))

    def test_quality_counts_and_atomic_rollback(self):
        header='campaign_id,day,source,assessed,suspected\n'
        row='1,2025-01-02,QA fixture,100,3\n'
        for _ in range(2): import_rows(self.db,StringIO(header+row))
        self.assertEqual(self.db.execute('SELECT COUNT(*),SUM(suspected) FROM cloakr_traffic_quality').fetchone(),(1,3))
        with self.assertRaises(ValueError):
            import_rows(self.db,StringIO(header+row.replace('100,3','100,5')+row.replace('100,3','1,2')))
        self.assertEqual(self.db.execute('SELECT suspected FROM cloakr_traffic_quality').fetchone()[0],3)


if __name__ == '__main__':
    unittest.main()
