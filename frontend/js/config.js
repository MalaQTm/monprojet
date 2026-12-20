/*
 * TechnoPlus — configuration du frontend.
 *
 * API_URL : adresse de l'API Symfony (dossier backend/).
 *  - Serveurs PHP intégrés (demarrer.bat) : frontend sur le port 8080, API sur le port 8000
 *    du même hôte (127.0.0.1 ou localhost, à ne pas mélanger : le cookie de session en dépend).
 *  - Apache de XAMPP : http://localhost/MonProjet/frontend/ appelle
 *    http://localhost/MonProjet/backend/public/api (même origine, sans CORS).
 * Pour une autre installation, remplacez simplement la valeur calculée ci-dessous.
 */
function adresseApi() {
    const { protocol, hostname, port, pathname } = window.location;
    const dossier = pathname.indexOf('/frontend/');
    if (dossier !== -1) {
        // Installation sous Apache : …/MonProjet/frontend/ → …/MonProjet/backend/public/api
        return `${protocol}//${window.location.host}${pathname.slice(0, dossier)}/backend/public/api`;
    }
    if (port === '8000') {
        // Frontend servi par le même serveur que l'API.
        return `${protocol}//${window.location.host}/api`;
    }
    // Serveur séparé pour le frontend (port 8080 par défaut) : API sur le port 8000 du même hôte.
    return `${protocol}//${hostname}:8000/api`;
}

export const API_URL = adresseApi();
export const NOM_APPLICATION = 'TechnoPlus';
export const SLOGAN = 'Gestion de stock';
