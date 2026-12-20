/* Export Excel des rapports (5.1). */
import { api } from '../api.js';
import { afficherPage } from '../layout.js';
import { $, $$, aujourdhui, date, dateHeure, html, premierJourDuMois } from '../outils.js';
import { naviguer } from '../routeur.js';
import { brancherFormulaire, message, vide, zoneErreurs } from '../ui.js';

const ICONES = { etat_stock: 'bi-box-seam', mouvements: 'bi-arrow-left-right', entrees: 'bi-box-arrow-in-down', sorties: 'bi-box-arrow-up', alertes: 'bi-exclamation-triangle' };

/** Nom du fichier indiqué par l'en-tête Content-Disposition. */
function nomFichier(reponse) {
    const entete = reponse.headers.get('Content-Disposition') || '';
    const utf8 = entete.match(/filename\*=UTF-8''([^;]+)/i);
    if (utf8) return decodeURIComponent(utf8[1]);
    const simple = entete.match(/filename="?([^";]+)"?/i);
    return simple ? simple[1] : 'rapport.xlsx';
}

export async function pageRapports() {
    const d = await api.get('/rapports');

    const zone = afficherPage({
        titre: 'Export Excel',
        sousTitre: 'Générez un fichier .xlsx mis en forme, prêt à être imprimé ou partagé.',
        contenu: html`<div class="row g-3">
            <div class="col-lg-7">
                <form id="formulaire" class="card">
                    <div class="card-header"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Nouveau rapport</div>
                    <div class="card-body p-4">
                        ${zoneErreurs()}
                        <label class="form-label">Type de rapport</label>
                        <div class="list-group mb-3">${Object.entries(d.types).map(([code, libelle], i) => html`
                            <label class="list-group-item d-flex gap-3 align-items-center">
                                <input class="form-check-input flex-shrink-0" type="radio" name="type" value="${code}" ${i === 0 ? 'checked' : ''}>
                                <i class="bi ${ICONES[code] || 'bi-file-earmark'} text-primary"></i>
                                <span>${libelle}${d.typesAvecPeriode.includes(code) ? html` <span class="badge badge-doux-info ms-1">période</span>` : ''}</span>
                            </label>`)}
                        </div>
                        <div class="row" id="zonePeriode">
                            <div class="col-md-6 mb-3"><label class="form-label" for="dateDebut">Date de début</label>
                                <input type="date" class="form-control" id="dateDebut" name="dateDebut" value="${premierJourDuMois()}" max="${aujourdhui()}"><div class="invalid-feedback"></div></div>
                            <div class="col-md-6 mb-3"><label class="form-label" for="dateFin">Date de fin</label>
                                <input type="date" class="form-control" id="dateFin" name="dateFin" value="${aujourdhui()}" max="${aujourdhui()}"><div class="invalid-feedback"></div></div>
                        </div>
                        <p class="small text-secondary d-none" id="notePeriode"><i class="bi bi-info-circle me-1"></i>Ce rapport présente la situation actuelle : la période ne s'applique pas.</p>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-end p-3">
                        <button type="submit" class="btn btn-success"><i class="bi bi-download me-1"></i>Exporter Excel</button>
                    </div>
                </form>
            </div>
            <div class="col-lg-5">
                <div class="card"><div class="card-header"><i class="bi bi-clock-history me-2 text-primary"></i>Derniers exports</div>
                    <ul class="list-group list-group-flush">${d.historique.length ? d.historique.map((e) => html`<li class="list-group-item">
                        <div class="d-flex justify-content-between"><span class="fw-semibold small">${e.typeLibelle}</span><span class="small text-secondary">${dateHeure(e.dateExport)}</span></div>
                        <div class="small text-secondary">${e.nombreLignes} ligne(s)${e.dateDebut ? ` · du ${date(e.dateDebut)} au ${date(e.dateFin)}` : ''} · ${e.utilisateur?.nom || ''}</div>
                    </li>`) : html`<li class="list-group-item">${vide('bi-file-earmark', 'Aucun export pour le moment.')}</li>`}</ul>
                </div>
            </div>
        </div>`,
    });

    const formulaire = $('#formulaire', zone);
    const majPeriode = () => {
        const choisi = $('input[name=type]:checked', formulaire)?.value;
        const actif = d.typesAvecPeriode.includes(choisi);
        $$('#zonePeriode input', formulaire).forEach((i) => { i.disabled = !actif; });
        $('#zonePeriode', formulaire).classList.toggle('opacity-50', !actif);
        $('#notePeriode', formulaire).classList.toggle('d-none', actif);
    };
    $$('input[name=type]', formulaire).forEach((r) => r.addEventListener('change', majPeriode));
    majPeriode();

    brancherFormulaire(formulaire, async (donnees) => {
        const reponse = await api.fichier('/rapports/export', donnees);
        const fichier = await reponse.blob();
        const url = URL.createObjectURL(fichier);
        const a = document.createElement('a');
        a.href = url;
        a.download = nomFichier(reponse);
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);
        message(`Le fichier « ${a.download} » a été généré.`);
        naviguer('/rapports');
    });
}
