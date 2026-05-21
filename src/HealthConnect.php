<?php

namespace Captenmasin\NativeHealthConnect;

class HealthConnect
{
    /**
     * @return array<string, mixed>
     */
    public function status(): array
    {
        return $this->call('HealthConnect.Status');
    }

    /**
     * @return array<string, mixed>
     */
    public function requestPermissions(): array
    {
        return $this->call('HealthConnect.RequestPermissions');
    }

    /**
     * @return array<string, mixed>
     */
    public function readWorkouts(int $windowDays = 30): array
    {
        return $this->call('HealthConnect.ReadWorkouts', [
            'window_days' => max(1, $windowDays),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function syncNow(int $windowDays = 30): array
    {
        return $this->call('HealthConnect.SyncNow', [
            'window_days' => max(1, $windowDays),
        ]);
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private function call(string $method, array $parameters = []): array
    {
        if (! function_exists('nativephp_call')) {
            return [
                'supported' => false,
                'available' => false,
                'status' => 'unsupported',
                'message' => 'Health Connect is only available in a NativePHP Android app.',
            ];
        }

        $result = nativephp_call($method, json_encode($parameters, JSON_THROW_ON_ERROR));

        if (! $result) {
            return [
                'supported' => true,
                'available' => false,
                'status' => 'unavailable',
                'message' => 'Health Connect bridge is not registered.',
            ];
        }

        $decoded = json_decode($result, true);

        return is_array($decoded) ? $decoded : [
            'supported' => true,
            'available' => false,
            'status' => 'error',
            'message' => 'Health Connect returned an invalid response.',
        ];
    }
}
