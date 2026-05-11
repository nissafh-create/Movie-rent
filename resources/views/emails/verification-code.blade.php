<x-mail::message>
# Email Verification

Thank you for registering! Please use the code below to verify your email address.

<x-mail::panel>
## {{ $code }}
</x-mail::panel>

This code will expire in 15 minutes.

If you did not create an account, no further action is required.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
