#!/usr/bin/env python3
"""Refresh core/components/mxlocdoc/install/shipped.php: sha256 of every committed version of the manual.

The list only grows. Run from any directory after committing changes of the manual.
"""
import hashlib
import os
import re
import subprocess

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
TARGET = os.path.join(ROOT, 'core/components/mxlocdoc/install/shipped.php')
PLACES = ('core/components/mxlocdoc/docs/', 'core/components/mxlocdoc/manual/')


def git(*arguments):
    return subprocess.run(('git', '-C', ROOT) + arguments, capture_output=True, check=True).stdout


with open(TARGET, encoding='utf-8') as file:
    text = file.read()
hashes = set(re.findall(r"'([0-9a-f]{64})'", text))
for commit in git('log', '--format=%H', '--', *PLACES).decode().split():
    for path in git('ls-tree', '-r', '-z', '--name-only', commit, *PLACES).decode().split('\0'):
        if path and not path.endswith('.txt'):
            hashes.add(hashlib.sha256(git('show', commit + ':' + path)).hexdigest())

body = ''.join("    '%s',\n" % value for value in sorted(hashes))
with open(TARGET, 'w', encoding='utf-8') as file:
    file.write(text[:text.index('return array(')] + 'return array(\n' + body + ');\n')
print(len(hashes))
