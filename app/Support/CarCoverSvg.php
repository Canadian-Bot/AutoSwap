<?php

namespace App\Support;

/**
 * Generates a local placeholder cover image (SVG) for a car: a colour gradient,
 * a stylised silhouette and the car name. No network downloads needed.
 */
class CarCoverSvg
{
    /** Gradient pairs that read well behind white text, in both themes. */
    public const PALETTES = [
        ['#0f766e', '#14b8a6'], ['#1e3a8a', '#3b82f6'], ['#7c2d12', '#f97316'],
        ['#4c1d95', '#a855f7'], ['#14532d', '#22c55e'], ['#831843', '#ec4899'],
        ['#1f2937', '#6b7280'], ['#713f12', '#eab308'], ['#0c4a6e', '#06b6d4'],
        ['#7f1d1d', '#ef4444'],
    ];

    /** @return array{0:string,1:string} */
    public static function palette(string $seed): array
    {
        return self::PALETTES[crc32($seed) % count(self::PALETTES)];
    }

    /**
     * @param  int  $view  0 = side profile, 1 = mirrored, 2 = close-up of the front wheel, 3 = dusk lighting
     */
    public static function make(string $title, string $subtitle = '', ?string $seed = null, int $view = 0): string
    {
        [$from, $to] = self::palette($seed ?? $title);
        $carTransform = match ($view) {
            1 => 'translate(1200 0) scale(-1 1)',
            2 => 'translate(-420 -560) scale(1.9)',
            default => '',
        };
        $dusk = $view === 3 ? '<rect width="1200" height="800" fill="#0b1026" fill-opacity="0.45"/><circle cx="1000" cy="160" r="60" fill="#fde68a" fill-opacity="0.8"/>' : '';
        // Title/subtitle go in <title> for accessibility only; the UI renders the car name itself,
        // so no visible text is drawn (it would collide with card badges).
        $t = htmlspecialchars($title, ENT_XML1);
        $s = $subtitle !== '' ? ' ('.htmlspecialchars($subtitle, ENT_XML1).')' : '';
        $id = 'g'.substr(md5($seed ?? $title), 0, 6);

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 800" width="1200" height="800">
  <defs>
    <linearGradient id="{$id}" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="{$from}"/>
      <stop offset="1" stop-color="{$to}"/>
    </linearGradient>
    <radialGradient id="{$id}r" cx="0.85" cy="0.1" r="0.9">
      <stop offset="0" stop-color="#ffffff" stop-opacity="0.28"/>
      <stop offset="1" stop-color="#ffffff" stop-opacity="0"/>
    </radialGradient>
  </defs>
  <rect width="1200" height="800" fill="url(#{$id})"/>
  <rect width="1200" height="800" fill="url(#{$id}r)"/>
  <g stroke="#ffffff" stroke-opacity="0.08" stroke-width="2">
    <path d="M-100 700 L1300 300"/><path d="M-100 780 L1300 380"/><path d="M-100 860 L1300 460"/>
  </g>
  {$dusk}
  <g transform="{$carTransform}">
    <ellipse cx="600" cy="630" rx="420" ry="28" fill="#000000" fill-opacity="0.25"/>
    <path fill="#ffffff" fill-opacity="0.94" d="M230 560c0-38 20-62 60-70l120-22c40-50 95-88 180-92 95-4 170 30 230 92l110 18c40 7 60 30 60 62v24c0 14-10 22-24 22h-48a78 78 0 0 0-152 0H434a78 78 0 0 0-152 0h-28c-14 0-24-8-24-22z"/>
    <path fill="{$from}" fill-opacity="0.6" d="M440 468c34-38 82-64 150-66v66zM612 402c64 2 116 26 158 66H612z"/>
    <circle cx="358" cy="606" r="58" fill="#111827"/><circle cx="854" cy="606" r="58" fill="#111827"/>
    <circle cx="358" cy="606" r="26" fill="#e5e7eb"/><circle cx="854" cy="606" r="26" fill="#e5e7eb"/>
  </g>
  <title>{$t}{$s}</title>
</svg>
SVG;
    }
}
