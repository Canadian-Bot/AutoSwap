<?php

namespace App\Support;

/**
 * Generates a 1920x800 "road into the city" scene as SVG for seeded hero slides:
 * a sky gradient, a glowing sun or moon, two layers of city skyline with lit windows,
 * and a road with lane markings disappearing to the horizon. Deterministic per seed.
 */
class HeroSceneSvg
{
    /** Named palettes: sky top, sky bottom, sun, far skyline, near skyline, road, window light. */
    public const THEMES = [
        'lagos-sunset' => ['#1e1b4b', '#f97316', '#fde68a', '#7c2d12', '#2a0f0a', '#18181b', '#fbbf24'],
        'night-drive' => ['#020617', '#1e3a8a', '#e0f2fe', '#1e293b', '#0b1120', '#09090b', '#7dd3fc'],
        'emerald-dusk' => ['#022c22', '#10b981', '#fef3c7', '#064e3b', '#03241b', '#0c0f0e', '#a7f3d0'],
        'golden-hour' => ['#7c2d12', '#fcd34d', '#fffbeb', '#9a3412', '#431407', '#1c1917', '#fde68a'],
        'harbour-dawn' => ['#312e81', '#f472b6', '#fff1f2', '#4c1d95', '#1e1b4b', '#18181b', '#f9a8d4'],
    ];

    public static function make(string $theme = 'lagos-sunset', int $seed = 1): string
    {
        [$skyTop, $skyBottom, $sun, $far, $near, $road, $light] = self::THEMES[$theme] ?? self::THEMES['lagos-sunset'];

        mt_srand($seed);
        $horizon = 560;
        $sunX = mt_rand(1100, 1600);

        $farSkyline = self::skyline($horizon, 120, 320, 40, 110, $far, null);
        $nearSkyline = self::skyline($horizon + 6, 60, 240, 70, 150, $near, $light);
        mt_srand();

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1920 800" width="1920" height="800" preserveAspectRatio="xMidYMid slice">
  <defs>
    <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="{$skyTop}"/>
      <stop offset="0.75" stop-color="{$skyBottom}"/>
    </linearGradient>
    <radialGradient id="glow" cx="{$sunX}" cy="470" r="520" gradientUnits="userSpaceOnUse">
      <stop offset="0" stop-color="{$sun}" stop-opacity="0.75"/>
      <stop offset="0.35" stop-color="{$sun}" stop-opacity="0.18"/>
      <stop offset="1" stop-color="{$sun}" stop-opacity="0"/>
    </radialGradient>
    <linearGradient id="road" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="{$road}" stop-opacity="0.85"/>
      <stop offset="1" stop-color="#000000"/>
    </linearGradient>
    <linearGradient id="haze" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" stop-color="{$skyBottom}" stop-opacity="0"/>
      <stop offset="1" stop-color="{$skyBottom}" stop-opacity="0.35"/>
    </linearGradient>
  </defs>
  <rect width="1920" height="800" fill="url(#sky)"/>
  <rect width="1920" height="800" fill="url(#glow)"/>
  <circle cx="{$sunX}" cy="470" r="90" fill="{$sun}" opacity="0.95"/>
  <g>{$farSkyline}</g>
  <rect y="380" width="1920" height="190" fill="url(#haze)"/>
  <g>{$nearSkyline}</g>
  <rect y="{$horizon}" width="1920" height="240" fill="{$near}"/>
  <polygon points="860,{$horizon} 1060,{$horizon} 1920,800 0,800" fill="url(#road)"/>
  <g stroke="{$light}" stroke-linecap="round" opacity="0.85">
    <line x1="960" y1="572" x2="960" y2="590" stroke-width="3"/>
    <line x1="960" y1="606" x2="960" y2="640" stroke-width="5"/>
    <line x1="960" y1="664" x2="960" y2="720" stroke-width="8"/>
    <line x1="960" y1="752" x2="960" y2="800" stroke-width="12"/>
  </g>
  <g stroke="#ffffff" stroke-opacity="0.35" stroke-width="4">
    <line x1="866" y1="{$horizon}" x2="40" y2="800"/>
    <line x1="1054" y1="{$horizon}" x2="1880" y2="800"/>
  </g>
</svg>
SVG;
    }

    /** A row of buildings along the horizon; optional lit windows. */
    private static function skyline(int $baseY, int $minH, int $maxH, int $minW, int $maxW, string $fill, ?string $light): string
    {
        $out = '';
        $x = -20;

        while ($x < 1940) {
            $w = mt_rand($minW, $maxW);
            $h = mt_rand($minH, $maxH);
            $y = $baseY - $h;
            $out .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$w}\" height=\"{$h}\" fill=\"{$fill}\"/>";

            // Occasional antenna on tall buildings
            if ($h > $maxH * 0.8 && mt_rand(0, 2) === 0) {
                $ax = $x + intdiv($w, 2);
                $out .= "<rect x=\"{$ax}\" y=\"".($y - 40)."\" width=\"3\" height=\"40\" fill=\"{$fill}\"/>";
            }

            if ($light) {
                for ($wy = $y + 14; $wy < $baseY - 14; $wy += 22) {
                    for ($wx = $x + 8; $wx < $x + $w - 12; $wx += 16) {
                        if (mt_rand(0, 9) < 3) {
                            $out .= "<rect x=\"{$wx}\" y=\"{$wy}\" width=\"6\" height=\"9\" fill=\"{$light}\" opacity=\"0.8\"/>";
                        }
                    }
                }
            }

            $x += $w + mt_rand(0, 8);
        }

        return $out;
    }
}
