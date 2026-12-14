# Message Screen

Broadcast short text messages to anyone watching, across one or many **screens**.

- **`view.php`** — a viewer screen. Shows that screen's current message as large as it
  fits without scrolling the page; refits on resize; picks up new messages within ~1s.
  Move the mouse to reveal the screen name and a full-screen button.
  `view.php?screen=<name>` watches a specific screen; plain `view.php` watches `main`.
- **`admin/`** — the editor. Pick a screen from the dropdown (or **New…** to make one), type a
  message, press **Send to screen** (or Ctrl/⌘+Enter). **Clear screen** blanks it.
  Shows what's on the selected screen now, a list of all screens with their current
  message, and a copyable viewer link per screen. `×` deletes a screen (`main` stays).
  **Save as preset** keeps the typed message in the Presets list (shared by every
  screen and every editor); click a preset to put it back in the message box.

The bare URL (`index.php`) redirects to the viewer; `index.php?screen=<name>` too.

## Screens

A screen is just a name (`a–z`, `0–9`, `-`, `_`, up to 64 chars), stored as one file:
`data/screens/<name>.json`. `main` always exists. A screen is created the moment you
send to it (or hit **New…**), and each screen is completely independent — sending to or
clearing `lobby` never touches `stage`.

## Requirements

- PHP 7.2 or newer. No database, no Composer, no build step.
- The `data/screens/` directory must be writable by the web server user.

## Run locally

```sh
cd message-screen
PHP_CLI_SERVER_WORKERS=4 php -S localhost:8000
```

`PHP_CLI_SERVER_WORKERS` matters: `view.php` holds a long-poll request open for up to
20 seconds, and the single-process built-in server would otherwise block every other
request while it waits. Real web servers (Apache/nginx + PHP-FPM) handle this fine.

Then open <http://localhost:8000/admin/> and, in other tabs,
<http://localhost:8000/view.php> and <http://localhost:8000/view.php?screen=stage>.

## Deploy

Copy the folder into your web root, then make the data directory writable:

```sh
mkdir -p data/screens && chmod -R 775 data
# or hand it to the web user, e.g.:
# chown -R www-data:www-data data
```

`data/.htaccess` blocks direct web access to the stored messages on Apache. On nginx,
add an equivalent rule:

```nginx
location ^~ /data/ { deny all; }
```

## How it works

- Each screen's state lives in `data/screens/<name>.json`:
  `{"screen": "...", "text": "...", "rev": N, "updatedAt": <unix>}`.
- `admin/api.php` (the full API; the public `api.php` only allows the two
  single-screen GETs below):
  - `GET api.php?list=1` — every screen and its current message.
  - `GET api.php?screen=<name>` — that screen's state.
  - `GET api.php?screen=<name>&since=N` — blocks up to 20s until `rev` changes
    (message sent, or screen deleted/reset), then returns the change. Clients
    re-request immediately in a loop (long-polling).
  - `POST api.php` with `screen=<name>&text=...` — store a message, bump `rev`.
  - `POST api.php` with `screen=<name>&action=clear` — store an empty message.
  - `POST api.php` with `screen=<name>&action=create` — make the screen if missing.
  - `POST api.php` with `screen=<name>&action=delete` — remove it (`main` refused).
  - `GET api.php?presets=1` — saved presets, stored in `data/presets.json`.
  - `POST api.php` with `action=preset_save&text=...` / `action=preset_delete&id=...`.
  - Writes go through `flock` + write-temp-then-`rename` for atomicity.
- Messages are capped at 5000 characters; control characters (except newline/tab) are
  stripped. The viewer renders text with `textContent`, never `innerHTML`.

## Notes

- The viewer is public; the editor and every write live under `admin/`. Protect that
  one folder at the web-server level (for example an `admin/.htaccess` with your
  login rules). The top-level `api.php` only answers read requests for a single
  screen; writes, the screen list and presets go through `admin/api.php`.
  `editor.php` just redirects to `admin/` for old bookmarks.
