/* Seller listing form: switch between a single price and 2–10 choices. */
document.addEventListener('DOMContentLoaded', function () {
    var modes = document.querySelectorAll('input[name="pricing_mode"]');
    var singlePanel = document.querySelector('[data-single-price]');
    var optionPanel = document.querySelector('[data-option-prices]');
    var optionList = document.querySelector('[data-option-list]');
    var template = document.querySelector('[data-option-template]');
    var addButton = document.querySelector('[data-add-option]');

    if (!modes.length || !singlePanel || !optionPanel || !optionList || !template || !addButton) {
        return;
    }

    var nextIndex = optionList.querySelectorAll('[data-option-row]').length;

    function selectedMode() {
        var selected = document.querySelector('input[name="pricing_mode"]:checked');
        return selected ? selected.value : 'single';
    }

    function setInputsEnabled(container, enabled) {
        container.querySelectorAll('input').forEach(function (input) {
            input.disabled = !enabled;
            input.required = enabled;
        });
    }

    function refreshRemoveButtons() {
        var rows = optionList.querySelectorAll('[data-option-row]');
        rows.forEach(function (row) {
            var button = row.querySelector('[data-remove-option]');
            button.disabled = rows.length <= 2;
        });
        addButton.disabled = rows.length >= 10;
    }

    function refreshMode() {
        var usesOptions = selectedMode() === 'options';
        singlePanel.hidden = usesOptions;
        optionPanel.hidden = !usesOptions;
        setInputsEnabled(singlePanel, !usesOptions);
        setInputsEnabled(optionPanel, usesOptions);
        refreshRemoveButtons();
    }

    modes.forEach(function (mode) {
        mode.addEventListener('change', refreshMode);
    });

    addButton.addEventListener('click', function () {
        if (optionList.querySelectorAll('[data-option-row]').length >= 10) {
            return;
        }

        var markup = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
        nextIndex += 1;
        optionList.insertAdjacentHTML('beforeend', markup);
        refreshMode();
        optionList.lastElementChild.querySelector('input').focus();
    });

    optionList.addEventListener('click', function (event) {
        var button = event.target.closest('[data-remove-option]');
        if (!button || optionList.querySelectorAll('[data-option-row]').length <= 2) {
            return;
        }

        button.closest('[data-option-row]').remove();
        refreshRemoveButtons();
    });

    refreshMode();
});
