<?php

namespace Database\Seeders;

use App\Models\Reservation;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ReservationSeeder extends Seeder
{
    public function run(): void
    {
        $reservations = [
            [
                'salon_email' => 'info@grozio-studija.lt',
                'service_name' => 'Moteriškas kirpimas',
                'client_name' => 'Aistė Petrauskaitė',
                'client_email' => 'aiste@example.com',
                'client_phone' => '+37061111111',
                'reservation_datetime' => '2027-01-15 10:00:00',
                'status' => 'confirmed',
                'notes' => 'Pirmas apsilankymas.',
            ],
            [
                'salon_email' => 'info@grozio-studija.lt',
                'service_name' => 'Plaukų dažymas',
                'client_name' => 'Gabija Kazlauskaitė',
                'client_email' => 'gabija@example.com',
                'client_phone' => '+37062222222',
                'reservation_datetime' => '2027-01-16 12:00:00',
                'status' => 'pending',
                'notes' => 'Norima išlaikyti natūralią plaukų spalvą.',
            ],
            [
                'salon_email' => 'info@grozio-studija.lt',
                'service_name' => 'Vakarinis makiažas',
                'client_name' => 'Emilija Jankauskaitė',
                'client_email' => 'emilija@example.com',
                'client_phone' => '+37063333333',
                'reservation_datetime' => '2027-01-17 14:00:00',
                'status' => 'confirmed',
                'notes' => 'Makiažas vakariniam renginiui.',
            ],
            [
                'salon_email' => 'kaunas@elegancija.lt',
                'service_name' => 'Manikiūras',
                'client_name' => 'Ieva Stankevičiūtė',
                'client_email' => 'ieva@example.com',
                'client_phone' => '+37064444444',
                'reservation_datetime' => '2027-01-18 11:00:00',
                'status' => 'pending',
                'notes' => 'Pageidaujamas švelnus nagų atspalvis.',
            ],
            [
                'salon_email' => 'kaunas@elegancija.lt',
                'service_name' => 'Gelinis lakavimas',
                'client_name' => 'Monika Petrauskienė',
                'client_email' => 'monika@example.com',
                'client_phone' => '+37065555555',
                'reservation_datetime' => '2027-01-19 13:00:00',
                'status' => 'completed',
                'notes' => 'Trumpi nagai, apvalios formos.',
            ],
            [
                'salon_email' => 'klaipeda@groziokampelis.lt',
                'service_name' => 'Antakių korekcija',
                'client_name' => 'Laura Vaitkutė',
                'client_email' => 'laura@example.com',
                'client_phone' => '+37066666666',
                'reservation_datetime' => '2027-01-20 09:30:00',
                'status' => 'cancelled',
                'notes' => 'Klientė atšaukė rezervaciją.',
            ],
        ];

        foreach ($reservations as $reservationData) {
            $service = Service::where('name', $reservationData['service_name'])
                ->whereHas('salon', function ($query) use ($reservationData) {
                    $query->where('email', $reservationData['salon_email']);
                })
                ->firstOrFail();

            Reservation::updateOrCreate(
                [
                    'service_id' => $service->id,
                    'client_email' => $reservationData['client_email'],
                    'reservation_datetime' => $reservationData['reservation_datetime'],
                ],
                [
                    'client_name' => $reservationData['client_name'],
                    'client_phone' => $reservationData['client_phone'],
                    'status' => $reservationData['status'],
                    'notes' => $reservationData['notes'],
                ]
            );
        }
    }
}