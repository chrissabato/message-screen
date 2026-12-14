<?php
header('Content-Type: text/html; charset=utf-8');

$screen = strtolower(trim(isset($_GET['screen']) ? (string) $_GET['screen'] : 'main'));
if ($screen === '' || !preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/', $screen)) {
    $screen = 'main';
}
$screenJson  = json_encode($screen);
$clean       = isset($_GET['clean']);
$titleSuffix = $screen === 'main' ? '' : ' — ' . $screen;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<title>Message Screen<?php echo htmlspecialchars($titleSuffix, ENT_QUOTES, 'UTF-8'); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wght@600;700;800&display=swap">
<style>
    :root {
        --bg: #0B0D10;
        --fg: #F2F0EB;
        --muted: #6B7480;
        --accent: #E8B049;
    }
    * { box-sizing: border-box; }
    html, body {
        margin: 0;
        height: 100%;
        background: transparent;
    }
    body {
        background: var(--bg);
        transition: background-color 140ms ease;
    }
    /* ?clean: see-through when idle, 75% dark behind a message. */
    body.clean { background: transparent; }
    body.clean.has-msg { background: rgba(11, 13, 16, 0.75); }
    body::after {
        content: "";
        position: fixed;
        inset: 0;
        border: 6px solid #39FF14;
        box-shadow: inset 0 0 18px rgba(57, 255, 20, 0.6);
        pointer-events: none;
        opacity: 0;
        transition: opacity 140ms ease;
    }
    body.has-msg::after { opacity: 1; }
    body {
        overflow: hidden;
        color: var(--fg);
        font-family: "Archivo", "Helvetica Neue", Arial, sans-serif;
        -webkit-font-smoothing: antialiased;
        -webkit-tap-highlight-color: transparent;
    }

    #stage {
        position: fixed;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: min(6vmin, 64px);
        text-align: center;
    }

    .msg {
        display: block;
        max-width: 100%;
        max-height: 100%;
        margin: 0;
        font-weight: 800;
        line-height: 1.04;
        letter-spacing: -0.02em;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        overflow: hidden;
        opacity: 1;
        transition: opacity 140ms ease;
        user-select: none;
    }

    .idle {
        color: var(--muted);
        font-size: clamp(14px, 2.4vw, 22px);
        font-weight: 600;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        user-select: none;
    }
    .idle::before {
        content: "";
        display: inline-block;
        width: 9px;
        height: 9px;
        margin-right: 0.9em;
        border-radius: 50%;
        background: var(--accent);
        vertical-align: middle;
        animation: pulse 2.4s ease-in-out infinite;
    }

    .controls-group {
        position: fixed;
        top: 14px;
        right: 14px;
        display: flex;
        align-items: center;
        gap: 10px;
        opacity: 0;
        transition: opacity 200ms ease;
    }
    body.controls .controls-group { opacity: 1; }

    /* ?clean: with no message, show nothing at all. */
    body.clean:not(.has-msg) .idle,
    body.clean:not(.has-msg) .controls-group { visibility: hidden; }

    #screenTag {
        font-family: "Archivo", "Helvetica Neue", Arial, sans-serif;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--muted);
        padding: 6px 10px;
        border: 1px solid #232a33;
        border-radius: 8px;
        background: rgba(20, 24, 30, 0.72);
        user-select: none;
    }

    #fs {
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #232a33;
        border-radius: 9px;
        background: rgba(20, 24, 30, 0.72);
        color: var(--muted);
        cursor: pointer;
    }
    #fs:hover { color: var(--fg); }
    #fs:focus-visible {
        outline: 2px solid var(--accent);
        outline-offset: 2px;
    }

    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.25; }
    }
    @media (prefers-reduced-motion: reduce) {
        .msg { transition: none; }
        .idle::before { animation: none; }
        .controls-group { transition: none; }
    }
</style>
</head>
<body<?php echo $clean ? ' class="clean"' : ''; ?>>
    <div id="stage">
        <p id="msg" class="msg" hidden></p>
        <div id="idle" class="idle">Waiting for a message</div>
    </div>

    <div class="controls-group">
        <span id="screenTag"></span>
        <button id="fs" type="button" aria-label="Toggle full screen" title="Full screen">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M8 3H5a2 2 0 0 0-2 2v3M21 8V5a2 2 0 0 0-2-2h-3M3 16v3a2 2 0 0 0 2 2h3M16 21h3a2 2 0 0 0 2-2v-3"></path>
            </svg>
        </button>
    </div>

    <script src="fit.js"></script>
    <script>
    (function () {
        "use strict";

        var SCREEN = <?php echo $screenJson; ?>;

        var stage = document.getElementById("stage");
        var msgEl = document.getElementById("msg");
        var idleEl = document.getElementById("idle");
        var tagEl = document.getElementById("screenTag");
        var reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

        tagEl.textContent = SCREEN;

        var rev = 0;
        var currentText = null;
        var backoff = 1000;
        var pollInFlight = false;

        var api = function (qs) {
            return "api.php?screen=" + encodeURIComponent(SCREEN) + (qs ? "&" + qs : "");
        };

        function fit() {
            if (msgEl.textContent) {
                MessageFit.fitText(msgEl, stage);
            }
        }

        function render(text) {
            text = text || "";
            if (text === currentText) { return; }
            currentText = text;
            document.body.classList.toggle("has-msg", !!text);

            if (!text) {
                msgEl.hidden = true;
                msgEl.textContent = "";
                idleEl.hidden = false;
                return;
            }

            idleEl.hidden = true;
            msgEl.hidden = false;

            var apply = function () {
                msgEl.textContent = text;
                fit();
                msgEl.style.opacity = "1";
            };

            if (reduceMotion) {
                apply();
            } else {
                msgEl.style.opacity = "0";
                setTimeout(apply, 140);
            }
        }

        var refit = MessageFit.debounce(fit, 120);
        window.addEventListener("resize", refit);
        window.addEventListener("orientationchange", refit);
        if (window.ResizeObserver) {
            new ResizeObserver(refit).observe(stage);
        }
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(fit);
        }

        function scheduleNext(delay) {
            setTimeout(poll, delay);
        }

        function poll() {
            // Keep polling even when the tab is backgrounded (fetch is not
            // suspended for hidden tabs); the guard just prevents overlap.
            if (pollInFlight) { return; }
            pollInFlight = true;
            var ctrl = new AbortController();
            var killer = setTimeout(function () { ctrl.abort(); }, 35000);

            fetch(api("since=" + rev), { signal: ctrl.signal, cache: "no-store" })
                .then(function (r) {
                    if (!r.ok) { throw new Error("http " + r.status); }
                    return r.json();
                })
                .then(function (d) {
                    clearTimeout(killer);
                    pollInFlight = false;
                    if (typeof d.rev === "number") { rev = d.rev; }
                    if (d.changed) { render(d.text); }
                    backoff = 1000;
                    scheduleNext(120);
                })
                .catch(function () {
                    clearTimeout(killer);
                    pollInFlight = false;
                    scheduleNext(backoff);
                    backoff = Math.min(backoff * 2, 15000);
                });
        }

        document.addEventListener("visibilitychange", function () {
            // Hidden tabs get their timers throttled to ~1/min; on return,
            // refit and poll straight away so the screen is current.
            if (!document.hidden) {
                backoff = 1000;
                fit();
                poll();
            }
        });

        // First paint, then start the long-poll loop.
        fetch(api(""), { cache: "no-store" })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                rev = d.rev || 0;
                render(d.text);
            })
            .catch(function () { render(""); })
            .then(function () { poll(); });

        // Full-screen affordance: visible only on recent pointer activity.
        var fsBtn = document.getElementById("fs");
        var hideControls = MessageFit.debounce(function () {
            document.body.classList.remove("controls");
        }, 2400);
        function showControls() {
            document.body.classList.add("controls");
            hideControls();
        }
        window.addEventListener("mousemove", showControls);
        window.addEventListener("touchstart", showControls, { passive: true });
        fsBtn.addEventListener("click", function () {
            if (document.fullscreenElement) {
                if (document.exitFullscreen) { document.exitFullscreen(); }
            } else if (document.documentElement.requestFullscreen) {
                document.documentElement.requestFullscreen();
            }
        });
    })();
    </script>
</body>
</html>
