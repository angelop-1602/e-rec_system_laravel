<x-mail::message>
# Verify your REC submission

Your protocol "{{ $protocol->title }}" was received and is waiting for PI email verification.

<x-mail::button :url="$verificationUrl">
Verify submission
</x-mail::button>

The REC chair will only see the submission after this verification is completed.
</x-mail::message>
