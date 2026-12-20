/* Authentification (4.1). */
import { api } from '../api.js';
import { NOM_APPLICATION } from '../config.js';
import { $, html } from '../outils.js';
import { naviguer } from '../routeur.js';
import { session } from '../session.js';
import { brancherFormulaire, brancherVoirMotDePasse, zoneErreurs } from '../ui.js';

let destinationApresConnexion = null;

/** Mémorise la page demandée avant la connexion pour y revenir ensuite. */
export function memoriserDestination(chemin, query) {
    if (chemin && !['/', '/connexion', '/accueil'].includes(chemin)) {
        destinationApresConnexion = { chemin, query };
    }
}

export function pageConnexion() {
    document.title = `Connexion · ${NOM_APPLICATION}`;
    $('#app').innerHTML = String(html`<div class="tp-connexion">
        <section class="tp-connexion-visuel">
            <a href="#/accueil" class="d-flex align-items-center gap-3 text-white" title="Retour à l'accueil">
                <div class="tp-marque-logo"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="fw-bold fs-5">${NOM_APPLICATION}</div>
                    <div class="small opacity-75">Matériel informatique · Casablanca</div>
                </div>
            </a>
            <div style="max-width:470px">
                <h2 class="mb-3">Pilotez votre stock en temps réel.</h2>
                <p class="opacity-75 mb-4">Produits, fournisseurs, entrées et sorties, alertes de stock faible et rapports Excel : toute la gestion de stock de TechnoPlus réunie dans une seule application.</p>
                <div class="tp-atout"><i class="bi bi-arrow-left-right"></i><div><strong>Mouvements fiables</strong><div class="small opacity-75">Stock recalculé automatiquement à chaque entrée ou sortie validée.</div></div></div>
                <div class="tp-atout"><i class="bi bi-bell"></i><div><strong>Alertes automatiques</strong><div class="small opacity-75">Les produits sous le seuil minimum sont signalés immédiatement.</div></div></div>
                <div class="tp-atout"><i class="bi bi-shield-check"></i><div><strong>Accès sécurisé</strong><div class="small opacity-75">Droits par rôle : administrateur, gestionnaire, fournisseur.</div></div></div>
            </div>
            <div class="small opacity-50">© ${new Date().getFullYear()} ${NOM_APPLICATION} — Version académique 2.0</div>
        </section>
        <section class="tp-connexion-formulaire">
            <div class="tp-connexion-boite">
                <a href="#/accueil" class="tp-retour-accueil"><i class="bi bi-arrow-left"></i> Retour à l'accueil</a>
                <div class="d-lg-none text-center mb-4">
                    <div class="tp-marque-logo mx-auto mb-2 text-white"><i class="bi bi-box-seam"></i></div>
                    <div class="fw-bold fs-4">${NOM_APPLICATION}</div>
                </div>
                <h1 class="h3 fw-bold mb-1">Connexion</h1>
                <p class="text-secondary mb-4">Saisissez vos identifiants pour accéder à votre espace.</p>
                <form id="formulaireConnexion">
                    ${zoneErreurs()}
                    <div class="mb-3">
                        <label for="email" class="form-label">Adresse e-mail</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                            <input type="email" id="email" name="email" class="form-control" autocomplete="email" placeholder="nom@technoplus.ma" required autofocus>
                            <div class="invalid-feedback">Saisissez une adresse e-mail valide.</div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="mot_de_passe" class="form-label">Mot de passe</label>
                        <div class="input-group has-validation">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control avec-bouton" autocomplete="current-password" placeholder="••••••••" required>
                            <button type="button" class="btn btn-voir" data-voir-mdp aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
                            <div class="invalid-feedback">Le mot de passe est obligatoire.</div>
                        </div>
                    </div>
                    <button class="btn btn-primary w-100 py-2 mt-2" type="submit">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Se connecter
                    </button>
                </form>
                <p class="small text-secondary mt-4 mb-0"><i class="bi bi-info-circle me-1"></i>Mot de passe oublié ? Contactez l'administrateur de l'application. Après 5 tentatives échouées, l'accès est bloqué pendant 15 minutes.</p>
            </div>
        </section>
    </div>`);

    const formulaire = $('#formulaireConnexion');
    brancherVoirMotDePasse(formulaire);
    brancherFormulaire(formulaire, async (donnees) => {
        await api.post('/connexion', { email: donnees.email, mot_de_passe: donnees.mot_de_passe });
        await session.charger();
        const destination = destinationApresConnexion;
        destinationApresConnexion = null;
        if (destination) {
            naviguer(destination.chemin, destination.query);
        } else {
            naviguer(session.accueil);
        }
    });
}
