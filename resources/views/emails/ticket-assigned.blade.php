@extends('emails.layout')

@section('content')
<p>Hello {{ $technician->name }},</p>

<p>A ticket has been assigned to you.</p>

<table width="100%" cellpadding="6" cellspacing="0" style="border:1px solid #e5e7eb;margin:16px 0;">
    <tr><td style="color:#6b7280;width:130px;">Ticket number</td><td><strong>{{ $ticket->ticket_number }}</strong></td></tr>
    <tr><td style="color:#6b7280;">Title</td><td>{{ $ticket->title }}</td></tr>
    <tr><td style="color:#6b7280;">Priority</td><td>{{ $ticket->priority->label() }}</td></tr>
    <tr>
        <td style="color:#6b7280;">Branch</td>
        <td>{{ $ticket->branch?->name ?? '-' }} ({{ $ticket->branch?->code ?? '-' }})</td>
    </tr>
    <tr>
        <td style="color:#6b7280;">Requester</td>
        <td>{{ $ticket->requester->name }}</td>
    </tr>
    <tr>
        <td style="color:#6b7280;">Contact phone</td>
        <td>
            @if ($ticket->contact_phone)
                <a href="tel:{{ $ticket->call_number }}">{{ $ticket->contact_phone }}</a>
            @else
                Not provided
            @endif
        </td>
    </tr>
</table>

<p style="margin-bottom:4px;color:#6b7280;">Description</p>
<div style="border:1px solid #e5e7eb;padding:12px;background:#f9fafb;">
    {!! nl2br(e($ticket->description)) !!}
</div>

<p style="margin-top:20px;">
    <a href="{{ route('tickets.show', $ticket) }}"
       style="display:inline-block;background:#0b3d91;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:6px;">
        Open ticket
    </a>
</p>
@endsection