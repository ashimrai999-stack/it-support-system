<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TicketAttachmentController extends Controller
{
    public function store(Request $request, Ticket $ticket)
    {
        $this->authorize('attach', $ticket);

        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf,txt,doc,docx,xls,xlsx'],
        ]);

        $file = $request->file('file');

        // Stored in private storage under a random name; the original name is kept in the database.
        $path = $file->store("tickets/{$ticket->id}", 'local');

        $ticket->attachments()->create([
            'uploaded_by' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);

        return back()->with('success', 'File uploaded.');
    }

    // Shows a picture inside the page. Same permission as downloading.
    public function preview(Attachment $attachment)
    {
        $this->authorize('view', $attachment->ticket);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($attachment->path), 404);

        // Only real pictures are shown inline. Other files must be downloaded.
        abort_unless(in_array($disk->mimeType($attachment->path), ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return $disk->response($attachment->path, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function download(Attachment $attachment)
    {
        // Anyone who can view the ticket can download its files.
        $this->authorize('view', $attachment->ticket);

        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }
}
