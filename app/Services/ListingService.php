<?php

namespace App\Services;

use App\Enums\CarStatus;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\User;
use App\Support\ImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Saves a seller's listing from the sell form: car fields, photos (processed with ImageProcessor and stored
 * under listings/{car_id}/), and the review status.
 *
 * Status rules:
 * - Draft: status inactive, not submitted.
 * - Submit: status pending (waiting for an admin), submitted_at set, any old rejection reason cleared.
 * - Editing a live (active) listing: any change to a moderated field (MODERATED_FIELDS), adding or removing
 *   photos, raising the price, or cutting it by more than MAX_LIVE_PRICE_CUT sends it back to pending.
 *   Only reordering photos and a price cut of at most 30% stay live; a cut records previous_price
 *   (shown as a price drop). Raising the price clears previous_price.
 * - A live listing can't be saved as a draft: it is always saved with the full submit rules.
 *
 * Photos are processed (GD resize/re-encode) before the database transaction, into a staging folder,
 * so the transaction only writes rows and moves files into place. Any failure removes every file written.
 *
 * user_id, status, featured, views and the approval fields are never taken from form input.
 */
class ListingService
{
    /** Car attributes the form may set (everything else is controlled here). */
    public const FORM_FIELDS = [
        'make', 'model', 'year', 'price', 'mileage_km', 'condition', 'transmission', 'fuel_type', 'body_type',
        'color', 'state', 'city', 'vin', 'description', 'open_to_swap', 'swap_preferences',
    ];

    /** Changing any of these on a live listing sends it back for review. */
    public const MODERATED_FIELDS = [
        'make', 'model', 'year', 'description', 'swap_preferences', 'mileage_km', 'condition', 'vin',
        'body_type', 'transmission', 'fuel_type', 'color', 'state', 'city',
    ];

    /** Largest price cut (fraction of the current price) that keeps a live listing live. */
    public const MAX_LIVE_PRICE_CUT = 0.30;

    private const STAGING_DIR = 'listings/_staging/';

    public function __construct(private ImageProcessor $images) {}

    /** Live listings are always saved with the full submit rules (no drafts). */
    public static function mustSubmit(?Car $car): bool
    {
        return $car !== null && $car->exists && in_array($car->status, [CarStatus::Active, CarStatus::Reserved], true);
    }

    /**
     * @param  array<string, mixed>  $fields  validated form fields (keys from FORM_FIELDS)
     * @param  list<int|UploadedFile>  $photos  final photo order: existing CarImage ids or new uploads
     * @return array{car: Car, status_changed_to_pending: bool, price_dropped: bool}
     */
    public function save(User $seller, ?Car $car, array $fields, array $photos, bool $submit): array
    {
        $car ??= new Car;
        $isNew = ! $car->exists;

        if (! $isNew && $car->user_id !== $seller->id) {
            throw new InvalidArgumentException('Not the owner of this listing.');
        }

        $fields = array_intersect_key($fields, array_flip(self::FORM_FIELDS));
        $photos = array_values($photos);
        $existingIds = $isNew ? collect() : $car->images()->pluck('id');
        $keptIds = collect($photos)->filter(fn ($p) => is_int($p))->values();

        if ($keptIds->diff($existingIds)->isNotEmpty()) {
            throw new InvalidArgumentException('A photo does not belong to this listing.');
        }

        $removedIds = $existingIds->diff($keptIds)->values();
        $removedFiles = $isNew ? [] : CarImage::query()->whereIn('id', $removedIds)->get(['path', 'thumb_path'])
            ->flatMap(fn (CarImage $i) => [$i->path, $i->thumb_path])
            ->filter(fn ($p) => filled($p) && str_starts_with($p, CarImage::UPLOAD_DIR))->values()->all();

        $wasLive = $car->status === CarStatus::Active && ! $isNew;
        $submit = $submit || self::mustSubmit($car);
        $oldPrice = (int) $car->price;

        $disk = Storage::disk('public');
        $written = []; // every file this call created (staged and final), removed again on failure

        try {
            // 1. Heavy image work first, outside the transaction.
            $staged = [];
            foreach ($photos as $index => $photo) {
                if ($photo instanceof UploadedFile) {
                    $name = (string) Str::uuid();
                    $result = $this->images->process(
                        $photo->getRealPath(),
                        self::STAGING_DIR."{$name}.jpg",
                        self::STAGING_DIR."{$name}-thumb.jpg",
                    );
                    $written = [...$written, ...array_filter([$result['path'], $result['thumb_path']])];
                    $staged[$index] = ['name' => $name] + $result;
                }
            }

            $newUploads = count($staged);
            $photosChanged = $newUploads > 0 || $removedIds->isNotEmpty();
            $toPending = false;
            $priceDropped = false;

            // 2. Rows only (plus cheap moves of the staged files into the car's folder).
            DB::transaction(function () use ($seller, $car, $isNew, $fields, $photos, $staged, $submit, $wasLive, $oldPrice, $photosChanged, $removedIds, $disk, &$written, &$toPending, &$priceDropped) {
                $car->fill($fields);

                if ($isNew) {
                    $car->user_id = $seller->id;
                    $car->featured = false;
                    $car->views = 0;
                }

                $newPrice = (int) $car->price;
                if (! $isNew && $newPrice > $oldPrice) {
                    $car->previous_price = null; // a raise ends any price-drop badge
                } elseif ($wasLive && $newPrice < $oldPrice) { // only a car buyers saw at the old price shows a drop
                    $car->previous_price = max((int) $car->previous_price, $oldPrice);
                    $priceDropped = true;
                }

                if ($wasLive) {
                    $bigCut = $newPrice < $oldPrice * (1 - self::MAX_LIVE_PRICE_CUT);
                    $toPending = $photosChanged || $newPrice > $oldPrice || $bigCut || $car->isDirty(self::MODERATED_FIELDS);
                } else {
                    $toPending = $submit;
                }

                if ($toPending) {
                    $car->status = CarStatus::Pending;
                    $car->submitted_at = now();
                    $car->rejection_reason = null;
                } elseif (! $wasLive) {
                    $car->status = CarStatus::Inactive; // draft
                }

                // Changing the title source fields refreshes the auto title (the slug stays, so links keep working).
                if ($car->isDirty(['make', 'model', 'year'])) {
                    $car->title = null;
                }

                $car->save();

                CarImage::query()->whereIn('id', $removedIds)->where('car_id', $car->id)->get()
                    ->each(fn (CarImage $image) => $image->deleteQuietly()); // files are removed after commit

                foreach ($photos as $index => $photo) {
                    $position = $index + 1;
                    $alt = "{$car->year} {$car->make} {$car->model}, photo {$position}";

                    if (isset($staged[$index])) {
                        $item = $staged[$index];
                        $path = CarImage::UPLOAD_DIR."{$car->id}/{$item['name']}.jpg";
                        $disk->move($item['path'], $path);
                        $written[] = $path;

                        $thumbPath = null;
                        if ($item['thumb_path']) {
                            $thumbPath = CarImage::UPLOAD_DIR."{$car->id}/thumbs/{$item['name']}.jpg";
                            $disk->move($item['thumb_path'], $thumbPath);
                            $written[] = $thumbPath;
                        }

                        $car->images()->create(['path' => $path, 'thumb_path' => $thumbPath, 'alt' => $alt, 'position' => $position]);
                    } else {
                        $image = CarImage::where('car_id', $car->id)->findOrFail($photo);
                        $image->position = $position;
                        if (str_starts_with($image->path, CarImage::UPLOAD_DIR)) {
                            $image->alt = $alt;
                        }
                        $image->save();
                    }
                }
            });
        } catch (Throwable $e) {
            foreach ($written as $file) {
                if ($disk->exists($file)) {
                    $disk->delete($file);
                }
            }
            if ($isNew) {
                $car->exists = false; // the insert was rolled back
                $car->id = null;
            }

            throw $e;
        }

        // Delete removed photos' files only once the database change is committed (shared demo photos are kept).
        if ($removedFiles !== []) {
            $disk->delete($removedFiles);
        }

        return ['car' => $car->fresh(), 'status_changed_to_pending' => $toPending, 'price_dropped' => $priceDropped];
    }
}
