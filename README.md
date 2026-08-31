# Message Screen

Broadcast one short text message to anyone watching. Two pages:

- **`view.php`** — the viewer screen. Shows the current message as large as it can
  without scrolling the page. Auto-refits on resize. Picks up new messages within ~1s.
  Move the mouse to reveal a full-screen button.
- **`editor.php`** — type a message, press **Send to screen** (or Ctrl/⌘+Enter).
  **Clear screen** blanks it. Shows what's currently on screen and a copyable viewer link.

The bare URL (`index.php`) redirects to the viewer.

## Requirements

- PHP 7.2 or newer. No database, no Composer, no build step.
- The `data/` directory must be writable by the web server user.

## Run locally

```sh
cd message-screen
PHP_CLI_SERVER_WORKERS=4 php -S localhost:8000
```

`PHP_CLI_SERVER_WORKERS` matters: `view.php` holds a long-poll request open for up to
20 seconds, and the single-process built-in server would otherwise block every other
request while it waits. Real web servers (Apache/nginx + PHP-FPM) handle this fine.

Then open <http://localhost:8000/editor.php> in one tab and
<http://localhost:8000/view.php> in another.

## Deploy

Copy the folder into your web root. Then make `data/` writable:

```sh
chmod 775 data && chmod 664 data/message.json
# or hand it to the web user, e.g.:
# chown -R www-data:www-data data
```

`data/.htaccess` blocks direct web access to the stored message on Apache. On nginx,
add an equivalent rule, e.g.:

```nginx
location ^~ /data/ { deny all; }
```

## How it works

- `data/message.json` holds `{"text": "...", "rev": N, "updatedAt": <unix>}`.
- `api.php`:
  - `GET api.php` returns the current state.
  - `GET api.php?since=N` blocks up to 20s until `rev > N`, then returns the change
    (long-polling). Clients re-request immediately in a loop.
  - `POST api.php` with `text=...` stores a new message and bumps `rev`.
  - `POST api.php` with `action=clear` stores an empty message.
  - Writes go through `flock` + write-temp-then-`rename` for atomicity.
- Messages are capped at 5000 characters; control characters (except newline/tab) are
  stripped. The viewer renders text with `textContent`, never `innerHTML`.

## Notes

- Anyone who can reach `editor.php` can change the screen — there is no login by design.
  If you need to restrict it, put HTTP basic auth on `editor.php` (and `api.php` for
  `POST`) at the web-server level.
