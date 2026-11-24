<?php

namespace App\Support;

use App\Models\CarImage;
use App\Models\HeroSlide;
use App\Models\Post;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Demo photos from Unsplash.
 *
 * Source files and the credits manifest live in database/data (so seeding never depends on a download).
 * They are copied to the public disk under photos/{cars,hero,guides,sections}/, with a 400px-wide copy
 * of each one in a thumbs/ subfolder. Car photos come in sets of 3-4 photos of the same car, one folder
 * per listing: photos/cars/{make-model-year}/{1..n}.jpg (1 is the cover) and .../thumbs/{n}.jpg.
 */
class DemoPhotos
{
    /** Folder on the public disk. */
    public const DIR = 'photos';

    /** Home page section images: key => manifest file. */
    public const SECTIONS = [
        'buy' => 'sections/buy.jpg',
        'sell' => 'sections/sell.jpg',
        'swap' => 'sections/swap.jpg',
        'cta' => 'sections/cta.jpg',
        'app' => 'sections/app.jpg',
    ];

    public const CATEGORY_LABELS = [
        'cars' => 'Car listings',
        'hero' => 'Page banners',
        'guides' => 'Guide covers',
        'sections' => 'Home page',
    ];

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $manifest = null;

    public static function manifestPath(): string
    {
        return database_path('data/unsplash-photos.json');
    }

    public static function sourceDir(): string
    {
        return database_path('data/photos');
    }

    /** @return array<string, array<string, mixed>> Manifest entries keyed by file, e.g. "cars/kia-rio-1.jpg". */
    public static function manifest(): array
    {
        if (self::$manifest === null) {
            $items = is_file(self::manifestPath())
                ? (json_decode((string) file_get_contents(self::manifestPath()), true) ?: [])
                : [];

            self::$manifest = collect($items)->keyBy('file')->all();
        }

        return self::$manifest;
    }

    /** Manifest entry for "cars/x.jpg" or a disk path such as "photos/cars/x.jpg". */
    public static function find(?string $file): ?array
    {
        if (blank($file)) {
            return null;
        }

        return self::manifest()[self::key($file)] ?? null;
    }

    /** "photos/cars/x.jpg" => "cars/x.jpg" */
    public static function key(string $file): string
    {
        $file = ltrim($file, '/');

        return str_starts_with($file, self::DIR.'/') ? substr($file, strlen(self::DIR) + 1) : $file;
    }

    /** Path on the public disk, e.g. "photos/cars/x.jpg". */
    public static function path(string $file): string
    {
        return self::DIR.'/'.self::key($file);
    }

    /** Thumbnail path on the public disk, e.g. "photos/cars/thumbs/x.jpg". */
    public static function thumbPath(string $file): string
    {
        $key = self::key($file);

        return self::DIR.'/'.dirname($key).'/thumbs/'.basename($key);
    }

    public static function url(string $file): string
    {
        return asset('storage/'.self::path($file));
    }

    public static function thumbUrl(string $file): string
    {
        return asset('storage/'.self::thumbPath($file));
    }

    /**
     * Copy every photo (and thumbnail) from database/data/photos to the public disk.
     * Files that already exist with the same size are skipped. Returns the number copied.
     */
    public static function publish(): int
    {
        $disk = Storage::disk('public');
        $copied = 0;

        if (! is_dir(self::sourceDir())) {
            return 0;
        }

        foreach (File::allFiles(self::sourceDir()) as $file) {
            $target = self::DIR.'/'.str_replace('\\', '/', $file->getRelativePathname());

            if ($disk->exists($target) && $disk->size($target) === $file->getSize()) {
                continue;
            }

            $disk->put($target, file_get_contents($file->getPathname()));
            $copied++;
        }

        return $copied;
    }

    /**
     * Delete files under photos/ on the public disk that are no longer in database/data/photos
     * (replaced or removed car photos), then any empty folders. Returns the number of files deleted.
     */
    public static function prune(): int
    {
        $disk = Storage::disk('public');

        if (! is_dir(self::sourceDir())) {
            return 0;
        }

        $keep = collect(File::allFiles(self::sourceDir()))
            ->map(fn ($file) => self::DIR.'/'.str_replace('\\', '/', $file->getRelativePathname()))
            ->flip();

        $stale = collect($disk->allFiles(self::DIR))->reject(fn ($path) => $keep->has($path))->values();
        $stale->each(fn ($path) => $disk->delete($path));

        foreach (collect($disk->allDirectories(self::DIR))->sortByDesc(fn ($dir) => strlen($dir)) as $dir) {
            if ($disk->allFiles($dir) === []) {
                $disk->deleteDirectory($dir);
            }
        }

        return $stale->count();
    }

    /** Folder of a listing's photo set: ("Toyota", "Land Cruiser Prado", 2008) => "toyota-land-cruiser-prado-2008". */
    public static function setFolder(string $make, string $model, int $year): string
    {
        return Str::slug("{$make} {$model} {$year}");
    }

    /**
     * The photo set (3–4 photos of the same car) for a demo listing, as manifest entries in display order.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function carSet(string $make, string $model, int $year): array
    {
        $prefix = 'cars/'.self::setFolder($make, $model, $year).'/';

        return collect(self::manifest())
            ->filter(fn ($entry, $file) => str_starts_with($file, $prefix))
            ->sortBy(fn ($entry) => (int) ($entry['position'] ?? 0))
            ->values()
            ->all();
    }

    /** Whether the photo has been published to the public disk. */
    public static function isPublished(string $file): bool
    {
        return Storage::disk('public')->exists(self::path($file));
    }

    /**
     * A home page section photo, or null when it is missing from the manifest or the disk.
     *
     * @return array{url:string, thumb:string, alt:string, name:string, profile:string, source:string}|null
     */
    public static function section(string $key): ?array
    {
        $file = self::SECTIONS[$key] ?? null;
        $entry = self::find($file);

        if (! $entry || ! self::isPublished($file)) {
            return null;
        }

        return [
            'url' => self::url($file),
            'thumb' => self::thumbUrl($file),
            'alt' => (string) $entry['alt'],
            'name' => (string) $entry['photographer_name'],
            'profile' => (string) $entry['photographer_profile'],
            'source' => (string) $entry['unsplash_page'],
        ];
    }

    /**
     * Photos the site currently shows (car images, hero slides, guide covers and section images),
     * as manifest entries grouped by category, in manifest order.
     *
     * @return Collection<string, Collection<int, array<string, mixed>>>
     */
    public static function used(): Collection
    {
        $paths = collect()
            ->merge(CarImage::query()->where('path', 'like', self::DIR.'/%')->pluck('path'))
            ->merge(HeroSlide::query()->where('image_path', 'like', self::DIR.'/%')->pluck('image_path'))
            ->merge(Post::query()->where('cover', 'like', self::DIR.'/%')->pluck('cover'))
            ->merge(collect(self::SECTIONS)->filter(fn ($file) => self::isPublished($file))->values())
            ->map(fn ($path) => self::key($path))
            ->flip();

        return collect(self::manifest())
            ->filter(fn ($entry, $file) => $paths->has($file))
            ->values()
            ->groupBy('category')
            ->sortBy(fn ($items, $category) => array_search($category, array_keys(self::CATEGORY_LABELS), true));
    }

    /** Forget cached lookups (used by tests). */
    public static function flush(): void
    {
        self::$manifest = null;
    }
}
