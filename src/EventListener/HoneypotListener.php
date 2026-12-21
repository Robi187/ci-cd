<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;

/**
 * Honeypot: Das Login-Formular hat ein für Menschen unsichtbares Feld "website".
 * Bots füllen es aus – dann wird die Anmeldung abgelehnt, noch bevor das Passwort geprüft wird.
 */
#[AsEventListener(event: CheckPassportEvent::class, priority: 1024)]
class HoneypotListener
{
    public const FELD = 'website';

    public function __construct(private RequestStack $requestStack)
    {
    }

    public function __invoke(CheckPassportEvent $event): void
    {
        $request = $this->requestStack->getCurrentRequest();

        if ($request && $request->request->get(self::FELD, '') !== '') {
            throw new CustomUserMessageAuthenticationException('Honeypot ausgefüllt.');
        }
    }
}
