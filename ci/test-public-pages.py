#!/usr/bin/env python3
# SPDX-License-Identifier: GPL-2.0-or-later
"""Read only the disposable loopback demo, never a customer URL."""
import json
from pathlib import Path
import sys
import time
from urllib.parse import urlsplit
from urllib.request import urlopen

origin = 'http://127.0.0.1:8089'
directory = Path(sys.argv[1]).read_text().strip()
assert urlsplit(directory).scheme == 'http' and urlsplit(directory).netloc == '127.0.0.1:8089'
checks = []


def read(url):
    assert urlsplit(url).netloc == '127.0.0.1:8089'
    for attempt in range(20):
        try:
            with urlopen(url, timeout=10) as response:
                assert urlsplit(response.url).netloc == '127.0.0.1:8089'
                return response.read().decode('utf-8')
        except OSError:
            if attempt == 19:
                raise
            time.sleep(.25)


home = read(origin + '/')
assert 'FICTIONAL DEMO' in home
checks.append('Public homepage renders with the fictional-demo banner')
page = read(directory)
rows = json.loads(Path('demo/members.json').read_text())
for row in rows:
    if row['public']:
        assert row['name'] in page
    else:
        assert row['name'] not in page
checks.append('Only the two listed demo members appear; the private draft stays hidden')
assert all(row['email'] not in page for row in rows)
assert 'PRIVATE DEMO CONTACT:' not in page
checks.append('Private demonstration contact values do not appear in public directory HTML')
report = {'passed': len(checks), 'checks': checks}
Path('ci-results/public-pages.json').write_text(json.dumps(report, indent=2))
print(json.dumps(report, indent=2))
