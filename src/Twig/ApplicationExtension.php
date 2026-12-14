<?php
namespace App\Twig;
use App\Entity\User;
use App\Service\{ExerciseService,SystemSettings};
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
final class ApplicationExtension extends AbstractExtension {
 public function __construct(private Connection $db,private ExerciseService $exercises,private SystemSettings $settings,private RequestStack $requests,private TranslatorInterface $translator,private \App\Service\NavigationState $state,private \App\Service\AppearanceSettings $appearance) {}
 public function getFunctions(): array {return [new TwigFunction('snvlt_can_memberships',[$this,'canMemberships']),new TwigFunction('snvlt_slogan',[$this->appearance,'slogan']),new TwigFunction('snvlt_route_active',[$this->state,'active']),new TwigFunction('snvlt_admin_active',[$this->state,'administration']),new TwigFunction('snvlt_exercises',[$this->exercises,'allowed']),new TwigFunction('snvlt_password_strength',fn()=>(int)$this->requests->getSession()->get('snvlt_password_strength',0)),new TwigFunction('snvlt_login_exercises',[$this,'loginExercises']),new TwigFunction('snvlt_exercise',[$this->exercises,'current']),new TwigFunction('snvlt_notifications',[$this,'notifications']),new TwigFunction('snvlt_setting',[$this->settings,'get']),new TwigFunction('snvlt_text',[$this,'text'])];}
 public function canMemberships(User $u): bool {return in_array('ROLE_SUPER_ADMIN',$u->getRoles(),true) || (bool)$this->db->fetchOne('SELECT id FROM snvlt_organization WHERE manager_id=:id AND active=true',['id'=>$u->getId()]);}
 public function loginExercises(): array {try{return $this->db->fetchAllAssociative('SELECT id,year FROM snvlt_exercise ORDER BY year DESC');}catch(\Doctrine\DBAL\Exception){return [];}}
 public function notifications(User $u): array {return $this->db->fetchAllAssociative('SELECT * FROM snvlt_notification WHERE user_id=:u ORDER BY created_at DESC LIMIT 10',['u'=>$u->getId()]);}
 public function text(string $fr,string $en): string {return $this->requests->getCurrentRequest()?->getLocale()==='en'?$en:$fr;}
}
