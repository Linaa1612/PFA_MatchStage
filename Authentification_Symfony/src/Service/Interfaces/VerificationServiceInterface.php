<?php

namespace App\Service\Interfaces;

use App\Entity\User;

interface VerificationServiceInterface
{
   
    //Envoie un code OTP pour vérifier le contact lors de l'inscription.
    
    public function sendRegistrationVerification(User $user): void;


    //Envoie un code OTP pour vérifier l'identité de l'utilisateur lors du Login.

    //public function sendLoginVerification(User $user): void;


    //Vérifie la validité du code OTP envoyé lors du Login.

    //public function verifyLoginCode(User $user, string $code): bool;
}