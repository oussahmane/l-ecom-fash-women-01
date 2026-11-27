@php /** @var \App\Models\Message $message */ @endphp

<dl class="record-sheet">
    <div><dt class="text-gray-500">{{ __('admin.orders.name') }}</dt><dd>{{ $message->name }}</dd></div>
    <div>
        <dt class="text-gray-500">{{ __('admin.orders.phone') }}</dt>
        <dd>@if ($message->phone)<a href="tel:{{ $message->phone }}">{{ $message->phone }}</a>@else — @endif</dd>
    </div>
    <div>
        <dt class="text-gray-500">{{ __('admin.messages.email') }}</dt>
        <dd>@if ($message->email)<a href="mailto:{{ $message->email }}">{{ $message->email }}</a>@else — @endif</dd>
    </div>
    <div><dt class="text-gray-500">{{ __('admin.messages.subject') }}</dt><dd>{{ $message->subject ?: '—' }}</dd></div>
    <div><dt class="text-gray-500">{{ __('admin.orders.status') }}</dt><dd>{{ __('admin.messages.status.'.$message->status) }}</dd></div>
    <div><dt class="text-gray-500">{{ __('admin.messages.preferred') }}</dt><dd>{{ $message->preferred_contact ? __('admin.messages.contact.'.$message->preferred_contact) : '—' }}</dd></div>
    <div class="record-wide"><dt class="text-gray-500">{{ __('admin.messages.body') }}</dt><dd style="white-space:pre-line">{{ $message->body }}</dd></div>
</dl>
