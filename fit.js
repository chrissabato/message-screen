/* Auto-fit text: scale an element's font-size so its content fills a
 * container without overflowing it in either direction. Shared by the
 * viewer screen and the editor preview. No dependencies. */
(function (global) {
    'use strict';

    function fitText(el, container, opts) {
        opts = opts || {};
        var min = opts.min || 8;
        var passes = opts.passes || 16;
        var maxRatio = opts.maxRatio || 0.9;

        var cs = global.getComputedStyle(container);
        var padX = (parseFloat(cs.paddingLeft) || 0) + (parseFloat(cs.paddingRight) || 0);
        var padY = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
        var availW = Math.max(1, container.clientWidth - padX);
        var availH = Math.max(1, container.clientHeight - padY);

        if (!el.textContent) {
            el.style.fontSize = min + 'px';
            return min;
        }

        // scrollWidth / scrollHeight are integers while the available box is
        // fractional; allow ~1px of rounding slack so a wrapped line that is
        // really flush with the edge still counts as fitting.
        var slack = 1;
        var max = Math.max(min + 1, Math.floor(availH * maxRatio));
        var lo = min, hi = max, best = min;
        for (var i = 0; i < passes; i++) {
            var mid = (lo + hi) / 2;
            el.style.fontSize = mid + 'px';
            var fits = el.scrollWidth <= availW + slack &&
                       el.scrollHeight <= availH + slack;
            if (fits) {
                best = mid;
                lo = mid;
            } else {
                hi = mid;
            }
        }
        best = Math.max(min, Math.floor(best));
        el.style.fontSize = best + 'px';
        return best;
    }

    function debounce(fn, wait) {
        var t;
        return function () {
            var ctx = this, args = arguments;
            clearTimeout(t);
            t = setTimeout(function () { fn.apply(ctx, args); }, wait);
        };
    }

    global.MessageFit = { fitText: fitText, debounce: debounce };
})(window);
