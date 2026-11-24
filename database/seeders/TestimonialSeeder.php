<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

/**
 * Sample testimonials for the demo site. Replace with real customer quotes before launch.
 */
class TestimonialSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Ifeoma N.', 'Lekki, Lagos', 'buyer', 'I paid a 10% deposit to hold a Camry while my mechanic inspected it. No pressure, no wahala, and the seller kept it for me.', 5],
            ['Musa A.', 'Kano', 'seller', 'Listed my Hilux on Monday and had three serious enquiries by Wednesday. The offers page makes it easy to compare.', 5],
            ['Segun O.', 'Ibadan, Oyo', 'swapper', 'I swapped my Corolla for a RAV4 and paid the difference. The swap checker showed me what was realistic before I made an offer.', 4],
            ['Blessing E.', 'Port Harcourt, Rivers', 'buyer', 'Messaging sellers inside the app kept everything in one place. I knew exactly who I was dealing with.', 5],
            ['Emeka U.', 'Enugu', 'swapper', 'I did not want to sell at a loss, so swapping up with a top-up made sense. Smooth process.', 4],
            ['Hauwa B.', 'Wuse, Abuja', 'seller', 'As a small dealer, the verified badge helps buyers trust my listings. Payments go through Paystack, so nobody argues about transfers.', 5],
            ['Chidi O.', 'Abuja', 'buyer', 'The price guide saved me from overpaying on a 2018 Camry. I negotiated ₦300k off the asking price using the comparables.', 5],
            ['Fatima L.', 'Kaduna', 'seller', 'My car was approved in 2 hours. The photo upload and reorder is smooth — much better than the classifieds sites.', 5],
            ['Tunde A.', 'Lagos', 'swapper', 'Swapped my 2015 Corolla for a 2019 RAV4 + ₦1.2M top-up. The swap value checker was spot on.', 4],
            ['Ngozi K.', 'Enugu', 'buyer', 'Verified seller badge gave me confidence. Met at a mall, test drove, paid deposit via Paystack, done in one afternoon.', 5],
            ['Yusuf M.', 'Kano', 'seller', 'Had a buyer from Abuja. He paid the deposit remotely, came down for inspection, paid the balance. No stress.', 5],
            ['Adaeze N.', 'Owerri', 'buyer', 'The guides are actually useful — read the inspection checklist before viewing and caught a rebuilt front end.', 4],
        ];

        foreach ($rows as [$name, $city, $role, $quote, $rating]) {
            Testimonial::create(compact('name', 'city', 'role', 'quote', 'rating'));
        }
    }
}
