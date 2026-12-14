<?php
namespace App\EventSubscriber;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
final class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array { return [KernelEvents::RESPONSE=>'onResponse']; }
    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) { return; }
        $response=$event->getResponse(); $r=$event->getRequest();
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->headers->set('Referrer-Policy','same-origin');
        $response->headers->set('X-Frame-Options','DENY');
        $response->headers->set('Permissions-Policy','camera=(), microphone=(), geolocation=()');
        $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'sha256-Jwkjv8zq8sOAYeThyn53LDCkpRdB3yETR+U7aVqzV98=' 'sha256-tub0uQj4eONJWz80S8GK/it2K8caCFMSplkDEDFrVHc='; style-src 'self'; img-src 'self'; font-src 'self'; connect-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
        $response->headers->set('Cache-Control','no-store, private');
        if ($r->isSecure()) { $response->headers->set('Strict-Transport-Security','max-age=31536000'); }
    }
}
