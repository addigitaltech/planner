<x-layouts.app>
<div class="mx-auto max-w-2xl px-4 py-8">
    @if (session('error'))<div class="mb-4 rounded-xl bg-red-100 p-3 text-red-800">{{ session('error') }}</div>@endif
    @if (session('status'))<div class="mb-4 rounded-xl bg-green-100 p-3 text-green-800">{{ session('status') }}</div>@endif
    <h1 class="text-2xl font-bold text-blue-900">Quotation {{ $q->reference }}</h1>
    <p class="text-slate-500">For {{ $q->enquiry->client->full_name }} — status: <b>{{ ucfirst($q->status) }}</b>@if($q->valid_until), valid until {{ $q->valid_until->format('d M Y') }}@endif</p>
    <div class="mt-4 rounded-2xl border bg-white p-4">
        @foreach ($q->items as $i)<div class="flex justify-between py-1 text-sm"><span>{{ $i->description }} × {{ $i->quantity }}</span><span>{{ \App\Support\Money::format($i->unit_price * $i->quantity) }}</span></div>@endforeach
        @foreach ($q->adjustments as $a)<div class="flex justify-between py-1 text-sm text-green-700"><span>{{ $a->label }}</span><span>−{{ $a->type === 'percent' ? $a->value . '%' : \App\Support\Money::format($a->value) }}</span></div>@endforeach
        <div class="mt-2 flex justify-between border-t pt-2 text-lg font-bold"><span>Total</span><span>{{ \App\Support\Money::format($q->total) }}</span></div>
    </div>
    <p class="mt-3 text-sm text-slate-600"><b>Payment terms:</b> {{ $q->payment_terms }}</p>
    @if ($q->status === 'accepted' && $q->project)
        <div class="mt-5 rounded-2xl border bg-white p-4">
            <h2 class="font-bold text-blue-900">Payment</h2>
            <p class="text-sm text-slate-600">Paid so far: <b>{{ \App\Support\Money::format($paid) }}</b> of {{ \App\Support\Money::format($q->total) }}</p>
            @if ($deposit > 0 && $gateways)
                <form method="post" action="{{ route('payment.start', $q->public_token) }}" class="mt-3 flex flex-wrap items-center gap-2">@csrf
                    <span class="text-sm">Pay {{ \App\Support\Money::format($deposit) }} with:</span>
                    @foreach ($gateways as $g)<button name="gateway" value="{{ $g }}" class="rounded-xl bg-blue-600 px-4 py-2 font-semibold capitalize text-white">{{ $g }}</button>@endforeach
                </form>
            @elseif ($deposit > 0)<p class="mt-2 text-sm text-slate-500">Online payment is not enabled — please use the bank details we sent you.</p>@endif
        </div>
    @endif
    @if ($q->isOpen())
        <form method="post" class="mt-5 flex gap-3">@csrf
            <button name="decision" value="accept" class="rounded-xl bg-green-600 px-6 py-2 font-semibold text-white">Accept quotation</button>
            <button name="decision" value="reject" class="rounded-xl border border-red-500 px-6 py-2 text-red-600">Decline</button>
        </form>
    @endif
</div>
</x-layouts.app>
