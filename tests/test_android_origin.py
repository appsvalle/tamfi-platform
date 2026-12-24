# SPDX-License-Identifier: Apache-2.0
import importlib.util
from pathlib import Path
import unittest

spec = importlib.util.spec_from_file_location(
    'configure_demo', Path(__file__).resolve().parents[1] / 'android/configure_demo.py')
configuration = importlib.util.module_from_spec(spec)
spec.loader.exec_module(configuration)


class AndroidDemoOrigin(unittest.TestCase):
    def test_reserved_fictional_origin(self):
        self.assertEqual(configuration.demo_origin('https://example.invalid'),
                         'https://example.invalid/')

    def test_explicit_https_port(self):
        self.assertEqual(configuration.demo_origin('https://example.invalid:443/'),
                         'https://example.invalid:443/')

    def test_disposable_subdomain(self):
        self.assertEqual(configuration.demo_origin('https://demo.example.invalid/'),
                         'https://demo.example.invalid/')

    def test_unsafe_origins_rejected(self):
        # Deliberately invented credentials are assembled rather than real data.
        unsafe = ['http://example.invalid/', 'file:///demo',
                  'https://example.invalid:8080/', 'https://example.invalid/path/',
                  'https://example.invalid/?sample=1', 'https://example.invalid/#part',
                  'https://' + 'demo:placeholder@' + 'example.invalid/',
                  'https://', 'not a URL', 'https://example.invalid:bad/']
        for origin in unsafe:
            with self.subTest(origin=origin), self.assertRaises(ValueError):
                configuration.demo_origin(origin)

    def test_customer_origins_rejected(self):
        for host in ['tamfi.com', 'www.tamfi.com', 'TAMFI.COM', 'tamfi.com.',
                     'www.tamfi.com.']:
            with self.subTest(host=host), self.assertRaises(ValueError):
                configuration.demo_origin('https://' + host + '/')


if __name__ == '__main__':
    unittest.main()
