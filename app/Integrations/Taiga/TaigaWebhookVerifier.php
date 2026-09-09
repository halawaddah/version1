<?php

namespace App\Integrations\Taiga;

use Illuminate\Http\Request;

class TaigaWebhookVerifier
{
    public function isValid(Request $request): bool
    {
        $secret = config('services.taiga.webhook_secret');

        if (! $secret) {
            return false;
        }

        $signature = $request->header(
            'X-TAIGA-WEBHOOK-SIGNATURE'
        );

        if (! $signature) {
            return false;
        }

        $expectedSignature = hash_hmac(
            'sha1',
            $request->getContent(),
            $secret
        );

        return hash_equals(
            $expectedSignature,
            $signature
        );
    }
}
