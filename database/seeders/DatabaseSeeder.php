<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Device;
use Illuminate\Database\Seeder;
use Laravel\Passport\ClientRepository;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Create a Test User
        $user = User::factory()->create([
            'name' => 'John Doe',
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
        ]);

        $this->command->info("User created: test@example.com / password123");

        // 2. Seed Devices
        $this->call(DeviceSeeder::class);
        $devices = Device::all();

        // 3. Link devices to user with initial states
        foreach ($devices as $device) {
            $state = [];
            switch ($device->type) {
                case 'light':
                    $state = ['on' => false, 'brightness' => 100];
                    break;
                case 'thermostat':
                    $state = ['targetTemperature' => 21.0, 'mode' => 'HEAT', 'temperature' => 20.5];
                    break;
                case 'lock':
                    $state = ['locked' => true];
                    break;
                default:
                    $state = ['on' => false];
                    break;
            }

            $user->devices()->attach($device->id, [
                'state' => json_encode($state),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info("Linked " . $devices->count() . " devices to test@example.com");

        // 4. Create Passport clients for OAuth Authorization Code flow
        $clientRepository = app(ClientRepository::class);

        // Alexa client
        $alexaClient = $clientRepository->createAuthorizationCodeGrantClient(
            'Amazon Alexa Smart Home',
            [
                'https://layla.amazon.com/api/skill/link/AMAZON_CLIENT_ID_PLACEHOLDER',
                'https://pitangui.amazon.com/api/skill/link/AMAZON_CLIENT_ID_PLACEHOLDER',
            ],
            true
        );

        // Google Assistant client
        $googleClient = $clientRepository->createAuthorizationCodeGrantClient(
            'Google Assistant Smart Home',
            [
                'https://oauth-redirect.googleusercontent.com/r/YOUR_PROJECT_ID',
            ],
            true
        );

        $this->command->warn("=================================================");
        $this->command->info("OAUTH CLIENTS SEEDED SUCCESSFULLY!");
        $this->command->warn("=================================================");
        $this->command->info("Alexa Client ID: " . $alexaClient->id);
        $this->command->info("Alexa Client Secret: " . $alexaClient->plainSecret);
        $this->command->info("Alexa Redirect URIs: " . $alexaClient->redirect);
        $this->command->warn("-------------------------------------------------");
        $this->command->info("Google Client ID: " . $googleClient->id);
        $this->command->info("Google Client Secret: " . $googleClient->plainSecret);
        $this->command->info("Google Redirect URIs: " . $googleClient->redirect);
        $this->command->warn("=================================================");
    }
}
