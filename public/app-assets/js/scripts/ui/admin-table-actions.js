(function () {
    'use strict';

    function standardize(button) {
        if (button.dataset.tableActionReady || button.matches('.dropdown-toggle, .dropdown-item, [data-toggle="dropdown"]')) return;
        var label = button.getAttribute('aria-label') || button.getAttribute('data-original-title') || button.title || button.textContent.trim() || 'View details';
        var icon = button.querySelector('i, svg');
        if (!icon) {
            icon = document.createElement('i');
            var icons = [
                [/delete|remove|trash/i, 'fa-trash-o'],
                [/edit|update/i, 'fa-pencil'],
                [/download|export/i, 'fa-download'],
                [/restore|undo/i, 'fa-undo'],
                [/archive/i, 'fa-archive'],
                [/print/i, 'fa-print'],
                [/approve|confirm/i, 'fa-check'],
                [/reject|cancel/i, 'fa-times'],
                [/send|email/i, 'fa-envelope-o'],
                [/statistic|report/i, 'fa-bar-chart'],
                [/field|setting/i, 'fa-cog']
            ];
            var match = icons.find(function (item) { return item[0].test(label); });
            icon.className = 'fa ' + (match ? match[1] : 'fa-eye');
            button.appendChild(icon);
        }
        if (icon.parentElement !== button) button.appendChild(icon);
        icon.setAttribute('aria-hidden', 'true');
        button.setAttribute('aria-label', label);
        if (!button.title && !button.hasAttribute('data-original-title')) button.title = label;
        button.classList.add('admin-table-action');
        if (/delete|remove|trash/i.test(label)) button.classList.add('admin-table-action-danger');
        button.dataset.tableActionReady = 'true';
    }

    function refresh() {
        document.querySelectorAll('.app-content table').forEach(function (table) {
            var headers = table.querySelectorAll('thead tr:first-child th');
            headers.forEach(function (header, index) {
                if (!/^(actions?|manage|operations?)$/i.test(header.textContent.trim())) return;
                table.querySelectorAll('tbody > tr').forEach(function (row) {
                    var cell = row.cells[index];
                    if (!cell) return;
                    cell.classList.add('admin-table-actions');
                    cell.querySelectorAll('a, button').forEach(standardize);
                });
            });
            table.querySelectorAll('a.actions, button.actions').forEach(standardize);
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        refresh();
        if (window.jQuery) window.jQuery(document).on('draw.dt responsive-display.dt', refresh);
        var content = document.querySelector('.app-content');
        if (content) {
            var queued = false;
            new MutationObserver(function () {
                if (queued) return;
                queued = true;
                requestAnimationFrame(function () { queued = false; refresh(); });
            }).observe(content, {childList: true, subtree: true});
        }
    });
})();
