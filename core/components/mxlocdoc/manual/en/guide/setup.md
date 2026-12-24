---
title: Setup
order: 1
---
# Setup

Install mxLocDoc as a MODX 2 package, then open it from the manager menu.

The package creates a namespace, menu entry, system settings and manager processors. The documentation files themselves remain ordinary Markdown files on disk.

## Updating from older versions

Install the new version **over** the current one; do not remove the old version first.

- `mxlocdoc.docs_path` points to your own folder outside the package: nothing changes.
- Documents were stored inside the package (the default path in older versions): the
  installer moves them to the new folder once, verifies the copies and changes the
  setting. If the move fails, documents stay where they were and the reason is written to
  the MODX log; fix it and install the package again.

## Minimum setup

1. Create a local documentation folder.
2. Add `README.md`.
3. Set `mxlocdoc.docs_path` to that folder.
4. Clear the MODX manager cache.
5. Open mxLocDoc in the manager.

## Default docs path

The installer creates a folder for documents and saves its path to `mxlocdoc.docs_path`:

```text
[[+corePath]]mxlocdoc/<id>/docs/
```

`<id>` is a random name, different on every site. This manual is copied to the new folder:
you may edit or delete it. The folder is outside the package files, so updating or
removing the package does not touch it.

The `[[+corePath]]` placeholder is resolved to the MODX core path at runtime. A plain relative path is also treated as relative to the MODX core folder.

