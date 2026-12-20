<?php

namespace App\Controller\Api;

use App\Form\RapportType;
use App\Repository\HistoriqueExportRepository;
use App\Service\RapportExcelService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Export Excel des rapports (5.1).
 */
#[Route('/api/rapports')]
#[IsGranted('ROLE_GESTIONNAIRE')]
class RapportController extends AbstractApiController
{
    #[Route('', name: 'api_rapport_index', methods: ['GET'])]
    public function index(HistoriqueExportRepository $historique): JsonResponse
    {
        return $this->json([
            'types' => RapportExcelService::TYPES,
            'typesAvecPeriode' => RapportExcelService::TYPES_AVEC_PERIODE,
            'historique' => array_map($this->normaliseur()->export(...), $historique->findDerniers(10)),
        ]);
    }

    /**
     * Corps attendu : {"type": "mouvements", "dateDebut": "2026-12-01", "dateFin": "2026-12-20"}.
     * Réponse : le fichier .xlsx (en-tête Content-Disposition avec le nom du fichier).
     */
    #[Route('/export', name: 'api_rapport_export', methods: ['POST'])]
    public function exporter(Request $request, RapportExcelService $rapports): Response
    {
        $formulaire = $this->soumettre(RapportType::class, null, $this->donnees($request));
        if (!$formulaire->isValid()) {
            return $this->erreursFormulaire($formulaire);
        }

        $donnees = $formulaire->getData();
        $fichier = $rapports->generer($donnees['type'], $donnees['dateDebut'], $donnees['dateFin'], $this->getUtilisateur());

        $reponse = new BinaryFileResponse($fichier['chemin']);
        $reponse->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $reponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $fichier['nomFichier']);
        $reponse->deleteFileAfterSend();

        return $reponse;
    }
}
