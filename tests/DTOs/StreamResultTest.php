<?php

use ArouiTarek\LaravelDbSync\DTOs\StreamResult;

it('indicates success', function () {
    $result = new StreamResult(success: true, bytesTransferred: 1024, duration: 0.5, throughput: 2048.0);

    expect($result->successful())->toBeTrue()
        ->and($result->failed())->toBeFalse();
});

it('indicates failure', function () {
    $result = new StreamResult(success: false, error: 'Connection lost');

    expect($result->failed())->toBeTrue();
});

it('converts to array', function () {
    $result = new StreamResult(
        success: true,
        bytesTransferred: 5000000,
        duration: 2.5,
        throughput: 2000000.0,
    );

    $array = $result->toArray();

    expect($array['success'])->toBeTrue()
        ->and($array['bytes_transferred'])->toBe(5000000)
        ->and($array['duration'])->toBe(2.5)
        ->and($array['throughput'])->toBe(2000000.0);
});
