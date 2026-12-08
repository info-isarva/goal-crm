<script>
(function ($) {
    function clearFieldError(el) {
        if (!el) return;
        el.classList.remove('is-invalid');
        var err = document.querySelector('.field-error[data-error-for="' + el.id + '"]');
        if (err) {
            err.classList.remove('show');
            err.textContent = '';
        }
    }

    function showFieldError(el, message) {
        if (!el) return;
        el.classList.add('is-invalid');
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
            if (!fieldValue(el)) {
                showFieldError(el, label + ' is required.');
                if (!firstInvalid) firstInvalid = el;
            }
        });

        if (firstInvalid) {
            firstInvalid.focus();
            return false;
        }
        return true;
    }

    $(function () {
        var form = document.getElementById('productForm');
        if (!form) return;

        form.querySelectorAll('input, select, textarea').forEach(function (el) {
            el.addEventListener('input', function () { clearFieldError(el); });
            el.addEventListener('change', function () { clearFieldError(el); });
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
