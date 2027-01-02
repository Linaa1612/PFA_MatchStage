<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\PasswordResetToken;
use App\Repository\Interfaces\PasswordResetTokenRepositoryInterface;
use App\Repository\Interfaces\UserRepositoryInterface;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class PasswordResetService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly PasswordResetTokenRepositoryInterface $tokens,
        private readonly MailerInterface $mailer,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function requestPasswordReset(string $email): void
    {
        $user = $this->users->getByEmail(trim($email));

        // Ne pas révéler si le compte existe ou non.
        if ($user === null || $user->getEmail() === null) {
            return;
        }

        // Générer un token aléatoire sécurisé.
        $plainToken = bin2hex(random_bytes(32));

        // Enregistrer uniquement le hash du token.
        $tokenHash = hash('sha256', $plainToken);

        // Durée de validité initiale : une heure.
        $expiresAt = new DateTimeImmutable('+1 hour');

        $resetToken = new PasswordResetToken(
            $user,
            $tokenHash,
            $expiresAt
        );

        $this->tokens->save($resetToken);

        // Email provisoire : le frontend n'est pas encore disponible.
        $emailMessage = (new Email())
            ->from('no-reply@example.com')
            ->to($user->getEmail())
            ->subject('Réinitialisation de votre mot de passe')
            ->text(
                "Bonjour {$user->getFirstName()},\n\n"
                . "Vous avez demandé la réinitialisation de votre mot de passe.\n\n"
                . "Votre token de réinitialisation est :\n"
                . $plainToken
                . "\n\nCe token est valable pendant une heure.\n"
                . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet email."
            );

        try {
            $this->mailer->send($emailMessage);
        } catch (TransportExceptionInterface $exception) {
            // Supprimer le token si l'envoi de l'email échoue.
            $this->tokens->remove($resetToken);

            $this->logger->error(
                'Password reset email could not be sent.',
                ['exception' => $exception]
            );
        }
    }
}
