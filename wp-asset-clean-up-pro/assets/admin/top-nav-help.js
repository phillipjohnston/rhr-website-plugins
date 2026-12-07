(function () {
    'use strict';

    var button = document.querySelector('.wpacu-count-help');
    var panel = document.getElementById('wpacu-css-unload-help');

    if (!button || !panel) {
        return;
    }

    // Keep the explanation outside the navigation's overflow and stacking context.
    document.body.appendChild(panel);

    function positionPanel() {
        if (panel.hidden) {
            return;
        }

        var viewportWidth = document.documentElement.clientWidth;
        var viewportHeight = document.documentElement.clientHeight;
        panel.style.maxWidth = Math.max(0, viewportWidth - 24) + 'px';
        panel.style.maxHeight = Math.max(0, viewportHeight - 24) + 'px';

        var anchor = button.getBoundingClientRect();
        var width = panel.offsetWidth;
        var height = panel.offsetHeight;
        var left = Math.max(12, Math.min(anchor.left, viewportWidth - width - 12));
        var top = anchor.bottom + 8;

        if (top + height > viewportHeight - 12) {
            top = anchor.top - height - 8;
        }

        panel.style.left = left + 'px';
        panel.style.top = Math.max(12, Math.min(top, viewportHeight - height - 12)) + 'px';
    }

    function closePanel(restoreFocus) {
        panel.hidden = true;
        button.setAttribute('aria-expanded', 'false');

        if (restoreFocus) {
            button.focus();
        }
    }

    button.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();

        if (!panel.hidden) {
            closePanel(false);
            return;
        }

        panel.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        positionPanel();
    });

    panel.querySelector('.wpacu-count-popover-close').addEventListener('click', function () {
        closePanel(true);
    });

    document.addEventListener('click', function (event) {
        if (!panel.hidden && !panel.contains(event.target) && !button.contains(event.target)) {
            closePanel(false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (!panel.hidden && (event.key === 'Escape' || event.keyCode === 27)) {
            closePanel(true);
        }
    });

    document.addEventListener('focusin', function (event) {
        if (!panel.hidden && !panel.contains(event.target) && event.target !== button) {
            closePanel(false);
        }
    });

    window.addEventListener('resize', positionPanel);
    window.addEventListener('scroll', positionPanel, true);
}());
