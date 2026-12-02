<?php

namespace Database\Seeders;

use App\Models\Salon;
use Illuminate\Database\Seeder;

class SalonSeeder extends Seeder
{
    public function run(): void
    {
        $salons = [
            [
                'name' => 'Grožio studija Vilnius',
                'address' => 'Gedimino pr. 10, Vilnius',
                'phone' => '+37060000000',
                'email' => 'info@grozio-studija.lt',
                'description' => 'Grožio paslaugos ir procedūros.',
            ],
            [
                'name' => 'Elegancija Kaunas',
                'address' => 'Laisvės al. 15, Kaunas',
                'phone' => '+37060000002',
                'email' => 'kaunas@elegancija.lt',
                'description' => 'Grožio salonas, siūlantis plaukų ir nagų priežiūros paslaugas.',
            ],
            [
                'name' => 'Grožio kampelis Klaipėda',
                'address' => 'Taikos pr. 20, Klaipėda',
                'phone' => '+37060000003',
                'email' => 'klaipeda@groziokampelis.lt',
                'description' => 'Jaukus grožio salonas kasdienei grožio priežiūrai.',
            ],
            [
                'name' => 'Auksinė linija Šiauliai',
                'address' => 'Vilniaus g. 120, Šiauliai',
                'phone' => '+37060000004',
                'email' => 'siauliai@auksinelinija.lt',
                'description' => 'Profesionalios grožio ir odos priežiūros paslaugos.',
            ],
            [
                'name' => 'Švelnumas Panevėžys',
                'address' => 'Respublikos g. 25, Panevėžys',
                'phone' => '+37060000005',
                'email' => 'panevezys@svelnumas.lt',
                'description' => 'Grožio salonas, siūlantis kasdienės priežiūros procedūras.',
            ],
        ];

        foreach ($salons as $salon) {
            Salon::updateOrCreate(
                ['email' => $salon['email']],
                $salon
            );
        }
    }
}