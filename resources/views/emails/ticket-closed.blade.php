@extends('emails.layout')

@section('content')
@if ($forTechnician)
    <p>Hello {{ $ticket->assignee?->name }},</p>
    <p>The ticket you worked on has been closed by the administrator.</p>
@else
    <p>Hello {{ $ticket->requester->name }},</p>
    <p>Your support request has been closed. Thank you for your patience.</p>
@endif

<table width="100%" cellpadding="6" cellspacing="0" style="border:1px solid #e5e7eb;margin:16px 0;">
    <tr><td style="color:#6b7280;width:130px;">Ticket number</td><td><strong>{{ $ticket->ticket_number }}</strong></td></tr>
    <tr><td style="color:#6b7280;">Title</td><td>{{ $ticket->title }}</td></tr>
    <tr><td style="color:#6b7280;">Closed</td><td>{{ $ticket->closed_at?->format('d M Y, h:i A') ?? '-' }}</td></tr>
</table>

@if ($ticket->resolution_notes)
    <p style="margin-bottom:4px;color:#6b7280;">Resolution</p>
    <div style="border:1px solid #e5e7eb;padding:12px;background:#f9fafb;">
        {!! nl2br(e($ticket->resolution_notes)) !!}
    </div>
@endif

<p style="margin-top:20px;">
    <a href="{{ route('tickets.show', $ticket) }}"
       style="display:inline-block;background:#0b3d91;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:6px;">
        View ticket
    </a>
</p>
@endsection