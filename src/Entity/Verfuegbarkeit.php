<?php

namespace App\Entity;

use App\Repository\VerfuegbarkeitRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: VerfuegbarkeitRepository::class)]
#[ORM\UniqueConstraint(columns: ['mitarbeiter_id', 'tag'])]
class Verfuegbarkeit
{
    public const STATUS = [
        'ja' => 'Ja',
        'wenn_noetig' => 'Wenn nötig',
        'nein' => 'Nein',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Mitarbeiter $mitarbeiter = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private ?\DateTimeImmutable $tag = null;

    #[ORM\Column(length: 20)]
    private ?string $status = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMitarbeiter(): ?Mitarbeiter
    {
        return $this->mitarbeiter;
    }

    public function setMitarbeiter(?Mitarbeiter $mitarbeiter): static
    {
        $this->mitarbeiter = $mitarbeiter;

        return $this;
    }

    public function getTag(): ?\DateTimeImmutable
    {
        return $this->tag;
    }

    public function setTag(\DateTimeImmutable $tag): static
    {
        $this->tag = $tag;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }
}
