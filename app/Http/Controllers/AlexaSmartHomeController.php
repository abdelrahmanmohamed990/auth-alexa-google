<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AlexaSmartHomeController extends Controller
{
    /**
     * Handle incoming Alexa Smart Home directives.
     */
    public function handle(Request $request)
    {
        $directive = $request->input('directive');
        
        if (!$directive || !isset($directive['header'])) {
            return response()->json(['error' => 'Invalid payload'], 400);
        }

        $header = $directive['header'];
        $namespace = $header['namespace'];
        $name = $header['name'];
        
        Log::info('Alexa smart home directive received', [
            'namespace' => $namespace,
            'name' => $name,
            'user' => $request->user()?->email
        ]);

        switch ($namespace) {
            case 'Alexa.Discovery':
                return $this->handleDiscovery($request);
                
            case 'Alexa.PowerController':
                return $this->handlePowerControl($request, $directive);

            case 'Alexa.LockController':
                return $this->handleLockControl($request, $directive);

            case 'Alexa.ThermostatController':
                return $this->handleThermostatControl($request, $directive);

            case 'Alexa.Authorization':
                if ($name === 'AcceptGrant') {
                    return $this->handleAcceptGrant($request, $directive);
                }
                break;

            case 'Alexa':
                if ($name === 'ReportState') {
                    return $this->handleReportState($request, $directive);
                }
                break;
        }

        return response()->json([
            'event' => [
                'header' => [
                    'namespace' => 'Alexa',
                    'name' => 'ErrorResponse',
                    'messageId' => $header['messageId'] . '-reply',
                    'payloadVersion' => '3'
                ],
                'payload' => [
                    'type' => 'INVALID_DIRECTIVE',
                    'message' => 'The directive is not supported by this skill.'
                ]
            ]
        ]);
    }

    /**
     * Handle Alexa Device Discovery requests.
     */
    private function handleDiscovery(Request $request)
    {
        $user = $request->user();
        $devices = $user->devices;
        
        $endpoints = [];
        
        foreach ($devices as $device) {
            $endpoints[] = [
                'endpointId' => $device->external_id,
                'manufacturerName' => $device->manufacturer,
                'friendlyName' => $device->name,
                'description' => $device->description ?? 'Fake Smart Home Device',
                'displayCategories' => [$this->getAlexaCategory($device->type)],
                'capabilities' => $this->getAlexaCapabilities($device->type),
            ];
        }

        return response()->json([
            'event' => [
                'header' => [
                    'namespace' => 'Alexa.Discovery',
                    'name' => 'Discover.Response',
                    'messageId' => uniqid(),
                    'payloadVersion' => '3'
                ],
                'payload' => [
                    'endpoints' => $endpoints
                ]
            ]
        ]);
    }

    /**
     * Handle Power control directives (TurnOn, TurnOff).
     */
    private function handlePowerControl(Request $request, array $directive)
    {
        $user = $request->user();
        $header = $directive['header'];
        $endpointId = $directive['endpoint']['endpointId'];
        $directiveName = $header['name']; // TurnOn or TurnOff
        
        $device = $user->devices()->where('external_id', $endpointId)->first();
        
        if (!$device) {
            return $this->deviceNotFoundError($header['messageId']);
        }

        $isOn = ($directiveName === 'TurnOn');
        
        // Update device state
        $state = json_decode($device->pivot->state, true) ?: [];
        $state['on'] = $isOn;
        
        $user->devices()->updateExistingPivot($device->id, [
            'state' => json_encode($state),
            'updated_at' => now(),
        ]);

        return response()->json([
            'context' => [
                'properties' => [
                    [
                        'namespace' => 'Alexa.PowerController',
                        'name' => 'powerState',
                        'value' => $isOn ? 'ON' : 'OFF',
                        'timeOfSample' => now()->toIso8601String(),
                        'uncertaintyInMilliseconds' => 0
                    ]
                ]
            ],
            'event' => [
                'header' => [
                    'namespace' => 'Alexa',
                    'name' => 'Response',
                    'messageId' => $header['messageId'] . '-reply',
                    'correlationToken' => $header['correlationToken'] ?? null,
                    'payloadVersion' => '3'
                ],
                'endpoint' => [
                    'endpointId' => $endpointId
                ],
                'payload' => new \stdClass()
            ]
        ]);
    }

    /**
     * Handle Lock control directives (Lock, Unlock).
     */
    private function handleLockControl(Request $request, array $directive)
    {
        $user = $request->user();
        $header = $directive['header'];
        $endpointId = $directive['endpoint']['endpointId'];
        $directiveName = $header['name']; // Lock or Unlock
        
        $device = $user->devices()->where('external_id', $endpointId)->first();
        
        if (!$device) {
            return $this->deviceNotFoundError($header['messageId']);
        }

        $isLock = ($directiveName === 'Lock');
        
        // Update device state
        $state = json_decode($device->pivot->state, true) ?: [];
        $state['locked'] = $isLock;
        
        $user->devices()->updateExistingPivot($device->id, [
            'state' => json_encode($state),
            'updated_at' => now(),
        ]);

        return response()->json([
            'context' => [
                'properties' => [
                    [
                        'namespace' => 'Alexa.LockController',
                        'name' => 'lockState',
                        'value' => $isLock ? 'LOCKED' : 'UNLOCKED',
                        'timeOfSample' => now()->toIso8601String(),
                        'uncertaintyInMilliseconds' => 0
                    ]
                ]
            ],
            'event' => [
                'header' => [
                    'namespace' => 'Alexa',
                    'name' => 'Response',
                    'messageId' => $header['messageId'] . '-reply',
                    'correlationToken' => $header['correlationToken'] ?? null,
                    'payloadVersion' => '3'
                ],
                'endpoint' => [
                    'endpointId' => $endpointId
                ],
                'payload' => new \stdClass()
            ]
        ]);
    }

    /**
     * Handle Thermostat control directives (SetTargetTemperature, SetThermostatMode).
     */
    private function handleThermostatControl(Request $request, array $directive)
    {
        $user = $request->user();
        $header = $directive['header'];
        $endpointId = $directive['endpoint']['endpointId'];
        $directiveName = $header['name']; // SetTargetTemperature or SetThermostatMode
        
        $device = $user->devices()->where('external_id', $endpointId)->first();
        
        if (!$device) {
            return $this->deviceNotFoundError($header['messageId']);
        }

        $state = json_decode($device->pivot->state, true) ?: [];
        $properties = [];

        if ($directiveName === 'SetTargetTemperature') {
            $temp = $directive['payload']['targetSetpoint']['value'];
            $state['targetTemperature'] = $temp;
            $properties[] = [
                'namespace' => 'Alexa.ThermostatController',
                'name' => 'targetSetpoint',
                'value' => [
                    'value' => $temp,
                    'scale' => 'CELSIUS'
                ],
                'timeOfSample' => now()->toIso8601String(),
                'uncertaintyInMilliseconds' => 0
            ];
        } elseif ($directiveName === 'SetThermostatMode') {
            $mode = $directive['payload']['thermostatMode']['value'];
            $state['mode'] = $mode;
            $properties[] = [
                'namespace' => 'Alexa.ThermostatController',
                'name' => 'thermostatMode',
                'value' => $mode,
                'timeOfSample' => now()->toIso8601String(),
                'uncertaintyInMilliseconds' => 0
            ];
        }

        $user->devices()->updateExistingPivot($device->id, [
            'state' => json_encode($state),
            'updated_at' => now(),
        ]);

        return response()->json([
            'context' => [
                'properties' => $properties
            ],
            'event' => [
                'header' => [
                    'namespace' => 'Alexa',
                    'name' => 'Response',
                    'messageId' => $header['messageId'] . '-reply',
                    'correlationToken' => $header['correlationToken'] ?? null,
                    'payloadVersion' => '3'
                ],
                'endpoint' => [
                    'endpointId' => $endpointId
                ],
                'payload' => new \stdClass()
            ]
        ]);
    }

    /**
     * Handle AcceptGrant directive.
     */
    private function handleAcceptGrant(Request $request, array $directive)
    {
        $header = $directive['header'];

        return response()->json([
            'event' => [
                'header' => [
                    'namespace' => 'Alexa.Authorization',
                    'name' => 'AcceptGrant.Response',
                    'messageId' => $header['messageId'] . '-reply',
                    'payloadVersion' => '3'
                ],
                'payload' => new \stdClass()
            ]
        ]);
    }

    /**
     * Handle Alexa State Report requests.
     */
    private function handleReportState(Request $request, array $directive)
    {
        $user = $request->user();
        $header = $directive['header'];
        $endpointId = $directive['endpoint']['endpointId'];
        
        $device = $user->devices()->where('external_id', $endpointId)->first();
        
        if (!$device) {
            return $this->deviceNotFoundError($header['messageId']);
        }

        $state = json_decode($device->pivot->state, true) ?: [];
        $properties = [];
        $timeOfSample = now()->toIso8601String();

        if (in_array($device->type, ['light', 'outlet', 'switch'])) {
            $isOn = isset($state['on']) ? $state['on'] : false;
            $properties[] = [
                'namespace' => 'Alexa.PowerController',
                'name' => 'powerState',
                'value' => $isOn ? 'ON' : 'OFF',
                'timeOfSample' => $timeOfSample,
                'uncertaintyInMilliseconds' => 0
            ];
        }

        if ($device->type === 'lock') {
            $isLocked = isset($state['locked']) ? $state['locked'] : true;
            $properties[] = [
                'namespace' => 'Alexa.LockController',
                'name' => 'lockState',
                'value' => $isLocked ? 'LOCKED' : 'UNLOCKED',
                'timeOfSample' => $timeOfSample,
                'uncertaintyInMilliseconds' => 0
            ];
        }

        if ($device->type === 'thermostat') {
            $properties[] = [
                'namespace' => 'Alexa.ThermostatController',
                'name' => 'targetSetpoint',
                'value' => [
                    'value' => $state['targetTemperature'] ?? 21.0,
                    'scale' => 'CELSIUS'
                ],
                'timeOfSample' => $timeOfSample,
                'uncertaintyInMilliseconds' => 0
            ];
            $properties[] = [
                'namespace' => 'Alexa.ThermostatController',
                'name' => 'thermostatMode',
                'value' => $state['mode'] ?? 'HEAT',
                'timeOfSample' => $timeOfSample,
                'uncertaintyInMilliseconds' => 0
            ];
        }

        return response()->json([
            'context' => [
                'properties' => $properties
            ],
            'event' => [
                'header' => [
                    'namespace' => 'Alexa',
                    'name' => 'StateReport',
                    'messageId' => $header['messageId'] . '-reply',
                    'correlationToken' => $header['correlationToken'] ?? null,
                    'payloadVersion' => '3'
                ],
                'endpoint' => [
                    'endpointId' => $endpointId
                ],
                'payload' => new \stdClass()
            ]
        ]);
    }

    /**
     * Send endpoint not found response.
     */
    private function deviceNotFoundError($messageId)
    {
        return response()->json([
            'event' => [
                'header' => [
                    'namespace' => 'Alexa',
                    'name' => 'ErrorResponse',
                    'messageId' => $messageId . '-reply',
                    'payloadVersion' => '3'
                ],
                'payload' => [
                    'type' => 'NO_SUCH_ENDPOINT',
                    'message' => 'The device was not found.'
                ]
            ]
        ]);
    }

    /**
     * Map internal device types to Alexa Categories.
     */
    private function getAlexaCategory(string $type): string
    {
        return match ($type) {
            'light' => 'LIGHT',
            'outlet' => 'SMARTPLUG',
            'switch' => 'SWITCH',
            'thermostat' => 'THERMOSTAT',
            'lock' => 'SMARTLOCK',
            default => 'OTHER',
        };
    }

    /**
     * Get Alexa capabilities based on device type.
     */
    private function getAlexaCapabilities(string $type): array
    {
        $capabilities = [
            [
                'type' => 'AlexaInterface',
                'interface' => 'Alexa',
                'version' => '3'
            ]
        ];

        if (in_array($type, ['light', 'outlet', 'switch'])) {
            $capabilities[] = [
                'type' => 'AlexaInterface',
                'interface' => 'Alexa.PowerController',
                'version' => '3',
                'properties' => [
                    'supported' => [
                        ['name' => 'powerState']
                    ],
                    'proactivelyReported' => true,
                    'retrievable' => true
                ]
            ];
        }

        if ($type === 'lock') {
            $capabilities[] = [
                'type' => 'AlexaInterface',
                'interface' => 'Alexa.LockController',
                'version' => '3',
                'properties' => [
                    'supported' => [
                        ['name' => 'lockState']
                    ],
                    'proactivelyReported' => true,
                    'retrievable' => true
                ]
            ];
        }

        if ($type === 'thermostat') {
            $capabilities[] = [
                'type' => 'AlexaInterface',
                'interface' => 'Alexa.ThermostatController',
                'version' => '3',
                'properties' => [
                    'supported' => [
                        ['name' => 'targetSetpoint'],
                        ['name' => 'thermostatMode']
                    ],
                    'proactivelyReported' => true,
                    'retrievable' => true
                ]
            ];
        }

        return $capabilities;
    }
}
