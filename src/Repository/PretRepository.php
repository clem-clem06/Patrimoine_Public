<?php

namespace App\Repository;

use App\Entity\Pret;
use DateMalformedStringException;
use DateTime;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pret>
 */
class PretRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pret::class);
    }

    //    /**
    //     * @return Pret[] Returns an array of Pret objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Pret
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    // ... (garder le code existant en haut)

    /**
     * Trouve les prêts en cours qui expirent bientôt (ou sont déjà en retard)
     * @throws DateMalformedStringException
     */
    public function findAlertesExpiration(int $joursDelai): array
    {
        $dateLimite = new DateTime();

        $dateLimite->modify('+' . $joursDelai . ' days');

        return $this->createQueryBuilder('p')
            ->andWhere('p.statut = :statut')
            ->andWhere('p.dateRetour <= :dateLimite') // Date retour est avant la limite
            ->setParameter('statut', 'en_cours')
            ->setParameter('dateLimite', $dateLimite)
            ->orderBy('p.dateRetour', 'ASC') // Les plus urgents en premier
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les alertes d'expiration et les trie directement par sens (entrant/sortant)
     * Cela permet de garder le Contrôleur propre tout en faisant une seule requête SQL.
     * @throws DateMalformedStringException
     */
    public function findAlertesExpirationTriees(int $joursDelai): array
    {
        // 1. On récupère la liste brute via ta requête SQL existante
        $tousLesPrets = $this->findAlertesExpiration($joursDelai);

        // 2. On prépare le tableau de résultat
        $resultat = [
            'entrants' => [],
            'sortants' => [],
        ];

        // 3. On fait le tri ici, côté Repository
        foreach ($tousLesPrets as $pret) {
            if ($pret->getSens() === 'entrant') {
                $resultat['entrants'][] = $pret;
            } else {
                $resultat['sortants'][] = $pret;
            }
        }

        return $resultat;
    }
}
