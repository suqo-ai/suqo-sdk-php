<?php

declare(strict_types=1);

namespace Suqo\Http;

use SplFileInfo;
use Suqo\Exception\SuqoConfigError;

/**
 * A `multipart/form-data` body (RFC 7578), encoded once per request so every
 * attempt sends the same bytes under the same boundary. Internal to the
 * transport: the injected HTTP client still receives a plain string body.
 *
 * A field is a text value, or an `UploadFile` (Naming Map §11): an
 * `SplFileInfo`, read here, or `['filename' => …, 'content' => …]`. A filename
 * is always required, because the API checks the extension against the
 * content.
 */
final class MultipartBody
{
    /** Extensions the API's file fields accept, and their media types. */
    private const TYPES = [
        'pdf' => 'application/pdf',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];

    private function __construct(
        public readonly string $body,
        public readonly string $contentType,
    ) {
    }

    /**
     * @param array<string, mixed> $fields Wire name => text value or UploadFile.
     *
     * @throws SuqoConfigError A file that can't be read, or an array without a
     *         string `filename` and `content`. Raised before any request.
     */
    public static function encode(array $fields): self
    {
        $boundary = 'suqo-' . bin2hex(random_bytes(16));
        $body = '';

        foreach ($fields as $name => $value) {
            $body .= '--' . $boundary . "\r\n";

            if ($value instanceof SplFileInfo || is_array($value)) {
                [$filename, $contents] = self::file((string) $name, $value);

                $body .= sprintf(
                    "Content-Disposition: form-data; name=\"%s\"; filename=\"%s\"\r\n",
                    self::quote((string) $name),
                    self::quote($filename),
                );
                $body .= 'Content-Type: ' . self::typeOf($filename) . "\r\n\r\n";
                $body .= $contents . "\r\n";
            } else {
                $body .= sprintf(
                    "Content-Disposition: form-data; name=\"%s\"\r\n\r\n",
                    self::quote((string) $name),
                );
                $body .= self::text($value) . "\r\n";
            }
        }

        $body .= '--' . $boundary . "--\r\n";

        return new self($body, 'multipart/form-data; boundary=' . $boundary);
    }

    /**
     * @param SplFileInfo|array<mixed> $file
     *
     * @return array{0: string, 1: string} Filename and contents.
     *
     * @throws SuqoConfigError
     */
    private static function file(string $field, SplFileInfo|array $file): array
    {
        if ($file instanceof SplFileInfo) {
            $path = $file->getPathname();
            $contents = $file->isFile() && $file->isReadable() ? @file_get_contents($path) : false;

            if ($contents === false) {
                throw new SuqoConfigError(sprintf('Cannot read the file for %s: %s', $field, $path));
            }

            return [$file->getFilename(), $contents];
        }

        $filename = $file['filename'] ?? null;
        $contents = $file['content'] ?? null;

        if (!is_string($filename) || $filename === '' || !is_string($contents)) {
            throw new SuqoConfigError(sprintf(
                'Invalid file for %s: expected an SplFileInfo or [\'filename\' => string, \'content\' => string].',
                $field,
            ));
        }

        return [$filename, $contents];
    }

    private static function text(mixed $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            default => '',
        };
    }

    private static function typeOf(string $filename): string
    {
        return self::TYPES[strtolower(pathinfo($filename, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }

    /**
     * A name or filename inside a quoted header parameter: a quote is
     * percent-encoded (RFC 7578 §4.2) and a line break dropped, so a value can
     * never end the header early.
     */
    private static function quote(string $value): string
    {
        return str_replace(['"', "\r", "\n"], ['%22', '', ''], $value);
    }
}
