<?php

declare(strict_types=1);

namespace JDZ\Pdf\Tests;

use JDZ\Pdf\Pdf;
use PHPUnit\Framework\TestCase;

/**
 * TCPDF 6 fetches the http(s) URLs it finds in HTML (`<img src>`, `<link href>`)
 * and follows redirects (advisory, no 6.x fix): a CV written by a candidate could
 * make the server request an internal address. Pdf refuses every remote file.
 *
 * A PHP built-in server serves the fixture images and logs each request.
 */
class PdfRemoteFileTest extends TestCase
{
    /** @var resource|null */
    private static $server = null;
    private static string $log = '';
    private static string $base = '';

    public static function setUpBeforeClass(): void
    {
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr((string) stream_socket_get_name($probe, false), strrpos((string) stream_socket_get_name($probe, false), ':') + 1);
        fclose($probe);

        self::$log = (string) tempnam(sys_get_temp_dir(), 'pdfsrv');
        self::$base = 'http://127.0.0.1:' . $port . '/';
        self::$server = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', __DIR__ . '/fixtures/images'],
            [0 => ['pipe', 'r'], 1 => ['file', self::$log, 'a'], 2 => ['file', self::$log, 'a']],
            $pipes,
        );

        for ($i = 0; $i < 50; $i++) {
            $socket = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.1);
            if ($socket) {
                fclose($socket);
                return;
            }
            usleep(100000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
        @unlink(self::$log);
    }

    protected function setUp(): void
    {
        if (!is_resource(self::$server)) {
            $this->markTestSkipped('no built-in server');
        }
        file_put_contents(self::$log, '');
    }

    private static function requests(): string
    {
        usleep(200000);
        return (string) preg_replace('/^.*Accepted\R|^.*Closing\R/m', '', (string) file_get_contents(self::$log));
    }

    public function testTheServerAnswers(): void
    {
        $this->assertNotFalse(@file_get_contents(self::$base . 'photo-30x20.jpg'));
        $this->assertStringContainsString('photo-30x20.jpg', self::requests());
    }

    public function testAnImgTagDoesNotFetchItsUrl(): void
    {
        $pdf = new Pdf();
        $pdf->AddPage();
        $pdf->writeHTML('<p>CV</p><img src="' . self::$base . 'photo-30x20.jpg" width="30" height="20">');

        $this->assertStringNotContainsString('photo-30x20.jpg', self::requests());
    }

    public function testAStylesheetLinkIsNotFetched(): void
    {
        $pdf = new Pdf();
        $pdf->AddPage();
        $pdf->writeHTML('<link rel="stylesheet" href="' . self::$base . 'style.css" media="all"><p>CV</p>');

        $this->assertStringNotContainsString('style.css', self::requests());
    }

    public function testImageReturnsFalseForAUrl(): void
    {
        $pdf = new Pdf();
        $pdf->AddPage();

        $this->assertFalse($pdf->Image(self::$base . 'landscape-200x100.png', 0, 0, 20, 10));
        $this->assertStringNotContainsString('landscape-200x100.png', self::requests());
    }

    public function testALocalImageIsStillDrawn(): void
    {
        $pdf = new Pdf();
        $pdf->AddPage();

        $this->assertNotFalse($pdf->Image(__DIR__ . '/fixtures/images/landscape-200x100.png', 0, 0, 20, 10));
    }

    /** FPDI opens the source file with fopen(): a URL was requested */
    public function testARemoteSourcePdfIsRefusedBeforeAnyRequest(): void
    {
        $pdf = new Pdf();

        try {
            $pdf->setSourceFile(self::$base . 'one-page.pdf');
            $this->fail('no exception');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('remote', $e->getMessage());
        }

        $this->assertStringNotContainsString('one-page.pdf', self::requests());
    }
}
