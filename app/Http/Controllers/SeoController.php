<?php

namespace App\Http\Controllers;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\Post;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/** sitemap.xml and robots.txt, generated so they always use the live domain and current listings. */
class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHour(), function () {
            $urls = collect([
                ['loc' => route('home'), 'changefreq' => 'daily', 'priority' => '1.0'],
                ['loc' => route('cars.index'), 'changefreq' => 'hourly', 'priority' => '0.9'],
                ['loc' => route('guides.index'), 'changefreq' => 'weekly', 'priority' => '0.6'],
                ['loc' => route('about'), 'changefreq' => 'monthly', 'priority' => '0.4'],
            ]);

            // Live and reserved cars (sold and hidden ones are left out).
            Car::query()->whereIn('status', CarStatus::publiclyVisible())->select(['slug', 'updated_at'])
                ->orderByDesc('updated_at')->limit(45000)->get()
                ->each(fn (Car $car) => $urls->push([
                    'loc' => route('cars.show', $car), 'lastmod' => $car->updated_at?->toAtomString(), 'changefreq' => 'daily', 'priority' => '0.8',
                ]));

            Post::query()->published()->select(['slug', 'updated_at'])->get()
                ->each(fn (Post $post) => $urls->push([
                    'loc' => route('guides.show', $post), 'lastmod' => $post->updated_at?->toAtomString(), 'changefreq' => 'monthly', 'priority' => '0.6',
                ]));

            return view('seo.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            // Private or pointless for search engines.
            'Disallow: /admin',
            'Disallow: /dashboard',
            'Disallow: /my/',
            'Disallow: /messages',
            'Disallow: /sell',
            'Disallow: /settings',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /ads/',
            'Disallow: /*/phone',
            'Disallow: /*/messages',
            'Allow: /',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
