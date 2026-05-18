<?php

use ArouiTarek\LaravelDbSync\DTOs\Checkpoint;

it('creates a start checkpoint', function () {
    $cp = Checkpoint::start('users', '/backups/users.sql');

    expect($cp->tableName)->toBe('users')
        ->and($cp->outputFile)->toBe('/backups/users.sql')
        ->and($cp->completed)->toBeFalse()
        ->and($cp->startedAt)->not->toBeNull()
        ->and($cp->completedAt)->toBeNull();
});

it('completes a checkpoint', function () {
    $cp = Checkpoint::start('posts', '/backups/posts.sql')
        ->complete(5242880, 'abc123checksum');

    expect($cp->completed)->toBeTrue()
        ->and($cp->fileSize)->toBe(5242880)
        ->and($cp->checksum)->toBe('abc123checksum')
        ->and($cp->completedAt)->not->toBeNull();
});

it('converts to and from array', function () {
    $original = Checkpoint::start('logs', '/out/logs.sql')
        ->complete(1024, 'def456');

    $array = $original->toArray();
    $restored = Checkpoint::fromArray($array);

    expect($restored->tableName)->toBe('logs')
        ->and($restored->fileSize)->toBe(1024)
        ->and($restored->checksum)->toBe('def456')
        ->and($restored->completed)->toBeTrue();
});

it('is immutable — complete returns new instance', function () {
    $cp = Checkpoint::start('data', '/out/data.sql');

    $completed = $cp->complete(999, 'chk');

    expect($cp->completed)->toBeFalse()
        ->and($completed->completed)->toBeTrue();
});
