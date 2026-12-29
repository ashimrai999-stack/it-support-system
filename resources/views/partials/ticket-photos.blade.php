@php
    $photos = $ticket->attachments->filter(fn ($a) => str_starts_with((string) $a->mime_type, 'image/'));
@endphp

@if ($photos->isNotEmpty())
    <div class="card mb-4">
        <div class="card-header">Photos</div>
        <div class="card-body d-flex flex-wrap gap-3">
            @foreach ($photos as $photo)
                <a href="{{ route('attachments.preview', $photo) }}" target="_blank" rel="noopener">
                    <img src="{{ route('attachments.preview', $photo) }}" alt="{{ $photo->original_name }}"
                         class="img-thumbnail" style="width: 220px; height: 220px; object-fit: cover;">
                </a>
            @endforeach
        </div>
    </div>
@endif