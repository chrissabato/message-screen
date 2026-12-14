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
        --accent: #177A08;
        --accent-fg: #FFFFFF;
        --field: #FCFBF9;
        --good: #2F9E44;
        --warn: #E8B049;
        --danger: #C0392B;
        --shadow: 0 1px 2px rgba(20, 22, 26, 0.06), 0 8px 24px rgba(20, 22, 26, 0.06);
    }
    @media (prefers-color-scheme: dark) {
        :root:not([data-theme="light"]) {
            --bg: #0B0D10;
            --panel: #14181D;
            --fg: #F2F0EB;
            --muted: #8A929C;
            --hairline: #232A33;
            --accent: #39FF14;
            --accent-fg: #0A1A00;
            --field: #0E1216;
            --good: #4CE07A;
            --warn: #E8B049;
            --danger: #E8705F;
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


    .newscreen-dialog {
        border: 1px solid var(--hairline);
        border-radius: 14px;
        padding: 0;
        width: min(380px, calc(100vw - 32px));
        background: var(--panel);
        color: var(--fg);
        box-shadow: var(--shadow);
    }
    .newscreen-dialog::backdrop { background: rgba(10, 12, 15, 0.5); }
    .dlg-body { padding: 22px; }
    .dlg-body h2 {
        font-family: "Archivo", "Helvetica Neue", Arial, sans-serif;
        font-weight: 700;
        font-size: 18px;
        letter-spacing: -0.01em;
        margin: 0 0 4px;
    }
    .dlg-body p {
        margin: 0 0 16px;
        color: var(--muted);
        font-size: 13px;
        line-height: 1.5;
    }
    .dlg-body input {
        width: 100%;
        font: inherit;
        font-size: 15px;
        padding: 10px 12px;
        border: 1px solid var(--hairline);
        border-radius: 9px;
        background: var(--field);
        color: var(--fg);
    }
    .dlg-body input:focus-visible { outline: 2px solid var(--accent); outline-offset: 1px; }
    .dlg-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 18px; }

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

    .presets { margin-top: 24px; }
    .presets-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 10px;
    }
    .presets-head .label { margin-bottom: 0; }
    .preset-list { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; gap: 8px; }
    .preset-list li {
        display: flex;
        align-items: center;
        max-width: 100%;
        border: 1px solid var(--hairline);
        border-radius: 9px;
        background: var(--panel);
        font-size: 14px;
    }
    .preset-list li:hover { border-color: var(--accent); }
    .p-use {
        font: inherit;
        font-weight: 500;
        background: none;
        border: none;
        color: var(--fg);
        cursor: pointer;
        padding: 8px 4px 8px 12px;
        min-width: 0;
        max-width: 260px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        text-align: left;
    }
    .p-del {
        font: inherit;
        background: none;
        border: none;
        color: var(--muted);
        cursor: pointer;
        padding: 8px 10px 8px 6px;
        line-height: 1;
        flex: none;
    }
    .p-del:hover { color: var(--danger); }
    .p-use:focus-visible, .p-del:focus-visible { outline: 2px solid var(--accent); outline-offset: -2px; border-radius: 8px; }
    .presets-empty { font-size: 13px; color: var(--muted); margin: 0; }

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

    .screens { margin-top: 30px; border-top: 1px solid var(--hairline); }
    .screens > summary {
        list-style: none;
        cursor: pointer;
        user-select: none;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 16px 2px 0;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.13em;
        text-transform: uppercase;
        color: var(--muted);
    }
    .screens > summary::-webkit-details-marker { display: none; }
    .screens > summary::before {
        content: "\25B8";
        font-size: 9px;
        transition: transform 120ms ease;
    }
    .screens[open] > summary::before { transform: rotate(90deg); }
    .screens > summary:hover { color: var(--fg); }
    .screens > summary:focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; border-radius: 4px; }
    .screens > summary .cur {
        margin-left: auto;
        text-transform: none;
        letter-spacing: 0;
        font-size: 13px;
        color: var(--fg);
    }
    .screens-body { padding-top: 14px; }
    .screens-body #addScreenBtn { margin-bottom: 12px; }
    .screens ul { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 6px; }
    .screens li {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 12px;
        border: 1px solid var(--hairline);
        border-radius: 10px;
        background: var(--panel);
        font-size: 14px;
    }
    .screens li.active { border-color: var(--accent); }
    .screens .s-pick {
        font: inherit;
        font-weight: 600;
        background: none;
        border: none;
        color: var(--fg);
        cursor: pointer;
        padding: 0;
        flex: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .screens .s-pick::before {
        content: "";
        width: 14px;
        height: 14px;
        border-radius: 50%;
        border: 2px solid var(--muted);
        box-sizing: border-box;
        flex: none;
        transition: border-color 120ms ease, box-shadow 120ms ease;
    }
    .screens .s-pick:hover { color: var(--accent); }
    .screens .s-pick:hover::before { border-color: var(--accent); }
    .screens .s-pick:focus-visible { outline: 2px solid var(--accent); outline-offset: 3px; border-radius: 4px; }
    .screens li.active .s-pick { color: var(--accent); }
    .screens li.active .s-pick::before {
        border-color: var(--accent);
        background: var(--accent);
        box-shadow: inset 0 0 0 2px var(--panel);
    }
    .screens .s-text {
        flex: 1;
        min-width: 0;
        color: var(--muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .screens .s-text.dim { font-style: italic; opacity: 0.8; }
    .screens .s-view { color: var(--accent); text-decoration: none; font-weight: 600; flex: none; }
    .screens .s-view:hover { text-decoration: underline; }
    .screens .s-del {
        font: inherit;
        background: none;
        border: none;
        color: var(--muted);
        cursor: pointer;
        padding: 2px 4px;
        flex: none;
        line-height: 1;
    }
    .screens .s-del:hover { color: var(--danger); }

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
        .btn, .toast, .dot, .screens > summary::before { transition: none; }
    }
</style>
</head>
<body>
    <main class="wrap">
        <header>
            <h1>Message Screen</h1>
            <p>Type a message and press Send. It fills the screen for everyone watching it.</p>
        </header>

        <div class="status" id="status" data-state="idle">
            <span class="dot"></span><span id="statusText">Connecting&hellip;</span>
        </div>

        <textarea id="text" placeholder="Type your message&hellip;" aria-label="Message text" autofocus></textarea>
        <div class="meta">
            <span id="count">0 characters</span>
            <span id="lastSent"></span>
        </div>

        <div class="actions">
            <button id="send" class="btn btn-primary" type="button">Send to screen</button>
            <button id="clear" class="btn btn-quiet" type="button">Clear screen</button>
        </div>

        <section class="presets" aria-labelledby="presetsLabel">
            <div class="presets-head">
                <span class="label" id="presetsLabel">Presets</span>
                <button id="savePreset" class="btn btn-quiet btn-sm" type="button">Save as preset</button>
            </div>
            <ul class="preset-list" id="presetList"></ul>
            <p class="presets-empty" id="presetsEmpty">No presets yet. Type a message and press &ldquo;Save as preset&rdquo; to keep it handy.</p>
        </section>

        <section class="onair">
            <span class="label">On &ldquo;<span id="onairName">main</span>&rdquo; now</span>
            <div class="preview" id="preview"><span class="empty">&mdash; nothing on screen &mdash;</span></div>
            <div class="viewerlink">
                <a id="viewerLink" href="../view.php" target="_blank" rel="noopener">Open viewer screen &#8599;</a>
                <button id="copy" class="btn btn-quiet btn-sm" type="button">Copy viewer link</button>
            </div>
        </section>

        <details class="screens" id="screensPanel">
            <summary>Screens<span class="cur" id="screensSummaryName">main</span></summary>
            <div class="screens-body">
                <button id="addScreenBtn" class="btn btn-quiet btn-sm" type="button">Add screen&hellip;</button>
                <ul id="screenList"></ul>
            </div>
        </details>
    </main>

    <dialog class="newscreen-dialog" id="newScreenDialog">
        <div class="dlg-body">
            <h2>Add a screen</h2>
            <p>Lowercase letters, numbers, hyphen or underscore. You&rsquo;ll switch to it once it&rsquo;s created.</p>
            <input id="newScreenId" type="text" placeholder="screen-name" autocomplete="off"
                   maxlength="64" pattern="[A-Za-z0-9][A-Za-z0-9_-]{0,63}"
                   aria-label="New screen name">
            <div class="dlg-actions">
                <button id="cancelNewBtn" class="btn btn-quiet btn-sm" type="button">Cancel</button>
                <button id="createScreenBtn" class="btn btn-primary btn-sm" type="button">Create &amp; switch</button>
            </div>
        </div>
    </dialog>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <script>
    (function () {
        "use strict";

        var SCREEN_RE = /^[a-z0-9][a-z0-9_-]{0,63}$/;

        var textEl = document.getElementById("text");
        var countEl = document.getElementById("count");
        var lastSentEl = document.getElementById("lastSent");
        var sendBtn = document.getElementById("send");
        var clearBtn = document.getElementById("clear");
        var previewEl = document.getElementById("preview");
        var onairNameEl = document.getElementById("onairName");
        var statusEl = document.getElementById("status");
        var statusText = document.getElementById("statusText");
        var toastEl = document.getElementById("toast");
        var copyBtn = document.getElementById("copy");
        var viewerLink = document.getElementById("viewerLink");
        var newScreenId = document.getElementById("newScreenId");
        var createScreenBtn = document.getElementById("createScreenBtn");
        var addScreenBtn = document.getElementById("addScreenBtn");
        var cancelNewBtn = document.getElementById("cancelNewBtn");
        var newScreenDialog = document.getElementById("newScreenDialog");
        var screenListEl = document.getElementById("screenList");
        var screensPanel = document.getElementById("screensPanel");
        var screensSummaryName = document.getElementById("screensSummaryName");
        var savePresetBtn = document.getElementById("savePreset");
        var presetListEl = document.getElementById("presetList");
        var presetsEmptyEl = document.getElementById("presetsEmpty");

        function cleanId(raw) {
            var id = String(raw || "").toLowerCase().trim();
            return SCREEN_RE.test(id) ? id : null;
        }

        function initialScreen() {
            var q = new URLSearchParams(window.location.search).get("screen");
            var fromUrl = cleanId(q);
            if (fromUrl) { return fromUrl; }
            try {
                var stored = cleanId(window.localStorage.getItem("ms.screen"));
                if (stored) { return stored; }
            } catch (e) {}
            return "main";
        }

        // A locally-remembered set of screen names, so the picker never loses a
        // screen even if the server's list comes back incomplete.
        function loadKnown() {
            try {
                var arr = JSON.parse(window.localStorage.getItem("ms.screens") || "[]");
                return Array.isArray(arr) ? arr.filter(function (x) { return SCREEN_RE.test(x); }) : [];
            } catch (e) { return []; }
        }
        function rememberScreen(id) {
            if (!SCREEN_RE.test(id)) { return; }
            var k = loadKnown();
            if (k.indexOf(id) === -1) {
                k.push(id);
                try { window.localStorage.setItem("ms.screens", JSON.stringify(k)); } catch (e) {}
            }
        }
        function forgetScreen(id) {
            try {
                window.localStorage.setItem("ms.screens",
                    JSON.stringify(loadKnown().filter(function (x) { return x !== id; })));
            } catch (e) {}
        }

        var currentScreen = initialScreen();
        rememberScreen(currentScreen);
        var rev = 0;
        var backoff = 1000;
        var pollToken = 0;
        var currentPollCtrl = null;
        var toastTimer = null;

        function api(qs) {
            return "api.php?screen=" + encodeURIComponent(currentScreen) + (qs ? "&" + qs : "");
        }
        function viewerUrlFor(screen) {
            var u = new URL("../view.php", window.location.href);
            if (screen && screen !== "main") { u.searchParams.set("screen", screen); }
            return u.href;
        }

        function setStatus(state, text) {
            statusEl.setAttribute("data-state", state);
            statusText.textContent = text;
        }

        function toast(msg) {
            toastEl.textContent = msg;
            toastEl.classList.add("show");
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () { toastEl.classList.remove("show"); }, 1900);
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

        function reflectScreen() {
            onairNameEl.textContent = currentScreen;
            screensSummaryName.textContent = currentScreen;
            viewerLink.href = viewerUrlFor(currentScreen);
            var u = new URL(window.location.href);
            if (currentScreen === "main") { u.searchParams.delete("screen"); }
            else { u.searchParams.set("screen", currentScreen); }
            window.history.replaceState(null, "", u.pathname + u.search);
            try { window.localStorage.setItem("ms.screen", currentScreen); } catch (e) {}
        }

        function switchScreen(id) {
            id = cleanId(id);
            if (!id || id === currentScreen) { return; }
            currentScreen = id;
            rememberScreen(id);
            rev = 0;
            backoff = 1000;
            renderPreview("");
            lastSentEl.textContent = "";
            reflectScreen();
            loadCurrent();
            refreshList();
        }

        function loadCurrent() {
            fetch(api(""), { cache: "no-store" })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (cleanId(d.screen) !== currentScreen) { return; }
                    rev = d.rev || 0;
                    renderPreview(d.text || "");
                    setStatus("ok", "Connected");
                })
                .catch(function () { setStatus("retry", "Reconnecting…"); })
                .then(function () { startPolling(); });
        }

        function startPolling() {
            // Abort the previous screen's long-poll so it stops tying up a
            // server worker for the full 20s hold when you switch screens.
            if (currentPollCtrl) { try { currentPollCtrl.abort(); } catch (e) {} }
            var myToken = ++pollToken;
            (function loop() {
                if (myToken !== pollToken) { return; }
                var screen = currentScreen;
                var ctrl = new AbortController();
                currentPollCtrl = ctrl;
                var killer = setTimeout(function () { ctrl.abort(); }, 35000);
                fetch(api("since=" + rev), { signal: ctrl.signal, cache: "no-store" })
                    .then(function (r) {
                        if (!r.ok) { throw new Error("http " + r.status); }
                        return r.json();
                    })
                    .then(function (d) {
                        clearTimeout(killer);
                        if (myToken !== pollToken || screen !== currentScreen) { return; }
                        setStatus("ok", "Connected");
                        if (typeof d.rev === "number") { rev = d.rev; }
                        if (d.changed) { renderPreview(d.text || ""); }
                        backoff = 1000;
                        setTimeout(loop, 150);
                    })
                    .catch(function () {
                        clearTimeout(killer);
                        if (myToken !== pollToken || screen !== currentScreen) { return; }
                        setStatus("retry", "Reconnecting…");
                        setTimeout(loop, backoff);
                        backoff = Math.min(backoff * 2, 15000);
                    });
            })();
        }

        function post(body, okMsg, onDone) {
            sendBtn.disabled = true;
            clearBtn.disabled = true;
            return fetch("api.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
                body: "screen=" + encodeURIComponent(currentScreen) + "&" + body
            })
                .then(function (r) {
                    if (!r.ok) { throw new Error("http " + r.status); }
                    return r.json();
                })
                .then(function (d) {
                    if (d.error) { throw new Error(d.error); }
                    if (typeof d.rev === "number") { rev = d.rev; }
                    if (typeof d.text === "string") { renderPreview(d.text); }
                    lastSentEl.textContent = "Last sent " + nowClock();
                    if (okMsg) { toast(okMsg); }
                    if (onDone) { onDone(d); }
                })
                .catch(function () {
                    toast("Could not reach the server — try again.");
                })
                .then(function () {
                    sendBtn.disabled = false;
                    clearBtn.disabled = false;
                    refreshList();
                });
        }

        function send() {
            post("text=" + encodeURIComponent(textEl.value), "Sent to “" + currentScreen + "”");
        }
        function clearScreen() {
            post("action=clear", "Cleared “" + currentScreen + "”");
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
            var url = viewerUrlFor(currentScreen);
            var done = function () { toast("Viewer link copied"); };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done, function () {
                    window.prompt("Copy this viewer link:", url);
                });
            } else {
                window.prompt("Copy this viewer link:", url);
            }
        });

        function openNewScreen() {
            newScreenId.value = "";
            if (typeof newScreenDialog.showModal === "function") {
                newScreenDialog.showModal();
            } else {
                newScreenDialog.setAttribute("open", "");
            }
            newScreenId.focus();
        }
        function closeNewScreen() {
            if (typeof newScreenDialog.close === "function") {
                newScreenDialog.close();
            } else {
                newScreenDialog.removeAttribute("open");
            }
        }
        addScreenBtn.addEventListener("click", openNewScreen);
        cancelNewBtn.addEventListener("click", closeNewScreen);
        newScreenDialog.addEventListener("click", function (e) {
            if (e.target === newScreenDialog) { closeNewScreen(); }
        });
        createScreenBtn.addEventListener("click", createScreen);
        newScreenId.addEventListener("keydown", function (e) {
            if (e.key === "Enter") { e.preventDefault(); createScreen(); }
        });

        function createScreen() {
            var id = cleanId(newScreenId.value);
            if (!id) {
                toast("Use a-z, 0-9, hyphen or underscore.");
                return;
            }
            fetch("api.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
                body: "action=create&screen=" + encodeURIComponent(id)
            })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.error) { throw new Error(d.error); }
                    newScreenId.value = "";
                    closeNewScreen();
                    rememberScreen(id);
                    switchScreen(id);
                    toast("Screen “" + id + "” ready");
                })
                .catch(function () { toast("Could not create that screen — is data/screens/ writable?"); });
        }

        function deleteScreen(id) {
            if (id === "main") { return; }
            if (!window.confirm("Delete screen “" + id + "”? Anyone watching it will see it go blank.")) {
                return;
            }
            fetch("api.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
                body: "action=delete&screen=" + encodeURIComponent(id)
            })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d.error) { throw new Error(d.error); }
                    toast("Deleted “" + id + "”");
                    forgetScreen(id);
                    if (currentScreen === id) { switchScreen("main"); }
                    else { refreshList(); }
                })
                .catch(function () { toast("Could not delete that screen."); });
        }

        function rebuildList(screens) {
            screenListEl.innerHTML = "";
            var seen = {};
            screens.forEach(function (s) { seen[s.screen] = true; });
            if (!seen[currentScreen]) {
                screens = screens.concat([{ screen: currentScreen, text: "", rev: 0 }]);
            }
            screens.forEach(function (s) {
                var li = document.createElement("li");
                if (s.screen === currentScreen) { li.className = "active"; }

                var pick = document.createElement("button");
                pick.type = "button";
                pick.className = "s-pick";
                pick.textContent = s.screen;
                pick.addEventListener("click", function () { switchScreen(s.screen); });

                var txt = document.createElement("span");
                txt.className = "s-text";
                var oneLine = (s.text || "").replace(/\s+/g, " ").trim();
                if (oneLine) {
                    txt.textContent = oneLine;
                } else {
                    txt.textContent = "empty";
                    txt.className = "s-text dim";
                }

                var view = document.createElement("a");
                view.className = "s-view";
                view.href = viewerUrlFor(s.screen);
                view.target = "_blank";
                view.rel = "noopener";
                view.textContent = "view ↗";

                li.appendChild(pick);
                li.appendChild(txt);
                li.appendChild(view);

                if (s.screen !== "main") {
                    var del = document.createElement("button");
                    del.type = "button";
                    del.className = "s-del";
                    del.setAttribute("aria-label", "Delete screen " + s.screen);
                    del.textContent = "×";
                    del.addEventListener("click", function () { deleteScreen(s.screen); });
                    li.appendChild(del);
                }

                screenListEl.appendChild(li);
            });
        }

        function mergeKnown(screens) {
            // Start from the server list, then fold in every screen we know
            // about locally (and always main + the current screen) so an
            // incomplete server response can't drop one from the picker.
            var byId = {};
            screens.forEach(function (s) { byId[s.screen] = s; });
            loadKnown().concat(["main", currentScreen]).forEach(function (id) {
                if (SCREEN_RE.test(id) && !byId[id]) {
                    byId[id] = { screen: id, text: "", rev: 0 };
                }
            });
            return Object.keys(byId).sort().map(function (k) { return byId[k]; });
        }

        function refreshList() {
            return fetch("api.php?list=1", { cache: "no-store" })
                .then(function (r) { return r.json(); })
                .then(function (d) { return (d && d.screens) || []; })
                .catch(function () { return []; })
                .then(function (screens) {
                    screens.forEach(function (s) { rememberScreen(s.screen); });
                    screens = mergeKnown(screens);
                    rebuildList(screens);
                    screens.forEach(function (s) {
                        if (s.screen === currentScreen && typeof s.text === "string" && s.text && previewEl.textContent === "") {
                            renderPreview(s.text);
                        }
                    });
                });
        }

        // Presets: saved messages shared by every screen. Clicking one puts it
        // in the message box, ready to send.
        function renderPresets(presets) {
            presetListEl.innerHTML = "";
            presetsEmptyEl.hidden = presets.length > 0;
            presets.forEach(function (p) {
                var li = document.createElement("li");

                var use = document.createElement("button");
                use.type = "button";
                use.className = "p-use";
                use.textContent = p.text.replace(/\s+/g, " ").trim();
                use.title = p.text;
                use.addEventListener("click", function () {
                    textEl.value = p.text;
                    updateCount();
                    textEl.focus();
                });

                var del = document.createElement("button");
                del.type = "button";
                del.className = "p-del";
                del.textContent = "×";
                del.setAttribute("aria-label", "Delete preset");
                del.addEventListener("click", function () { deletePreset(p); });

                li.appendChild(use);
                li.appendChild(del);
                presetListEl.appendChild(li);
            });
        }

        function presetPost(body) {
            return fetch("api.php", {
                method: "POST",
                headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
                body: body
            })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d || d.error) { throw new Error((d && d.error) || "error"); }
                    renderPresets(d.presets || []);
                    return d;
                });
        }

        function loadPresets() {
            return fetch("api.php?presets=1", { cache: "no-store" })
                .then(function (r) { return r.json(); })
                .then(function (d) { renderPresets((d && d.presets) || []); })
                .catch(function () {});
        }

        function savePreset() {
            var text = textEl.value;
            if (!text.trim()) {
                toast("Type a message first.");
                textEl.focus();
                return;
            }
            presetPost("action=preset_save&text=" + encodeURIComponent(text))
                .then(function () { toast("Saved as preset"); })
                .catch(function (e) {
                    toast(e.message === "too_many_presets"
                        ? "Too many presets — delete one first."
                        : "Could not save the preset.");
                });
        }

        function deletePreset(p) {
            var oneLine = p.text.replace(/\s+/g, " ").trim();
            if (oneLine.length > 60) { oneLine = oneLine.slice(0, 57) + "…"; }
            if (!window.confirm("Delete preset “" + oneLine + "”?")) { return; }
            presetPost("action=preset_delete&id=" + encodeURIComponent(p.id))
                .then(function () { toast("Preset deleted"); })
                .catch(function () { toast("Could not delete the preset."); });
        }

        savePresetBtn.addEventListener("click", savePreset);

        // The screens panel stays collapsed by default; remember if it's opened.
        try {
            if (window.localStorage.getItem("ms.screensOpen") === "1") { screensPanel.open = true; }
        } catch (e) {}
        screensPanel.addEventListener("toggle", function () {
            try {
                window.localStorage.setItem("ms.screensOpen", screensPanel.open ? "1" : "0");
            } catch (e) {}
        });

        // Boot.
        reflectScreen();
        refreshList().then(loadCurrent);
        loadPresets();
        setInterval(refreshList, 6000);
        setInterval(loadPresets, 15000);
    })();
    </script>
</body>
</html>
