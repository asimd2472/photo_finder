<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Models\Photo;
use App\Services\FaceRecognitionService;
use App\Services\GoogleDriveService;
use Illuminate\Support\Facades\DB;

class IndexPhotoJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $photoId) {}

    public function handle(GoogleDriveService $drive, FaceRecognitionService $faces): void
    {
        $photo = Photo::findOrFail($this->photoId);
        $connection = $photo->googleDriveConnection;
        $photo->update(['status' => 'processing']);

        try {
            $file = new \Google\Service\Drive\DriveFile(['id' => $photo->google_drive_file_id]);
            $image = $drive->download($file, $connection);
            $detectedFaces = $faces->detect($image);

            DB::transaction(function () use ($photo, $detectedFaces) {
                $photo->faceEmbeddings()->delete();
                foreach ($detectedFaces as $index => $face) {
                    $embedding = json_encode($face['embedding']);
                    $values = [
                        'photo_id' => $photo->id,
                        'face_index' => $index,
                        'confidence' => $face['confidence'],
                        'bbox' => json_encode($face['bbox']),
                        'model' => 'buffalo_l',
                        'embedding' => $embedding,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    if (DB::getDriverName() === 'pgsql') {
                        DB::insert(
                            'INSERT INTO face_embeddings
                             (photo_id, face_index, confidence, bbox, model, embedding, created_at, updated_at)
                             VALUES (?, ?, ?, ?::jsonb, ?, ?::vector, ?, ?)',
                            [$values['photo_id'], $values['face_index'], $values['confidence'], $values['bbox'], $values['model'], $values['embedding'], $values['created_at'], $values['updated_at']]
                        );
                    } else {
                        $photo->faceEmbeddings()->create([
                            'face_index' => $index,
                            'confidence' => $face['confidence'],
                            'bbox' => $face['bbox'],
                            'model' => 'buffalo_l',
                            'embedding' => $face['embedding'],
                        ]);
                    }
                }
                $photo->update([
                    'status' => 'indexed',
                    'face_count' => count($detectedFaces),
                    'indexed_at' => now(),
                    'error_message' => null,
                ]);
            });
        } catch (\Throwable $exception) {
            $photo->update(['status' => 'failed', 'error_message' => $exception->getMessage()]);
            throw $exception;
        }
    }
}
