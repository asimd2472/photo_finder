<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SyncGoogleDriveJob;
use App\Models\GoogleDriveConnection;
use App\Services\GoogleDriveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GoogleDriveController extends Controller
{
    public function redirect(GoogleDriveService $drive): JsonResponse
    {
        $state = Str::random(64);
        Cache::put('google-drive-oauth:'.$state, request()->user()->id, now()->addMinutes(10));

        $client = $drive->oauthClient();
        $client->setState($state);

        return response()->json(['url' => $client->createAuthUrl()]);
    }

    public function callback(Request $request, GoogleDriveService $drive): JsonResponse
    {
        $userId = Cache::pull('google-drive-oauth:'.$request->string('state'));
        abort_unless($userId, 403, 'Invalid OAuth state.');

        $client = $drive->oauthClient();
        $token = $client->fetchAccessTokenWithAuthCode($request->string('code'));
        abort_if(isset($token['error']), 400, 'Google authorization failed.');

        $connection = GoogleDriveConnection::updateOrCreate(
            ['user_id' => $userId],
            [
                'access_token' => encrypt($token['access_token']),
                'refresh_token' => encrypt($token['refresh_token'] ?? ''),
                'expires_at' => now()->addSeconds($token['expires_in'] ?? 3600),
                'status' => 'connected',
            ]
        );

        return response()->json(['connection' => $connection]);
    }

    public function selectFolder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'folder_id' => ['required', 'string', 'max:255'],
            'folder_name' => ['required', 'string', 'max:255'],
        ]);

        $connection = $request->user()->googleDriveConnections()->latest()->firstOrFail();
        $connection->update($validated);
        SyncGoogleDriveJob::dispatch($connection->id);

        return response()->json(['message' => 'Folder selected. Synchronization queued.']);
    }

    public function status(Request $request): JsonResponse
    {
        $connection = $request->user()->googleDriveConnections()->latest()->first();

        return response()->json(['connection' => $connection]);
    }
}
