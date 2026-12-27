document.querySelectorAll('[data-volunteer-chapter]').forEach((picker) => {
    const select = picker.querySelector('[data-chapter-select]');
    const otherAssembly = picker.querySelector('[data-other-assembly]');
    const assemblyName = otherAssembly.querySelector('input');

    const updateAssemblyField = () => {
        const isOther = select.value === 'other';
        otherAssembly.hidden = !isOther;
        assemblyName.disabled = !isOther;
        assemblyName.required = isOther;
    };

    select.addEventListener('change', updateAssemblyField);
    updateAssemblyField();

    if (window.jQuery?.fn.select2) {
        const $select = window.jQuery(select);
        $select.select2({
            width: '100%',
            placeholder: 'Search chapters',
            minimumResultsForSearch: 0,
            dropdownParent: window.jQuery(picker),
        });
        $select.on('change', updateAssemblyField);

        const selection = picker.querySelector('.select2-selection');
        selection.setAttribute('aria-labelledby', select.id + '-label ' + selection.getAttribute('aria-labelledby'));
        selection.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
        if (select.getAttribute('aria-invalid') === 'true') {
            selection.setAttribute('aria-invalid', 'true');
        }
    }
});
