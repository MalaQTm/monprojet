<?php

namespace App\Controller;

use App\Form\RapportType;
use App\Repository\HistoriqueExportRepository;
use App\Service\RapportExcelService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Export Excel des rapports (5.1).
 */
#[IsGranted('ROLE_GESTIONNAIRE')]
class RapportController extends AbstractAppController
{
    #[Route('/rapports', name: 'app_rapports', methods: ['GET', 'POST'])]
    public function index(Request $request, RapportExcelService $rapports, HistoriqueExportRepository $historique): Response
    {
        $form = $this->createForm(RapportType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $donnees = $form->getData();
            $fichier = $rapports->generer($donnees['type'], $donnees['dateDebut'], $donnees['dateFin'], $this->getUtilisateur());

            $reponse = new BinaryFileResponse($fichier['chemin']);
            $reponse->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $reponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $fichier['nomFichier']);
            $reponse->deleteFileAfterSend();

            return $reponse;
        }

        return $this->render('rapport/index.html.twig', [
            'form' => $form,
            'historique' => $historique->findDerniers(10),
            'types' => RapportExcelService::TYPES,
            'types_avec_periode' => RapportExcelService::TYPES_AVEC_PERIODE,
        ]);
    }
}
