#!/usr/bin/env python3
"""Verify the tracked source manifest and, optionally, the exact release ZIP."""
import argparse
import hashlib
import json
import re
import stat
import subprocess
import zipfile
from pathlib import Path, PurePosixPath

ROOT = Path(__file__).resolve().parents[1]
THEME = ROOT / 'eclipse'


def check(condition, message):
    if not condition:
        raise SystemExit(message)


def digest(data):
    return hashlib.sha256(data).hexdigest()


def verify_manifest(files, version):
    manifest = json.loads(files['MANIFEST.json'])
    expected = {name: digest(data) for name, data in files.items() if name != 'MANIFEST.json'}
    check(manifest == {'version': version, 'algorithm': 'sha256', 'files': expected}, 'Invalid or out-of-date theme manifest')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--archive', type=Path)
    parser.add_argument('--tag')
    args = parser.parse_args()
    version = re.search(r'^version\s*=\s*"([^"]+)"', (THEME / 'theme.ini').read_text(), re.M)[1]
    commit_files = subprocess.check_output(['git', 'ls-files', '-z', '--', 'eclipse/'], cwd=ROOT).decode().split('\0')
    source = {name.removeprefix('eclipse/'): (ROOT / name).read_bytes() for name in commit_files if name}
    verify_manifest(source, version)
    print('Source manifest verified:', version, len(source) - 1, 'files')
    if args.archive is None:
        check(args.tag is None, 'A tag requires an archive')
        return
    check(args.tag == 'v' + version and re.fullmatch(r'v[0-9]+\.[0-9]+\.[0-9]+', args.tag), 'Invalid stable tag for theme version')
    check(args.archive.name == f'eclipse-{version}.zip', 'Unexpected ZIP name')
    check(args.archive.stat().st_size < 1900000, 'ZIP exceeds release budget')
    files = {}
    with zipfile.ZipFile(args.archive) as archive:
        check(archive.testzip() is None, 'ZIP CRC failed')
        seen = set()
        for item in archive.infolist():
            name = item.filename
            parts = PurePosixPath(name).parts
            check(parts and parts[0] == 'eclipse' and '..' not in parts and '\\' not in name
                  and not stat.S_ISLNK(item.external_attr >> 16) and name not in seen, 'Invalid ZIP member: ' + name)
            seen.add(name)
            if not item.is_dir():
                check(len(parts) > 1, 'Expected one theme root')
                files['/'.join(parts[1:])] = archive.read(item)
    verify_manifest(files, version)
    build = json.loads(files['BUILD.json'])
    sha = build.get('commit', '')
    check(re.fullmatch(r'[0-9a-f]{40}', sha) and subprocess.run(
        ['git', 'merge-base', '--is-ancestor', sha, 'HEAD'], cwd=ROOT).returncode == 0,
        'ZIP source is not an ancestor of the checkout')
    stage = ROOT / '.package-stage' / 'eclipse'
    staged = {p.relative_to(stage).as_posix(): p.read_bytes() for p in stage.rglob('*') if p.is_file()}
    metadata = {'BUILD.json', 'MANIFEST.json'}
    check({k:v for k,v in files.items() if k not in metadata} ==
          {k:v for k,v in staged.items() if k not in metadata},
          'ZIP does not match the staged runtime tree')
    actual = digest(args.archive.read_bytes())
    checksum = args.archive.with_name(args.archive.name + '.sha256').read_text()
    check(checksum == f'{actual}  {args.archive.name}\n', 'ZIP SHA-256 differs from approved sidecar')
    print('Verified exact release ZIP:', actual, 'source', sha)


if __name__ == '__main__':
    main()
