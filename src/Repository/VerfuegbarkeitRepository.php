<?php

namespace App\Repository;

use App\Entity\Mitarbeiter;
use App\Entity\Verfuegbarkeit;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

class VerfuegbarkeitRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Verfuegbarkeit::class);
    }

    public function findAmTag(\DateTimeImmutable $tag): array
    {
        return $this->createQueryBuilder('v')
            ->andWhere('v.tag = :tag')
            ->setParameter('tag', $tag, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->getResult();
    }

    public function loescheVonMitarbeiter(Mitarbeiter $mitarbeiter): int
    {
        return $this->createQueryBuilder('v')
            ->delete()
            ->andWhere('v.mitarbeiter = :m')
            ->setParameter('m', $mitarbeiter)
            ->getQuery()
            ->execute();
    }

    public function loescheAelterAls(\DateTimeImmutable $stichtag): int
    {
        return $this->createQueryBuilder('v')
            ->delete()
            ->andWhere('v.tag < :stichtag')
            ->setParameter('stichtag', $stichtag, Types::DATE_IMMUTABLE)
            ->getQuery()
            ->execute();
    }
}
