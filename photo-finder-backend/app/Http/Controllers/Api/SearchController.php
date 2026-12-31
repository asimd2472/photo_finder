<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SearchRequest;
use App\Services\FaceRecognitionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;

class SearchController extends Controller
{
    public function __invoke(Request $request, FaceRecognitionService $faces): JsonResponse
    {
        $request->validate([
            'selfie' => ['required', 'image', 'max:10240'],
            'threshold' => ['nullable', 'numeric', 'between:0,1'],
        ]);

        $threshold = (float) $request->input('threshold', 0.45);
        $search = SearchRequest::create([
            'user_id' => $request->user()?->id,
            'session_id' => (string) Str::uuid(),
            'threshold' => $threshold,
            'ip_address' => $request->ip(),
            'status' => 'processing',
        ]);

        try {
            $detectedFaces = $faces->detect($request->file('selfie')->get());
            abort_if(empty($detectedFaces), 422, 'No face was detected in the selfie.');

            $embedding = json_encode($detectedFaces[0]['embedding']);
            $rows = DB::select(
                'SELECT fe.id AS embedding_id, fe.photo_id, p.uuid, p.name, p.mime_type,
                        1 - (fe.embedding <=> ?::vector) AS similarity
                 FROM face_embeddings fe
                 JOIN photos p ON p.id = fe.photo_id
                 WHERE p.status = ? AND 1 - (fe.embedding <=> ?::vector) >= ?
                 ORDER BY fe.embedding <=> ?::vector
                 LIMIT 50',
                [$embedding, 'indexed', $embedding, $threshold, $embedding]
            );

            $search->update([
                'status' => 'completed',
                'matches_count' => count($rows),
            ]);

            $matches = array_map(function (object $row) {
                $row->preview_url = URL::temporarySignedRoute(
                    'photos.preview',
                    now()->addMinutes(10),
                    ['photo' => $row->uuid]
                );
                return $row;
            }, $rows);

            return response()->json([
                'search_id' => $search->session_id,
                'matches' => $matches,
            ]);
        } catch (\Throwable $exception) {
            $search->update(['status' => 'failed', 'error_message' => $exception->getMessage()]);
            throw $exception;
        }
    }
}
