<script>
(function ($) {
    function syncTaxField() {
        var taxable = document.getElementById('tax_status');
        var taxSelect = document.getElementById('tax_rate_id');
        var hint = document.getElementById('tax_rate_hint');
        if (!taxable || !taxSelect) return;
        var $tax = $(taxSelect);
        var enabled = taxable.checked;
        var taxCol = taxSelect.closest('.js-tax-field') || taxSelect.closest('.col-md-6');
        if (taxCol) taxCol.classList.toggle('is-tax-disabled', !enabled);
        if (!enabled) {
            if ($tax.hasClass('select2-hidden-accessible')) {
                $tax.val(null).trigger('change.select2');
            } else {
                taxSelect.value = '';
            }
        }
        if (hint) hint.textContent = enabled ? 'Select the applicable tax rate.' : 'Enable Taxable to choose a tax rate.';
    }

    function clearFieldError(el) {
        if (!el) return;
        el.classList.remove('is-invalid');
        var $s2 = $(el).next('.select2-container').find('.select2-selection');
        if ($s2.length) $s2.removeClass('is-invalid');
        var err = document.querySelector('.field-error[data-error-for="' + el.id + '"]');
        if (err) {
            err.classList.remove('show');
            err.textContent = '';
        }
    }

    function showFieldError(el, message) {
        if (!el) return;
        el.classList.add('is-invalid');
        var $s2 = $(el).next('.select2-container').find('.select2-selection');
        if ($s2.length) $s2.addClass('is-invalid');
        var err = document.querySelector('.field-error[data-error-for="' + el.id + '"]');
        if (err) {
            err.textContent = message;
            err.classList.add('show');
        }
    }

    function fieldValue(el) {
        if (!el) return '';
        return String(el.value || '').trim();
    }

    function validateProductForm(form) {
        var firstInvalid = null;
        form.querySelectorAll('[data-required="true"]').forEach(function (el) {
            clearFieldError(el);
            var label = el.getAttribute('data-label') || 'This field';
            var val = fieldValue(el);
            if (!val) {
                showFieldError(el, label + ' is required.');
                if (!firstInvalid) firstInvalid = el;
                return;
            }
            if (el.id === 'unit_price' && (isNaN(Number(val)) || Number(val) < 0)) {
                showFieldError(el, 'Enter a valid unit price.');
                if (!firstInvalid) firstInvalid = el;
            }
        });

        var commission = document.getElementById('commission_rate');
        if (commission) {
            clearFieldError(commission);
            var cVal = fieldValue(commission);
            if (cVal !== '' && (isNaN(Number(cVal)) || Number(cVal) < 0 || Number(cVal) > 100)) {
                showFieldError(commission, 'Commission rate must be between 0 and 100.');
                if (!firstInvalid) firstInvalid = commission;
            }
        }

        var taxable = document.getElementById('tax_status');
        var taxSelect = document.getElementById('tax_rate_id');
        if (taxable && taxSelect) {
            clearFieldError(taxSelect);
            if (taxable.checked && !fieldValue(taxSelect)) {
                showFieldError(taxSelect, 'Select a tax rate when Taxable is enabled.');
                if (!firstInvalid) firstInvalid = taxSelect;
            }
        }

        if (firstInvalid) {
            try {
                if ($(firstInvalid).hasClass('select2-hidden-accessible')) {
                    $(firstInvalid).select2('open');
                } else {
                    firstInvalid.focus();
                }
            } catch (e) {
                firstInvalid.focus();
            }
            return false;
        }
        return true;
    }

    $(function () {
        $('#tax_status').on('change', syncTaxField);
        syncTaxField();

        var form = document.getElementById('productForm');
        if (!form) return;

        form.querySelectorAll('input, select, textarea').forEach(function (el) {
            el.addEventListener('input', function () { clearFieldError(el); });
            el.addEventListener('change', function () { clearFieldError(el); });
        });
        $(form).on('select2:select select2:clear', 'select', function () {
            clearFieldError(this);
        });

        form.addEventListener('submit', function (e) {
            if (!validateProductForm(form)) {
                e.preventDefault();
                e.stopPropagation();
            }
        });
    });
})(jQuery);
</script>
