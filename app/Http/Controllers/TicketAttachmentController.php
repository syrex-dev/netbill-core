<?php

namespace App\Http\Controllers;

use App\Models\TicketAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TicketAttachmentController extends Controller
{
    public function __invoke(TicketAttachment $attachment): BinaryFileResponse
    {
        Gate::authorize('view', $attachment->ticket);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachment->file_path), 404);

        return response()->file($disk->path($attachment->file_path));
    }
}
