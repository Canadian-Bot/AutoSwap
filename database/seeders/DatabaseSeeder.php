<?php

namespace Database\Seeders;

use App\Enums\CarCondition;
use App\Enums\CarStatus;
use App\Enums\Transmission;
use App\Models\Car;
use App\Models\User;
use App\Support\CarCoverSvg;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $users = $this->seedUsers();
        $this->seedCars($users);
        $this->call([
            CarGallerySeeder::class,
            TestimonialSeeder::class,
            PostSeeder::class,
            AdminUserSeeder::class,
            // Copies the Unsplash demo photos to the public disk, gives cars and guides their photos
            // and seeds the hero slides (HeroSlideSeeder).
            DemoPhotosSeeder::class,
        ]);
    }

    /**
     * Demo people. key => [name, email, phone, whatsapp, verified seller?, member for N days]
     *
     * @return array<string, array{0:string, 1:string, 2:string, 3:?string, 4:bool, 5:int}>
     */
    public static function people(): array
    {
        return [
            'buyer' => ['Ngozi Eze', 'buyer@example.com', '08021110001', null, false, 300],
            'seller' => ['Tunde Adeyemi', 'seller@example.com', '08031110002', '08031110002', true, 420],
            'lekki' => ['Lekki Auto Hub', 'lekki@example.com', '08091110003', '08091110003', true, 900],
            'abuja' => ['Abuja Prestige Motors', 'prestige@example.com', '08061110004', '08061110004', true, 700],
            'garden' => ['Garden City Autos', 'gardencity@example.com', '08051110005', null, true, 500],
            'chinedu' => ['Chinedu Okafor', 'chinedu@example.com', '07031110006', '07031110006', false, 120],
            'aisha' => ['Aisha Bello', 'aisha@example.com', '08121110007', null, false, 60],
        ];
    }

    /**
     * Demo listings. Each has a set of 3-4 Unsplash photos of the same car (database/data/photos/cars/{make-model-year}/,
     * see DemoPhotos::carSet()); year, colour, trim and body type match those photos.
     *
     * [seller, make, model, year, condition, price ₦, state, city, body, fuel, transmission, colour, km,
     *  swap preferences, featured, previous price ₦, status, extra description sentence]
     *
     * @return array<int, array<int, mixed>>
     */
    public static function rows(): array
    {
        $FU = CarCondition::ForeignUsed;
        $NU = CarCondition::NigerianUsed;
        $BN = CarCondition::BrandNew;
        $A = Transmission::Automatic;
        $M = Transmission::Manual;

        return [
            ['lekki', 'Toyota', 'Camry', 2020, $FU, 21_500_000, 'Lagos', 'Lekki', 'Sedan', 'Petrol', $A, 'Grey', 48_000, 'Open to a Lexus ES or Honda Accord 2019+. I can add cash for a newer car.', true, 23_000_000, 'active', 'XSE trim with a black roof, black alloy wheels, red brake calipers and LED lights all round.'],
            ['lekki', 'Lexus', 'RX 350', 2023, $FU, 84_000_000, 'Lagos', 'Lekki', 'SUV', 'Petrol', $A, 'Silver', 21_000, null, true, null, 'active', 'Fifth-generation RX with the 2.4L turbo engine, LED lights, panoramic roof, 14-inch touchscreen and a 360° camera.'],
            ['abuja', 'Mercedes-Benz', 'AMG GLE 53 Coupe', 2021, $FU, 108_000_000, 'FCT - Abuja', 'Maitama', 'SUV', 'Petrol', $A, 'White', 31_000, null, true, null, 'active', 'Mercedes-AMG coupe-SUV: 3.0L inline-six turbo with EQ Boost, 4MATIC+ all-wheel drive, AMG body styling, panoramic roof and Burmester sound.'],
            ['seller', 'Honda', 'Accord', 2007, $FU, 7_200_000, 'Lagos', 'Surulere', 'Sedan', 'Petrol', $A, 'Silver', 142_000, null, false, null, 'active', 'European-spec 2.4L i-VTEC model (the "Accord Euro"), known for sharp handling and a solid, rattle-free cabin.'],
            ['abuja', 'Lexus', 'IS 350', 2016, $FU, 22_000_000, 'FCT - Abuja', 'Wuse', 'Sedan', 'Petrol', $A, 'Silver', 89_000, 'Swap for a Toyota Highlander or Prado of similar value.', false, 23_000_000, 'active', 'F Sport trim: 3.5L V6, spindle grille with mesh insert, paddle shifters, reverse camera and keyless entry.'],
            ['lekki', 'Toyota', 'Tacoma', 2020, $FU, 38_000_000, 'Lagos', 'Victoria Island', 'Pickup', 'Petrol', $A, 'Black', 56_000, null, true, null, 'active', 'TRD Off-Road double cab: 3.5L V6, 4x4 with locking rear differential, LED light bar, black alloy wheels and a clean US title.'],
            ['chinedu', 'Honda', 'CR-V', 2010, $NU, 9_000_000, 'Enugu', 'Enugu', 'Crossover', 'Petrol', $A, 'White', 165_000, 'Open to a Corolla or Elantra plus cash.', false, null, 'active', '2.4L i-VTEC with Real Time AWD, a roomy boot and parts that are easy to find.'],
            ['aisha', 'Toyota', 'Hilux', 2019, $FU, 34_000_000, 'Kano', 'Kano', 'Pickup', 'Diesel', $M, 'Silver', 88_000, null, false, null, 'active', 'Double cab with 4x4, bed liner and tow bar. Strong diesel engine for site work and long trips.'],
            ['garden', 'Mercedes-Benz', 'C300', 2019, $FU, 26_500_000, 'Rivers', 'Port Harcourt', 'Sedan', 'Petrol', $A, 'Grey', 47_000, 'Will swap for a Lexus ES or Camry 2018+.', false, 28_500_000, 'active', 'Facelifted W205 with the digital instrument cluster, ambient lighting, leather seats and a 2.0L turbo engine.'],
            ['seller', 'Kia', 'Carnival', 2022, $FU, 45_000_000, 'Lagos', 'Ikeja', 'Minivan', 'Petrol', $A, 'Grey', 41_000, 'Open to a Lexus RX or Toyota Highlander of similar value.', false, null, 'active', 'SX trim: 3.5L V6, eight seats, tan leather, dual power sliding doors, twin 12.3-inch screens and a power tailgate. Family-ready.'],
            ['abuja', 'Lexus', 'GX 460', 2021, $FU, 95_000_000, 'FCT - Abuja', 'Garki', 'SUV', 'Petrol', $A, 'Black', 38_000, null, false, null, 'active', 'Luxury trim: 4.6L V8, full-time 4WD, seven seats, Mark Levinson audio and heated and cooled leather seats.'],
            ['buyer', 'Toyota', 'Corolla', 2020, $NU, 13_000_000, 'Oyo', 'Ibadan', 'Sedan', 'Petrol', $A, 'White', 78_000, 'Will swap up to a Camry 2018+ and pay the balance.', false, null, 'active', '12th-generation model with LED headlights, Toyota Safety Sense, Apple CarPlay and very low fuel use.'],
            ['chinedu', 'Hyundai', 'Elantra', 2022, $FU, 18_500_000, 'Anambra', 'Onitsha', 'Sedan', 'Petrol', $A, 'Black', 34_000, null, false, null, 'active', 'Seventh-generation Elantra with the sharp new styling, 2.0L engine, wireless Apple CarPlay and lane-keep assist.'],
            ['lekki', 'Toyota', 'RAV4', 2021, $FU, 32_500_000, 'Lagos', 'Lekki', 'Crossover', 'Hybrid', $A, 'Blue', 39_000, 'Swap for a Lexus RX 2018+ and I will add cash.', true, null, 'active', 'Adventure trim with grey cladding, AWD, roof rails and Toyota Safety Sense.'],
            ['aisha', 'Kia', 'Sportage', 2023, $FU, 34_500_000, 'Kano', 'Nassarawa GRA', 'SUV', 'Petrol', $A, 'Dark Grey', 38_000, null, false, 36_000_000, 'active', 'X-Line trim with panoramic roof, Apple CarPlay, blind-spot monitoring and lane-keep assist.'],
            ['abuja', 'Toyota', 'Land Cruiser Prado', 2008, $NU, 24_000_000, 'FCT - Abuja', 'Maitama', 'SUV', 'Petrol', $A, 'Silver', 186_000, null, false, null, 'active', '120-series Prado with the 4.0L V6, full-time 4WD, seven seats and a solid, rust-free body.'],
            ['lekki', 'Ford', 'Explorer', 2015, $FU, 15_500_000, 'Lagos', 'Ajah', 'SUV', 'Petrol', $A, 'Black', 104_000, null, false, null, 'reserved', '3.5L V6 with Intelligent 4WD, three rows of seats, leather and a reverse camera.'],
            ['seller', 'Honda', 'Accord', 2001, $NU, 4_300_000, 'Ogun', 'Abeokuta', 'Sedan', 'Petrol', $A, 'Champagne Gold', 231_000, 'Open to a Toyota Corolla 2005+ and I will add cash.', false, null, 'active', 'The much-loved "Baby Boy" Accord: simple to maintain, parts are everywhere and it is easy on fuel.'],
            ['garden', 'Mercedes-Benz', 'GLB 250', 2021, $FU, 55_000_000, 'Delta', 'Asaba', 'SUV', 'Petrol', $A, 'White', 36_000, 'Open to a Lexus RX or Toyota Highlander of similar value.', false, null, 'active', '4MATIC all-wheel drive, 2.0L turbo, third-row seats, MBUX twin screens and LED headlights.'],
            ['lekki', 'Mercedes-Benz', 'C300 AMG Line', 2016, $FU, 17_500_000, 'Lagos', 'Victoria Island', 'Sedan', 'Petrol', $A, 'White', 84_000, null, false, null, 'active', 'AMG Line body kit and alloy wheels, sport seats, ambient lighting and a Burmester sound system.'],
            ['chinedu', 'Toyota', 'Yaris', 2016, $NU, 6_200_000, 'Edo', 'Benin City', 'Sedan', 'Petrol', $A, 'White', 98_000, 'Will swap for a bigger sedan and add cash.', false, null, 'active', 'Sedan with a 1.5L engine, very easy on fuel and ideal for city driving or ride-hailing.'],
            ['garden', 'Mercedes-Benz', 'AMG GLE 53 Coupe', 2020, $FU, 120_000_000, 'Rivers', 'Port Harcourt', 'SUV', 'Petrol', $A, 'Black', 44_000, null, false, null, 'sold', 'Mercedes-AMG coupe-SUV in black: 3.0L inline-six with EQ Boost, 4MATIC+, panoramic roof, AMG body kit and full service history.'],
            ['garden', 'Ford', 'Ranger Wildtrak', 2020, $FU, 38_500_000, 'Rivers', 'Port Harcourt', 'Pickup', 'Diesel', $A, 'Blue', 64_000, 'Open to a Toyota Hilux or Prado plus cash.', false, null, 'active', '2.0L bi-turbo diesel with 4x4, bed liner, tow bar and roof rails. Built for site work and village roads.'],
            ['abuja', 'Hyundai', 'Santa Fe', 2024, $FU, 58_000_000, 'FCT - Abuja', 'Gwarinpa', 'SUV', 'Hybrid', $A, 'Red', 12_000, null, true, null, 'active', 'Fifth-generation Santa Fe hybrid with the boxy new design, H-shaped LED lights, three rows of seats, panoramic screens and a 360° camera.'],
            ['chinedu', 'Nissan', 'Pathfinder', 2003, $NU, 4_600_000, 'Anambra', 'Awka', 'SUV', 'Petrol', $A, 'Silver', 212_000, 'Open to a Honda CR-V or Toyota RAV4 plus cash.', false, 5_100_000, 'active', 'Tough 3.5L V6 with working 4WD. New tyres and battery, and it has never let me down on bad roads.'],
        ];
    }

    /**
     * Attributes for a demo row (everything except the seller, views and dates).
     *
     * @param  array<int, mixed>  $r
     * @return array<string, mixed>
     */
    public static function attributes(array $r, int $i): array
    {
        [, $make, $model, $year, $condition, $price, $state, $city, $body, $fuel, $trans, $color, $km, $swap, $featured, $previous, $status, $extra] = $r;

        return [
            'title' => "{$year} {$make} {$model}",
            'make' => $make,
            'model' => $model,
            'year' => $year,
            'price' => $price * 100,
            'previous_price' => $previous ? $previous * 100 : null,
            'mileage_km' => $km,
            'condition' => $condition,
            'transmission' => $trans,
            'fuel_type' => $fuel,
            'body_type' => $body,
            'color' => $color,
            'state' => $state,
            'city' => $city,
            'vin' => strtoupper(substr(md5($make.$model.$i), 0, 17)),
            'description' => self::description($make, $model, $year, $condition, $color, $km, $extra),
            'open_to_swap' => $swap !== null,
            'swap_preferences' => $swap,
            'featured' => $featured,
            'status' => CarStatus::from($status),
        ];
    }

    /**
     * Create one demo listing. Cars without a photo set get a generated SVG cover
     * (DemoPhotosSeeder adds the photo sets for the others).
     *
     * @param  array<int, mixed>  $r
     */
    public static function createCar(array $r, int $i, User $seller): Car
    {
        $car = Car::create(['user_id' => $seller->id, 'views' => (($i * 37) % 480) + 15] + self::attributes($r, $i));

        // Spread creation dates so "latest" has a sensible order.
        $car->forceFill(['created_at' => now()->subHours(($i * 13) + 2), 'updated_at' => now()->subHours($i * 5)])->save();

        if (! DemoPhotosSeeder::hasPhotoSet($car->make, $car->model, $car->year)) {
            $path = "cars/{$car->id}/cover.svg";
            Storage::disk('public')->put($path, CarCoverSvg::make($car->title, "{$car->condition->shortLabel()} · {$car->city}, {$car->state}", $car->make.$car->model));
            $car->images()->create(['path' => $path, 'position' => 0]);
        }

        return $car;
    }

    /** @return array<string, User> */
    private function seedUsers(): array
    {
        $password = Hash::make('password');
        $users = [];

        foreach (self::people() as $key => [$name, $email, $phone, $whatsapp, $verified, $daysAgo]) {
            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'phone' => $phone,
                'whatsapp' => $whatsapp,
            ]);

            $user->forceFill([
                'email_verified_at' => now(),
                'verified_at' => $verified ? now()->subDays(min($daysAgo, 30)) : null,
                'created_at' => now()->subDays($daysAgo),
            ])->save();

            $users[$key] = $user;
        }

        return $users;
    }

    /** @param array<string, User> $users */
    private function seedCars(array $users): void
    {
        Storage::disk('public')->deleteDirectory('cars');

        foreach (self::rows() as $i => $r) {
            self::createCar($r, $i, $users[$r[0]]);
        }
    }

    public static function description(string $make, string $model, int $year, CarCondition $condition, string $color, int $km, ?string $extra = null): string
    {
        $intro = match ($condition) {
            CarCondition::BrandNew => "Brand new {$year} {$make} {$model} in {$color}, zero mileage with full manufacturer warranty.",
            CarCondition::ForeignUsed => "Clean foreign-used (Tokunbo) {$year} {$make} {$model} in {$color}, just cleared with genuine duty papers.",
            CarCondition::NigerianUsed => "Neatly used {$year} {$make} {$model} in {$color}, first body, well maintained with service history.",
        };

        $km = number_format($km);
        $extra = $extra ? " {$extra}" : '';

        return "{$intro}{$extra} Odometer reads {$km} km. Engine and gear are perfect, AC chills, no faults. "
            .'Inspection is welcome, so come with your mechanic. Price is slightly negotiable for serious buyers.';
    }
}
