const bulkForm = document.getElementById('enquiries-bulk-form');

if (bulkForm) {
    const selectAll = document.querySelector('[data-enquiries-select-all]');
    const checkboxes = Array.from(document.querySelectorAll('input[name="ids[]"][form="enquiries-bulk-form"]'));
    const action = bulkForm.elements.action;
    const applyButton = bulkForm.querySelector('button[type="submit"]');
    const count = bulkForm.querySelector('[data-bulk-count]');

    const updateSelection = () => {
        const selected = checkboxes.filter((checkbox) => checkbox.checked).length;
        selectAll.checked = selected === checkboxes.length;
        selectAll.indeterminate = selected > 0 && selected < checkboxes.length;
        applyButton.disabled = selected === 0 || action.value === '';
        count.textContent = selected > 0 ? selected + ' selected' : '';

        return selected;
    };

    selectAll.addEventListener('change', () => {
        checkboxes.forEach((checkbox) => {
            checkbox.checked = selectAll.checked;
        });
        updateSelection();
    });
    checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));
    action.addEventListener('change', updateSelection);

    bulkForm.addEventListener('submit', (event) => {
        const selected = updateSelection();
        if (!selected || action.value !== 'delete' ||
            !window.confirm('Delete ' + selected + (selected === 1 ? ' selected entry?' : ' selected entries?') + ' This cannot be undone.')) {
            event.preventDefault();
        }
    });

    updateSelection();
}
