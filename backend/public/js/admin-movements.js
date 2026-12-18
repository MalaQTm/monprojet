(function () {
    'use strict';

    document.querySelectorAll('.tp-movement-form').forEach(function (form) {
        var product = form.querySelector('.tp-movement-product');
        var quantity = form.querySelector('.tp-movement-quantity');
        var filter = form.querySelector('.tp-product-select-search');
        var currentLabel = form.querySelector('.preview-current');
        var nextLabel = form.querySelector('.preview-new');
        var progress = form.querySelector('.tp-stock-progress span');
        var type = form.dataset.movementType;
        var currentStock = null;

        function updatePreview() {
            var selected = product.options[product.selectedIndex];
            currentStock = selected && selected.dataset.stock !== undefined ? Number(selected.dataset.stock) : null;
            if (currentStock === null || Number.isNaN(currentStock)) {
                currentLabel.textContent = '—';
                nextLabel.textContent = '—';
                progress.style.width = '0%';
                return;
            }

            var amount = Number.parseInt(quantity.value, 10);
            var nextStock = Number.isInteger(amount) && amount > 0
                ? (type === 'entree' ? currentStock + amount : currentStock - amount)
                : currentStock;
            currentLabel.textContent = currentStock.toLocaleString();
            nextLabel.textContent = nextStock.toLocaleString();
            nextLabel.classList.toggle('is-invalid', nextStock < 0);

            var threshold = Number(selected.dataset.threshold || 0);
            var scale = Math.max(currentStock, nextStock, threshold, 1);
            progress.style.width = Math.min(100, Math.max(0, nextStock / scale * 100)) + '%';
            progress.classList.toggle('is-low', nextStock <= threshold);
        }

        product.addEventListener('change', updatePreview);
        quantity.addEventListener('input', updatePreview);

        if (filter) {
            filter.addEventListener('input', function () {
                var term = filter.value.trim().toLocaleLowerCase();
                Array.prototype.forEach.call(product.options, function (option, index) {
                    if (index === 0) {
                        option.hidden = false;
                        return;
                    }
                    option.hidden = term !== '' && !option.textContent.toLocaleLowerCase().includes(term);
                });
            });
        }

        form.addEventListener('submit', function (event) {
            var amount = Number.parseInt(quantity.value, 10);
            if (!Number.isInteger(amount) || amount <= 0 || (type === 'sortie' && currentStock !== null && amount > currentStock)) {
                event.preventDefault();
                quantity.setCustomValidity(type === 'sortie' && currentStock !== null && amount > currentStock
                    ? 'La quantité dépasse le stock disponible.'
                    : 'Saisissez une quantité entière strictement positive.');
                quantity.reportValidity();
            }
        });

        quantity.addEventListener('input', function () {
            quantity.setCustomValidity('');
        });
    });
})();
