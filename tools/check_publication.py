#!/usr/bin/env python3
# SPDX-License-Identifier: GPL-2.0-or-later
"""Check exact indexed source and explicitly reviewed fictional-demo screenshots."""
from pathlib import Path
import hashlib
import json
import re
import struct
import subprocess
import sys
import zlib

APPROVED_SCREENSHOTS = {
    'docs/screenshots/homepage-desktop.png',
    'docs/screenshots/directory-desktop.png',
    'docs/screenshots/directory-mobile.png',
    'docs/screenshots/bulk-preview-desktop.png',
    'docs/screenshots/android-homepage.png',
    'docs/screenshots/android-directory.png',
    'docs/screenshots/android-signin-help.png',
}
BAD_EXTENSIONS = {'.sql', '.csv', '.xlsx', '.docx', '.pdf', '.zip', '.apk', '.aab',
                  '.idsig', '.jks', '.keystore', '.pem', '.key', '.p12', '.pfx',
                  '.png', '.jpg', '.jpeg', '.webp'}
PATTERNS = {
    'private_key': r'-----BEGIN (?:RSA |EC |OPENSSH |DSA )?PRIVATE KEY-----',
    'github_token': r'\b(?:gh[pousr]_[A-Za-z0-9]{20,}|github_pat_[A-Za-z0-9_]{20,})',
    'google_secret': r'GOCSPX-[A-Za-z0-9_-]{10,}',
    'aws_key': r'\bAKIA[A-Z0-9]{16}\b',
    'credential_url': r'https?://[^\s/]+:[^\s/]+@',
    'personal_phone': r'\+(?:254|255)(?:[\s-]*\d){9}\b',
    'real_mailbox': r'[A-Za-z0-9_.+-]+@(?!example\.invalid\b)[A-Za-z0-9_.-]+\.[A-Za-z]{2,}',
    'host_home': r'/Users/[A-Za-z0-9_.-]+/',
    'dump_header': r'MySQL[ ]dump|phpMyAdmin[ ]SQL[ ]Dump',
}


def validate_screenshot(data, entry):
    """Reject changed pixels, embedded metadata, malformed PNGs and oversized assets.

    This complements a human visual review; it cannot infer whether pixels are private.
    """
    if hashlib.sha256(data).hexdigest() != entry.get('sha256'):
        return ['screenshot_hash_mismatch']
    if len(data) > 2 * 1024 * 1024 or not data.startswith(b'\x89PNG\r\n\x1a\n'):
        return ['invalid_screenshot_file']
    offset, kinds, dimensions = 8, [], None
    while offset < len(data):
        if offset + 12 > len(data):
            return ['malformed_png']
        length = struct.unpack('>I', data[offset:offset + 4])[0]
        end = offset + 12 + length
        if end > len(data):
            return ['malformed_png']
        kind = data[offset + 4:offset + 8]
        payload = data[offset + 8:offset + 8 + length]
        crc = struct.unpack('>I', data[end - 4:end])[0]
        if zlib.crc32(kind + payload) & 0xffffffff != crc:
            return ['png_crc_mismatch']
        if kind not in {b'IHDR', b'IDAT', b'IEND'}:
            return ['screenshot_metadata_or_unapproved_chunk']
        if kind == b'IHDR':
            if kinds or length != 13:
                return ['malformed_png']
            dimensions = struct.unpack('>II', payload[:8])
        kinds.append(kind)
        offset = end
    if not dimensions or kinds[-1:] != [b'IEND'] or b'IDAT' not in kinds:
        return ['malformed_png']
    if dimensions != (entry.get('width'), entry.get('height')):
        return ['screenshot_dimensions_mismatch']
    if not all(0 < value <= 2000 for value in dimensions):
        return ['screenshot_dimensions_out_of_bounds']
    return []


def scan(root):
    root = Path(root)
    indexed = (root / '.git').exists()
    paths = (subprocess.check_output(['git', 'ls-files'], cwd=root, text=True).splitlines()
             if indexed else [str(p.relative_to(root)) for p in root.rglob('*')
                              if p.is_file() and not any(part in {'build', 'dist', '.git', '__pycache__'}
                                                        for part in p.relative_to(root).parts)])

    def read(rel):
        return (subprocess.check_output(['git', 'show', ':' + rel], cwd=root)
                if indexed else (root / rel).read_bytes())

    errors, images = [], {}
    manifest_path = 'docs/screenshots/manifest.json'
    if manifest_path in paths:
        try:
            manifest = json.loads(read(manifest_path))
            if manifest.get('scope') != 'fictional-local-demo' or manifest.get('visually_reviewed') is not True:
                raise ValueError('Missing explicit fictional-data visual review')
            for item in manifest['screenshots']:
                rel = item['path']
                if rel not in APPROVED_SCREENSHOTS or rel in images or rel not in paths:
                    raise ValueError('Unknown, duplicate or absent screenshot')
                if item.get('licence') != 'GPL-2.0-or-later':
                    raise ValueError('Screenshot licence missing')
                images[rel] = item
        except (KeyError, ValueError, TypeError):
            errors.append({'file': manifest_path, 'rule': 'invalid_screenshot_manifest'})

    for rel in paths:
        p = root / rel
        data = read(rel)
        if rel in images:
            errors.extend({'file': rel, 'rule': rule} for rule in validate_screenshot(data, images[rel]))
            continue
        if (p.is_symlink() or p.suffix.lower() in BAD_EXTENSIONS
                or any(part.lower() in {'uploads', 'backups', 'private-qa', '.private-signing'}
                       for part in Path(rel).parts)
                or p.name in {'wp-config.php', '.env'}):
            errors.append({'file': rel, 'rule': 'forbidden_path'})
            continue
        if b'\0' in data:
            errors.append({'file': rel, 'rule': 'binary'})
            continue
        try:
            text = data.decode('utf8')
        except UnicodeDecodeError:
            errors.append({'file': rel, 'rule': 'non_utf8_source'})
            continue
        for rule, pattern in PATTERNS.items():
            if re.search(pattern, text):
                errors.append({'file': rel, 'rule': rule})
    return {'files_checked': len(paths), 'reviewed_screenshots': len(images),
            'passed': not errors, 'findings': errors}


if __name__ == '__main__':
    result = scan(Path(__file__).resolve().parents[1])
    print(json.dumps(result, indent=2))
    sys.exit(not result['passed'])
