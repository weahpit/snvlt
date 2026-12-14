<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
#[ORM\Entity]
#[ORM\Table(name: 'app_user')]
#[ORM\Index(name: 'IDX_USER_GROUP', columns: ['group_id'])]
#[ORM\UniqueConstraint(name: 'UNIQ_APP_USER_EMAIL', columns: ['email'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    public function __construct() { $this->id = Uuid::v7()->toRfc4122(); }
    #[ORM\Column(length: 180)] private string $email = '';
    #[ORM\Column(length: 100)] private string $displayName = '';
    #[ORM\Column] private array $roles = [];
    #[ORM\Column] private string $password = '';
    #[ORM\Column(options: ['default'=>false])] private bool $mustChangePassword = false;
    public function mustChangePassword(): bool {return $this->mustChangePassword;}
    public function setMustChangePassword(bool $value): static {$this->mustChangePassword=$value;return $this;}
    #[ORM\Column(options: ['default'=>false])] private bool $twoFactorEnabled = false;
    #[ORM\Column(length: 24, options: ['default'=>'foret'])] private string $theme = 'foret';
    public const OPERATORS = ['MINEF','EXPLOITANT FORESTIER','TRANSFORMATEUR DU BOIS','EXPORTATEUR','DIRECTION REGIONALE','DIRECTION DEPARTEMENTALE','CANTONNEMENT FORESTIER','COMMERCANT','OBSERVATEUR INDEPENDANT','POSTE DE CONTROLE','SODEFOR'];
    #[ORM\Column(length: 40, nullable: true)] private ?string $operatorKey = null;
    #[ORM\Column(length: 180, nullable: true)] private ?string $structureName = null;
    #[ORM\ManyToOne(targetEntity: SystemGroup::class), ORM\JoinColumn(name: 'group_id', onDelete: 'RESTRICT')] private ?SystemGroup $group = null;
    public function getOperatorKey(): ?string { return $this->operatorKey; }
    public function setOperatorKey(string $v): static { if (!in_array($v,self::OPERATORS,true)) { throw new \InvalidArgumentException('Opérateur inconnu.'); } $this->operatorKey=$v; return $this; }
    public function getStructureName(): ?string { return $this->structureName; }
    public function setStructureName(string $v): static { $this->structureName=$v; return $this; }
    public function getGroup(): ?SystemGroup { return $this->group; }
    public function setGroup(?SystemGroup $group): static { $this->group=$group; return $this; }
    #[ORM\Column(length: 100)] private string $firstName = '';
    #[ORM\Column(length: 100)] private string $lastName = '';
    #[ORM\Column(length: 30)] private string $mobile = '';
    #[ORM\Column(length: 2)] private string $locale = 'fr';
    #[ORM\Column] private bool $active = true;
    #[ORM\Column(type: 'guid',nullable: true)] private ?string $organizationId = null;
    #[ORM\Column(length: 80,nullable: true)] private ?string $photoName = null;
    #[ORM\Column(type: 'bigint',options: ['default'=>0])] private int $lastActivity = 0;
    public function getFirstName(): string { return $this->firstName; }
    public function getLastName(): string { return $this->lastName; }
    public function setNames(string $first,string $last): static { $this->firstName=$first;$this->lastName=$last;$this->displayName=trim($first.' '.$last);return $this; }
    public function getMobile(): string { return $this->mobile; }
    public function setMobile(string $v): static { $this->mobile=$v;return $this; }
    public function getLocale(): string { return $this->locale; }
    public function setLocale(string $v): static { if (!in_array($v,['fr','en'],true)) {throw new \InvalidArgumentException('Langue invalide.');}$this->locale=$v;return $this; }
    public function isActive(): bool { return $this->active; }
    public function setActive(bool $v): static { $this->active=$v;return $this; }
    public function getOrganizationId(): ?string { return $this->organizationId; }
    public function setOrganizationId(?string $v): static { $this->organizationId=$v;return $this; }
    public function getPhotoName(): ?string { return $this->photoName; }
    public function setPhotoName(?string $v): static { $this->photoName=$v;return $this; }
    public function getLastActivity(): int { return $this->lastActivity; }
    public function getId(): string { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function setEmail(string $v): static { $this->email = mb_strtolower(trim($v)); return $this; }
    public function getDisplayName(): string { return $this->displayName; }
    public function setDisplayName(string $v): static { $this->displayName = $v; return $this; }
    public function getUserIdentifier(): string { return $this->email; }
    public function getRoles(): array { return array_unique([...$this->roles, 'ROLE_USER']); }
    public function setRoles(array $v): static { $this->roles = $v; return $this; }
    public function getPassword(): string { return $this->password; }
    public function setPassword(string $v): static { $this->password = $v; return $this; }
    public function eraseCredentials(): void {}
    public function isTwoFactorEnabled(): bool { return $this->twoFactorEnabled; }
    public function setTwoFactorEnabled(bool $v): static { $this->twoFactorEnabled = $v; return $this; }
    public function getTheme(): string { return $this->theme; }
    public function setTheme(string $v): static { $this->theme = $v; return $this; }
}
