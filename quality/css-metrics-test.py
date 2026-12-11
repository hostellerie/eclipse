#!/usr/bin/env python3
"""Regression: a moved declaration must not reduce the recursive count."""
import tempfile
import unittest
from pathlib import Path
from css_metrics import collect

class MetricsTest(unittest.TestCase):
    def test_recursive_and_historical_counts(self):
        with tempfile.TemporaryDirectory() as temp:
            root = Path(temp)
            (root / "css/admin").mkdir(parents=True)
            (root / "forum").mkdir()
            public = root / "css/v3.css"
            admin = root / "css/admin/legacy.css"
            public.write_bytes(b"a{color:red!important}b{margin:0!important}")
            admin.write_bytes(b"")
            (root / "forum/blocks.css").write_bytes(b"p{display:block!important}")
            first = collect(root)
            self.assertEqual(first["recursive"]["important"], 3)
            self.assertEqual(first["historical_direct_css"]["important"], 2)
            public.write_bytes(b"a{color:red!important}")
            admin.write_bytes(b"b{margin:0!important}")
            second = collect(root)
            self.assertEqual(second["recursive"], first["recursive"])
            self.assertEqual(second["historical_direct_css"]["important"], 1)
            self.assertEqual(second["categories"]["conditional"]["important"], 1)
            admin.write_bytes(b"b{margin:0}")
            self.assertEqual(collect(root)["recursive"]["important"], 2)

if __name__ == "__main__":
    unittest.main()
