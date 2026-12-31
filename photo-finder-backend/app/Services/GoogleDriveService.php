<?php

namespace App\Services;

use App\Models\GoogleDriveConnection;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;

class GoogleDriveService
{
    public function client(GoogleDriveConnection $connection): Client
    {
        $client = new Client();
        $client->setClientId(config('google.client_id'));
        $client->setClientSecret(config('google.client_secret'));
        $client->setAccessToken([
            'access_token' => decrypt($connection->access_token),
            'refresh_token' => $connection->refresh_token ? decrypt($connection->refresh_token) : null,
            'expires_in' => $connection->expires_at?->diffInSeconds(now()) ?? 0,
        ]);

        if ($client->isAccessTokenExpired()) {
            $client->fetchAccessTokenWithRefreshToken();
            $connection->update([
                'access_token' => encrypt($client->getAccessToken()['access_token']),
                'expires_at' => now()->addSeconds($client->getAccessToken()['expires_in'] ?? 3600),
            ]);
        }

        return $client;
    }

    public function oauthClient(): Client
    {
        $client = new Client();
        $client->setClientId(config('google.client_id'));
        $client->setClientSecret(config('google.client_secret'));
        $client->setRedirectUri(config('google.redirect_uri'));
        $client->setScopes([Drive::DRIVE_READONLY]);
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        return $client;
    }

    public function listImageFiles(GoogleDriveConnection $connection): array
    {
        $drive = new Drive($this->client($connection));
        $folderId = $connection->folder_id;
        $query = "'{$folderId}' in parents and trashed = false and mimeType contains 'image/'";
        $files = [];
        $pageToken = null;

        do {
            $response = $drive->files->listFiles([
                'q' => $query,
                'fields' => 'nextPageToken,files(id,name,mimeType,size,sha256Checksum,parents,modifiedTime)',
                'pageToken' => $pageToken,
                'pageSize' => 100,
            ]);
            foreach ($response->getFiles() as $file) {
                $files[] = $file;
            }
            $pageToken = $response->getNextPageToken();
        } while ($pageToken);

        return $files;
    }

    public function download(DriveFile $file, GoogleDriveConnection $connection): string
    {
        $drive = new Drive($this->client($connection));
        $response = $drive->files->get($file->getId(), ['alt' => 'media']);

        return $response->getBody()->getContents();
    }
}
