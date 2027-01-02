<?php

declare(strict_types=1);

namespace App\Image\Interfaces;

use Symfony\Component\HttpFoundation\File\UploadedFile;

interface ImageUploaderInterface
{
    public function upload( UploadedFile $file,string $directory): string;
}
