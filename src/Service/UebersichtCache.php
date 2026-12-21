<?php

namespace App\Service;

use App\Repository\MitarbeiterRepository;
use App\Repository\VerfuegbarkeitRepository;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

class UebersichtCache
{
    private const TAG = 'uebersicht';

    public function __construct(
        private TagAwareCacheInterface $uebersichtCache,
        private MitarbeiterRepository $mitarbeiterRepo,
        private VerfuegbarkeitRepository $verfuegbarkeitRepo,
    ) {
    }

    /** @return array{mitarbeiter: list<array{id: int, benutzername: string}>, stimmen: array<int, string>} */
    public function laden(\DateTimeImmutable $tag): array
    {
        return $this->uebersichtCache->get('tag_'.$tag->format('Y-m-d'), function (ItemInterface $item) use ($tag): array {
            $item->tag([self::TAG, self::TAG.'_'.$tag->format('Y-m-d')]);

            $mitarbeiter = [];
            foreach ($this->mitarbeiterRepo->findBy([], ['benutzername' => 'ASC']) as $m) {
                if (!$m->isAdmin()) {
                    $mitarbeiter[] = ['id' => $m->getId(), 'benutzername' => $m->getBenutzername()];
                }
            }

            $stimmen = [];
            foreach ($this->verfuegbarkeitRepo->findAmTag($tag) as $v) {
                if (!$v->getMitarbeiter()->isAdmin()) {
                    $stimmen[$v->getMitarbeiter()->getId()] = $v->getStatus();
                }
            }

            return ['mitarbeiter' => $mitarbeiter, 'stimmen' => $stimmen];
        });
    }

    public function leeren(?\DateTimeImmutable $tag = null): void
    {
        $etikett = self::TAG;

        if ($tag !== null) {
            $etikett .= '_'.$tag->format('Y-m-d');
        }

        $this->uebersichtCache->invalidateTags([$etikett]);
    }
}
