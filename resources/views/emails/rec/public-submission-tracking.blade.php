<x-mail::message>
# REC tracking credentials

Your REC submission "{{ $protocol->title }}" has been verified.

Tracking code: **{{ $trackingCode }}**

PIN: **{{ $pin }}**

<x-mail::button :url="$trackingUrl">
Track submission
</x-mail::button>

Keep this code and PIN. The PIN is stored securely and cannot be recovered by REC staff.
</x-mail::message>
