<?php
namespace App\Entity;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;
#[ORM\Entity, ORM\Table(name: 'application_setting')]
#[ORM\UniqueConstraint(name: 'UNIQ_APPLICATION_SETTING_KEY',columns: ['setting_key'])]
class ApplicationSetting
{
    #[ORM\Id, ORM\Column(type: 'guid')] private string $id;
    #[ORM\Column(length: 80)] private string $settingKey='';
    #[ORM\Column(type: 'text')] private string $value='';
    public function __construct() { $this->id=Uuid::v7()->toRfc4122(); }
}
