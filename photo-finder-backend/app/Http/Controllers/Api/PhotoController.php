<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Photo;
use App\Services\GoogleDriveService;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhotoController extends Controller
{
    public function preview(Photo $photo, GoogleDriveService $drive): StreamedResponse
    {
        abort_if($photo->status !== 'indexed', 404);

        $file = new \Google\Service\Drive\DriveFile(['id' => $photo->google_drive_file_id]);
        $content = $drive->download($file, $photo->googleDriveConnection);

        return response()->streamDownload(
            function () use ($content) {
                echo $content;
            },
            $photo->name,
            [
                'Content-Type' => $photo->mime_type,
                'Cache-Control' => 'private, no-store',
            ]
        );
    }
}
