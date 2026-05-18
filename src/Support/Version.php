<?php

namespace ArouiTarek\LaravelDbSync\Support;

class Version
{
    public static function get(): string
    {
        $composerJson = __DIR__ . '/../../composer.json';

        if (!file_exists($composerJson)) {
            return 'unknown';
        }

        $content = json_decode(file_get_contents($composerJson), true);

        return $content['version'] ?? 'dev-main';
    }

    public static function getPackageName(): string
    {
        $composerJson = __DIR__ . '/../../composer.json';

        if (!file_exists($composerJson)) {
            return 'aroui_tarek/laravel-db-sync';
        }

        $content = json_decode(file_get_contents($composerJson), true);

        return $content['name'] ?? 'aroui_tarek/laravel-db-sync';
    }

    public static function getDescription(): string
    {
        $composerJson = __DIR__ . '/../../composer.json';

        if (!file_exists($composerJson)) {
            return '';
        }

        $content = json_decode(file_get_contents($composerJson), true);

        return $content['description'] ?? '';
    }
}
