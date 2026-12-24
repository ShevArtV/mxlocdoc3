---
title: Configuration
order: 2
---
# Configuration

mxLocDoc is configured through MODX system settings.

| Setting | Default | Purpose |
|---|---:|---|
| `mxlocdoc.docs_path` | `[[+corePath]]mxlocdoc/<id>/docs/` | Local Markdown documentation root. The installer creates the folder, see "Setup". |
| `mxlocdoc.languages` | `en,ru` | Comma-separated language codes that enable multilingual mode. An empty value means single-language mode. See the "Languages" page. |
| `mxlocdoc.default_file` | `README.md` | File opened for a folder index. |
| `mxlocdoc.nav_file` | `_sidebar.json` | Primary navigation manifest name. |
| `mxlocdoc.search_enabled` | `Yes` | Enables live search. |
| `mxlocdoc.cache_ttl` | `300` | Search index cache lifetime in seconds. |
| `mxlocdoc.max_file_size` | `1048576` | Maximum readable Markdown or asset file size in bytes. |
| `mxlocdoc.max_depth` | `10` | How many levels of nested folders are read. |
| `mxlocdoc.max_files` | `5000` | How many files and menu entries one request processes. |
| `mxlocdoc.max_nesting` | `20` | How many levels of nested quotes and lists are parsed in a document; deeper ones are shown as text. |
| `mxlocdoc.hidden_access` | `No` | Whether documents with `hidden: true` open by a direct link. |
| `mxlocdoc.allowed_asset_extensions` | `jpg,jpeg,png,gif,webp,svg` | Asset extensions allowed through the protected connector. The setting can only narrow the list: `jpg`, `jpeg`, `png`, `gif`, `webp`, `svg`, `pdf`. |

An empty, zero or non-numeric limit means the default value. When there are more
documents than the limits allow, the menu and search show what fits, and a warning
appears above the menu.

## Permission

The section and all its requests require the `mxlocdoc_view` permission. During
installation it is enabled in policies that have both `packages` and `settings`:
Administrator and its copies. For other managers enable it manually in **Settings →
Access Controls → Access Policies** → the policy of the group → `mxlocdoc_view`. The
manager then has to log out and log in again.

The permission lets a user read every document of the section. An image stored next to
a hidden document is also available to a section reader by its exact path.

## Accepted folders

`mxlocdoc.docs_path` does not accept the site root or the whole core folder, the
configuration, cache, package and include folders, or the shared `components` folder. Files and folders
whose name starts with a dot are not read. If the folder is not accepted, the section
shows the reason.

## Path placeholders

Use `[[+corePath]]` for portable paths:

```text
[[+corePath]]components/project-docs/
```

Absolute paths are still resolved for compatibility, but they are not recommended for distributable package configuration.

