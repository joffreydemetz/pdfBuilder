<?php

declare(strict_types=1);

namespace JDZ\Pdf\Tests;

use JDZ\Pdf\Data;
use JDZ\Pdf\Pdf;
use JDZ\Pdf\Tests\Support\ConcreteModelizer;
use JDZ\Pdf\Tests\Support\SpyPdf;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PdfTest extends TestCase
{
    private Pdf $pdf;

    protected function setUp(): void
    {
        $this->pdf = new Pdf();
    }

    public function testPageNoWithOffset(): void
    {
        $this->pdf->AddPage();
        $this->pdf->izPageNoOffset = 0;
        $pageWithoutOffset = $this->pdf->PageNo();

        $this->pdf->izPageNoOffset = 2;
        $pageWithOffset = $this->pdf->PageNo();

        $this->assertSame($pageWithoutOffset - 2, $pageWithOffset);
    }

    public function testAddPageSetsIzOnLeftTrue(): void
    {
        $this->pdf->izOnLeft = false;
        $this->pdf->AddPage();
        $this->assertTrue($this->pdf->izOnLeft);
    }

    public function testPageHoldsEnoughSpaceSmallHeight(): void
    {
        $this->pdf->AddPage();
        // A very small height should fit on a fresh page
        $this->assertTrue($this->pdf->pageHoldsEnoughSpace(1));
    }

    public static function overflowingHeights(): array
    {
        return [
            'only checks' => [false, 1],
            'breaks to a new page' => [true, 2],
        ];
    }

    #[DataProvider('overflowingHeights')]
    public function testPageHoldsEnoughSpaceIsFalseForAHeightTallerThanThePage(bool $addPage, int $pagesAfter): void
    {
        $this->pdf->AddPage();

        $this->assertFalse($this->pdf->pageHoldsEnoughSpace(1000, '', $addPage));
        $this->assertSame($pagesAfter, $this->pdf->getNumPages());
    }

    public function testSettingAFontRegistersEachOfItsStyles(): void
    {
        $pdf = new SpyPdf();

        $pdf->addFontStyles('helvetica', ['', 'B', 'I'])->addFontStyles('courier');

        $this->assertSame([['helvetica', ''], ['helvetica', 'B'], ['helvetica', 'I'], ['courier', '']], $pdf->argsOf('AddFont'));
    }

    public function testHeaderAndFooterAreDrawnByTheModel(): void
    {
        $model = new ConcreteModelizer($this->pdf, new Data());
        $this->pdf->izModel = $model;

        $this->pdf->AddPage();
        $this->assertSame([1, 0], [$model->headers, $model->footers]);

        $this->pdf->endPage();
        $this->assertSame([1, 1], [$model->headers, $model->footers]);
    }

    // --- 1.2.0 ---

    /** they had no default: reading one before set() was an Error */
    public function testTheIzPropertiesHaveDefaults(): void
    {
        $pdf = new Pdf();

        $this->assertFalse($pdf->izPageNoShow);
        $this->assertFalse($pdf->izOnLeft);
        $this->assertSame('', $pdf->izSourcesPath);
    }

    public static function files(): array
    {
        return [
            'http' => ['http://169.254.169.254/latest/meta-data/', true],
            'https, upper case' => ['HTTPS://example.com/a.png', true],
            'protocol-relative (a UNC path on Windows)' => ['//example.com/a.png', true],
            'Windows UNC path' => ['\\\\server\\share\\a.png', true],
            'ftp' => ['ftp://example.com/a.png', true],
            'absolute path' => ['/var/www/media/a.png', false],
            'Windows path' => ['C:\\www\\media\\a.png', false],
            'Windows path, forward slashes' => ['C:/www/media/a.png', false],
            'relative path' => ['images/a.png', false],
            'image data' => ['@GIF89a', false],
        ];
    }

    #[DataProvider('files')]
    public function testIsRemoteFile(string $file, bool $remote): void
    {
        $this->assertSame($remote, Pdf::isRemoteFile($file));
    }

    // --- 2.0.0 ---

    /** TCPDF asks PageNo() for the page of a bookmark: with an offset it pointed two pages too early */
    public function testABookmarkIsOnTheCurrentPageWhateverTheOffset(): void
    {
        $pdf = new class extends Pdf {
            /** @return array{list<int>, array<string, int>} */
            public function targets(): array
            {
                return [array_column($this->outlines, 'p'), array_map(fn(array $dest): int => (int) $dest['p'], $this->dests)];
            }
        };
        $pdf->izPageNoOffset = 2;

        for ($i = 1; $i <= 3; $i++) {
            $pdf->AddPage();
            $pdf->Bookmark("Chapter $i");
            $pdf->setBookmark("Section $i", 1);
            $this->assertSame("d$i", $pdf->setDestination("d$i"));
        }
        $pdf->Bookmark('Back', 0, 0, 1);
        $pdf->setDestination('back', 0, 1);

        $this->assertSame([[1, 1, 2, 2, 3, 3, 1], ['d1' => 1, 'd2' => 2, 'd3' => 3, 'back' => 1]], $pdf->targets());
        $this->assertFalse($pdf->setDestination(''));
        $this->assertSame([1, 3], [$pdf->PageNo(), $pdf->getPage()]);
    }

    public function testNoCreatorIsImposed(): void
    {
        $pdf = new Pdf();
        $pdf->AddPage();
        $this->assertStringNotContainsString("C\0a\0l\0l\0i\0s\0t\0o", $pdf->Output('', 'S'));
    }

    public function testThePropertiesAreNoLongerReachedByName(): void
    {
        $this->assertFalse(method_exists(Pdf::class, 'get'));
        $this->assertFalse(method_exists(Pdf::class, 'set'));

        $this->expectException(\TypeError::class);
        $this->pdf->izPageNoShow = [];
    }
}
