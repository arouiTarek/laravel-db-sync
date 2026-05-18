<?php

arch('src')
    ->expect('ArouiTarek\LaravelDbSync');

arch('contracts')
    ->expect('ArouiTarek\LaravelDbSync\Contracts')
    ->toBeInterfaces();

arch('dto')
    ->expect('ArouiTarek\LaravelDbSync\DTOs')
    ->toBeClasses()
    ->toExtendNothing()
    ->toOnlyBeUsedIn('ArouiTarek\LaravelDbSync');

arch('exceptions')
    ->expect('ArouiTarek\LaravelDbSync\Exceptions')
    ->toExtend('Exception');

arch('commands')
    ->expect('ArouiTarek\LaravelDbSync\Commands')
    ->toHaveMethod('handle')
    ->toExtend('Illuminate\Console\Command');

arch('facades')
    ->expect('ArouiTarek\LaravelDbSync\Facades')
    ->toExtend('Illuminate\Support\Facades\Facade');

arch('binary checker service')
    ->expect('ArouiTarek\LaravelDbSync\Services\BinaryCheckerService')
    ->toImplement('ArouiTarek\LaravelDbSync\Contracts\BinaryCheckerInterface');

arch('export service')
    ->expect('ArouiTarek\LaravelDbSync\Services\Export\MySqlDumpService')
    ->toImplement('ArouiTarek\LaravelDbSync\Contracts\ExportEngineInterface');

arch('connection validator service')
    ->expect('ArouiTarek\LaravelDbSync\Services\ConnectionValidator')
    ->toImplement('ArouiTarek\LaravelDbSync\Contracts\ConnectionValidatorInterface');

arch('compression service')
    ->expect('ArouiTarek\LaravelDbSync\Services\Compress\GzipService')
    ->toImplement('ArouiTarek\LaravelDbSync\Contracts\CompressionEngineInterface');

arch('import service')
    ->expect('ArouiTarek\LaravelDbSync\Services\Import\MySqlImportService')
    ->toImplement('ArouiTarek\LaravelDbSync\Contracts\ImportEngineInterface');

arch('no dd')
    ->expect('dd')
    ->not->toBeUsed();
