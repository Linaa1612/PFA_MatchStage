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

        $messages = [
            'api_users_update_me' => 'Invalid account information',
            'api_users_change_password' => 'Invalid password information',
            'api_users_list' => 'Invalid pagination parameters',
        ];
        $route = $event->getRequest()->attributes->get('_route');

        if (!isset($messages[$route])
            || !$exception instanceof HttpExceptionInterface
            || !in_array($exception->getStatusCode(), [400, 415, 422, 403], true)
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
            'message' => $exception->getStatusCode() === 403 ? 'Access denied' : $messages[$route],
            'errors' => $errors,
        ], JsonResponse::HTTP_BAD_REQUEST));
    }
}