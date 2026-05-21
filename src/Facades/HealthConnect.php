<?php

namespace Captenmasin\NativeHealthConnect\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array<string, mixed> status()
 * @method static array<string, mixed> requestPermissions()
 * @method static array<string, mixed> readWorkouts(int $windowDays = 30)
 * @method static array<string, mixed> syncNow(int $windowDays = 30)
 *
 * @see \Captenmasin\NativeHealthConnect\HealthConnect
 */
class HealthConnect extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Captenmasin\NativeHealthConnect\HealthConnect::class;
    }
}
