<?php

use ArouiTarek\LaravelDbSync\DTOs\StreamResult;
use ArouiTarek\LaravelDbSync\DTOs\TransferResult;

it('indicates success', function () {
    $result = new TransferResult(success: true, bytesTransferred: 1000, duration: 2.0);

    expect($result->success)->toBeTrue()
        ->and($result->failed())->toBeFalse();
});

it('indicates failure', function () {
    $result = new TransferResult(success: false, error: 'Something went wrong');

    expect($result->failed())->toBeTrue();
});

it('calculates throughput', function () {
    $result = new TransferResult(success: true, bytesTransferred: 5000, duration: 2.0);

    expect($result->throughput())->toBe(2500.0);
});

it('returns zero throughput for zero duration', function () {
    $result = new TransferResult(success: true, bytesTransferred: 5000, duration: 0);

    expect($result->throughput())->toBe(0.0);
});

it('converts to array with steps', function () {
    $steps = [
        new StreamResult(success: true, output: 'Step 1 OK'),
        new StreamResult(success: true, output: 'Step 2 OK'),
    ];

    $result = new TransferResult(
        success: true,
        steps: $steps,
        duration: 3.0,
        bytesTransferred: 10000,
    );

    $array = $result->toArray();

    expect($array['success'])->toBeTrue()
        ->and($array['steps'])->toHaveCount(2)
        ->and($array['bytes_transferred'])->toBe(10000);
});
