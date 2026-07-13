<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GoogleSmartHomeController extends Controller
{
    /**
     * Handle incoming Google Assistant smart home intents.
     */
    public function handle(Request $request)
    {
        $payload = $request->all();
        
        if (!isset($payload['requestId']) || !isset($payload['inputs'])) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        $requestId = $payload['requestId'];
        $input = $payload['inputs'][0] ?? null;

        if (!$input) {
            return response()->json(['error' => 'Invalid inputs'], 400);
        }

        $intent = $input['intent'];
        Log::info('Google smart home intent received', [
            'intent' => $intent,
            'user' => $request->user()?->email
        ]);

        switch ($intent) {
            case 'action.devices.SYNC':
                return $this->handleSync($request, $requestId);
                
            case 'action.devices.QUERY':
                return $this->handleQuery($request, $requestId, $input['payload'] ?? []);
                
            case 'action.devices.EXECUTE':
                return $this->handleExecute($request, $requestId, $input['payload'] ?? []);
                
            case 'action.devices.DISCONNECT':
                return response()->json(new \stdClass());
        }

        return response()->json([
            'requestId' => $requestId,
            'payload' => [
                'errorCode' => 'protocolVersionNotSupported'
            ]
        ]);
    }

    /**
     * Handle Google action.devices.SYNC intent.
     */
    private function handleSync(Request $request, string $requestId)
    {
        $user = $request->user();
        $devices = $user->devices;
        
        $googleDevices = [];
        
        foreach ($devices as $device) {
            $googleDevices[] = [
                'id' => $device->external_id,
                'type' => $this->getGoogleCategory($device->type),
                'traits' => $this->getGoogleTraits($device->type),
                'name' => [
                    'name' => $device->name,
                ],
                'willReportState' => false,
                'deviceInfo' => [
                    'manufacturer' => $device->manufacturer,
                    'model' => $device->model,
                ]
            ];
        }

        return response()->json([
            'requestId' => $requestId,
            'payload' => [
                'agentUserId' => (string) $user->id,
                'devices' => $googleDevices
            ]
        ]);
    }

    /**
     * Handle Google action.devices.QUERY intent.
     */
    private function handleQuery(Request $request, string $requestId, array $payload)
    {
        $user = $request->user();
        $requestedDevices = $payload['devices'] ?? [];
        
        $deviceStates = [];
        
        foreach ($requestedDevices as $reqDevice) {
            $id = $reqDevice['id'];
            $device = $user->devices()->where('external_id', $id)->first();
            
            if (!$device) {
                $deviceStates[$id] = [
                    'status' => 'ERROR',
                    'errorCode' => 'deviceNotFound'
                ];
                continue;
            }

            $state = json_decode($device->pivot->state, true) ?: [];
            
            $deviceStates[$id] = array_merge([
                'online' => true,
                'status' => 'SUCCESS',
            ], $this->mapStateToGoogle($device->type, $state));
        }

        return response()->json([
            'requestId' => $requestId,
            'payload' => [
                'devices' => $deviceStates
            ]
        ]);
    }

    /**
     * Handle Google action.devices.EXECUTE intent.
     */
    private function handleExecute(Request $request, string $requestId, array $payload)
    {
        $user = $request->user();
        $commands = $payload['commands'] ?? [];
        
        $executeResults = [];
        
        foreach ($commands as $commandGroup) {
            $requestedDevices = $commandGroup['devices'] ?? [];
            $executionList = $commandGroup['execution'] ?? [];
            
            foreach ($requestedDevices as $reqDevice) {
                $id = $reqDevice['id'];
                $device = $user->devices()->where('external_id', $id)->first();
                
                if (!$device) {
                    $executeResults[] = [
                        'ids' => [$id],
                        'status' => 'ERROR',
                        'errorCode' => 'deviceNotFound'
                    ];
                    continue;
                }

                $state = json_decode($device->pivot->state, true) ?: [];
                $statesToReport = [];

                foreach ($executionList as $exec) {
                    $commandName = $exec['command'];
                    $params = $exec['params'] ?? [];
                    
                    if ($commandName === 'action.devices.commands.OnOff') {
                        $state['on'] = $params['on'];
                        $statesToReport['on'] = $params['on'];
                    } elseif ($commandName === 'action.devices.commands.LockUnlock') {
                        $state['locked'] = $params['lock'];
                        $statesToReport['isLocked'] = $params['lock'];
                    } elseif ($commandName === 'action.devices.commands.ThermostatTemperatureSetpoint') {
                        $state['targetTemperature'] = $params['thermostatTemperatureSetpoint'];
                        $statesToReport['thermostatTemperatureSetpoint'] = $params['thermostatTemperatureSetpoint'];
                    } elseif ($commandName === 'action.devices.commands.ThermostatSetMode') {
                        $state['mode'] = strtoupper($params['thermostatMode']);
                        $statesToReport['thermostatMode'] = $params['thermostatMode'];
                    }
                }

                $user->devices()->updateExistingPivot($device->id, [
                    'state' => json_encode($state),
                    'updated_at' => now(),
                ]);

                $executeResults[] = [
                    'ids' => [$id],
                    'status' => 'SUCCESS',
                    'states' => array_merge([
                        'online' => true,
                    ], $statesToReport)
                ];
            }
        }

        return response()->json([
            'requestId' => $requestId,
            'payload' => [
                'commands' => $executeResults
            ]
        ]);
    }

    /**
     * Map internal device type to Google Smart Home device types.
     */
    private function getGoogleCategory(string $type): string
    {
        return match ($type) {
            'light' => 'action.devices.types.LIGHT',
            'outlet' => 'action.devices.types.OUTLET',
            'switch' => 'action.devices.types.SWITCH',
            'thermostat' => 'action.devices.types.THERMOSTAT',
            'lock' => 'action.devices.types.LOCK',
            default => 'action.devices.types.OUTLET',
        };
    }

    /**
     * Map internal device type to Google Smart Home traits.
     */
    private function getGoogleTraits(string $type): array
    {
        if (in_array($type, ['light', 'outlet', 'switch'])) {
            return ['action.devices.traits.OnOff'];
        }
        
        if ($type === 'thermostat') {
            return ['action.devices.traits.TemperatureSetting'];
        }

        if ($type === 'lock') {
            return ['action.devices.traits.LockUnlock'];
        }

        return ['action.devices.traits.OnOff'];
    }

    /**
     * Map internal device state JSON to Google query state.
     */
    private function mapStateToGoogle(string $type, array $state): array
    {
        $googleState = [];

        if (isset($state['on'])) {
            $googleState['on'] = (bool) $state['on'];
        }

        if ($type === 'lock') {
            $googleState['isLocked'] = (bool) ($state['locked'] ?? true);
        }

        if ($type === 'thermostat') {
            $googleState['thermostatMode'] = strtolower($state['mode'] ?? 'heat');
            $googleState['thermostatTemperatureSetpoint'] = (float) ($state['targetTemperature'] ?? 21.0);
            $googleState['thermostatTemperatureAmbient'] = (float) ($state['temperature'] ?? 20.5);
        }

        return $googleState;
    }
}
