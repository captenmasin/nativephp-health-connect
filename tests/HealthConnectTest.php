<?php

namespace Captenmasin\NativeHealthConnect\Tests;

use Captenmasin\NativeHealthConnect\HealthConnect;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class HealthConnectTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($GLOBALS['nativephp_call_callback'], $GLOBALS['nativephp_call_calls']);
    }

    #[RunInSeparateProcess]
    public function test_it_returns_unsupported_when_the_nativephp_bridge_is_not_available(): void
    {
        $result = (new HealthConnect())->status();

        $this->assertSame([
            'supported' => false,
            'available' => false,
            'status' => 'unsupported',
            'message' => 'Health Connect is only available in a NativePHP Android app.',
        ], $result);
    }

    public function test_it_returns_unavailable_when_the_bridge_returns_no_result(): void
    {
        $this->fakeNativePhpCall(fn () => null);

        $result = (new HealthConnect())->status();

        $this->assertSame([
            'supported' => true,
            'available' => false,
            'status' => 'unavailable',
            'message' => 'Health Connect bridge is not registered.',
        ], $result);
    }

    public function test_it_decodes_valid_bridge_responses(): void
    {
        $this->fakeNativePhpCall(fn () => json_encode([
            'supported' => true,
            'available' => true,
            'status' => 'success',
            'records_count' => 1,
        ], JSON_THROW_ON_ERROR));

        $result = (new HealthConnect())->readWorkouts();

        $this->assertSame([
            'supported' => true,
            'available' => true,
            'status' => 'success',
            'records_count' => 1,
        ], $result);
    }

    public function test_it_returns_an_error_when_the_bridge_response_is_invalid_json(): void
    {
        $this->fakeNativePhpCall(fn () => 'not-json');

        $result = (new HealthConnect())->status();

        $this->assertSame([
            'supported' => true,
            'available' => false,
            'status' => 'error',
            'message' => 'Health Connect returned an invalid response.',
        ], $result);
    }

    public function test_it_clamps_the_sync_window_to_at_least_one_day(): void
    {
        $this->fakeNativePhpCall(fn () => json_encode(['status' => 'success'], JSON_THROW_ON_ERROR));

        (new HealthConnect())->readWorkouts(0);

        $this->assertSame('HealthConnect.ReadWorkouts', $GLOBALS['nativephp_call_calls'][0]['method']);
        $this->assertSame(['window_days' => 1], json_decode($GLOBALS['nativephp_call_calls'][0]['parameters'], true));
    }

    public function test_sync_now_calls_the_sync_bridge_method(): void
    {
        $this->fakeNativePhpCall(fn () => json_encode(['status' => 'success'], JSON_THROW_ON_ERROR));

        (new HealthConnect())->syncNow(14);

        $this->assertSame('HealthConnect.SyncNow', $GLOBALS['nativephp_call_calls'][0]['method']);
        $this->assertSame(['window_days' => 14], json_decode($GLOBALS['nativephp_call_calls'][0]['parameters'], true));
    }

    private function fakeNativePhpCall(callable $callback): void
    {
        $GLOBALS['nativephp_call_callback'] = $callback;
        $GLOBALS['nativephp_call_calls'] = [];

        if (! function_exists('nativephp_call')) {
            eval(<<<'PHP'
                function nativephp_call(string $method, string $parameters): mixed
                {
                    $GLOBALS['nativephp_call_calls'][] = [
                        'method' => $method,
                        'parameters' => $parameters,
                    ];

                    return ($GLOBALS['nativephp_call_callback'])($method, $parameters);
                }
            PHP);
        }
    }
}
