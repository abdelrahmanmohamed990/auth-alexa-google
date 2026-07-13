<?php

namespace Database\Seeders;

use App\Models\Device;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DeviceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $devices = [
            [
                'name' => 'Living Room Light',
                'type' => 'light',
                'manufacturer' => 'Lumina',
                'model' => 'L-BULB-01',
                'description' => 'Main ceiling light in the living room',
            ],
            [
                'name' => 'Bedroom Lamp',
                'type' => 'light',
                'manufacturer' => 'Lumina',
                'model' => 'L-BULB-02',
                'description' => 'Bedside reading lamp',
            ],
            [
                'name' => 'Kitchen Accent Light',
                'type' => 'light',
                'manufacturer' => 'Lumina',
                'model' => 'L-BULB-01',
                'description' => 'Under-cabinet kitchen lights',
            ],
            [
                'name' => 'Main Thermostat',
                'type' => 'thermostat',
                'manufacturer' => 'ClimaTech',
                'model' => 'CT-TEMP-99',
                'description' => 'Central hallway thermostat',
            ],
            [
                'name' => 'Coffee Maker Outlet',
                'type' => 'outlet',
                'manufacturer' => 'PlugCo',
                'model' => 'P-PLUG-10',
                'description' => 'Smart plug for the kitchen coffee maker',
            ],
            [
                'name' => 'Front Door Lock',
                'type' => 'lock',
                'manufacturer' => 'SecureLock',
                'model' => 'SL-DEADBOLT-V2',
                'description' => 'Main entrance smart deadbolt',
            ],
            [
                'name' => 'Garage Door',
                'type' => 'switch',
                'manufacturer' => 'GarageOpen',
                'model' => 'GO-RELAY-01',
                'description' => 'Garage door opener relay',
            ]
        ];

        foreach ($devices as $deviceData) {
            Device::create(array_merge($deviceData, [
                'external_id' => 'device-' . Str::uuid()->toString(),
                'is_reachable' => true,
            ]));
        }
    }
}
