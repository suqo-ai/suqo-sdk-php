<?php

declare(strict_types=1);

namespace Suqo\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Suqo\Exception\SuqoConfigError;
use Suqo\Params\Upload;

final class UploadTest extends TestCase
{
    public function testFromPathReadsTheFileAndItsName(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'suqo') . '.png';
        file_put_contents($path, 'png-bytes');

        try {
            $upload = Upload::fromPath($path);
        } finally {
            unlink($path);
        }

        self::assertSame(['png-bytes', basename($path), 'image/png'], [$upload->contents, $upload->filename, $upload->contentType]);
    }

    public function testAnUnreadablePathIsRefused(): void
    {
        $this->expectException(SuqoConfigError::class);

        Upload::fromPath('/nonexistent/suqo/pan.pdf');
    }

    public function testAnUnknownExtensionIsOctetStream(): void
    {
        self::assertSame('application/octet-stream', Upload::fromString('x', 'doc.bin')->contentType);
    }
}
