@extends('emails.layout')

@section('content')
<p>Hello {{ $user->name }},</p>

@if ($reason === 'created')
    <p>An account has been created for you on {{ config('app.name') }}.</p>

    <table width="100%" cellpadding="6" cellspacing="0" style="border:1px solid #e5e7eb;margin:16px 0;">
        <tr><td style="color:#6b7280;width:150px;">Login email</td><td>{{ $user->email }}</td></tr>
        <tr><td style="color:#6b7280;">Role</td><td>{{ $user->role->label() }}</td></tr>
        @if ($temporaryPassword)
            <tr>
                <td style="color:#6b7280;">Temporary password</td>
                <td><strong style="font-family:Consolas,monospace;font-size:16px;">{{ $temporaryPassword }}</strong></td>
            </tr>
        @endif
    </table>

    @if ($temporaryPassword)
        <p>
            This password is <strong>temporary</strong>. You will be asked to choose your own password
            the first time you log in. Please do not share this email, and delete it after you log in.
        </p>
    @else
        <p>Your administrator will give you a temporary password.</p>
    @endif

    <p>
        <a href="{{ route('login') }}"
           style="display:inline-block;background:#0b3d91;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:6px;">
            Go to the login page
        </a>
    </p>
@elseif ($reason === 'reset_by_admin')
    <p>Your password was reset by an administrator on {{ now()->format('d M Y, h:i A') }}.</p>

    @if ($temporaryPassword)
        <table width="100%" cellpadding="6" cellspacing="0" style="border:1px solid #e5e7eb;margin:16px 0;">
            <tr>
                <td style="color:#6b7280;width:150px;">Temporary password</td>
                <td><strong style="font-family:Consolas,monospace;font-size:16px;">{{ $temporaryPassword }}</strong></td>
            </tr>
        </table>
        <p>
            You will be asked to choose your own password the next time you log in.
            Please do not share this email, and delete it after you log in.
        </p>
    @endif

    <p><strong>Did not expect this?</strong> Please contact your administrator.</p>
@else
    <p>Your password was changed on {{ now()->format('d M Y, h:i A') }}.</p>
    <p>If you made this change, no further action is needed.</p>
    <p><strong>Was this not you?</strong> Please contact your administrator immediately.</p>
@endif
@endsection