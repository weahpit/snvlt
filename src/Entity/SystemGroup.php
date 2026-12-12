<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity, ORM\Table(name: 'system_group')]
#[ORM\Index(name: 'IDX_GROUP_PARENT', columns: ['parent_id'])]
#[ORM\Index(name: 'IDX_GROUP_OWNER', columns: ['owner_id'])]
class SystemGroup
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    #[ORM\Column(length: 120)] private string $name = '';
    #[ORM\Column] private bool $system = true;
    #[ORM\ManyToOne(targetEntity: self::class), ORM\JoinColumn(name: 'parent_id', onDelete: 'RESTRICT')] private ?self $parent = null;
    #[ORM\ManyToOne(targetEntity: User::class), ORM\JoinColumn(name: 'owner_id', onDelete: 'RESTRICT')] private ?User $owner = null;
    public function __construct() { $this->id=Uuid::v7()->toRfc4122(); }
    public function getId(): string { return $this->id; }
    public function getName(): string { return $this->name; }
    public function isSystem(): bool { return $this->system; }
    public function getParent(): ?self { return $this->parent; }
    public function getOwner(): ?User { return $this->owner; }
}
