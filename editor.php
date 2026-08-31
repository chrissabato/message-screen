<?php header('Content-Type: text/html; charset=utf-8'); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Message Screen — Editor</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@600;700&family=Inter:wght@400;500;600&display=swap">
<style>
    :root {
        color-scheme: light dark;
        --bg: #F5F4F1;
        --panel: #FFFFFF;
        --fg: #1A1D21;
        --muted: #6B7280;
        --hairline: #E4E2DC;
        --accent: #B7841F;
        --accent-fg: #FFFFFF;
        --field: #FCFBF9;
        --good: #2F9E44;
        --warn: #E8B049;
        --shadow: 0 1px 2px rgba(20, 22, 26, 0.06), 0 8px 24px rgba(20, 22, 26, 0.06);
    }
    @media (prefers-color-scheme: dark) {
        :root:not([data-theme="light"]) {
            --bg: #0B0D10;
            --panel: #14181D;
            --fg: #F2F0EB;
            --muted: #8A929C;
            --hairline: #232A33;
            --accent: #E8B049;
            --accent-fg: #1A1400;
            --field: #0E1216;
            --good: #4CE07A;
            --warn: #E8B049;
            --shadow: 0 1px 2px rgba(0, 0, 0, 0.4), 0 12px 32px rgba(0, 0, 0, 0.35);
        }
    }

    * { box-sizing: border-box; }
    html, body { margin: 0; }
    body {
        min-height: 100vh;
        background: var(--bg);
        color: var(--fg);
        font-family: "Inter", "Helvetica Neue", Arial, sans-serif;
        -webkit-font-smoothing: antialiased;
        display: flex;
        justify-content: center;
        padding: clamp(20px, 6vw, 72px) 20px;
    }

    .wrap { width: 100%; max-width: 620px; }

    header h1 {
        font-family: "Archivo", "Helvetica Neue", Arial, sans-serif;
        font-weight: 700;
        font-size: clamp(24px, 5vw, 32px);
        letter-spacing: -0.02em;
        margin: 0 0 6px;
        text-wrap: balance;
    }
    header p {
        margin: 0 0 22px;
        color: var(--muted);
        font-size: 15px;
        line-height: 1.5;
    }

    .status {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        color: var(--muted);
        margin-bottom: 14px;
    }
    .dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--muted);
        flex: none;
        transition: background 160ms ease;
    }
    .status[data-state="ok"] .dot { background: var(--good); }
    .status[data-state="retry"] .dot { background: var(--warn); }

    textarea {
        width: 100%;
        min-height: 140px;
        resize: vertical;
        padding: 14px 16px;
        border: 1px solid var(--hairline);
        border-radius: 12px;
        background: var(--field);
        color: var(--fg);
        font: inherit;
        font-size: 16px;
        line-height: 1.5;
    }
    textarea:focus-visible {
        outline: 2px solid var(--accent);
        outline-offset: 1px;
        border-color: transparent;
    }

    .meta {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin: 8px 2px 18px;
        font-size: 12px;
        color: var(--muted);
        font-variant-numeric: tabular-nums;
    }

    .actions { display: flex; gap: 10px; flex-wrap: wrap; }

    .btn {
        font: inherit;
        font-weight: 600;
        font-size: 15px;
        padding: 11px 20px;
        border-radius: 10px;
        border: 1px solid transparent;
        cursor: pointer;
        transition: transform 60ms ease, filter 120ms ease, background 120ms ease;
    }
    .btn:active { transform: translateY(1px); }
    .btn:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
    .btn[disabled] { opacity: 0.55; cursor: default; }

    .btn-primary { background: var(--accent); color: var(--accent-fg); }
    .btn-primary:hover:not([disabled]) { filter: brightness(1.05); }

    .btn-quiet {
        background: transparent;
        color: var(--fg);
        border-color: var(--hairline);
    }
    .btn-quiet:hover:not([disabled]) { background: var(--field); }

    .btn-sm { font-size: 13px; padding: 7px 12px; }

    .onair {
        margin-top: 28px;
        padding-top: 20px;
        border-top: 1px solid var(--hairline);
    }
    .label {
        display: block;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.13em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 10px;
    }
    .preview {
        min-height: 60px;
        max-height: 180px;
        overflow: auto;
        padding: 14px 16px;
        border: 1px solid var(--hairline);
        border-radius: 12px;
        background: var(--panel);
        box-shadow: var(--shadow);
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        font-family: "Archivo", "Helvetica Neue", Arial, sans-serif;
        font-weight: 700;
        font-size: 20px;
        line-height: 1.2;
    }
    .preview .empty {
        font-family: "Inter", sans-serif;
        font-weight: 500;
        font-size: 13px;
        color: var(--muted);
        letter-spacing: 0.04em;
    }

    .viewerlink {
        margin-top: 18px;
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        font-size: 14px;
    }
    .viewerlink a { color: var(--accent); text-decoration: none; font-weight: 600; }
    .viewerlink a:hover { text-decoration: underline; }

    .toast {
        position: fixed;
        left: 50%;
        bottom: 24px;
        transform: translateX(-50%) translateY(8px);
        background: var(--fg);
        color: var(--bg);
        font-size: 13px;
        font-weight: 600;
        padding: 9px 16px;
        border-radius: 999px;
        opacity: 0;
        pointer-events: none;
        transition: opacity 160ms ease, transform 160ms ease;
    }
    .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

    @media (prefers-reduced-motion: reduce) {
        .btn, .toast { transition: none; }
    }
</style>
</head>
<body>
    <main class="wrap">
        <header>
            <h1>Message Screen</h1>
            <p>Type a message and press Send. It fills the viewer screen for everyone watching.</p>
        </header>

        <div class="status" id="status" data-state="idle">
            <span class="dot"></span><span id="statusText">Connecting…</span>
        </div>

        <textarea id="text" placeholder="Type your message…" aria-label="Message text" autofocus></textarea>
        <div class="meta">
            <span id="count">0 characters</span>
            <span id="lastSent"></span>
        </div>

        <div class="actions">
            <button id="send" class="btn btn-primary" type="button">Send to screen</button>
            <button id="clear" class="btn btn-quiet" type="button">Clear screen</button>
        </div>

        <section class="onair">
            <span class="label">On screen now</span>
            <div class="preview" id="preview"><span class="empty">— nothing on screen —</span></div>
            <div class="viewerlink">
                <a id="viewerLink" href="view.php" target="_blank" rel="noopener">Open viewer screen &#8599;</a>
                <button id="copy" class="btn btn-quiet btn-sm" type="button">Copy viewer link</button>
            </div>
        </section>
    </main>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <script>
    (function () {
        "use strict";

        var textEl = document.getElementById("text");
        var countEl = document.getElementById("count");
        var lastSentEl = document.getElementById("lastSent");
        var sendBtn = document.getElementById("send");
        var clearBtn = document.getElementById("clear");
        var previewEl = document.getElementById("preview");
        var statusEl = document.getElementById("status");
        var statusText = document.getElementById("statusText");
        var toastEl = document.getElementById("toast");
        var copyBtn = document.getElementById("copy");
        var viewerLink = document.getElementById("viewerLink");

        var viewerUrl = new URL("view.php", window.location.href).href;
        viewerLink.href = viewerUrl;

        var rev = 0;
        var backoff = 1000;
        var toastTimer = null;

        function setStatus(state, text) {
            statusEl.setAttribute("data-state", state);
            statusText.textContent = text;
        }

        function toast(msg) {
            toastEl.textContent = msg;
            toastEl.classList.add("show");
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () {
                toastEl.classList.remove("show");
            }, 1900);
        }

        function twoDigit(n) { return (n < 10 ? "0" : "") + n; }
        function nowClock() {
            var d = new Date();
            return twoDigit(d.getHours()) + ":" + twoDigit(d.getMinutes()) + ":" + twoDigit(d.getSeconds());
        }

        function updateCount() {
            var len = textEl.value.length;
            countEl.textContent = len + (len === 1 ? " character" : " characters");
        }
        textEl.addEventListener("input", updateCount);
        updateCount();

        function renderPreview(text) {
            if (text) {
                previewEl.textContent = text;
            } else {
                previewEl.innerHTML = '<span class="empty">&mdash; nothing on screen &mdash;</span>';
            }
        }

        function post(body, okMsg) {
            sendBtn.disabled = true;
            clearBtn.disabled = true;
            return fetch("api.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
                body: body
            })
                .then(function (r) {
                    if (!r.ok) { throw new Error("http " + r.status); }
                    return r.json();
                })
                .then(function (d) {
                    if (d.error) { throw new Error(d.error); }
                    rev = d.rev || rev;
                    renderPreview(d.text || "");
                    lastSentEl.textContent = "Last sent " + nowClock();
                    toast(okMsg);
                })
                .catch(function () {
                    toast("Could not reach the server — try again.");
                })
                .then(function () {
                    sendBtn.disabled = false;
                    clearBtn.disabled = false;
                });
        }

        function send() {
            post("text=" + encodeURIComponent(textEl.value), "Sent to screen");
        }
        function clearScreen() {
            post("action=clear", "Screen cleared");
        }

        sendBtn.addEventListener("click", send);
        clearBtn.addEventListener("click", clearScreen);
        textEl.addEventListener("keydown", function (e) {
            if ((e.metaKey || e.ctrlKey) && e.key === "Enter") {
                e.preventDefault();
                send();
            }
        });

        copyBtn.addEventListener("click", function () {
            var done = function () { toast("Viewer link copied"); };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(viewerUrl).then(done, function () {
                    window.prompt("Copy this viewer link:", viewerUrl);
                });
            } else {
                window.prompt("Copy this viewer link:", viewerUrl);
            }
        });

        // Live view of what's currently on screen, via the same long-poll endpoint.
        function poll() {
            var ctrl = new AbortController();
            var killer = setTimeout(function () { ctrl.abort(); }, 35000);
            fetch("api.php?since=" + rev, { signal: ctrl.signal, cache: "no-store" })
                .then(function (r) {
                    if (!r.ok) { throw new Error("http " + r.status); }
                    return r.json();
                })
                .then(function (d) {
                    clearTimeout(killer);
                    setStatus("ok", "Connected");
                    if (typeof d.rev === "number") { rev = d.rev; }
                    if (d.changed) { renderPreview(d.text || ""); }
                    backoff = 1000;
                    setTimeout(poll, 150);
                })
                .catch(function () {
                    clearTimeout(killer);
                    setStatus("retry", "Reconnecting…");
                    setTimeout(poll, backoff);
                    backoff = Math.min(backoff * 2, 15000);
                });
        }

        fetch("api.php", { cache: "no-store" })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                rev = d.rev || 0;
                renderPreview(d.text || "");
                setStatus("ok", "Connected");
            })
            .catch(function () { setStatus("retry", "Reconnecting…"); })
            .then(function () { poll(); });
    })();
    </script>
</body>
</html>
