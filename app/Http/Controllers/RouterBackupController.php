<?php

namespace App\Http\Controllers;

use App\Models\RouterBackup;
use App\Services\MikroTik\RouterMonitoringService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class RouterBackupController extends Controller
{
    public function download(RouterBackup $backup, RouterMonitoringService $service): Response
    {
        abort_unless(auth()->user()?->can('routers.manage') ?? false, 403);
        abort_unless($backup->status === 'success' && $backup->storage_path !== '', 404);
        abort_unless(Storage::disk('local')->exists($backup->storage_path), 404);

        $content = $service->decryptBackup($backup);
        $safeFilename = basename($backup->filename);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$safeFilename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
