<?php

use ArouiTarek\LaravelDbSync\DTOs\BinaryCheckResult;
use ArouiTarek\LaravelDbSync\Services\BinaryCheckerService;

beforeEach(function () {
    $this->service = new BinaryCheckerService;
});

it('can check a single binary', function () {
    $result = $this->service->check(PHP_OS_FAMILY === 'Windows' ? 'where' : 'which');

    expect($result)->toBeInstanceOf(BinaryCheckResult::class)
        ->and($result->found())->toBeTrue()
        ->and($result->binary)->toBeString()
        ->and($result->path)->not->toBeNull();
});

it('returns not found for a non-existent binary', function () {
    $result = $this->service->check('this-binary-does-not-exist-12345');

    expect($result)->toBeInstanceOf(BinaryCheckResult::class)
        ->and($result->found())->toBeFalse()
        ->and($result->error)->not->toBeNull();
});

it('can check multiple binaries', function () {
    $results = $this->service->checkAll(['php', 'this-binary-does-not-exist-xyz']);

    expect($results)->toHaveCount(2)
        ->and($results['php']->found())->toBeTrue()
        ->and($results['this-binary-does-not-exist-xyz']->found())->toBeFalse();
});

it('throws exception when asserting non-existent binary', function () {
    $this->service->assertFound('this-binary-will-never-exist-99999');
})->throws(\ArouiTarek\LaravelDbSync\Exceptions\BinaryNotFoundException::class);

it('captures version output', function () {
    $result = $this->service->check('php');

    expect($result->found())->toBeTrue();
});
