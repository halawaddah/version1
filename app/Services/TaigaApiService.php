<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class TaigaApiService
{
    public function getUserStories(): array
    {
        $baseUrl = rtrim(
            config('services.taiga.api_url'),
            '/'
        );

        return Http::acceptJson()
            ->withHeaders([
                'x-disable-pagination' => 'True',
            ])
            ->get(
                $baseUrl.'/api/v1/userstories'
            )
            ->throw()
            ->json();
    }
}
