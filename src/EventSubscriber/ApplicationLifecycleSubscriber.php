<?php
namespace App\EventSubscriber;
use App\Entity\User;
use App\Service\{AuditService,ExerciseService,SystemSettings};
use Doctrine\DBAL\Connection;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\{KernelEvents,Event\RequestEvent,Event\ResponseEvent,Event\ExceptionEvent};
use Symfony\Component\HttpFoundation\{Response,RedirectResponse};
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Uid\Uuid;
use Twig\Environment;
use Psr\Log\LoggerInterface;
final class ApplicationLifecycleSubscriber implements EventSubscriberInterface {
 public function __construct(private Connection $db,private TokenStorageInterface $tokens,private SystemSettings $settings,private ExerciseService $exercises,private AuditService $audit,private UrlGeneratorInterface $urls,private Environment $twig,private LoggerInterface $logger,private \Symfony\Component\Translation\LocaleSwitcher $locales) {}
 public static function getSubscribedEvents(): array {return [KernelEvents::REQUEST=>['request',0],KernelEvents::RESPONSE=>['response',0],KernelEvents::EXCEPTION=>['error',-64]];}
 public function request(RequestEvent $event): void {
  if(!$event->isMainRequest()){return;}$r=$event->getRequest();if($r->isMethod('POST') && $r->request->has('password')){$r->getSession()->set('snvlt_password_strength',(new \App\Security\PasswordStrength())->score($r->request->getString('password')));}$u=$this->tokens->getToken()?->getUser();
  if(!$u instanceof User){return;}
  $r->setLocale($u->getLocale());$this->locales->setLocale($u->getLocale());if(in_array($r->attributes->get('_route'),['app_portal','app_portal_alias','app_public_document','app_complaint','app_register','app_login','app_otp','app_login_image','app_appearance_css','app_brand_logo','app_brand_background','app_menu_icon'],true)){return;}$session=$r->getSession();$key=hash('sha256',$session->getId());
  $timeout=max(1,min(1440,(int)$this->settings->get('idle_minutes','30')))*60;
  $state=$this->db->fetchAssociative('SELECT * FROM snvlt_session WHERE session_key=:k',['k'=>$key]);
  $last=$session->get('snvlt_last_activity',time());
  if(!$u->isActive() || ($state && filter_var($state['revoked'],FILTER_VALIDATE_BOOL)) || time()-(int)$last>$timeout){
   $this->db->executeStatement('UPDATE snvlt_session SET revoked=true WHERE session_key=:k',['k'=>$key]);
   $this->audit->log($u,'session.expired','session');$this->tokens->setToken(null);$session->invalidate();$session->getFlashBag()->add('error','Session expirée. Reconnectez-vous.');
   $event->setResponse(new RedirectResponse($this->urls->generate('app_login')));return;
  }
  if($this->settings->get('maintenance','0')==='1' && !in_array('ROLE_SUPER_ADMIN',$u->getRoles(),true) && $r->attributes->get('_route')!=='app_logout'){
   $event->setResponse(new Response($this->twig->render('system/error.html.twig',['status'=>503,'message'=>'SNVLT est en maintenance.','reference'=>'MAINTENANCE']),503,['Retry-After'=>'900']));return;
  }
  if($u->mustChangePassword() && !in_array($r->attributes->get('_route'),['app_profile','app_photo','app_logout'],true)){$event->setResponse(new RedirectResponse($this->urls->generate('app_profile')));return;}
  if(!$u->mustChangePassword() && !$this->exercises->current($u) && !in_array($r->attributes->get('_route'),['app_exercise_choose','app_exercise_select','app_logout','admin_exercises','admin_exercise_create','admin_exercise_extend','admin_exercise_close'],true)){
   $event->setResponse(new RedirectResponse($this->urls->generate('app_exercise_choose')));return;
  }
  // Requests initiated by the notification feed do not extend inactivity.
  if($r->attributes->get('_route')!=='app_notification_feed'){
   $session->set('snvlt_last_activity',time());
   $this->db->executeStatement('INSERT INTO snvlt_session(id,user_id,session_key,last_activity,revoked) VALUES(:id,:u,:k,:n,false) ON CONFLICT(session_key) DO UPDATE SET last_activity=EXCLUDED.last_activity',['id'=>Uuid::v7()->toRfc4122(),'u'=>$u->getId(),'k'=>$key,'n'=>time()]);
   $this->db->executeStatement('UPDATE app_user SET last_activity=:n WHERE id=:u',['n'=>time(),'u'=>$u->getId()]);
  }
 }
 public function response(ResponseEvent $event): void {
  if(!$event->isMainRequest()){return;}$r=$event->getRequest();if($r->isMethod('POST') && $r->request->has('password')){$r->getSession()->set('snvlt_password_strength',(new \App\Security\PasswordStrength())->score($r->request->getString('password')));}$u=$this->tokens->getToken()?->getUser();$route=(string)$r->attributes->get('_route');
  if($u instanceof User && !in_array($route,['app_notification_feed','app_photo'],true)){
   try{$this->audit->log($u,($r->isMethod('GET')?'page.view':'request.'.$r->getMethod()),$route,['status'=>$event->getResponse()->getStatusCode()]);}
   catch(\Throwable $e){$this->logger->error('Écriture audit impossible',['exception'=>$e]);}
  }
 }
 public function error(ExceptionEvent $event): void {
  if(!$event->isMainRequest()){return;}$e=$event->getThrowable();$u=$this->tokens->getToken()?->getUser();
  if($e instanceof AccessDeniedException && !$u instanceof User){return;}$status=$e instanceof AccessDeniedException?403:($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface?$e->getStatusCode():500);
  $reference=substr(hash('sha256',random_bytes(16)),0,12);$this->logger->error('SNVLT erreur '.$reference,['exception'=>$e]);
  if($status===403 && $u instanceof User && !$event->getRequest()->isXmlHttpRequest()){
   $event->getRequest()->getSession()->getFlashBag()->add('error','Accès refusé. Référence technique : '.$reference);
   $route=$this->exercises->current($u)?'app_dashboard':'app_exercise_choose';
   if($event->getRequest()->attributes->get('_route')!==$route){$event->setResponse(new RedirectResponse($this->urls->generate($route)));return;}
  }
  $message=match($status){403=>'Vous ne disposez pas des droits nécessaires.',404=>'La page demandée est introuvable.',503=>'Le service est temporairement indisponible.',default=>'Une erreur est survenue. Contactez l’administrateur avec la référence ci-dessous.'};
  $event->setResponse(new Response($this->twig->render('system/error.html.twig',compact('status','message','reference')),$status));
 }
}
