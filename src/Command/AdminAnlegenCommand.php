<?php

namespace App\Command;

use App\Entity\Mitarbeiter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:admin-anlegen', description: 'Legt einen Admin-Mitarbeiter an')]
class AdminAnlegenCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('benutzername', InputArgument::REQUIRED, 'Login-Name')
            ->addArgument('passwort', InputArgument::OPTIONAL, 'Passwort (leer lassen = verdeckt abfragen)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $password = $input->getArgument('passwort') ?? $io->askHidden('Passwort');

        $admin = (new Mitarbeiter())
            ->setBenutzername($input->getArgument('benutzername'))
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, (string) $password));

        $this->em->persist($admin);
        $this->em->flush();
        var_dump($password);
        $io->success(sprintf('Admin ' . $admin->getBenutzername() . ' angelegt.'));

        return Command::SUCCESS;
    }
}
