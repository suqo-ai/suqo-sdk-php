<?php

declare(strict_types=1);

namespace Suqo\Params;

use Suqo\Exception\SuqoConfigError;

/**
 * A file sent in a `multipart/form-data` request — a KYC document or a
 * business logo. The contents are read into memory when it is built, so the
 * same bytes go out on every attempt.
 *
 * ```php
 * $document = Upload::fromPath('/srv/kyc/pan.pdf');
 * $logo = Upload::fromString($bytes, 'logo.png', 'image/png');
 * ```
 */
final class Upload
{
    /** Extensions the API's KYC fields accept, and their media types. */
    private const TYPES = [
        'pdf' => 'application/pdf',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];

    private function __construct(
        public readonly string $contents,
        public readonly string $filename,
        public readonly string $contentType,
    ) {
    }

    /**
     * @param string|null $filename    Defaults to the path's basename.
     * @param string|null $contentType Defaults to the type its extension names,
     *        else `application/octet-stream`.
     *
     * @throws SuqoConfigError When the file cannot be read.
     */
    public static function fromPath(string $path, ?string $filename = null, ?string $contentType = null): self
    {
        $contents = is_file($path) && is_readable($path) ? @file_get_contents($path) : false;

        if ($contents === false) {
            throw new SuqoConfigError(sprintf('Cannot read the file to upload: %s', $path));
        }

        $filename ??= basename($path);

        return new self($contents, $filename, $contentType ?? self::typeOf($filename));
    }

    /**
     * @param string|null $contentType Defaults to the type the filename's
     *        extension names, else `application/octet-stream`.
     */
    public static function fromString(string $contents, string $filename, ?string $contentType = null): self
    {
        return new self($contents, $filename, $contentType ?? self::typeOf($filename));
    }

    private static function typeOf(string $filename): string
    {
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        return self::TYPES[$extension] ?? 'application/octet-stream';
    }
}
