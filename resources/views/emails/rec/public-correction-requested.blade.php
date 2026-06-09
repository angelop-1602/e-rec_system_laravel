<x-mail::message>
# REC correction requested

The REC chair requested corrections or missing requirements for "{{ $protocol->title }}".

@if ($note)
{{ $note }}
@endif

<x-mail::button :url="$trackingUrl">
Open tracking portal
</x-mail::button>
</x-mail::message>
