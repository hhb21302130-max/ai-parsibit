<?php

declare(strict_types=1);

namespace App\Services\Gateway\Adapters;

use App\Services\Gateway\PreparedRequest;
use App\Services\Gateway\ProviderConfigurationException;

/**
 * کلادفلر Workers AI — نسخه OpenAI-compatible
 * نیازمند Account ID در تنظیمات سرویس‌دهنده یا کلید است.
 */
final class CloudflareAdapter extends OpenAICompatibleAdapter
{
    public function driver(): string
    {
        return 'cloudflare';
    }

    protected function chatUrl(array $provider): string
    {
        $accountId = $this->accountId($provider);
        $base = rtrim((string) ($provider['base_url'] ?: 'https://api.cloudflare.com/client/v4'), '/');
        return $base . '/accounts/' . rawurlencode($accountId) . '/ai/v1/chat/completions';
    }

    public function prepareModelsList(array $provider, array $keyRow, string $apiKey): ?PreparedRequest
    {
        // کلید کلادفلر در هدر Authorization ارسال می‌شود، اما برای لیست مدل‌ها به Account ID نیاز است.
        $accountId = $this->accountId($provider);
        $base = rtrim((string) ($provider['base_url'] ?: 'https://api.cloudflare.com/client/v4'), '/');

        return new PreparedRequest(
            $base . '/accounts/' . rawurlencode($accountId) . '/ai/models/search?per_page=50',
            ['Authorization' => 'Bearer ' . $apiKey, 'Accept' => 'application/json'],
            [],
            false
        );
    }

    public function parseModelsList(array $decoded): array
    {
        $models = [];
        foreach ((array) ($decoded['result'] ?? []) as $item) {
            if (is_array($item)) {
                $models[] = (string) ($item['name'] ?? $item['id'] ?? '');
            }
        }
        return array_values(array_filter($models, static fn (string $m): bool => $m !== ''));
    }

    /** @param array<string, mixed> $provider */
    private function accountId(array $provider): string
    {
        $providerExtra = json_decode((string) ($provider['extra_config'] ?? ''), true);
        $accountId = is_array($providerExtra) ? (string) ($providerExtra['account_id'] ?? '') : '';
        if ($accountId === '') {
            throw new ProviderConfigurationException('Account ID کلادفلر در تنظیمات سرویس‌دهنده ثبت نشده است.');
        }
        return $accountId;
    }
}
