<?php

declare(strict_types=1);

namespace App\Image\Service;

use App\Image\Interfaces\ImageUploaderInterface;
use finfo;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;

final class ImageUploader implements ImageUploaderInterface
{
    // Taille maximale autorisée : 2 Mo (calculée en octets)
    private const MAX_SIZE = 2 * 1024 * 1024;

    // Liste des formats d'image autorisés (types MIME réels)
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpeg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function upload(
        UploadedFile $file,// le fichier envoyer par user 
        string $directory //dossier pour stockage 
        ): string {
        if (!$file->isValid()) {
            throw new RuntimeException('Invalid uploaded file.');
        }

        if ($file->getSize() > self::MAX_SIZE) {
            throw new RuntimeException('Image size must not exceed 2 MB.');
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());//lire le vraie type de MIME du fichier 

        if (!isset(self::ALLOWED_MIME_TYPES[$mimeType])) {
            throw new RuntimeException('Invalid image format.');
        }
        //@ c'est pour eviter d'afficher un warning PHP si le fichier est corrompu
        $imageInfo = @getimagesize($file->getPathname());

        if ($imageInfo === false || $imageInfo['mime'] !== $mimeType) {
            throw new RuntimeException('Uploaded file is not a valid image.');
        }

        $image = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($file->getPathname()),
            'image/png'  => @imagecreatefrompng($file->getPathname()),
            'image/webp' => @imagecreatefromwebp($file->getPathname()),
        };

        if ($image === false) {
            throw new RuntimeException('Unable to process image.');
        }

        if (!is_dir($directory) &&
            !mkdir($directory, 0750, true) &&
            !is_dir($directory)
        ) {
            imagedestroy($image);
            throw new RuntimeException('Unable to create image directory.');
        }
        //Generer un nom unique (UUID) et convertir en .webp
        $filename = Uuid::v4()->toRfc4122() . '.webp';
        $destination = rtrim($directory, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . $filename;

        $saved = imagewebp($image, $destination, 85);

        imagedestroy($image);

        if (!$saved) {
            throw new RuntimeException('Unable to save processed image.');
        }

        return $destination;//retourner le chemin final du fichier 
    }
}
