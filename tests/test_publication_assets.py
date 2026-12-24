# SPDX-License-Identifier: GPL-2.0-or-later
import hashlib
import importlib.util
from pathlib import Path
import struct
import tempfile
import unittest
import zlib

module = Path(__file__).resolve().parents[1] / 'tools/check_publication.py'
spec = importlib.util.spec_from_file_location('publication', module)
publication = importlib.util.module_from_spec(spec)
spec.loader.exec_module(publication)


def chunk(kind, data):
    return struct.pack('>I', len(data)) + kind + data + struct.pack('>I', zlib.crc32(kind + data) & 0xffffffff)


def png(metadata=False):
    header = chunk(b'IHDR', struct.pack('>IIBBBBB', 1, 1, 8, 2, 0, 0, 0))
    extra = chunk(b'tEXt', b'Comment\0Synthetic metadata test') if metadata else b''
    return b'\x89PNG\r\n\x1a\n' + header + extra + chunk(b'IDAT', zlib.compress(b'\0\0\0\0')) + chunk(b'IEND', b'')


class PublicationAssets(unittest.TestCase):
    def entry(self, data):
        return {'sha256': hashlib.sha256(data).hexdigest(), 'width': 1, 'height': 1}

    def test_reviewed_png_passes(self):
        data = png()
        self.assertEqual(publication.validate_screenshot(data, self.entry(data)), [])

    def test_changed_pixels_rejected(self):
        data = png()
        self.assertIn('screenshot_hash_mismatch', publication.validate_screenshot(data + b'x', self.entry(data)))

    def test_embedded_metadata_rejected_even_with_matching_hash(self):
        data = png(True)
        self.assertIn('screenshot_metadata_or_unapproved_chunk', publication.validate_screenshot(data, self.entry(data)))

    def test_wrong_dimensions_rejected(self):
        data = png()
        entry = self.entry(data)
        entry['width'] = 2
        self.assertIn('screenshot_dimensions_mismatch', publication.validate_screenshot(data, entry))

    def test_unlisted_image_rejected(self):
        with tempfile.TemporaryDirectory() as tmp:
            (Path(tmp) / 'unreviewed.png').write_bytes(png())
            result = publication.scan(tmp)
            self.assertFalse(result['passed'])
            self.assertEqual(result['findings'][0]['rule'], 'forbidden_path')

    def test_malformed_png_rejected(self):
        data = b'\x89PNG\r\n\x1a\n' + b'bad'
        self.assertIn('malformed_png', publication.validate_screenshot(data, self.entry(data)))


if __name__ == '__main__':
    unittest.main()
