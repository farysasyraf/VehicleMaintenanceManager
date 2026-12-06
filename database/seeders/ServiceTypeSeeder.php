<?php

namespace Database\Seeders;

use App\Models\ServiceType;
use Illuminate\Database\Seeder;

class ServiceTypeSeeder extends Seeder
{
    /**
     * Preset service templates (user_id = null). Safe to re-run.
     *
     * [name, category, km, months, bike km, bike months, applies_to]
     *  - km/months: the default interval (cars, or the only interval for bike-only items)
     *  - bike km/months: override for motorcycles & scooters on shared items
     *  - applies_to: null = all vehicles, or a comma list of car / motorcycle / scooter
     */
    public const PRESETS = [
        // Shared — every vehicle
        ['Engine oil', 'maintenance', 5000, 6, 3000, 4, null],
        ['Oil filter', 'maintenance', 10000, 12, 6000, 8, null],
        ['Air filter', 'maintenance', 20000, 24, 12000, 12, null],
        ['Spark plugs', 'maintenance', 40000, 48, 10000, 12, null],
        ['Coolant', 'maintenance', 40000, 24, 20000, 24, null],
        ['Brake fluid', 'maintenance', 40000, 24, 20000, 24, null],
        ['Brake pads', 'repair', 30000, null, 12000, null, null],
        ['Brake discs', 'repair', 60000, null, 40000, null, null],
        ['Battery', 'electrical', null, 24, null, 24, null],
        ['General inspection', 'inspection', 10000, 6, 6000, 6, null],
        ['Repair / other', 'repair', null, null, null, null, null],

        // Cars only
        ['Cabin (A/C) filter', 'maintenance', 20000, 12, null, null, 'car'],
        ['Transmission fluid (ATF)', 'maintenance', 40000, 48, null, null, 'car'],
        ['Tyre rotation', 'tyres', 10000, 6, null, null, 'car'],
        ['Wheel alignment', 'tyres', 10000, 12, null, null, 'car'],
        ['Tyre replacement', 'tyres', 50000, 60, null, null, 'car'],
        ['Wiper blades', 'maintenance', null, 12, null, null, 'car'],
        ['Timing belt', 'maintenance', 100000, 60, null, null, 'car'],
        ['A/C service', 'maintenance', null, 12, null, null, 'car'],

        // Motorcycles & scooters
        ['Front tyre', 'tyres', 18000, 48, null, null, 'motorcycle,scooter'],
        ['Rear tyre', 'tyres', 12000, 48, null, null, 'motorcycle,scooter'],
        ['Fork oil', 'maintenance', 20000, 24, null, null, 'motorcycle,scooter'],
        ['Valve clearance check', 'maintenance', 12000, null, null, null, 'motorcycle,scooter'],
        ['Cables lube & adjust', 'maintenance', 6000, 6, null, null, 'motorcycle,scooter'],

        // Chain-drive motorcycles
        ['Chain clean & lube', 'drivetrain', 500, 1, null, null, 'motorcycle'],
        ['Chain slack adjustment', 'drivetrain', 1000, 2, null, null, 'motorcycle'],
        ['Chain & sprocket kit', 'drivetrain', 20000, null, null, null, 'motorcycle'],
        ['Clutch adjustment', 'drivetrain', 6000, 6, null, null, 'motorcycle'],

        // Scooters (CVT)
        ['Gear oil (final drive)', 'drivetrain', 6000, 12, null, null, 'scooter'],
        ['CVT service (clean, rollers)', 'drivetrain', 8000, 12, null, null, 'scooter'],
        ['CVT drive belt', 'drivetrain', 20000, 24, null, null, 'scooter'],
    ];

    public function run(): void
    {
        foreach (self::PRESETS as [$name, $category, $km, $months, $bikeKm, $bikeMonths, $appliesTo]) {
            ServiceType::updateOrCreate(
                ['name' => $name, 'user_id' => null],
                [
                    'category' => $category,
                    'default_interval_km' => $km,
                    'default_interval_months' => $months,
                    'moto_interval_km' => $bikeKm,
                    'moto_interval_months' => $bikeMonths,
                    'applies_to' => $appliesTo,
                ],
            );
        }
    }
}
