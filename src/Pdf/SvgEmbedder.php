<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/contao-school-test
 */

namespace Markocupic\ContaoSchoolTest\Pdf;

/**
 * Dompdf does not render inline <svg>, only SVG images: every drawing of the evaluation becomes
 * an <img> with the SVG as a data URI and a fixed size in pixels.
 */
final class SvgEmbedder
{
    /**
     * Widest drawing on an A4 page with 14 mm margins (182 mm at 96 dpi, minus the points column).
     */
    public const MAX_WIDTH = 600;

    /**
     * Drawings without a width of their own: width in pixels by CSS class (like the print sheet).
     */
    private const WIDTHS = [
        'st-angsvg' => 300,
        'st-areasvg' => 300,
    ];

    public static function embed(string $html): string
    {
        return preg_replace_callback('#<svg\b([^>]*)>(.*?)</svg>#su', self::image(...), $html) ?? $html;
    }

    private static function image(array $m): string
    {
        [$svg, $attributes, $content] = $m;

        $viewBox = preg_match('/\bviewBox="\s*-?[\d.]+[\s,]+-?[\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)\s*"/', $attributes, $v) ? [(float) $v[1], (float) $v[2]] : null;
        $width = preg_match('/\swidth="([\d.]+)(?:px)?"/', $attributes, $w) ? (float) $w[1] : null;
        $height = preg_match('/\sheight="([\d.]+)(?:px)?"/', $attributes, $h) ? (float) $h[1] : null;
        $class = preg_match('/\bclass="([^"]*)"/', $attributes, $c) ? $c[1] : '';

        // Natural size: the attributes, otherwise the view box
        $width ??= null !== $height && $viewBox ? $height * $viewBox[0] / $viewBox[1] : ($viewBox[0] ?? null);
        $height ??= null !== $width && $viewBox ? $width * $viewBox[1] / $viewBox[0] : ($viewBox[1] ?? null);

        if (!$width || !$height) {
            return $svg;
        }

        $shown = (float) $width;

        foreach (explode(' ', $class) as $name) {
            $shown = (float) (self::WIDTHS[$name] ?? $shown);
        }

        $shown = min($shown, self::MAX_WIDTH);
        $w = (int) round($shown);
        $h = (int) round($height * $shown / $width);

        // Stand-alone SVG: namespace, size, no page CSS, a font Dompdf knows
        $attributes = preg_replace('/\s(?:width|height|class|style|role|xmlns)="[^"]*"/', '', $attributes) ?? $attributes;
        $attributes = preg_replace('/\sfont-family="[^"]*"/', ' font-family="DejaVu Sans"', $attributes) ?? $attributes;

        if (null === $viewBox) {
            $attributes .= ' viewBox="0 0 '.$width.' '.$height.'"';
        }

        $alone = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$w.'" height="'.$h.'"'.$attributes.'>'.$content.'</svg>';

        return '<img class="fig" src="data:image/svg+xml;base64,'.base64_encode($alone).'" width="'.$w.'" height="'.$h.'" style="width:'.$w.'px;height:'.$h.'px" alt="">';
    }
}
