(function () {
    'use strict';

    var modalElement = document.getElementById('orderModal');
    var linesBody = document.getElementById('orderLines');
    var template = document.getElementById('orderLineTemplate');
    var supplierSelect = document.getElementById('orderSupplier');
    var totalOutput = document.getElementById('orderTotal');
    var addButton = document.getElementById('addOrderLine');
    if (!modalElement || !linesBody || !template) {
        return;
    }

    var money = new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    var format = function (value) { return money.format(value) + ' MAD'; };

    function recalc() {
        var total = 0;
        linesBody.querySelectorAll('.tp-order-line').forEach(function (row) {
            var qty = parseInt(row.querySelector('.tp-line-qty').value, 10) || 0;
            var price = parseFloat(row.querySelector('.tp-line-price').value) || 0;
            var subtotal = Math.max(0, qty) * Math.max(0, price);
            row.querySelector('.tp-line-subtotal').textContent = format(subtotal);
            total += subtotal;
        });
        totalOutput.textContent = format(total);
        totalOutput.classList.remove('is-bumped');
        void totalOutput.offsetWidth; // relance l'animation
        totalOutput.classList.add('is-bumped');
    }

    // Les produits du fournisseur choisi passent en tête de liste
    function sortProducts(select) {
        var supplier = supplierSelect.value;
        var options = Array.prototype.slice.call(select.options, 1);
        options.sort(function (a, b) {
            var aMatch = supplier !== '' && a.dataset.supplier === supplier ? 0 : 1;
            var bMatch = supplier !== '' && b.dataset.supplier === supplier ? 0 : 1;
            return aMatch - bMatch || a.text.localeCompare(b.text, 'fr');
        });
        options.forEach(function (option) { select.appendChild(option); });
    }

    function addLine(productId) {
        var row = template.content.firstElementChild.cloneNode(true);
        var select = row.querySelector('.tp-line-product');
        sortProducts(select);
        if (productId) {
            select.value = String(productId);
            var option = select.selectedOptions[0];
            if (option && option.dataset.price) {
                row.querySelector('.tp-line-price').value = option.dataset.price;
            }
        }
        linesBody.appendChild(row);
        recalc();
        return row;
    }

    linesBody.addEventListener('change', function (event) {
        if (event.target.classList.contains('tp-line-product')) {
            var option = event.target.selectedOptions[0];
            var priceInput = event.target.closest('tr').querySelector('.tp-line-price');
            // Prix d'achat du produit proposé par défaut
            if (option && option.dataset.price) {
                priceInput.value = option.dataset.price;
            }
        }
        recalc();
    });
    linesBody.addEventListener('input', recalc);
    linesBody.addEventListener('click', function (event) {
        var remove = event.target.closest('.tp-line-remove');
        if (!remove) {
            return;
        }
        if (linesBody.querySelectorAll('.tp-order-line').length > 1) {
            remove.closest('tr').remove();
        } else {
            var row = remove.closest('tr');
            row.querySelector('.tp-line-product').value = '';
            row.querySelector('.tp-line-qty').value = 1;
            row.querySelector('.tp-line-price').value = 0;
        }
        recalc();
    });

    if (addButton) {
        addButton.addEventListener('click', function () {
            addLine().querySelector('.tp-line-product').focus();
        });
    }
    supplierSelect.addEventListener('change', function () {
        linesBody.querySelectorAll('.tp-line-product').forEach(sortProducts);
    });

    // Pré-remplissage (bouton « Commander » d'une alerte)
    var prefillSupplier = modalElement.dataset.prefillSupplier;
    if (prefillSupplier && prefillSupplier !== '0') {
        supplierSelect.value = prefillSupplier;
    }
    var prefillProduct = parseInt(modalElement.dataset.prefillProduct, 10) || 0;
    addLine(prefillProduct || null);

    if (modalElement.dataset.open === '1') {
        var open = function () {
            if (window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
            }
        };
        if (document.readyState === 'complete') { open(); } else { window.addEventListener('load', open); }
    }
})();
