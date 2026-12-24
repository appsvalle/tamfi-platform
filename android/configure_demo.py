#!/usr/bin/env python3
# SPDX-License-Identifier: Apache-2.0
"""Validate the disposable demo origin and generate its public BuildConfig."""
import json
from pathlib import Path
import sys
from urllib.parse import urlsplit, urlunsplit


def demo_origin(value):
    try:
        parsed = urlsplit(value)
        valid = (parsed.scheme == 'https' and parsed.hostname
                 and not parsed.username and not parsed.password
                 and not parsed.query and not parsed.fragment
                 and parsed.path in ('', '/') and parsed.port in (None, 443))
        if not valid:
            raise ValueError('Use a plain HTTPS demo origin without credentials, path or query.')
        if parsed.hostname.rstrip('.').lower() in ('tamfi.com', 'www.tamfi.com'):
            raise ValueError('Use a separate disposable demo origin, not the customer site.')
        return urlunsplit(('https', parsed.netloc, '/', '', ''))
    except (TypeError, ValueError) as error:
        raise ValueError(str(error)) from None


if __name__ == '__main__':
    try:
        origin = demo_origin(sys.argv[1])
    except (IndexError, ValueError) as error:
        raise SystemExit(str(error))
    output = Path('build/generated/com/appsvalle/tamfi/demo/BuildConfig.java')
    output.parent.mkdir(parents=True, exist_ok=True)
    output.write_text('package com.appsvalle.tamfi.demo; final class BuildConfig { '
                      'static final String HOME=' + json.dumps(origin) + '; }\n')
