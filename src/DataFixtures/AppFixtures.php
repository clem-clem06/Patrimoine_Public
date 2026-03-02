<?php

namespace App\DataFixtures;

use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    private UserPasswordHasherInterface $hasher;

    public function __construct(UserPasswordHasherInterface $hasher)
    {
        $this->hasher = $hasher;
    }

    public function load(ObjectManager $manager): void
    {
        // Création de l'Administrateur
        $admin = new Utilisateur();
        $admin->setIdentifiant('admin'); // Votre login

        // On définit le rôle (admin ou utilisateur selon votre BDD)
        // Note : Si setRoleString n'existe pas, essayez setRole('admin')
        $admin->setRoleString('admin');

        // On crypte le mot de passe qui est 'admin123' pour l'exemple
        $password = $this->hasher->hashPassword($admin, 'admin123');
        $admin->setPassword($password);

        $manager->persist($admin);
        $manager->flush();
    }
}
