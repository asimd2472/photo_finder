<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FaceRecognitionService
{
    public function detect(string $image): array
    {
        $response = Http::baseUrl(config('services.face.base_url'))
            ->timeout(120)
            ->attach('file', $image, 'photo.jpg')
            ->post('/api/v1/faces/detect');

        if (! $response->successful()) {
            throw new RuntimeException('Face detection failed: '.$response->body());
        }

        return $response->json('faces', []);
    }
}
