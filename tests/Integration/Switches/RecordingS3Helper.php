<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Integration\Switches;

/**
 * Stands for the S3 helper of the host application: keeps the `private` flag of each upload.
 */
final class RecordingS3Helper
{
    /** @var list<bool> */
    public array $private = [];

    public function uploadFile(string $path, string $mimeType, string $key, bool $private, string $disposition): string
    {
        $this->private[] = $private;

        return 'https://files.example.test/' . $key;
    }

    /**
     * @return array{bucket: string}
     */
    public function getConfiguration(): array
    {
        return ['bucket' => 'files'];
    }

    public function getFileURL(string $bucket, string $key): string
    {
        return 'https://files.example.test/' . $key;
    }
}
