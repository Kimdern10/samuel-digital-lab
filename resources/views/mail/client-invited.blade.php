<x-mail::message>
# Welcome, {{ $client->name }}

Your client account is ready. Log in to follow your website's progress and pay your invoices.

<x-mail::panel>
Email: **{{ $client->email }}**<br>
Password: **{{ $password }}**
</x-mail::panel>

<x-mail::button :url="$loginUrl" color="success">
Log in
</x-mail::button>

You will choose your own password when you log in. This one works for {{ $days }} days, so please keep it private.
</x-mail::message>
