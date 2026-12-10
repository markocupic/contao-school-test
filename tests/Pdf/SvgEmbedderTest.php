<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Tests\Pdf;

use Markocupic\ContaoSchoolTest\Pdf\SvgEmbedder;
use PHPUnit\Framework\TestCase;

class SvgEmbedderTest extends TestCase
{
    public function testInlineSvgBecomesAnImageWithItsOwnSize(): void
    {
        $html = SvgEmbedder::embed('<p>a</p><svg class="geo" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 200" width="400" height="200"><g/></svg><p>b</p>');

        $this->assertStringNotContainsString('<svg', $html);
        $this->assertStringStartsWith('<p>a</p><img class="fig" src="data:image/svg+xml;base64,', $html);
        $this->assertStringContainsString('width="400" height="200" style="width:400px;height:200px"', $html);
        $this->assertSame('<svg xmlns="http://www.w3.org/2000/svg" width="400" height="200" viewBox="0 0 400 200"><g/></svg>', $this->svg($html));
    }

    public function testSizeFromViewBoxAndClass(): void
    {
        // Angle sketch: no width of its own, 300 px like on the print page; font replaced
        $html = SvgEmbedder::embed('<svg class="st-angsvg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 520 360" font-family="system-ui, sans-serif" role="img"><text>α</text></svg>');

        $this->assertStringContainsString('width="300" height="208"', $html);
        $this->assertSame('<svg xmlns="http://www.w3.org/2000/svg" width="300" height="208" viewBox="0 0 520 360" font-family="DejaVu Sans"><text>α</text></svg>', $this->svg($html));

        // Only a width: the height follows the view box
        $this->assertStringContainsString('width="200" height="208"', SvgEmbedder::embed('<svg class="symsvg" viewBox="0 0 200 208" width="200"><g/></svg>'));
    }

    public function testTooWideDrawingsAreScaledDown(): void
    {
        $html = SvgEmbedder::embed('<svg class="geo" viewBox="0 0 900 450" width="900" height="450"><g/></svg>');

        $this->assertStringContainsString('width="'.SvgEmbedder::MAX_WIDTH.'" height="300"', $html);
    }

    public function testSeveralDrawingsAndNoSize(): void
    {
        $html = SvgEmbedder::embed('<svg viewBox="0 0 10 10"><g/></svg> x <svg viewBox="0 0 20 10"><g/></svg>');
        $this->assertSame(2, substr_count($html, '<img '));

        // Without any size the drawing stays as it is
        $this->assertSame('<svg><g/></svg>', SvgEmbedder::embed('<svg><g/></svg>'));
    }

    private function svg(string $html): string
    {
        $this->assertSame(1, preg_match('#base64,([A-Za-z0-9+/=]+)"#', $html, $m));

        return (string) base64_decode($m[1], true);
    }
}
