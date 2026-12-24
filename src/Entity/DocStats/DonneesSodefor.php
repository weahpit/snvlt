<?php

namespace App\Entity\DocStats;

use App\Repository\DocStats\DonneesSodeforRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Table(name: 'metier.donnees_sodefor')]
#[ORM\Entity(repositoryClass: DonneesSodeforRepository::class)]
class DonneesSodefor
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 25, nullable: true)]
    private ?string $numero_feuillet = null;

    #[ORM\Column(length: 3, nullable: true)]
    private ?string $code_usine = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_chargement = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $ugf = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $cg = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $foret = null;

    #[ORM\Column(length: 4, nullable: true)]
    private ?string $code_exploitant = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $exploitant = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $essence = null;

    #[ORM\Column(length: 4)]
    private ?string $code_essence = null;

    #[ORM\Column(length: 4, nullable: true)]
    private ?string $zh = null;

    #[ORM\Column(nullable: true)]
    private ?float $x = null;

    #[ORM\Column(nullable: true)]
    private ?float $y = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $numero_tige = null;

    #[ORM\Column(length: 1, nullable: true)]
    private ?string $lettre_tige = null;

    #[ORM\Column(nullable: true)]
    private ?int $longueur = null;

    #[ORM\Column(nullable: true)]
    private ?int $diametre = null;

    #[ORM\Column(nullable: true)]
    private ?float $volume = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumeroFeuillet(): ?string
    {
        return $this->numero_feuillet;
    }

    public function setNumeroFeuillet(?string $numero_feuillet): static
    {
        $this->numero_feuillet = $numero_feuillet;

        return $this;
    }

    public function getCodeUsine(): ?string
    {
        return $this->code_usine;
    }

    public function setCodeUsine(?string $code_usine): static
    {
        $this->code_usine = $code_usine;

        return $this;
    }

    public function getDateChargement(): ?\DateTimeInterface
    {
        return $this->date_chargement;
    }

    public function setDateChargement(?\DateTimeInterface $date_chargement): static
    {
        $this->date_chargement = $date_chargement;

        return $this;
    }

    public function getUgf(): ?string
    {
        return $this->ugf;
    }

    public function setUgf(?string $ugf): static
    {
        $this->ugf = $ugf;

        return $this;
    }

    public function getCg(): ?string
    {
        return $this->cg;
    }

    public function setCg(?string $cg): static
    {
        $this->cg = $cg;

        return $this;
    }

    public function getForet(): ?string
    {
        return $this->foret;
    }

    public function setForet(?string $foret): static
    {
        $this->foret = $foret;

        return $this;
    }

    public function getCodeExploitant(): ?string
    {
        return $this->code_exploitant;
    }

    public function setCodeExploitant(?string $code_exploitant): static
    {
        $this->code_exploitant = $code_exploitant;

        return $this;
    }

    public function getExploitant(): ?string
    {
        return $this->exploitant;
    }

    public function setExploitant(?string $exploitant): static
    {
        $this->exploitant = $exploitant;

        return $this;
    }

    public function getEssence(): ?string
    {
        return $this->essence;
    }

    public function setEssence(?string $essence): static
    {
        $this->essence = $essence;

        return $this;
    }

    public function getCodeEssence(): ?string
    {
        return $this->code_essence;
    }

    public function setCodeEssence(string $code_essence): static
    {
        $this->code_essence = $code_essence;

        return $this;
    }

    public function getZh(): ?string
    {
        return $this->zh;
    }

    public function setZh(?string $zh): static
    {
        $this->zh = $zh;

        return $this;
    }

    public function getX(): ?float
    {
        return $this->x;
    }

    public function setX(?float $x): static
    {
        $this->x = $x;

        return $this;
    }

    public function getY(): ?float
    {
        return $this->y;
    }

    public function setY(?float $y): static
    {
        $this->y = $y;

        return $this;
    }

    public function getNumeroTige(): ?string
    {
        return $this->numero_tige;
    }

    public function setNumeroTige(?string $numero_tige): static
    {
        $this->numero_tige = $numero_tige;

        return $this;
    }

    public function getLettreTige(): ?string
    {
        return $this->lettre_tige;
    }

    public function setLettreTige(?string $lettre_tige): static
    {
        $this->lettre_tige = $lettre_tige;

        return $this;
    }

    public function getLongueur(): ?int
    {
        return $this->longueur;
    }

    public function setLongueur(?int $longueur): static
    {
        $this->longueur = $longueur;

        return $this;
    }

    public function getDiametre(): ?int
    {
        return $this->diametre;
    }

    public function setDiametre(?int $diametre): static
    {
        $this->diametre = $diametre;

        return $this;
    }

    public function getVolume(): ?float
    {
        return $this->volume;
    }

    public function setVolume(?float $volume): static
    {
        $this->volume = $volume;

        return $this;
    }
}
