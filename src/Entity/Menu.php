<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity, ORM\Table(name: 'app_menu')]
#[ORM\Index(name: 'IDX_MENU_PARENT', columns: ['parent_id'])]
#[ORM\UniqueConstraint(name: 'UNIQ_MENU_CLASSNAME', columns: ['classname'])]
class Menu
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    #[ORM\Column(length: 120)] private string $name = '';
    #[ORM\Column(length: 30)] private string $icon = 'leaf';
    #[ORM\Column(length: 120, nullable: true)] private ?string $classname = null;
    #[ORM\Column] private int $position = 0;
    #[ORM\ManyToOne(targetEntity: self::class), ORM\JoinColumn(name: 'parent_id', onDelete: 'RESTRICT')] private ?self $parent = null;
    public function __construct() { $this->id=Uuid::v7()->toRfc4122(); }
    public function getId(): string { return $this->id; }
    public function getName(): string { return $this->name; }
}
