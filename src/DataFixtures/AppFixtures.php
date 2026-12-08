<?php

namespace App\DataFixtures;

use App\Entity\Chambre;
use App\Entity\Lit;
use App\Entity\Patient;
use App\Entity\Sejour;
use App\Entity\Service;
use App\Entity\Utilisateur;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Services
        $cardio = (new Service())->setNom('Cardiologie');
        $chirurgie = (new Service())->setNom('Chirurgie');
        $pediatrie = (new Service())->setNom('Pédiatrie');
        $manager->persist($cardio);
        $manager->persist($chirurgie);
        $manager->persist($pediatrie);

        // 2. Chambres et Lits
        $chambre101 = (new Chambre())->setNumero('101')->setService($cardio);
        $chambre102 = (new Chambre())->setNumero('102')->setService($cardio);
        $chambre201 = (new Chambre())->setNumero('201')->setService($chirurgie);
        $chambre202 = (new Chambre())->setNumero('202')->setService($chirurgie);
        foreach ([$chambre101, $chambre102, $chambre201, $chambre202] as $chambre) {
            $manager->persist($chambre);
        }

        $lit101A = (new Lit())->setNumero('101-A')->setChambre($chambre101);
        $lit101B = (new Lit())->setNumero('101-B')->setChambre($chambre101);
        $lit102A = (new Lit())->setNumero('102-A')->setChambre($chambre102);
        $lit102B = (new Lit())->setNumero('102-B')->setChambre($chambre102);
        $lit201A = (new Lit())->setNumero('201-A')->setChambre($chambre201);
        $lit201B = (new Lit())->setNumero('201-B')->setChambre($chambre201);
        $lit202A = (new Lit())->setNumero('202-A')->setChambre($chambre202);
        $lit202B = (new Lit())->setNumero('202-B')->setChambre($chambre202);
        foreach ([$lit101A, $lit101B, $lit102A, $lit102B, $lit201A, $lit201B, $lit202A, $lit202B] as $lit) {
            $manager->persist($lit);
        }

        // 3. Utilisateurs (1 admin + 2 infirmiers sur 2 services différents)
        $admin = (new Utilisateur())
            ->setEmail('admin@hopital.fr')
            ->setNom('Dupont')
            ->setPrenom('Claire')
            ->setRoles(['ROLE_ADMIN'])
            ->setService(null);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $infirmierCardio = (new Utilisateur())
            ->setEmail('infirmier.cardio@hopital.fr')
            ->setNom('Martin')
            ->setPrenom('Lucas')
            ->setRoles(['ROLE_INFIRMIER'])
            ->setService($cardio);
        $infirmierCardio->setPassword($this->passwordHasher->hashPassword($infirmierCardio, 'infirmier123'));
        $manager->persist($infirmierCardio);

        $infirmierChirurgie = (new Utilisateur())
            ->setEmail('infirmier.chirurgie@hopital.fr')
            ->setNom('Bernard')
            ->setPrenom('Sophie')
            ->setRoles(['ROLE_INFIRMIER'])
            ->setService($chirurgie);
        $infirmierChirurgie->setPassword($this->passwordHasher->hashPassword($infirmierChirurgie, 'infirmier123'));
        $manager->persist($infirmierChirurgie);

        $extraUsers = [
            ['admin2@hopital.fr', 'Leroy', 'Thomas', ['ROLE_ADMIN'], null, 'admin123'],
            ['infirmier.cardio2@hopital.fr', 'Roux', 'Emma', ['ROLE_INFIRMIER'], $cardio, 'infirmier123'],
            ['infirmier.chirurgie2@hopital.fr', 'Garnier', 'Hugo', ['ROLE_INFIRMIER'], $chirurgie, 'infirmier123'],
            ['infirmier.pediatre@hopital.com', 'Mercier', 'Julie', ['ROLE_INFIRMIER'], $pediatrie, 'infirmier123'],
        ];

        foreach ($extraUsers as [$email, $nom, $prenom, $roles, $service, $plainPassword]) {
            $user = (new Utilisateur())
                ->setEmail($email)
                ->setNom($nom)
                ->setPrenom($prenom)
                ->setRoles($roles)
                ->setService($service);
            $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
            $manager->persist($user);
        }

        // 4. Patients
        $p1 = (new Patient())
            ->setNom('Moreau')
            ->setPrenom('Jean')
            ->setDateNaissance(new \DateTime('1965-04-12'))
            ->setAdresse('12 rue des Lilas, 75011 Paris')
            ->setNumTel('0612345678');

        $p2 = (new Patient())
            ->setNom('Lefevre')
            ->setPrenom('Marie')
            ->setDateNaissance(new \DateTime('1982-09-25'))
            ->setAdresse('45 avenue Jean Jaurès, 69007 Lyon')
            ->setNumTel('0623456789');

        $p3 = (new Patient())
            ->setNom('Petit')
            ->setPrenom('Paul')
            ->setDateNaissance(new \DateTime('1954-11-03'))
            ->setAdresse('8 impasse Victor Hugo, 33000 Bordeaux')
            ->setNumTel('0634567890');

        $p4 = (new Patient())
            ->setNom('Durand')
            ->setPrenom('Sophie')
            ->setDateNaissance(new \DateTime('1990-02-18'))
            ->setAdresse('27 boulevard Pasteur, 44000 Nantes')
            ->setNumTel('0645678901');

        $p5 = (new Patient())
            ->setNom('Roux')
            ->setPrenom('Antoine')
            ->setDateNaissance(new \DateTime('1973-07-30'))
            ->setAdresse('3 rue de la République, 31000 Toulouse')
            ->setNumTel('0656789012');

        $p6 = (new Patient())
            ->setNom('Garnier')
            ->setPrenom('Camille')
            ->setDateNaissance(new \DateTime('1998-12-05'))
            ->setAdresse('19 rue Nationale, 59000 Lille')
            ->setNumTel('0667890123');

        foreach ([$p1, $p2, $p3, $p4, $p5, $p6] as $patient) {
            $manager->persist($patient);
        }

        // 5. Séjours dans chaque état (Cardiologie et Chirurgie)
        $today = new \DateTime('today');

        // --- CARDIOLOGIE ---
        // Arrivée prévue aujourd'hui (pas encore arrivé)
        $s1 = (new Sejour())
            ->setPatient($p1)
            ->setLit($lit101A)
            ->setDateDebut(clone $today)
            ->setDateFin((clone $today)->modify('+3 days'))
            ->setCommentaire('Bilan cardiologique complet prévu.');

        // Séjour ambulatoire débutant aujourd'hui (pas encore arrivé)
        $s2 = (new Sejour())
            ->setPatient($p2)
            ->setLit($lit102A)
            ->setDateDebut(clone $today)
            ->setDateFin(clone $today)
            ->setCommentaire('Ambulatoire : pose de holter sur la journée.');

        // Séjour débutant aujourd'hui et déjà arrivé
        $s3 = (new Sejour())
            ->setPatient($p5)
            ->setLit($lit102B)
            ->setDateDebut(clone $today)
            ->setDateFin((clone $today)->modify('+4 days'))
            ->setDateArrivee((clone $today)->setTime(8, 30))
            ->setCommentaire('Patient arrivé à jeun à 8h30.');

        // Séjour en cours (arrivé avant-hier, pas encore sorti)
        $s4 = (new Sejour())
            ->setPatient($p3)
            ->setLit($lit101B)
            ->setDateDebut((clone $today)->modify('-2 days'))
            ->setDateFin((clone $today)->modify('+2 days'))
            ->setDateArrivee((clone $today)->modify('-2 days')->setTime(9, 15))
            ->setCommentaire('Sous surveillance tensionnelle.');

        // Séjour passé terminé
        $s5 = (new Sejour())
            ->setPatient($p4)
            ->setLit($lit101A)
            ->setDateDebut((clone $today)->modify('-10 days'))
            ->setDateFin((clone $today)->modify('-6 days'))
            ->setDateArrivee((clone $today)->modify('-10 days')->setTime(10, 0))
            ->setDateSortie((clone $today)->modify('-6 days')->setTime(11, 20))
            ->setCommentaire('Sortie autorisée avec ordonnance de suivi.');

        // Séjours à venir
        $s6 = (new Sejour())
            ->setPatient($p6)
            ->setLit($lit101A)
            ->setDateDebut((clone $today)->modify('+2 days'))
            ->setDateFin((clone $today)->modify('+5 days'))
            ->setCommentaire('Échographie cardiaque programmée.');

        $s7 = (new Sejour())
            ->setPatient($p1)
            ->setLit($lit101B)
            ->setDateDebut((clone $today)->modify('+7 days'))
            ->setDateFin((clone $today)->modify('+10 days'))
            ->setCommentaire('Contrôle post-traitement.');

        // --- CHIRURGIE ---
        // Arrivée prévue aujourd'hui (pas encore arrivé)
        $s8 = (new Sejour())
            ->setPatient($p4)
            ->setLit($lit201A)
            ->setDateDebut(clone $today)
            ->setDateFin((clone $today)->modify('+2 days'))
            ->setCommentaire('Intervention orthopédique programmée.');

        // Séjour en cours
        $s9 = (new Sejour())
            ->setPatient($p6)
            ->setLit($lit201B)
            ->setDateDebut((clone $today)->modify('-1 day'))
            ->setDateFin((clone $today)->modify('+3 days'))
            ->setDateArrivee((clone $today)->modify('-1 day')->setTime(14, 0))
            ->setCommentaire('Post-opératoire stable.');

        // Séjour passé terminé
        $s10 = (new Sejour())
            ->setPatient($p5)
            ->setLit($lit202A)
            ->setDateDebut((clone $today)->modify('-8 days'))
            ->setDateFin((clone $today)->modify('-5 days'))
            ->setDateArrivee((clone $today)->modify('-8 days')->setTime(8, 0))
            ->setDateSortie((clone $today)->modify('-5 days')->setTime(10, 30))
            ->setCommentaire('Cicatrisation satisfaisante.');

        // Séjour à venir
        $s11 = (new Sejour())
            ->setPatient($p2)
            ->setLit($lit202B)
            ->setDateDebut((clone $today)->modify('+4 days'))
            ->setDateFin((clone $today)->modify('+6 days'))
            ->setCommentaire('Chirurgie ambulatoire / courte durée.');

        foreach ([$s1, $s2, $s3, $s4, $s5, $s6, $s7, $s8, $s9, $s10, $s11] as $sejour) {
            $manager->persist($sejour);
        }

        $manager->flush();
    }
}
