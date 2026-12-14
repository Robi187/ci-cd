<?php

namespace App\Command;

use App\Repository\VerfuegbarkeitRepository;
use App\Service\UebersichtCache;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:alte-stimmen-loeschen', description: 'Löscht Stimmen, die älter als die Aufbewahrungsfrist sind')]
class AlteStimmenLoeschenCommand extends Command
{
    public function __construct(
        private VerfuegbarkeitRepository $repo,
        private UebersichtCache $uebersichtCache,
        #[Autowire('%app.aufbewahrung_tage%')]
        private int $aufbewahrungTage,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $stichtag = new \DateTimeImmutable(sprintf('today -%d days', $this->aufbewahrungTage));
        $anzahl = $this->repo->loescheAelterAls($stichtag);
        $this->uebersichtCache->leeren();

        (new SymfonyStyle($input, $output))->success(sprintf(
            '%d Stimme(n) vor dem %s gelöscht (Aufbewahrung: %d Tage).',
            $anzahl,
            $stichtag->format('d.m.Y'),
            $this->aufbewahrungTage,
        ));

        return Command::SUCCESS;
    }
}
