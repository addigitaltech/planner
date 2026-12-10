<div style="font-family:Arial,sans-serif;max-width:560px">
<h2 style="color:#0a2a6b">Your quotation {{ $quotation->reference }}</h2>
<p>Total: <b>{{ \App\Support\Money::format($quotation->total) }}</b>@if($quotation->valid_until) — valid until {{ $quotation->valid_until->format('d M Y') }}@endif</p>
<p><a href="{{ route('quote.show', $quotation->public_token) }}">Review, accept or decline your quotation</a></p></div>
