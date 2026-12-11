<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;

/**
 * Envoi des e-mails du site (confirmations, liste d'attente, carte cadeau).
 * En local, Mailpit les attrape tous : http://localhost:8025.
 * Un e-mail qui ne part pas ne doit jamais faire échouer une réservation déjà enregistrée :
 * l'erreur est seulement notée dans les logs.
 */
final class Notificateur
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
        #[Autowire(env: 'MAILER_FROM')] private readonly string $expediteur,
    ) {
    }

    /** @param array<string, mixed> $contexte variables du template */
    public function envoyer(string $destinataire, string $sujet, string $template, array $contexte = []): void
    {
        $email = (new TemplatedEmail())
            ->from($this->expediteur)
            ->to($destinataire)
            ->subject($sujet)
            ->htmlTemplate('emails/'.$template.'.html.twig')
            ->context($contexte);

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $e) {
            $this->logger->error('E-mail non envoyé : {message}', ['message' => $e->getMessage(), 'sujet' => $sujet]);
        }
    }
}
