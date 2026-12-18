(function () {
    'use strict';

    var modal = document.getElementById('categoryModal');
    if (!modal) {
        return;
    }

    modal.addEventListener('show.bs.modal', function (event) {
        var trigger = event.relatedTarget;
        var isEdit = trigger && trigger.dataset.mode === 'edit';
        document.getElementById('categoryId').value = isEdit ? trigger.dataset.id : '0';
        document.getElementById('categoryName').value = isEdit ? trigger.dataset.name : '';
        document.getElementById('categoryDescription').value = isEdit ? trigger.dataset.description : '';
        document.getElementById('categoryModalTitle').textContent = isEdit ? 'Modifier la catégorie' : 'Ajouter une catégorie';
    });

    modal.addEventListener('shown.bs.modal', function () {
        document.getElementById('categoryName').focus();
    });
})();
