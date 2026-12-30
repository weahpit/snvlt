<?php

namespace App\Entity\Administration;

use App\Entity\References\Exploitant;
use App\Entity\References\Foret;
use App\Entity\User;
use App\Repository\Administration\FicheProspectionFcRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
#[ORM\Table(name: 'metier.fiche_prospection_fc')]
#[ORM\Entity(repositoryClass: FicheProspectionFcRepository::class)]
class FicheProspectionFc
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichier = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeInterface $created_at = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $created_by = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeInterface $updated_at = null;

    #[ORM\OneToMany(mappedBy: 'code_fiche_prospectionfc', targetEntity: InventaireForestier::class)]
    private Collection $inventaireForestiers;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $updated_by = null;

    #[ORM\OneToMany(mappedBy: 'code_fichefc', targetEntity: ProspectionTemp::class)]
    private Collection $prospectionfcTemps;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lien_complet = null;

    #[ORM\Column(nullable: true)]
    private ?bool $valide = null;

    #[ORM\Column(nullable: true)]
    private ?bool $inventaire_charge = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeInterface $date_inventaire = null;

    #[ORM\ManyToOne(inversedBy: 'ficheProspectionFcs')]
    private ?Foret $code_foret = null;

    #[ORM\ManyToOne(inversedBy: 'ficheProspections')]
    private ?User $userid = null;

    public function __construct()
    {
        $this->inventaireForestiers = new ArrayCollection();
        $this->prospectionfcTemps = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFichier(): ?string
    {
        return $this->fichier;
    }

    public function setFichier(string $fichier): static
    {
        $this->fichier = $fichier;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->created_at;
    }

    public function setCreatedAt(?\DateTimeInterface $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getCreatedBy(): ?string
    {
        return $this->created_by;
    }

    public function setCreatedBy(string $created_by): static
    {
        $this->created_by = $created_by;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?\DateTimeInterface $updated_at): static
    {
        $this->updated_at = $updated_at;

        return $this;
    }

    /**
     * @return Collection<int, InventaireForestier>
     */
    public function getInventaireForestiers(): Collection
    {
        return $this->inventaireForestiers;
    }

    public function addInventaireForestier(InventaireForestier $inventaireForestier): static
    {
        if (!$this->inventaireForestiers->contains($inventaireForestier)) {
            $this->inventaireForestiers->add($inventaireForestier);
            $inventaireForestier->setCodeFicheProspectionFc($this);
        }

        return $this;
    }

    public function removeInventaireForestier(InventaireForestier $inventaireForestier): static
    {
        if ($this->inventaireForestiers->removeElement($inventaireForestier)) {
            // set the owning side to null (unless already changed)
            if ($inventaireForestier->getCodeFicheProspectionFc() === $this) {
                $inventaireForestier->setCodeFicheProspectionFc(null);
            }
        }

        return $this;
    }

    public function getUpdatedBy(): ?string
    {
        return $this->updated_by;
    }

    public function setUpdatedBy(?string $updated_by): static
    {
        $this->updated_by = $updated_by;

        return $this;
    }

    /**
     * @return Collection<int, ProspectionTemp>
     */
    public function getProspectionTemps(): Collection
    {
        return $this->prospectionfcTemps;
    }

    public function addProspectionfcTemp(ProspectionTemp $prospectionfcTemp): static
    {
        if (!$this->prospectionfcTemps->contains($prospectionfcTemp)) {
            $this->prospectionfcTemps->add($prospectionfcTemp);
            $prospectionfcTemp->setCodeFichefc($this);
        }

        return $this;
    }

    public function removeProspectionfcTemp(ProspectionTemp $prospectionfcTemp): static
    {
        if ($this->prospectionfcTemps->removeElement($prospectionfcTemp)) {
            // set the owning side to null (unless already changed)
            if ($prospectionfcTemp->getCodeFichefc() === $this) {
                $prospectionfcTemp->setCodeFichefc(null);
            }
        }

        return $this;
    }

    public function getLienComplet(): ?string
    {
        return $this->lien_complet;
    }

    public function setLienComplet(?string $lien_complet): static
    {
        $this->lien_complet = $lien_complet;

        return $this;
    }

    public function isValide(): ?bool
    {
        return $this->valide;
    }

    public function setValide(?bool $valide): static
    {
        $this->valide = $valide;

        return $this;
    }
    public function isInventaireCharge(): ?bool
    {
        return $this->inventaire_charge;
    }

    public function setInventaireCharge(?bool $inventaire_charge): static
    {
        $this->inventaire_charge = $inventaire_charge;

        return $this;
    }

    public function getDateInventaire(): ?\DateTimeInterface
    {
        return $this->date_inventaire;
    }

    public function setDateInventaire(?\DateTimeInterface $date_inventaire): static
    {
        $this->date_inventaire = $date_inventaire;

        return $this;
    }

    public function getCodeForet(): ?Foret
    {
        return $this->code_foret;
    }

    public function setCodeForet(?Foret $code_foret): static
    {
        $this->code_foret = $code_foret;

        return $this;
    }

    /**
     * @return User|null
     */
    public function getUserId(): ?User
    {
        return $this->userid;
    }

    /**
     * @param User|null $userid
     */
    public function setUserId(?User $userid): void
    {
        $this->userid = $userid;
    }


}
