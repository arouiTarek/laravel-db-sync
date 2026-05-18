<?php

namespace ArouiTarek\LaravelDbSync\DTOs;

class ImportOptions
{
    public function __construct(
        readonly public ?string $sslCa = null,
        readonly public ?string $sslCert = null,
        readonly public ?string $sslKey = null,
        readonly public bool $sslVerifyServerCert = true,
        readonly public ?string $iamAuthToken = null,
        readonly public bool $enableCleartextPlugin = false,
        readonly public ?int $maxAllowedPacket = null,
        readonly public int $timeout = 0,
    ) {}

    public function toSslFlags(): array
    {
        $flags = [];

        if ($this->sslCa !== null) {
            $flags[] = sprintf('--ssl-ca=%s', escapeshellarg($this->sslCa));
        }

        if ($this->sslCert !== null) {
            $flags[] = sprintf('--ssl-cert=%s', escapeshellarg($this->sslCert));
        }

        if ($this->sslKey !== null) {
            $flags[] = sprintf('--ssl-key=%s', escapeshellarg($this->sslKey));
        }

        if (!$this->sslVerifyServerCert) {
            $flags[] = '--ssl-verify-server-cert=OFF';
        }

        return $flags;
    }

    public function toArray(): array
    {
        return [
            'ssl_ca' => $this->sslCa,
            'ssl_cert' => $this->sslCert,
            'ssl_key' => $this->sslKey,
            'ssl_verify_server_cert' => $this->sslVerifyServerCert,
            'iam_auth_token' => $this->iamAuthToken !== null,
            'enable_cleartext_plugin' => $this->enableCleartextPlugin,
            'max_allowed_packet' => $this->maxAllowedPacket,
            'timeout' => $this->timeout,
        ];
    }
}
