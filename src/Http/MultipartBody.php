<?php

declare(strict_types=1);

namespace Suqo\Http;

use Suqo\Params\Upload;

/**
 * A `multipart/form-data` body (RFC 7578), encoded once per request so every
 * attempt sends the same bytes under the same boundary. Internal to the
 * transport: the injected HTTP client still receives a plain string body.
 */
final class MultipartBody
{
    private function __construct(
        public readonly string $body,
        public readonly string $contentType,
    ) {
    }

    /**
     * @param array<string, string|Upload> $fields Wire name => text value or file.
     */
    public static function encode(array $fields): self
    {
        $boundary = 'suqo-' . bin2hex(random_bytes(16));
        $body = '';

        foreach ($fields as $name => $value) {
            $body .= '--' . $boundary . "\r\n";

            if ($value instanceof Upload) {
                $body .= sprintf(
                    "Content-Disposition: form-data; name=\"%s\"; filename=\"%s\"\r\n",
                    self::quote((string) $name),
                    self::quote($value->filename),
                );
                $body .= 'Content-Type: ' . self::quote($value->contentType) . "\r\n\r\n";
                $body .= $value->contents . "\r\n";
            } else {
                $body .= sprintf(
                    "Content-Disposition: form-data; name=\"%s\"\r\n\r\n",
                    self::quote((string) $name),
                );
                $body .= $value . "\r\n";
            }
        }

        $body .= '--' . $boundary . "--\r\n";

        return new self($body, 'multipart/form-data; boundary=' . $boundary);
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
