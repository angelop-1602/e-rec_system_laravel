<x-mail::message>
# REC decision issued

A decision has been issued for "{{ $protocol->title }}".

Decision: **{{ $decision->decision_result->label() }}**

<x-mail::button :url="$trackingUrl">
View decision
</x-mail::button>
</x-mail::message>
