<?php

namespace Database\Seeders;

use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample garage so you can see the app with data.
 *   php artisan db:seed --class=DemoSeeder
 * Login: demo@garage.test / password
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ServiceTypeSeeder::class);

        $user = User::updateOrCreate(
            ['email' => 'demo@garage.test'],
            ['name' => 'Demo Mechanic', 'password' => 'password'],
        );
        $user->vehicles()->delete();

        $t = fn (string $name) => ServiceType::whereNull('user_id')->where('name', $name)->first();

        // --- Car 1 ---------------------------------------------------------
        $myvi = $user->vehicles()->create([
            'nickname' => 'Daily Myvi', 'make' => 'Perodua', 'model' => 'Myvi 1.5 AV', 'year' => 2021,
            'plate_number' => 'WXY 1234', 'vin' => 'PM2M600S001234567', 'colour' => 'Granite Grey',
            'fuel_type' => 'Petrol RON95', 'odometer' => 0,
        ]);

        $readings = [[now()->subDays(200), 41200], [now()->subDays(150), 44100], [now()->subDays(100), 47050],
            [now()->subDays(60), 49300], [now()->subDays(20), 51700], [now()->subDays(2), 52800]];
        foreach ($readings as [$d, $km]) {
            $myvi->recordOdometer($km, $d);
        }

        $records = [
            [now()->subDays(190), 41800, 'Major service 40k', 685.00, 'Perodua Service Centre Shah Alam', ['Engine oil', 'Oil filter', 'Air filter', 'Spark plugs', 'Brake fluid'], '0W-20 fully synthetic, OEM filter 15601-BZ010'],
            [now()->subDays(130), 45400, 'Tyre rotation + alignment', 80.00, 'Kedai Tayar Ah Seng', ['Tyre rotation', 'Wheel alignment'], null],
            [now()->subDays(95), 47100, 'Replace battery', 289.00, 'Battery Mart', ['Battery'], 'Amaron NS40ZL'],
            [now()->subDays(25), 51500, 'Minor service 50k', 210.00, 'Perodua Service Centre Shah Alam', ['Engine oil', 'Oil filter'], '0W-20 fully synthetic'],
        ];
        foreach ($records as [$date, $km, $title, $cost, $shop, $types, $parts]) {
            $rec = $myvi->serviceRecords()->create([
                'performed_on' => $date, 'odometer' => $km, 'title' => $title, 'cost' => $cost,
                'workshop' => $shop, 'parts' => $parts,
            ]);
            $rec->serviceTypes()->sync(collect($types)->map(fn ($n) => $t($n)->id));
        }

        $schedules = [
            ['Engine oil', 5000, 6, 51500, now()->subDays(25)],
            ['Oil filter', 10000, 12, 51500, now()->subDays(25)],
            ['Air filter', 20000, 24, 41800, now()->subDays(190)],
            ['Spark plugs', 40000, 48, 41800, now()->subDays(190)],
            ['Brake fluid', 40000, 24, 41800, now()->subDays(190)],
            ['Tyre rotation', 10000, 6, 45400, now()->subDays(130)],
            ['Coolant', 40000, 24, 12500, now()->subMonths(25)],
            ['Battery', null, 24, 47100, now()->subDays(95)],
            ['Cabin (A/C) filter', 20000, 12, 39000, now()->subMonths(11)->subDays(10)],
        ];
        foreach ($schedules as [$name, $km, $mo, $lastKm, $lastOn]) {
            $myvi->schedules()->create([
                'service_type_id' => $t($name)->id, 'interval_km' => $km, 'interval_months' => $mo,
                'last_done_km' => $lastKm, 'last_done_on' => $lastOn,
            ]);
        }

        $odo = 41500;
        for ($i = 0; $i < 26; $i++) {
            $odo += rand(380, 440);
            $l = rand(2400, 2900) / 100;
            $myvi->fuelLogs()->create([
                'filled_on' => now()->subDays(185 - $i * 7), 'odometer' => $odo, 'litres' => $l,
                'price_per_litre' => 2.05, 'total_cost' => round($l * 2.05, 2), 'full_tank' => true,
                'station' => $i % 2 ? 'Petronas Seksyen 7' : 'Shell Bukit Jelutong',
            ]);
        }

        $myvi->documents()->createMany([
            ['type' => 'road_tax', 'issued_on' => now()->subMonths(11)->subDays(12), 'expires_on' => now()->addDays(18), 'cost' => 90.00, 'provider' => 'JPJ'],
            ['type' => 'insurance', 'issued_on' => now()->subMonths(11)->subDays(12), 'expires_on' => now()->addDays(18), 'cost' => 1180.50, 'provider' => 'Etiqa Takaful', 'reference_number' => 'POL-88231904'],
            ['type' => 'warranty', 'issued_on' => now()->subYears(4), 'expires_on' => now()->addYear(), 'provider' => 'Perodua'],
        ]);

        // --- Car 2 ---------------------------------------------------------
        $hilux = $user->vehicles()->create([
            'nickname' => 'Weekend Hilux', 'make' => 'Toyota', 'model' => 'Hilux 2.4 G', 'year' => 2018,
            'plate_number' => 'BKL 8821', 'colour' => 'Attitude Black', 'fuel_type' => 'Diesel B10', 'odometer' => 0,
        ]);
        $hilux->recordOdometer(118200, now()->subDays(120));
        $hilux->recordOdometer(121950, now()->subDays(1));

        $rec = $hilux->serviceRecords()->create([
            'performed_on' => now()->subMonths(7), 'odometer' => 116900, 'title' => 'Oil service', 'cost' => 340,
            'workshop' => 'Bengkel Pak Mat', 'parts' => '15W-40 CI-4 diesel',
        ]);
        $rec->serviceTypes()->sync([$t('Engine oil')->id, $t('Oil filter')->id]);

        foreach ([['Engine oil', 5000, 6, 116900, now()->subMonths(7)], ['Oil filter', 10000, 6, 116900, now()->subMonths(7)],
            ['Brake pads', 30000, null, 98000, now()->subYears(2)], ['Timing belt', 100000, 60, 30500, now()->subYears(4)]] as [$name, $km, $mo, $lastKm, $lastOn]) {
            $hilux->schedules()->create([
                'service_type_id' => $t($name)->id, 'interval_km' => $km, 'interval_months' => $mo,
                'last_done_km' => $lastKm, 'last_done_on' => $lastOn,
            ]);
        }

        $hilux->documents()->create(['type' => 'road_tax', 'issued_on' => now()->subYear()->subDays(5), 'expires_on' => now()->subDays(5), 'cost' => 200]);

        // --- Motorcycle ----------------------------------------------------
        $kapcai = $user->vehicles()->create([
            'type' => 'motorcycle', 'nickname' => 'Kapcai', 'make' => 'Yamaha', 'model' => 'Y15ZR', 'year' => 2022,
            'plate_number' => 'VKT 5521', 'colour' => 'Cyan Metallic', 'fuel_type' => 'Petrol RON95', 'engine_cc' => 150, 'odometer' => 0,
        ]);
        foreach ([[now()->subDays(90), 21800], [now()->subDays(45), 23900], [now()->subDays(12), 25300], [now()->subDay(), 25850]] as [$d, $km]) {
            $kapcai->recordOdometer($km, $d);
        }

        $rec = $kapcai->serviceRecords()->create([
            'performed_on' => now()->subDays(40), 'odometer' => 24100, 'title' => 'Oil change + chain kit', 'cost' => 265,
            'workshop' => 'Bengkel Motor Ah Kow', 'parts' => '10W-40 semi-synthetic 1L, DID 428 chain, 14T/42T sprockets',
        ]);
        $rec->serviceTypes()->sync([$t('Engine oil')->id, $t('Chain & sprocket kit')->id]);

        foreach ([
            ['Engine oil', 24100, now()->subDays(40)],
            ['Oil filter', 21000, now()->subDays(100)],
            ['Chain clean & lube', 25300, now()->subDays(12)],
            ['Chain slack adjustment', 24100, now()->subDays(40)],
            ['Chain & sprocket kit', 24100, now()->subDays(40)],
            ['Spark plugs', 16500, now()->subMonths(13)],
            ['Brake fluid', 10200, now()->subMonths(20)],
            ['Rear tyre', 15000, now()->subMonths(10)],
        ] as [$name, $lastKm, $lastOn]) {
            $kapcai->addSchedule($t($name), ['last_done_km' => $lastKm, 'last_done_on' => $lastOn]);
        }

        $odo = 22000;
        for ($i = 0; $i < 12; $i++) {
            $odo += rand(300, 340);
            $l = rand(650, 760) / 100;
            $kapcai->fuelLogs()->create([
                'filled_on' => now()->subDays(84 - $i * 7), 'odometer' => $odo, 'litres' => $l,
                'price_per_litre' => 2.05, 'total_cost' => round($l * 2.05, 2), 'full_tank' => true, 'station' => 'Petronas Seksyen 7',
            ]);
        }

        $kapcai->documents()->create(['type' => 'road_tax', 'issued_on' => now()->subMonths(3), 'expires_on' => now()->addMonths(9), 'cost' => 2.00, 'provider' => 'JPJ']);
        $kapcai->documents()->create(['type' => 'insurance', 'issued_on' => now()->subMonths(3), 'expires_on' => now()->addMonths(9), 'cost' => 78.50, 'provider' => 'Takaful Ikhlas']);
    }
}
