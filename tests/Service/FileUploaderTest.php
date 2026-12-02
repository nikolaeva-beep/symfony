<?php

namespace App\Tests\Service;

use App\Service\FileUploader;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class FileUploaderTest extends KernelTestCase
{
    public function testUploadsAndSafelyRemovesAnImage(): void
    {
        self::bootKernel();
        $temporaryFile = tempnam(sys_get_temp_dir(), 'gena-upload-');
        self::assertNotFalse($temporaryFile);
        file_put_contents($temporaryFile, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jW6kAAAAASUVORK5CYII='));

        try {
            $uploadedFile = new UploadedFile($temporaryFile, 'cover.png', 'image/png', UPLOAD_ERR_OK, true);
            $uploader = static::getContainer()->get(FileUploader::class);
            $path = $uploader->upload($uploadedFile, 'test');

            self::assertStringStartsWith('/uploads/test/', $path);
            self::assertFileExists(dirname(__DIR__, 2).'/public'.$path);

            $uploader->remove($path);
            self::assertFileDoesNotExist(dirname(__DIR__, 2).'/public'.$path);
        } finally {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }
}
