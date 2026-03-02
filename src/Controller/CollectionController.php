<?php

namespace App\Controller;

use App\Repository\ObjetCollectionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\ObjetCollection;
use App\Repository\PretRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Form\ObjetCollectionType;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use App\Entity\Pret;
use App\Entity\Historique;
use DateTime;
use DateTimeInterface;
use Exception;

class CollectionController extends AbstractController
{
    #[Route('/collection/modifier/{id}', name: 'app_objet_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_MODERATEUR')]
    public function edit(Request $request, ObjetCollection $objet, EntityManagerInterface $entityManager, ObjetCollectionRepository $repo, PretRepository $pretRepo): Response
    {
        $form = $this->createForm(ObjetCollectionType::class, $objet);

        // PRÉ-REMPLISSAGE DU PRÊT
        $pretEnCours = $pretRepo->findOneBy(['objet' => $objet, 'statut' => 'en_cours']);
        if ($pretEnCours) {
            $form->get('isPret')->setData(true);
            $form->get('pretSens')->setData($pretEnCours->getSens());
            $form->get('pretOrganisme')->setData($pretEnCours->getOrganisme());
            $form->get('pretDate')->setData($pretEnCours->getDatePret());
            $form->get('pretDateRetour')->setData($pretEnCours->getDateRetour());
        }

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            // --- GESTION DES IMAGES (Suppression et Upload) ---
            $this->gererUploadImages($request, $form, $objet);

            // --- GESTION DE LA CORBEILLE ---
            $objet->setDateSupp($objet->getSupprimer() === 'oui' ? new DateTime() : null);

            // --- SAUVEGARDE DES PRÊTS ---
            if ($form->get('isPret')->getData()) {
                if (!$pretEnCours) {
                    $pretEnCours = new Pret();
                    $pretEnCours->setObjet($objet)->setStatut('en_cours');
                    $entityManager->persist($pretEnCours);
                }
                $pretEnCours->setSens($form->get('pretSens')->getData())
                    ->setOrganisme($form->get('pretOrganisme')->getData())
                    ->setDatePret($form->get('pretDate')->getData())
                    ->setDateRetour($form->get('pretDateRetour')->getData());
            } elseif ($pretEnCours) {
                $pretEnCours->setStatut('termine'); // Clôture
            }

            // --- GÉNÉRATION DE L'HISTORIQUE ---
            $this->genererHistoriqueAutomatique($objet, $entityManager);

            // --- SAUVEGARDE FINALE ---
            try {
                $entityManager->flush();
                $this->addFlash('success', 'L\'œuvre a bien été modifiée.');
                return $this->redirectToRoute('app_collection_show', ['id' => $objet->id]);
            } catch (Exception) {
                $this->addFlash('danger', 'Erreur lors de la sauvegarde.');
            }
        }

        return $this->render('collection/edit.html.twig', [
            'objet' => $objet,
            'form' => $form->createView(),
            'l_auteurs' => $repo->findDistinctInfo('auteurAtelier'),
            'l_mat' => $repo->findDistinctInfo('materiau'),
            'l_tech' => $repo->findDistinctInfo('technique'),
            'l_empl' => $repo->findDistinctInfo('emplacementExact'),
        ]);
    }

    #[Route('/collection/nouveau', name: 'app_new_objet', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_MODERATEUR')]
    public function new(Request $request, EntityManagerInterface $entityManager, ObjetCollectionRepository $repo): Response
    {
        $objet = new ObjetCollection();
        $form = $this->createForm(ObjetCollectionType::class, $objet);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {

                // 1. Génération du Numéro d'Inventaire
                $codeFinal = $this->genererNumeroInventaire($objet, $repo);
                $objet->setNumeroInventaire($codeFinal);

                // 2. Traitement des Images
                $uploadSuccess = $this->gererUploadImagesCreation($form, $codeFinal, $objet);

                // Si l'upload des images a réussi, on procède à la sauvegarde
                if ($uploadSuccess) {

                    // Gestion de la date de suppression
                    $objet->setDateSupp($objet->getSupprimer() === 'oui' ? new DateTime() : null);

                    try {
                        $entityManager->persist($objet);
                        $this->gererPretAssocieCreation($form, $objet, $entityManager);
                        $entityManager->flush();

                        $this->addFlash('success', 'Nouvelle œuvre créée avec succès ! Numéro : ' . $codeFinal);
                        return $this->redirectToRoute('app_collection');

                    } catch (Exception) {
                        $this->addFlash('danger', 'Erreur critique lors de la sauvegarde (Texte trop long ?). Vérifiez vos champs.');
                    }
                } else {
                    $this->addFlash('danger', "Problème lors du transfert des images. L'œuvre n'a pas été enregistrée.");
                }
            } else {
                $this->addFlash('danger', 'Le formulaire contient des erreurs. Veuillez vérifier les champs en rouge ci-dessous.');
            }
        }

        return $this->render('collection/new.html.twig', [
            'form' => $form->createView(),
            'l_auteurs' => $repo->findDistinctInfo('auteurAtelier'),
            'l_mat'     => $repo->findDistinctInfo('materiau'),
            'l_tech'    => $repo->findDistinctInfo('technique'),
            'l_empl'    => $repo->findDistinctInfo('emplacementExact'),
        ]);
    }


    #[Route('/collection/supprimer-definitivement/{id}', name: 'app_objet_delete', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')] // Double sécurité : Seul un admin peut lancer cette route
    public function delete(Request $request, ObjetCollection $objet, EntityManagerInterface $entityManager, PretRepository $pretRepo): Response    {
        // Vérification du jeton de sécurité (CSRF Token) généré dans la vue Twig
        if ($this->isCsrfTokenValid('delete' . $objet->id, $request->request->get('_token'))) {

            // Suppression des fichiers
            if ($objet->getLiensPhoto()) {
                foreach (explode(',', $objet->getLiensPhoto()) as $photo) {
                    $chemin = $this->getParameter('images_directory') . '/' . trim($photo);
                    if (!str_contains($photo, '.')) { $chemin .= '.jpg'; }
                    if (file_exists($chemin)) { unlink($chemin); }
                }
            }
            // Suppression des prêts
            foreach ($pretRepo->findBy(['objet' => $objet]) as $pret) {
                $entityManager->remove($pret);
            }
            // Suppression objet
            $entityManager->remove($objet);
            $entityManager->flush();
            $this->addFlash('success', 'La fiche a été définitivement effacée.');
        } else {
            $this->addFlash('danger', 'Jeton de sécurité invalide.');
        }
        return $this->redirectToRoute('app_collection');
    }

    #[Route('/collection/pdf/{id}', name: 'app_objet_pdf', methods: ['GET'])]
    public function downloadPdf(ObjetCollection $objet): Response
    {
        $nomFichier = 'Fiche_' . $objet->getNumeroInventaire() . '.pdf';

        // On délègue toute la création PDF à notre outil privé !
        return $this->genererFichierPdf('collection/pdf.html.twig', [
            'objet' => $objet,
            'image_dir' => $this->getParameter('kernel.project_dir') . '/public/uploads/'
        ], $nomFichier);
    }

    #[Route('/collection/export-pdf', name: 'app_collection_export_pdf', methods: ['GET'])]
    public function exportPdfListe(Request $request, ObjetCollectionRepository $repository): Response
    {
        ini_set('memory_limit', '1G');

        // 1. On récupère les mêmes filtres que pour l'index !
        $filters = $this->extraireFiltresRecherche($request);
        $qb = $repository->getFilteredQueryBuilder($filters, $this->isGranted('ROLE_MODERATEUR'));
        $qb->orderBy('o.numeroInventaire', 'ASC');

        // 2. SÉCURITÉ ANTI-CRASH
        $qbCount = clone $qb;
        $totalResultats = $qbCount->select('count(o.id)')->getQuery()->getSingleScalarResult();

        $maxResultats = 100; // Seuil de tolérance

        if ($totalResultats > $maxResultats) {
            $this->addFlash('danger', "Trop de résultats ($totalResultats). Affinez vos filtres pour exporter moins de ($maxResultats). résultats.");
            return $this->redirectToRoute('app_collection');
        }

        // 3. GÉNÉRATION
        $nomFichier = 'Export_Recherche_' . date('Ymd') . '.pdf';

        // On délègue encore la création PDF à l'outil !
        return $this->genererFichierPdf('collection/pdf_export.html.twig', [
            'objets' => $qb->getQuery()->getResult(),
            'image_dir' => $this->getParameter('kernel.project_dir') . '/public/uploads/'
        ], $nomFichier);
    }

    #[Route('/collection/show/{id}', name: 'app_collection_show', methods: ['GET'])]
    public function show(ObjetCollection $objet, PretRepository $pretRepo): Response
    {
        return $this->render('collection/show.html.twig', [
            'objet' => $objet,
            'prets' => $pretRepo->findBy // On récupère tous les prêts liés à cet objet (et triés par date)
            (
                ['objet' => $objet],
                ['datePret' => 'DESC']
            ),
        ]);
    }

    #[Route('/collection', name: 'app_collection')]
    public function index(ObjetCollectionRepository $repository, PaginatorInterface $paginator, Request $request): Response
    {
        // 1. On récupère les filtres grâce à notre outil privé
        $filters = $this->extraireFiltresRecherche($request);

        // 2. On fait travailler le Repository
        $isModerator = $this->isGranted('ROLE_MODERATEUR');
        $qb = $repository->getFilteredQueryBuilder($filters, $isModerator);

        // 3. PAGINATION
        $pagination = $paginator->paginate(
            $qb,
            $request->query->getInt('page', 1),
            12 // 12 œuvres par page
        );

        // 4. RÉPONSE AJAX
        if ($request->query->get('ajax')) {
            return $this->render('collection/_liste_objets.html.twig', [
                'objets' => $pagination
            ]);
        }

        // 5. AFFICHAGE NORMAL
        return $this->render('collection/index.html.twig', [
            'objets' => $pagination,
            'liste_locs' => $repository->getOptionsFiltresLoc(),
            'liste_tech_mat' => $repository->getOptionsFiltresTechMat(),
            'liste_auteurs' => $repository->findDistinctInfo('auteurAtelier'),
            'liste_dates' => $repository->findDistinctInfo('datation'),
            'liste_types' => $repository->findDistinctTypes(),
        ]);
    }

    #[Route('/collection/{id}/historique', name: 'app_collection_historique', methods: ['GET'])]
    #[IsGranted('ROLE_MODERATEUR')] // Sécurité : Réservé aux modos
    public function historiqueObjet(ObjetCollection $objet, EntityManagerInterface $entityManager): Response
    {
        $historiques = $entityManager->getRepository(Historique::class)->findBy(
            ['tableConcernee' => 'ObjetCollection', 'idEnregistrement' => $objet->id],
            ['dateAction' => 'DESC']
        );
        return $this->render('collection/historique.html.twig', ['objet' => $objet, 'historiques' => $historiques]);
    }

// =====================================================================================
// ============================= OUTILS PRIVÉS DU CONTRÔLEUR ===========================
// =====================================================================================

    /**
     * Rassemble tous les filtres de l'URL dans un seul tableau
     */
    private function extraireFiltresRecherche(Request $request): array
    {
        return [
            'corbeille' => $request->query->get('corbeille') === '1',
            'inv_number' => $request->query->get('inv_number'),
            'pret_entrant' => $request->query->get('pret_entrant') === '1',
            'pret_sortant' => $request->query->get('pret_sortant') === '1',
            'tech_mat' => $request->query->get('tech_mat'),
            'auteur' => $request->query->get('auteur'),
            'date' => $request->query->get('date'),
            'loc' => $request->query->get('loc'),
            'type' => $request->query->get('type'),
            'desc_vis' => $request->query->get('desc_vis'),
        ];
    }

    /**
     * Initialise et génère un fichier PDF
     */
    private function genererFichierPdf(string $twigTemplate, array $twigVariables, string $nomFichier): Response
    {
        $pdfOptions = new Options();
        $pdfOptions->set('defaultFont', 'Arial');
        $pdfOptions->set('isRemoteEnabled', true);

        // On autorise DomPDF à lire physiquement dans tout le dossier 'public' de ton projet
        $pdfOptions->set('chroot', $this->getParameter('kernel.project_dir') . '/public');

        $dompdf = new Dompdf($pdfOptions);

        $html = $this->renderView($twigTemplate, $twigVariables);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $nomFichier . '"',
        ]);
    }

    /**
     * Analyse l'œuvre et génère les lignes d'audit pour l'historique
     */
    private function genererHistoriqueAutomatique(ObjetCollection $objet, EntityManagerInterface $entityManager): void
    {
        $uow = $entityManager->getUnitOfWork();
        $uow->computeChangeSets();
        $changements = $uow->getEntityChangeSet($objet);
        $utilisateurConnecte = $this->getUser();

        foreach ($changements as $champ => $valeurs) {
            [$ancienneValeur, $nouvelleValeur] = $valeurs;

            if ($ancienneValeur !== $nouvelleValeur) {
                $log = new Historique();
                $log->setUtilisateur($utilisateurConnecte)
                    ->setTypeAction('UPDATE')
                    ->setTableConcernee('ObjetCollection')
                    ->setIdEnregistrement($objet->id)
                    ->setChampModifie($champ);

                // Conversion des Dates
                if ($ancienneValeur instanceof DateTimeInterface) { $ancienneValeur = $ancienneValeur->format('d/m/Y H:i:s'); }
                if ($nouvelleValeur instanceof DateTimeInterface) { $nouvelleValeur = $nouvelleValeur->format('d/m/Y H:i:s'); }

                // Conversion des Objets complexes
                $formatObjet = static function (mixed $val): string {
                    if (!is_object($val)) {
                        return (string) $val;
                    }
                    if (method_exists($val, '__toString')) {
                        return (string) $val;
                    }
                    if (method_exists($val, 'getNom')) {
                        return (string) $val->getNom();
                    }
                    if (method_exists($val, 'getType')) {
                        return (string) $val->getType();
                    }
                    if (method_exists($val, 'getEtat')) {
                        return (string) $val->getEtat();
                    }
                    if (method_exists($val, 'getId')) {
                        return 'ID: ' . $val->getId();
                    }
                    return 'Élément modifié';
                };

                $log->setAncienneValeur($formatObjet($ancienneValeur));
                $log->setNouvelleValeur($formatObjet($nouvelleValeur));

                $entityManager->persist($log);
            }
        }
    }

    /**
     * Gère la suppression physique et l'ajout des images sur la fiche Edit
     */
    private function gererUploadImages(Request $request, $form, ObjetCollection $objet): void
    {
        $photosExistantes = $objet->getLiensPhoto() ? array_map('trim', explode(',', $objet->getLiensPhoto())) : [];

        // 1. Suppression
        $imagesToDelete = $request->request->all('delete_images');
        if (!empty($imagesToDelete)) {
            foreach ($imagesToDelete as $imgToDelete) {
                $photosExistantes = array_diff($photosExistantes, [$imgToDelete]);
                $chemin = $this->getParameter('images_directory') . '/' . $imgToDelete;
                if (!str_contains($imgToDelete, '.')) { $chemin .= '.jpg'; }
                if (file_exists($chemin)) { unlink($chemin); }
            }
            $photosExistantes = array_values($photosExistantes);
        }

        // 2. Upload
        $imageFiles = $form->get('imageFiles')->getData();
        if ($imageFiles) {
            $counter = count($photosExistantes);
            foreach ($imageFiles as $imageFile) {
                if ($imageFile) {
                    $counter++;
                    $extension = $imageFile->guessExtension() ?? 'jpg';
                    $codeInventaire = $objet->getNumeroInventaire();

                    $newFilename = ($counter === 1) ? "$codeInventaire.$extension" : "$codeInventaire.$counter.$extension";

                    while (file_exists($this->getParameter('images_directory') . '/' . $newFilename)) {
                        $counter++;
                        $newFilename = "$codeInventaire.$counter.$extension";
                    }

                    try {
                        $imageFile->move($this->getParameter('images_directory'), $newFilename);
                        $photosExistantes[] = $newFilename;
                    } catch (FileException) {
                        $this->addFlash('danger', "Impossible d'enregistrer l'une des images. Le fichier est peut-être corrompu ou trop lourd.");
                    }
                }
            }
        }
        $objet->setLiensPhoto(empty($photosExistantes) ? null : implode(',', $photosExistantes));
    }

    /**
     * Calcule automatiquement le prochain numéro d'inventaire disponible selon le type
     */
    private function genererNumeroInventaire(ObjetCollection $objet, ObjetCollectionRepository $repo): string
    {
        $typeEntity = $objet->getType();
        if (!$typeEntity) { return 'TEMP-' . uniqid('', true); }

        $prefix = $typeEntity->getPrefix() ?: 'NC';
        $dernierObjet = $repo->findLastByPrefix($prefix);
        $nouveauNumero = 1;

        if ($dernierObjet) {
            $ancienCode = $dernierObjet->getNumeroInventaire();
            $resteText = str_replace($prefix, '', $ancienCode);
            $chiffre = (int) preg_replace('/\D/', '', $resteText);
            if ($chiffre > 0) { $nouveauNumero = $chiffre + 1; }
        }

        return $prefix . $nouveauNumero;
    }

    /**
     * Gère l'upload, le nommage et l'enregistrement des images LORS DE LA CRÉATION.
     */
    private function gererUploadImagesCreation(FormInterface $form, string $codeFinal, ObjetCollection $objet): bool
    {
        $imageFiles = $form->get('imageFiles')->getData();
        if (empty($imageFiles)) { return true; }

        $nomsImages = [];
        $counter = 0;

        foreach ($imageFiles as $imageFile) {
            if ($imageFile) {
                $counter++;
                $extension = $imageFile->guessExtension() ?: 'bin';
                $newFilename = ($counter === 1) ? "$codeFinal.$extension" : "$codeFinal.$counter.$extension";

                try {
                    $imageFile->move($this->getParameter('images_directory'), $newFilename);
                    $nomsImages[] = $newFilename;
                } catch (FileException $e) {
                    $form->get('imageFiles')->addError(new FormError("Erreur image n°$counter : " . $e->getMessage()));
                    return false;
                }
            }
        }

        if (!empty($nomsImages)) { $objet->setLiensPhoto(implode(',', $nomsImages)); }
        return true;
    }

    /**
     * Enregistre un prêt initial s'il est coché à la création
     */
    private function gererPretAssocieCreation(FormInterface $form, ObjetCollection $objet, EntityManagerInterface $em): void
    {
        if ($form->get('isPret')->getData() === true) {
            $pret = new Pret();
            $pret->setObjet($objet)
                ->setSens($form->get('pretSens')->getData())
                ->setOrganisme($form->get('pretOrganisme')->getData())
                ->setDatePret($form->get('pretDate')->getData())
                ->setDateRetour($form->get('pretDateRetour')->getData())
                ->setStatut('en_cours');
            $em->persist($pret);
        }
    }
}
