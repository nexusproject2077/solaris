<?php
namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name:'solaris:admin:create', description:'Create a new administrator interactively')]
final class CreateAdminCommand extends Command
{
    public function __construct(private UserRepository $users, private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher) { parent::__construct(); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input,$output);
        if (!$input->isInteractive()) { $io->error('Mode interactif obligatoire.'); return Command::FAILURE; }
        $email = trim((string)$io->ask('Adresse e-mail du nouvel administrateur'));
        if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>180 || $this->users->findOneBy(['email'=>$email])) {
            $io->error('Adresse invalide ou compte déjà existant. Aucun compte modifié.');
            return Command::FAILURE;
        }
        $password = (string)$io->askHidden('Mot de passe (12 caractères minimum)');
        $confirmation = (string)$io->askHidden('Confirmer le mot de passe');
        if (strlen($password)<12 || strlen($password)>4096 || $password!==$confirmation) {
            $io->error('Mot de passe invalide ou confirmation différente.');
            return Command::FAILURE;
        }
        $user = (new User())->setEmail($email)->setNom('Solaris')->setPrenom('Administration')->setRoles(['ROLE_ADMIN']);
        $user->setPassword($this->hasher->hashPassword($user,$password));
        $this->em->persist($user);
        $this->em->flush();
        $io->success('Administrateur créé. Connectez-vous avec ce compte pour accéder à /admin/.');
        return Command::SUCCESS;
    }
}
