<?php

use ArouiTarek\LaravelDbSync\DTOs\ConnectionResult;

it('indicates success', function () {
    $result = new ConnectionResult(success: true, message: 'OK', serverVersion: '8.0.33');

    expect($result->successful())->toBeTrue()
        ->and($result->failed())->toBeFalse();
});

it('indicates failure', function () {
    $result = new ConnectionResult(success: false, error: 'Connection refused');

    expect($result->failed())->toBeTrue()
        ->and($result->successful())->toBeFalse();
});

it('converts to array', function () {
    $result = new ConnectionResult(
        success: true,
        message: 'Connected',
        serverVersion: '8.4.0',
    );

    $array = $result->toArray();

    expect($array['success'])->toBeTrue()
        ->and($array['server_version'])->toBe('8.4.0');
});
