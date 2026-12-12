<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity, ORM\Table(name: 'group_permission')]
#[ORM\Index(name: 'IDX_PERMISSION_GROUP', columns: ['group_id'])]
#[ORM\Index(name: 'IDX_PERMISSION_MENU', columns: ['menu_id'])]
#[ORM\UniqueConstraint(name: 'UNIQ_GROUP_MENU', columns: ['group_id','menu_id'])]
class GroupPermission
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    #[ORM\ManyToOne(targetEntity: SystemGroup::class), ORM\JoinColumn(name: 'group_id', nullable: false, onDelete: 'CASCADE')] private SystemGroup $group;
    #[ORM\ManyToOne(targetEntity: Menu::class), ORM\JoinColumn(name: 'menu_id', nullable: false, onDelete: 'CASCADE')] private Menu $menu;
    #[ORM\Column] private int $mask = 0;
    public function __construct() { $this->id=Uuid::v7()->toRfc4122(); }
}
