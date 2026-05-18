<?php

use ArouiTarek\LaravelDbSync\DTOs\ExportOptions;

it('has sensible defaults', function () {
    $options = new ExportOptions;

    expect($options->singleTransaction)->toBeTrue()
        ->and($options->quick)->toBeTrue()
        ->and($options->noTablespaces)->toBeTrue()
        ->and($options->hexBlob)->toBeTrue()
        ->and($options->tables)->toBeNull()
        ->and($options->where)->toBeNull()
        ->and($options->timeout)->toBe(0);
});

it('generates correct flags for default options', function () {
    $options = new ExportOptions;

    $flags = $options->toCommandFlags();

    expect($flags)->toContain('--single-transaction')
        ->toContain('--quick')
        ->toContain('--no-tablespaces')
        ->toContain('--hex-blob')
        ->toContain('--extended-insert')
        ->not->toContain('--no-data')
        ->not->toContain('--add-drop-table');
});

it('includes skips when disabled', function () {
    $options = new ExportOptions(
        includeTriggers: false,
        includeRoutines: false,
        includeEvents: false,
    );

    $flags = $options->toCommandFlags();

    expect($flags)->toContain('--skip-triggers')
        ->toContain('--skip-events');
});

it('generates flags for compact mode', function () {
    $options = new ExportOptions(
        compact: true,
        noData: true,
    );

    $flags = $options->toCommandFlags();

    expect($flags)->toContain('--compact')
        ->toContain('--no-data');
});

it('is immutable', function () {
    $options = new ExportOptions;

    expect(fn () => $options->tables = ['users'])
        ->toThrow(Error::class);
});

it('converts to array', function () {
    $options = new ExportOptions(
        tables: ['users', 'posts'],
        where: 'created_at > NOW()',
        lockTables: true,
    );

    $array = $options->toArray();

    expect($array['tables'])->toBe(['users', 'posts'])
        ->and($array['where'])->toContain('created_at')
        ->and($array['lock_tables'])->toBeTrue();
});
