<x-mail::message>
# Welcome, {{ $client->name }}

{{ $businessName }} has set up your client account. In it you can:

- follow your website's progress, step by step,
- open the preview link while we build,
- see and pay your invoices online.

Here are your login details:

<x-mail::panel>
Email: **{{ $client->email }}**

Password: **{{ $password }}**
</x-mail::panel>

<x-mail::button :url="$loginUrl" color="success">
Log in
</x-mail::button>

The first time you log in, we will ask you to choose your own password. The one above works for {{ $days }} days. After that, choose "Forgot your password?" on the login page to get a new one.

Please do not forward this email to anyone.

{{ $businessName }}
</x-mail::message>
