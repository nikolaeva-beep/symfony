<?php

namespace App\Service;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\KernelInterface;

final class FileUploader
{
    private readonly string $uploadRoot;

    public function __construct(KernelInterface $kernel, private readonly Filesystem $filesystem)
    {
        $this->uploadRoot = $kernel->getProjectDir().'/public/uploads';
    }

    public function upload(UploadedFile $file, string $directory): string
    {
        $targetDirectory = $this->uploadRoot.'/'.$directory;
        $this->filesystem->mkdir($targetDirectory);

        $extension = $file->guessExtension();
        if ($extension === null) {
            throw new \RuntimeException('Impossible de déterminer le type de fichier envoyé.');
        }

        $filename = bin2hex(random_bytes(16)).'.'.$extension;
        $file->move($targetDirectory, $filename);

        return '/uploads/'.$directory.'/'.$filename;
    }

    public function remove(?string $path): void
    {
        if (!$path || !str_starts_with($path, '/uploads/')) {
            return;
        }

        $candidate = $this->uploadRoot.'/'.substr($path, strlen('/uploads/'));
        $resolvedRoot = realpath($this->uploadRoot);
        $resolvedFile = realpath($candidate);

        if ($resolvedRoot !== false && $resolvedFile !== false && str_starts_with($resolvedFile, $resolvedRoot.DIRECTORY_SEPARATOR)) {
            $this->filesystem->remove($resolvedFile);
        }
    }
}
