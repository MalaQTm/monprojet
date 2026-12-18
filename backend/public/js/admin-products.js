(function () {
    'use strict';

    var table = document.getElementById('productsTable');
    if (table) {
        var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr'));
        var search = document.querySelector('#productFilterForm input[name="q"]');
        if (search) {
            search.addEventListener('input', function () {
                var term = search.value.trim().toLocaleLowerCase();
                rows.forEach(function (row) {
                    row.hidden = term !== '' && !row.textContent.toLocaleLowerCase().includes(term);
                });
            });
        }

        table.querySelectorAll('thead [data-sort]').forEach(function (button) {
            button.addEventListener('click', function () {
                var column = Number(button.dataset.sort);
                var ascending = button.dataset.direction !== 'asc';
                button.dataset.direction = ascending ? 'asc' : 'desc';
                var body = table.querySelector('tbody');
                var sortableRows = Array.prototype.slice.call(body.querySelectorAll('tr')).filter(function (row) {
                    return row.cells.length > 1;
                });
                sortableRows.sort(function (left, right) {
                    var leftCell = left.cells[column];
                    var rightCell = right.cells[column];
                    var leftValue = leftCell.dataset.value || leftCell.textContent.trim();
                    var rightValue = rightCell.dataset.value || rightCell.textContent.trim();
                    var leftNumber = Number(leftValue.replace(',', '.'));
                    var rightNumber = Number(rightValue.replace(',', '.'));
                    var comparison = Number.isNaN(leftNumber) || Number.isNaN(rightNumber)
                        ? leftValue.localeCompare(rightValue, undefined, { numeric: true, sensitivity: 'base' })
                        : leftNumber - rightNumber;
                    return ascending ? comparison : -comparison;
                });
                sortableRows.forEach(function (row) { body.appendChild(row); });
            });
        });
    }

    var modal = document.getElementById('productModal');
    var form = document.getElementById('productForm');
    if (!modal || !form) {
        return;
    }

    modal.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;
        var isEdit = trigger && trigger.dataset.mode === 'edit';
        form.reset();
        document.getElementById('productId').value = isEdit ? trigger.dataset.id : '0';
        document.getElementById('productName').value = isEdit ? trigger.dataset.name : '';
        document.getElementById('productReference').value = isEdit ? trigger.dataset.reference : '';
        document.getElementById('productDescription').value = isEdit ? trigger.dataset.description : '';
        document.getElementById('productPurchase').value = isEdit ? trigger.dataset.purchase : '';
        document.getElementById('productPrice').value = isEdit ? trigger.dataset.price : '';
        document.getElementById('productMinimum').value = isEdit ? trigger.dataset.minimum : '0';
        document.getElementById('productCategory').value = isEdit ? trigger.dataset.category : '';
        document.getElementById('productSupplier').value = isEdit ? trigger.dataset.supplier : '';
        document.getElementById('productModalTitle').textContent = isEdit ? 'Modifier le produit' : 'Ajouter un produit';
        document.getElementById('initialStockField').hidden = isEdit;
        document.getElementById('productInitialStock').disabled = isEdit;
    });

    modal.addEventListener('shown.bs.modal', function () {
        document.getElementById('productName').focus();
    });
})();
