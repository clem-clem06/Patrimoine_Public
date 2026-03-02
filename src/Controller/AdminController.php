<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Entity\Type;
use App\Entity\Localisation;
use App\Repository\UtilisateurRepository;
use App\Repository\TypeRepository;
use App\Repository\LocalisationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use DateTime;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin', name: 'admin_')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(UtilisateurRepository $userRepo, TypeRepository $typeRepo, LocalisationRepository $locRepo): Response
    {
        return $this->render('admin/index.html.twig', [
            'users' => $userRepo->findAll(),
            'types' => $typeRepo->findAllOrderedAlphabetically(),
            'localisations' => $locRepo->findAllOrderedByName(),
        ]);
    }

    // =========================================================================
    // PARTIE 1 : UTILISATEURS
    // =========================================================================

    #[Route('/utilisateur/nouveau', name: 'user_new')]
    #[Route('/utilisateur/edit/{id}', name: 'user_edit')]
    public function formUser(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher, ?Utilisateur $user = null): Response
    {
        if (!$user) {
            $user = new Utilisateur();
        } elseif ($user->getRoleString() === 'admin') {
            $this->addFlash('danger', "Sécurité : Impossible de modifier le compte Administrateur.");
            return $this->redirectToRoute('admin_index');
        }

        if ($request->isMethod('POST')) {
            // élègue tout le traitement à l'outil privé
            $this->hydraterUtilisateur($user, $request, $hasher);

            $em->persist($user);
            $em->flush();

            $this->addFlash('success', "L'utilisateur a bien été enregistré.");
            return $this->redirectToRoute('admin_index');
        }

        return $this->render('admin/user_form.html.twig', ['user' => $user]);
    }

    #[Route('/utilisateur/desactiver/{id}', name: 'user_disable')]
    public function disable(Utilisateur $user, EntityManagerInterface $em): Response
    {
        if ($user->getRoleString() === 'admin') {
            $this->addFlash('danger', "Impossible de désactiver le compte Administrateur !");
            return $this->redirectToRoute('admin_index');
        }

        // Utilisation de l'outil privé pour la bascule
        $messageFlash = $this->basculerStatutUtilisateur($user);
        $em->flush();

        $this->addFlash('success', $messageFlash);
        return $this->redirectToRoute('admin_index');
    }

    // =========================================================================
    // PARTIE 2 : TYPES
    // =========================================================================

    #[Route('/parametres/type/ajouter', name: 'type_add', methods: ['POST'])]
    public function addType(Request $request, EntityManagerInterface $em): Response
    {
        $type = new Type();
        $this->hydraterType($type, $request);

        if (!empty($type->getType())) {
            $em->persist($type);
            $em->flush();
            $this->addFlash('success', "Le type d'objet <strong>{$type->getType()}</strong> a été ajouté.");
        }
        return $this->redirectToRoute('admin_index');
    }

    #[Route('/parametres/type/modifier/{id}', name: 'type_edit', methods: ['POST'])]
    public function editType(Request $request, Type $type, EntityManagerInterface $em): Response
    {
        $this->hydraterType($type, $request);

        if (!empty($type->getType())) {
            $em->flush();
            $this->addFlash('success', "Le type a été modifié avec succès.");
        }
        return $this->redirectToRoute('admin_index');
    }

    #[Route('/parametres/type/supprimer/{id}', name: 'type_delete')]
    public function deleteType(Type $type, EntityManagerInterface $em): Response
    {
        $nom = $type->getType();

        // Utilise l'outil privé anti-crash
        if ($this->supprimerSecurise($type, $em)) {
            $this->addFlash('success', "Le type <strong>$nom</strong> a été supprimé.");
        } else {
            $this->addFlash('danger', "<strong>Impossible de supprimer !</strong> Le type <strong>$nom</strong> est actuellement utilisé par une ou plusieurs fiches.");
        }

        return $this->redirectToRoute('admin_index');
    }

    // =========================================================================
    // PARTIE 3 : LOCALISATIONS
    // =========================================================================

    #[Route('/parametres/localisation/ajouter', name: 'localisation_add', methods: ['POST'])]
    public function addLocalisation(Request $request, EntityManagerInterface $em): Response
    {
        $loc = new Localisation();
        $loc->setNom(trim($request->request->get('nom_localisation')));

        if (!empty($loc->getNom())) {
            $em->persist($loc);
            $em->flush();
            $this->addFlash('success', "La localisation <strong>{$loc->getNom()}</strong> a été ajoutée.");
        }
        return $this->redirectToRoute('admin_index');
    }

    #[Route('/parametres/localisation/modifier/{id}', name: 'localisation_edit', methods: ['POST'])]
    public function editLocalisation(Request $request, Localisation $loc, EntityManagerInterface $em): Response
    {
        $loc->setNom(trim($request->request->get('nom_localisation')));

        if (!empty($loc->getNom())) {
            $em->flush();
            $this->addFlash('success', "La localisation a été modifiée avec succès.");
        }
        return $this->redirectToRoute('admin_index');
    }

    #[Route('/parametres/localisation/supprimer/{id}', name: 'localisation_delete')]
    public function deleteLocalisation(Localisation $loc, EntityManagerInterface $em): Response
    {
        $nom = $loc->getNom();

        // Utilise l'outil privé anti-crash
        if ($this->supprimerSecurise($loc, $em)) {
            $this->addFlash('success', "La localisation <strong>$nom</strong> a été supprimée.");
        } else {
            $this->addFlash('danger', "<strong>Impossible de supprimer !</strong> La localisation <strong>$nom</strong> est utilisée par une ou plusieurs fiches.");
        }

        return $this->redirectToRoute('admin_index');
    }

// =====================================================================================
// ============================= OUTILS PRIVÉS DU CONTRÔLEUR ===========================
// =====================================================================================

    /**
     * Tente de supprimer une entité (Type ou Localisation).
     * Retourne false si l'entité est bloquée par une clé étrangère (utilisée dans une fiche).
     */
    private function supprimerSecurise(object $entite, EntityManagerInterface $em): bool
    {
        try {
            $em->remove($entite);
            $em->flush();
            return true;
        } catch (Exception) {
            return false;
        }
    }

    /**
     * Assigne les données du formulaire (Identifiant, Rôle, Mot de passe) à l'Utilisateur
     */
    private function hydraterUtilisateur(Utilisateur $user, Request $request, UserPasswordHasherInterface $hasher): void
    {
        $user->setIdentifiant($request->request->get('identifiant'));

        // Sécurité : On force les rôles autorisés
        $roleChoisi = $request->request->get('role');
        if (in_array($roleChoisi, ['utilisateur', 'moderateur'])) {
            $user->setRoleString($roleChoisi);
        }

        // Hachage du mot de passe uniquement s'il est rempli (pour ne pas écraser l'ancien lors d'une modif)
        $plainPassword = $request->request->get('password');
        if (!empty($plainPassword)) {
            $user->setPassword($hasher->hashPassword($user, $plainPassword));
        }
    }

    /**
     * Gère la mise en corbeille ou la réactivation d'un utilisateur et génère le texte Flash
     */
    private function basculerStatutUtilisateur(Utilisateur $user): string
    {
        if ($user->getSupprimer() === 'non') {
            $user->setSupprimer('oui');
            $user->setDateSupp(new DateTime());
            return "L'utilisateur a été désactivé.";
        }

        $user->setSupprimer('non');
        $user->setDateSupp(null);
        return "L'utilisateur a été réactivé avec succès.";
    }

    /**
     * Assigne le nom et le préfixe à un Type (Nettoie les espaces vides)
     */
    private function hydraterType(Type $type, Request $request): void
    {
        $type->setType(trim($request->request->get('nom_type')));

        $prefix = trim($request->request->get('prefix_type'));
        $type->setPrefix(empty($prefix) ? null : $prefix);
    }
}
