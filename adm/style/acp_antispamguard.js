/* Anti-Spam Guard — melhorias do ACP (progressivas; os formulários funcionam sem JavaScript). */
(function () {
	'use strict';

	function ready(fn) {
		if (document.readyState !== 'loading') {
			fn();
		} else {
			document.addEventListener('DOMContentLoaded', fn);
		}
	}

	ready(function () {
		var root = document.querySelector('.asga-admin');
		if (!root) {
			return;
		}

		// The panels of the other sub-tabs stay in the form (hidden) so one save keeps
		// every setting. If the browser refuses a value in a hidden panel, show it,
		// otherwise the form would silently not submit.
		root.addEventListener('invalid', function (event) {
			var pane = event.target.closest ? event.target.closest('.asga-pane[hidden]') : null;
			if (pane) {
				pane.hidden = false;
				if (event.target.scrollIntoView) {
					event.target.scrollIntoView({ block: 'center' });
				}
			}
		}, true);
	});
})();


document.addEventListener('DOMContentLoaded', function () {
    function openFold() {
        var target = window.location.hash ? document.getElementById(window.location.hash.slice(1)) : null;
        if (target && target.tagName === 'DETAILS') {
            target.open = true;
        }
    }
    openFold();
    window.addEventListener('hashchange', openFold);

    function getSelectedCount(container) {
        return container.querySelectorAll('.asg-sfs-select:checked').length;
    }

    function updateBulkActions(container) {
        var count = getSelectedCount(container);
        container.querySelectorAll('.asg-sfs-bulk-button').forEach(function (button) {
            button.disabled = count === 0;
        });
        container.querySelectorAll('.asg-sfs-select-all').forEach(function (toggle) {
            var checkboxes = container.querySelectorAll('.asg-sfs-select');
            toggle.checked = checkboxes.length > 0 && count === checkboxes.length;
            toggle.indeterminate = count > 0 && count < checkboxes.length;
        });
    }

    document.querySelectorAll('.asg-sfs-table').forEach(function (table) {
        var container = table.closest('form') || document;
        updateBulkActions(container);
    });

    document.querySelectorAll('.asg-sfs-select-all').forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            var table = toggle.closest('table');
            if (!table) {
                return;
            }
            table.querySelectorAll('.asg-sfs-select').forEach(function (checkbox) {
                checkbox.checked = toggle.checked;
            });
            updateBulkActions(table.closest('form') || document);
        });
    });

    document.querySelectorAll('.asg-sfs-select').forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            updateBulkActions(checkbox.closest('form') || document);
        });
    });

    document.querySelectorAll('.asg-sfs-bulk-button').forEach(function (button) {
        button.addEventListener('click', function (event) {
            var container = button.closest('form') || document;
            var count = getSelectedCount(container);
            if (count === 0) {
                event.preventDefault();
                return false;
            }
            var message = button.getAttribute('data-confirm-template') || '';
            message = message.replace('{count}', count);
            if (message && !confirm(message)) {
                event.preventDefault();
                return false;
            }
            return true;
        });
    });
});
