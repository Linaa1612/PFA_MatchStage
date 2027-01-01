<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[AsEventListener]
final class AccountValidationListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if ($event->getRequest()->attributes->get('_route') !== 'api_users_update_me'
            || !$exception instanceof HttpExceptionInterface
            || !in_array($exception->getStatusCode(), [400, 415, 422], true)
        ) {
            return;
        }

        $errors = [];
        $previous = $exception->getPrevious();

        if ($previous instanceof ValidationFailedException) {
            foreach ($previous->getViolations() as $violation) {
                $errors[$violation->getPropertyPath()] = (string) $violation->getMessage();
            }
        }

        $event->setResponse(new JsonResponse([
            'success' => false,
            'message' => 'Invalid account information',
            'errors' => $errors,
        ], JsonResponse::HTTP_BAD_REQUEST));
    }
}