<?php

namespace App\Services;

use App\Models\Ticket;

class TicketImageService
{
    // Optional pictures: up to 3, images only, 5 MB each.
    public const RULES = [
        'images' => ['nullable', 'array', 'max:3'],
        'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
    ];

    public const MESSAGES = [
        'images.max' => 'You can attach up to 3 pictures.',
        'images.*.image' => 'Only pictures can be attached.',
        'images.*.mimes' => 'Pictures must be JPG, PNG or WEBP.',
        'images.*.max' => 'Each picture must be 5 MB or smaller.',
        'images.*.uploaded' => 'A picture could not be uploaded. It may be too large.',
    ];

    // Saves the pictures in private storage and links them to the ticket.
    public function save(Ticket $ticket, array $files, int $userId): void
    {
        foreach ($files as $file) {
            $path = $file->store("tickets/{$ticket->id}", 'local');

            if (! $path) {
                continue;
            }

            $ticket->attachments()->create([
                'uploaded_by' => $userId,
                'original_name' => mb_substr($file->getClientOriginalName(), -200),
                'path' => $path,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }
}
