<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ServiceAvailability;

class ServiceAvailabilitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = [
            'airtime',
            'data',
            'nin',
            'cac',
            'cable',
            'electricity',
            'betting',
            'card-print'
        ];

        foreach ($services as $service) {
            ServiceAvailability::firstOrCreate(
                ['service_name' => $service],
                [
                    'is_available' => true,
                    'description' => ucfirst(str_replace('-', ' ', $service)) . ' service'
                ]
            );
        }
    }
}
