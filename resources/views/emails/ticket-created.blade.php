@extends('emails.layout')

@section('content')
<p>Hello {{ $ticket->requester->name }},</p>

<p>We have received your support request. Please keep this ticket number for your records.</p>

<table width="100%" cellpadding="6" cellspacing="0" style="border:1px solid #e5e7eb;margin:16px 0;">
    <tr><td style="color:#6b7280;width:130px;">Ticket number</td><td><strong>{{ $ticket->ticket_number }}</strong></td></tr>
    <tr><td style="color:#6b7280;">Title</td><td>{{ $ticket->title }}</td></tr>
    <tr><td style="color:#6b7280;">Priority</td><td>{{ $ticket->priority->label() }}</td></tr>
</table>

<p>You will get another email when your ticket is closed.</p>

<p>
    <a href="{{ route('tickets.show', $ticket) }}"
       style="display:inline-block;background:#0b3d91;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:6px;">
        View ticket
    </a>
</p>
@endsection