<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\StudentProfile;
use App\Entity\User;
use App\Repository\Interfaces\StudentProfileRepositoryInterface;
use App\Service\Interfaces\StudentProfileServiceInterface;
use App\Image\Interfaces\ImageUploaderInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use DomainException;

final class StudentProfileService implements StudentProfileServiceInterface
   {
       public function __construct(
        private readonly StudentProfileRepositoryInterface $studentProfileRepository,
        private readonly ImageUploaderInterface $imageUploader){
       }
      
       public function createProfile(
       User $user,
       ?string $description,
       ?UploadedFile $photo
        ): StudentProfile {
       if ($this->studentProfileRepository->getByUserId($user->getId()) !== null) {
           throw new DomainException('Student profile already exists.');
       }

       $photoPath = null;

       if ($photo !== null) {
           $directory = dirname(__DIR__, 2) . '/var/uploads/profiles';

           $photoPath = $this->imageUploader->upload(
               $photo,
               $directory
           );
       }

       $profile = new StudentProfile(
           $user,
           $description,
           $photoPath
       );

       $this->studentProfileRepository->save($profile);

       return $profile;
   }
    public function getProfile(User $user): ?StudentProfile
    {
        return $this->studentProfileRepository->getByUserId(
            $user->getId()
        );
    }
    public function updateDescription(User $user,string $description): StudentProfile {

            $profile = $this->studentProfileRepository->getByUserId(
                $user->getId()
            );

            if ($profile === null) {
                throw new DomainException('Student profile not found.');
            }

            $profile->setDescription($description);

            $this->studentProfileRepository->save($profile);

            return $profile;
        }
        public function updatePhoto(User $user,UploadedFile $photo): StudentProfile {

                // 1. Récupérer le profil étudiant
                $profile = $this->studentProfileRepository->getByUserId(
                    $user->getId()
                );

                if ($profile === null) {
                    throw new DomainException('Student profile not found.');
                }

                // 2. Définir le dossier de stockage
                $directory = dirname(__DIR__, 2) . '/var/uploads/profiles';

                // 3. Upload sécurisé de la nouvelle photo
                $photoPath = $this->imageUploader->upload($photo,$directory);

                // 4. Modifier le chemin de la photo
                $profile->setPhoto($photoPath);

                // 5. Enregistrer la modification
                $this->studentProfileRepository->save($profile);

                return $profile;
            }
}