/*
 * TechnoPlus — scripts de l'interface.
 * Les validations JavaScript améliorent l'expérience utilisateur ; toutes les règles
 * importantes sont également vérifiées côté serveur (PHP / Symfony).
 */
(function () {
    'use strict';

    const $ = (sel, ctx = document) => ctx.querySelector(sel);
    const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
    const formatDh = (n) => new Intl.NumberFormat('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n) + ' DH';

    /* ---------- Barre latérale (mobile) ---------- */
    function initSidebar() {
        const sidebar = $('.tp-sidebar');
        const voile = $('.tp-voile');
        if (!sidebar) return;
        const basculer = (ouvrir) => {
            sidebar.classList.toggle('ouverte', ouvrir);
            voile?.classList.toggle('visible', ouvrir);
        };
        $$('[data-basculer-menu]').forEach((b) => b.addEventListener('click', () => basculer(!sidebar.classList.contains('ouverte'))));
        voile?.addEventListener('click', () => basculer(false));
    }

    /* ---------- Confirmation avant suppression / action sensible ---------- */
    function initConfirmations() {
        const modaleEl = $('#modaleConfirmation');
        if (!modaleEl || typeof bootstrap === 'undefined') return;
        const modale = new bootstrap.Modal(modaleEl);
        let formulaireEnAttente = null;

        $$('form[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (form.dataset.confirme === '1') return;
                e.preventDefault();
                formulaireEnAttente = form;
                $('#modaleConfirmationTitre').textContent = form.dataset.confirmTitre || 'Confirmation';
                $('#modaleConfirmationMessage').textContent = form.dataset.confirm;
                const bouton = $('#modaleConfirmationBouton');
                bouton.textContent = form.dataset.confirmBouton || 'Confirmer';
                bouton.className = 'btn ' + (form.dataset.confirmClasse || 'btn-danger');
                const zoneMotif = $('#modaleConfirmationMotif');
                zoneMotif.classList.toggle('d-none', !form.hasAttribute('data-confirm-motif'));
                $('textarea', zoneMotif).value = '';
                modale.show();
            });
        });

        $('#modaleConfirmationBouton').addEventListener('click', () => {
            if (!formulaireEnAttente) return;
            if (formulaireEnAttente.hasAttribute('data-confirm-motif')) {
                let champ = formulaireEnAttente.querySelector('input[name="motif"]');
                if (!champ) {
                    champ = document.createElement('input');
                    champ.type = 'hidden';
                    champ.name = 'motif';
                    formulaireEnAttente.appendChild(champ);
                }
                champ.value = $('#modaleConfirmationMotif textarea').value;
            }
            formulaireEnAttente.dataset.confirme = '1';
            modale.hide();
            formulaireEnAttente.requestSubmit ? formulaireEnAttente.requestSubmit() : formulaireEnAttente.submit();
        });
    }

    /* ---------- Validation Bootstrap côté navigateur ---------- */
    function initValidation() {
        $$('form.needs-validation').forEach((form) => {
            form.addEventListener('submit', (e) => {
                if (!form.checkValidity()) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    form.querySelector(':invalid')?.focus();
                }
                form.classList.add('was-validated');
            }, true);
        });
        // Référence produit en majuscules
        $$('input.text-uppercase').forEach((i) => i.addEventListener('input', () => {
            const pos = i.selectionStart;
            i.value = i.value.toUpperCase();
            i.setSelectionRange(pos, pos);
        }));
    }

    /* ---------- Afficher / masquer le mot de passe ---------- */
    function initMotDePasse() {
        $$('[data-voir-mdp]').forEach((btn) => btn.addEventListener('click', () => {
            const champ = document.getElementById(btn.dataset.voirMdp);
            const visible = champ.type === 'text';
            champ.type = visible ? 'password' : 'text';
            btn.innerHTML = visible ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
        }));
    }

    /* ---------- Formulaires d'entrée / sortie de stock ---------- */
    function initMouvement() {
        const form = $('[data-formulaire-mouvement]');
        if (!form) return;
        const type = form.dataset.formulaireMouvement;
        const produit = $('[data-mouvement-produit]', form);
        const quantite = $('[data-mouvement-quantite]', form);
        const fournisseur = $('[data-mouvement-fournisseur]', form);
        const apercu = $('#apercuStock');

        const maj = () => {
            const option = produit.selectedOptions[0];
            if (!option || !option.value) { apercu.classList.add('d-none'); quantite.setCustomValidity(''); return; }
            const stock = parseInt(option.dataset.stock, 10) || 0;
            const seuil = parseInt(option.dataset.seuil, 10) || 0;
            const qte = parseInt(quantite.value, 10) || 0;
            const apres = type === 'entree' ? stock + qte : stock - qte;
            apercu.classList.remove('d-none');
            $('#apercuAvant').textContent = stock;
            $('#apercuSeuil').textContent = seuil;
            const elApres = $('#apercuApres');
            elApres.textContent = apres;
            elApres.className = 'valeur ' + (apres < 0 ? 'text-danger' : apres <= seuil ? 'text-warning' : 'text-success');
            const msg = $('#apercuMessage');
            if (type === 'sortie' && qte > stock) {
                quantite.setCustomValidity('La quantité dépasse le stock disponible.');
                msg.innerHTML = '<i class="bi bi-x-octagon-fill"></i> Quantité supérieure au stock disponible (' + stock + ') : la sortie sera refusée.';
                msg.className = 'small mt-2 text-danger fw-semibold';
            } else if (apres <= seuil && qte > 0) {
                quantite.setCustomValidity('');
                msg.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i> Après ce mouvement, le produit sera en stock faible.';
                msg.className = 'small mt-2 text-warning fw-semibold';
            } else {
                quantite.setCustomValidity('');
                msg.textContent = '';
            }
            if (type === 'sortie') quantite.max = stock;
        };

        produit.addEventListener('change', () => {
            const option = produit.selectedOptions[0];
            if (fournisseur && option?.dataset.fournisseur && !fournisseur.value) {
                fournisseur.value = option.dataset.fournisseur;
            }
            maj();
        });
        quantite.addEventListener('input', maj);
        maj();
    }

    /* ---------- Lignes de commande dynamiques ---------- */
    function initCommande() {
        const conteneur = $('#lignesCommande');
        if (!conteneur) return;
        let index = parseInt(conteneur.dataset.index, 10) || $$('.tp-ligne-commande', conteneur).length;

        const recalculer = () => {
            let total = 0;
            $$('.tp-ligne-commande', conteneur).forEach((ligne) => {
                const q = parseFloat($('[data-ligne-quantite]', ligne)?.value) || 0;
                const p = parseFloat($('[data-ligne-prix]', ligne)?.value) || 0;
                const st = q * p;
                total += st;
                const el = $('[data-ligne-sous-total]', ligne);
                if (el) el.textContent = formatDh(st);
            });
            $('#totalHt').textContent = formatDh(total);
            $('#totalTva').textContent = formatDh(total * 0.2);
            $('#totalTtc').textContent = formatDh(total * 1.2);
            $$('[data-supprimer-ligne]', conteneur).forEach((b) => { b.disabled = $$('.tp-ligne-commande', conteneur).length <= 1; });
        };

        const brancher = (ligne) => {
            const produit = $('[data-ligne-produit]', ligne);
            produit?.addEventListener('change', () => {
                const prix = produit.selectedOptions[0]?.dataset.prix;
                if (prix) $('[data-ligne-prix]', ligne).value = parseFloat(prix).toFixed(2);
                recalculer();
            });
            $$('input', ligne).forEach((i) => i.addEventListener('input', recalculer));
            $('[data-supprimer-ligne]', ligne)?.addEventListener('click', () => { ligne.remove(); recalculer(); });
        };

        $$('.tp-ligne-commande', conteneur).forEach(brancher);
        $('#ajouterLigne')?.addEventListener('click', () => {
            const html = conteneur.dataset.prototype.replace(/__name__/g, String(index++));
            const modele = document.createElement('div');
            modele.innerHTML = html.trim();
            const ligne = modele.firstElementChild;
            conteneur.appendChild(ligne);
            brancher(ligne);
            recalculer();
            $('[data-ligne-produit]', ligne)?.focus();
        });
        recalculer();
    }

    /* ---------- Formulaire utilisateur : champ fournisseur selon le rôle ---------- */
    function initUtilisateur() {
        const role = $('[data-role-utilisateur]');
        const ligne = $('[data-champ-fournisseur]');
        if (!role || !ligne) return;
        const maj = () => ligne.classList.toggle('d-none', role.value !== 'fournisseur');
        role.addEventListener('change', maj);
        maj();
    }

    /* ---------- Rapports : la période ne concerne que certains types ---------- */
    function initRapport() {
        const zone = $('[data-rapport]');
        if (!zone) return;
        const avecPeriode = JSON.parse(zone.dataset.rapport);
        const periode = $('#zonePeriode');
        const maj = () => {
            const choisi = $('input[type=radio]:checked', zone)?.value;
            const actif = avecPeriode.includes(choisi);
            $$('input', periode).forEach((i) => { i.disabled = !actif; });
            periode.classList.toggle('opacity-50', !actif);
            $('#notePeriode').classList.toggle('d-none', actif);
        };
        $$('input[type=radio]', zone).forEach((r) => r.addEventListener('change', maj));
        maj();
    }

    /* ---------- Graphiques du tableau de bord ---------- */
    function initGraphiques() {
        if (typeof Chart === 'undefined') return;
        Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        Chart.defaults.color = '#64748b';

        const elMouvements = $('#graphiqueMouvements');
        if (elMouvements) {
            const d = JSON.parse(elMouvements.dataset.donnees);
            new Chart(elMouvements, {
                type: 'bar',
                data: {
                    labels: d.labels,
                    datasets: [
                        { label: 'Entrées', data: d.entrees, backgroundColor: '#22c55e', borderRadius: 6, maxBarThickness: 18 },
                        { label: 'Sorties', data: d.sorties, backgroundColor: '#3b82f6', borderRadius: 6, maxBarThickness: 18 },
                    ],
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
                    scales: { x: { grid: { display: false } }, y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } } },
                },
            });
        }

        const elCategories = $('#graphiqueCategories');
        if (elCategories) {
            const d = JSON.parse(elCategories.dataset.donnees);
            new Chart(elCategories, {
                type: 'doughnut',
                data: {
                    labels: d.map((x) => x.categorie),
                    datasets: [{ data: d.map((x) => x.quantite), backgroundColor: ['#2563eb', '#7c3aed', '#0891b2', '#16a34a', '#d97706', '#dc2626', '#db2777', '#64748b'], borderWidth: 2, borderColor: '#fff' }],
                },
                options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'right', labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } } } } },
            });
        }
    }

    /* ---------- Divers ---------- */
    function initDivers() {
        // Masque automatiquement les messages de succès
        $$('.alert-success.alert-dismissible').forEach((a) => setTimeout(() => {
            if (typeof bootstrap !== 'undefined') bootstrap.Alert.getOrCreateInstance(a).close();
        }, 6000));
        if (typeof bootstrap !== 'undefined') {
            $$('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));
        }
        // Lignes de tableau cliquables
        $$('tr[data-href]').forEach((tr) => tr.addEventListener('click', (e) => {
            if (e.target.closest('a, button, form, input')) return;
            window.location = tr.dataset.href;
        }));
    }

    document.addEventListener('DOMContentLoaded', () => {
        initSidebar();
        initValidation();
        initConfirmations();
        initMotDePasse();
        initMouvement();
        initCommande();
        initUtilisateur();
        initRapport();
        initGraphiques();
        initDivers();
    });
})();
