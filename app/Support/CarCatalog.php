<?php

namespace App\Support;

/**
 * Small catalogue of Nigerian-market favourites, used by factories and the seeder.
 * Prices are rough market values in naira for a Foreign Used (Tokunbo) unit.
 */
class CarCatalog
{
    /** @return array<int, array{make:string, model:string, body:string, fuel:string, price:int}> */
    public static function all(): array
    {
        return [
            ['make' => 'Toyota', 'model' => 'Camry', 'body' => 'Sedan', 'fuel' => 'Petrol', 'price' => 18_500_000],
            ['make' => 'Toyota', 'model' => 'Corolla', 'body' => 'Sedan', 'fuel' => 'Petrol', 'price' => 13_800_000],
            ['make' => 'Toyota', 'model' => 'Highlander', 'body' => 'SUV', 'fuel' => 'Petrol', 'price' => 32_000_000],
            ['make' => 'Toyota', 'model' => 'RAV4', 'body' => 'Crossover', 'fuel' => 'Hybrid', 'price' => 27_500_000],
            ['make' => 'Toyota', 'model' => 'Hilux', 'body' => 'Pickup', 'fuel' => 'Diesel', 'price' => 38_000_000],
            ['make' => 'Toyota', 'model' => 'Sienna', 'body' => 'Minivan', 'fuel' => 'Petrol', 'price' => 22_000_000],
            ['make' => 'Lexus', 'model' => 'RX 350', 'body' => 'SUV', 'fuel' => 'Petrol', 'price' => 42_000_000],
            ['make' => 'Lexus', 'model' => 'ES 350', 'body' => 'Sedan', 'fuel' => 'Petrol', 'price' => 29_500_000],
            ['make' => 'Honda', 'model' => 'Accord', 'body' => 'Sedan', 'fuel' => 'Petrol', 'price' => 16_500_000],
            ['make' => 'Honda', 'model' => 'CR-V', 'body' => 'Crossover', 'fuel' => 'Petrol', 'price' => 21_000_000],
            ['make' => 'Mercedes-Benz', 'model' => 'C300', 'body' => 'Sedan', 'fuel' => 'Petrol', 'price' => 34_000_000],
            ['make' => 'Mercedes-Benz', 'model' => 'GLE 350', 'body' => 'SUV', 'fuel' => 'Petrol', 'price' => 68_000_000],
            ['make' => 'Hyundai', 'model' => 'Santa Fe', 'body' => 'SUV', 'fuel' => 'Petrol', 'price' => 23_000_000],
            ['make' => 'Kia', 'model' => 'Sorento', 'body' => 'SUV', 'fuel' => 'Petrol', 'price' => 19_500_000],
            ['make' => 'Ford', 'model' => 'Explorer', 'body' => 'SUV', 'fuel' => 'Petrol', 'price' => 26_000_000],
        ];
    }

    /** Cities keyed by state. */
    public static function cities(): array
    {
        return [
            'Lagos' => ['Ikeja', 'Lekki', 'Victoria Island', 'Surulere', 'Ikorodu', 'Ajah', 'Yaba'],
            'FCT - Abuja' => ['Wuse', 'Garki', 'Maitama', 'Gwarinpa', 'Jabi', 'Kubwa'],
            'Rivers' => ['Port Harcourt', 'Obio-Akpor'],
            'Oyo' => ['Ibadan', 'Ogbomoso'],
            'Kano' => ['Kano', 'Nassarawa GRA'],
            'Enugu' => ['Enugu', 'Nsukka'],
            'Delta' => ['Asaba', 'Warri'],
            'Ogun' => ['Abeokuta', 'Sango-Ota'],
            'Edo' => ['Benin City'],
            'Anambra' => ['Onitsha', 'Awka'],
        ];
    }

    public static function colors(): array
    {
        return ['Black', 'White', 'Silver', 'Grey', 'Midnight Blue', 'Wine Red', 'Champagne Gold', 'Pearl White', 'Dark Green'];
    }
}
