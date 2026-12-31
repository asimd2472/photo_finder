<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Jobs\IndexPhotoJob;
use App\Models\GoogleDriveConnection;
use App\Models\Photo;
use App\Services\GoogleDriveService;
use Illuminate\Support\Str;

class SyncGoogleDriveJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $connectionId) {}

    public function handle(GoogleDriveService $drive): void
    {
        $connection = GoogleDriveConnection::findOrFail($this->connectionId);
        $connection->update(['status' => 'syncing']);

        foreach ($drive->listImageFiles($connection) as $file) {
            $photo = Photo::firstOrCreate(
                ['google_drive_file_id' => $file->getId()],
                [
                    'uuid' => (string) Str::uuid(),
                    'google_drive_connection_id' => $connection->id,
                    'name' => $file->getName(),
                    'mime_type' => $file->getMimeType(),
                    'size' => (int) ($file->getSize() ?? 0),
                    'content_hash' => $file->getSha256Checksum(),
                    'status' => 'pending',
                ]
            );

            if ($photo->wasRecentlyCreated || $photo->content_hash !== $file->getSha256Checksum()) {
                $photo->update([
                    'content_hash' => $file->getSha256Checksum(),
                    'status' => 'pending',
                    'indexed_at' => null,
                ]);
                IndexPhotoJob::dispatch($photo->id);
            }
        }

        $connection->update(['status' => 'connected', 'last_synced_at' => now()]);
    }
}
