<?php

use ArouiTarek\LaravelDbSync\DTOs\ImportOptions;

beforeEach(function () {
    $this->q = PHP_OS_FAMILY === 'Windows' ? '"' : "'";
});

it('has sensible defaults', function () {
    $options = new ImportOptions;

    expect($options->sslCa)->toBeNull()
        ->and($options->sslVerifyServerCert)->toBeTrue()
        ->and($options->iamAuthToken)->toBeNull()
        ->and($options->enableCleartextPlugin)->toBeFalse()
        ->and($options->maxAllowedPacket)->toBeNull()
        ->and($options->timeout)->toBe(0);
});

it('generates ssl flags with ca cert', function () {
    $options = new ImportOptions(sslCa: '/etc/ssl/rds-ca.pem');

    $flags = $options->toSslFlags();

    expect($flags)->toHaveCount(1)
        ->and($flags[0])->toContain('--ssl-ca=')
        ->and($flags[0])->toContain($this->q . '/etc/ssl/rds-ca.pem' . $this->q);
});

it('generates ssl flags with all certs', function () {
    $options = new ImportOptions(
        sslCa: '/etc/ssl/ca.pem',
        sslCert: '/etc/ssl/client-cert.pem',
        sslKey: '/etc/ssl/client-key.pem',
    );

    $flags = $options->toSslFlags();

    expect($flags)->toHaveCount(3);
});

it('disables ssl verify server cert', function () {
    $options = new ImportOptions(sslVerifyServerCert: false);

    $flags = $options->toSslFlags();

    expect($flags)->toContain('--ssl-verify-server-cert=OFF');
});

it('generates empty ssl flags when no ssl options set', function () {
    $options = new ImportOptions;

    expect($options->toSslFlags())->toBeEmpty();
});

it('converts to array', function () {
    $options = new ImportOptions(
        sslCa: '/path/to/ca.pem',
        maxAllowedPacket: 536870912,
    );

    $array = $options->toArray();

    expect($array['ssl_ca'])->toBe('/path/to/ca.pem')
        ->and($array['iam_auth_token'])->toBeFalse()
        ->and($array['max_allowed_packet'])->toBe(536870912);
});

it('is immutable', function () {
    $options = new ImportOptions;

    expect(fn () => $options->sslCa = '/new/path')
        ->toThrow(Error::class);
});
