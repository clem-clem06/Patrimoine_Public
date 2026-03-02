<?php

namespace App\Repository;

use App\Entity\ObjetCollection;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<ObjetCollection>
 */
class ObjetCollectionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ObjetCollection::class);
    }

    //    /**
    //     * @return ObjetCollection[] Returns an array of ObjetCollection objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('o')
    //            ->andWhere('o.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('o.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?ObjetCollection
    //    {
    //        return $this->createQueryBuilder('o')
    //            ->andWhere('o.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * Cette fonction sert à récupérer les valeurs uniques d'une colonne simple
     * (ex: liste des Auteurs, des Datations, des Techniques...)
     * Elle ignore ceux qui sont dans la corbeille (Supprimer = 'oui')
     */
    public function findDistinctInfo(string $nomPropriete): array
    {
        return $this->createQueryBuilder('o')
            ->select("DISTINCT o.$nomPropriete")
            ->where("o.supprimer = 'non'") // On exclut la corbeille
            ->andWhere("o.$nomPropriete IS NOT NULL") // On exclut les vides
            ->andWhere("o.$nomPropriete != ''")
            ->orderBy("o.$nomPropriete", 'ASC')
            ->getQuery()
            ->getSingleColumnResult(); // Retourne un tableau simple : ['Pierre', 'Paul', 'Jacques']
    }

    /**
     * Spécial pour récupérer les TYPES (car c'est une relation vers une autre table)
     */
    public function findDistinctTypes(): array
    {
        return $this->createQueryBuilder('o')
            ->select('DISTINCT t.type') // 'type' est le nom du champ dans l'entité Type
            ->join('o.type', 't')       // Jointure avec la table Type
            ->where("o.supprimer = 'non'")
            ->orderBy('t.type', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    /**
     * Spécial pour récupérer les LOCALISATIONS (car c'est une relation vers une autre table)
     */
    public function findDistinctLocalisations(): array
    {
        return $this->createQueryBuilder('o')
            ->select('DISTINCT l.nom')  // 'nom' est le nom du champ dans l'entité Localisation
            ->join('o.localisation', 'l') // Jointure avec la table Localisation
            ->where("o.supprimer = 'non'")
            ->orderBy('l.nom', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();
    }

    public function findLastByPrefix(string $prefix): ?ObjetCollection
    {
        return $this->createQueryBuilder('o')
            ->where('o.numeroInventaire LIKE :prefix')
            ->setParameter('prefix', $prefix . '%')
            // On trie par ID décroissant pour avoir le dernier ajouté
            ->orderBy('o.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * =========================================================================
     * REFACTORISATION : MOTEUR DE RECHERCHE CENTRALISÉ
     * =========================================================================
     * Cette fonction construit la requête de base pour chercher les objets.
     * Elle est utilisée à la fois par l'affichage normal (index) et l'export PDF.
     * * @param array $filters Tableau associatif contenant les valeurs tapées par l'utilisateur
     * @param bool $isModerator Permet de débloquer les filtres sécurisés (Corbeille, Prêts)
     */
    public function getFilteredQueryBuilder(array $filters, bool $isModerator): QueryBuilder
    {
        $qb = $this->createQueryBuilder('o')
            ->leftJoin('o.type', 't')
            ->leftJoin('o.localisation', 'l')
            ->orderBy('o.id', 'ASC'); // Tri par défaut (ID)

        // --- 1. GESTION DE LA CORBEILLE ---
        $modeCorbeille = ($filters['corbeille'] ?? false) && $isModerator;
        if ($modeCorbeille) {
            $qb->andWhere("o.supprimer = 'oui'");
        } else {
            $qb->andWhere("o.supprimer = 'non'");
        }

        // --- 2. FILTRES TEXTUELS CLASSIQUES ---
        if (!empty($filters['inv_number'])) {
            $qb->andWhere('o.numeroInventaire LIKE :inv')->setParameter('inv', '%' . $filters['inv_number'] . '%');
        }
        if (!empty($filters['tech_mat'])) {
            $qb->andWhere('o.technique LIKE :tm OR o.materiau LIKE :tm')->setParameter('tm', '%' . $filters['tech_mat'] . '%');
        }
        if (!empty($filters['auteur'])) {
            $qb->andWhere('o.auteurAtelier LIKE :aut')->setParameter('aut', '%' . $filters['auteur'] . '%');
        }
        if (!empty($filters['date'])) {
            $qb->andWhere('o.datation LIKE :dat')->setParameter('dat', '%' . $filters['date'] . '%');
        }
        if (!empty($filters['loc'])) {
            $qb->andWhere('l.nom LIKE :loc OR o.emplacementExact LIKE :loc')->setParameter('loc', '%' . $filters['loc'] . '%');
        }
        if (!empty($filters['type'])) {
            $qb->andWhere('t.type LIKE :typ')->setParameter('typ', '%' . $filters['type'] . '%');
        }
        if (!empty($filters['desc_vis'])) {
            $qb->andWhere('o.descriptionVisuel LIKE :dv')->setParameter('dv', '%' . $filters['desc_vis'] . '%');
        }

        // --- 3. FILTRES SÉCURISÉS (PRÊTS) ---
        // On s'assure que seul un modérateur peut voir l'état des prêts
        if ($isModerator) {
            if (!empty($filters['pret_entrant'])) {
                $qb->andWhere('o.id IN (
                    SELECT IDENTITY(pe.objet) FROM App\Entity\Pret pe WHERE pe.sens = :sens_ent AND pe.statut = :statut_cours
                )')
                    ->setParameter('sens_ent', 'entrant')
                    ->setParameter('statut_cours', 'en_cours');
            }
            if (!empty($filters['pret_sortant'])) {
                $qb->andWhere('o.id IN (
                    SELECT IDENTITY(ps.objet) FROM App\Entity\Pret ps WHERE ps.sens = :sens_sort AND ps.statut = :statut_cours
                )')
                    ->setParameter('sens_sort', 'sortant')
                    ->setParameter('statut_cours', 'en_cours');
            }
        }
        return $qb; // On retourne l'outil de construction de requête prêt à l'emploi !
    }

    /**
     * Fusionne et trie les Techniques et Matériaux pour la liste déroulante
     */
    public function getOptionsFiltresTechMat(): array
    {
        $liste = array_unique(array_merge(
            $this->findDistinctInfo('technique'),
            $this->findDistinctInfo('materiau')
        ));
        sort($liste);
        return $liste;
    }

    /**
     * Fusionne et trie les Localisations et Emplacements Exacts pour la liste déroulante
     */
    public function getOptionsFiltresLoc(): array
    {
        $liste = array_unique(array_merge(
            $this->findDistinctLocalisations(),
            $this->findDistinctInfo('emplacementExact')
        ));
        sort($liste);
        return $liste;
    }
}
