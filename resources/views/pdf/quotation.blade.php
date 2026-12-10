<html><body style="font-family:DejaVu Sans,sans-serif;font-size:12px;color:#0f1b3a">
<h1 style="color:#1460e0;margin:0">AD Digital Tech Agency</h1><p style="margin:0">Quotation {{ $q->reference }}</p><hr>
<p>Prepared for <b>{{ $q->enquiry->client->full_name }}</b> {{ $q->enquiry->client->organisation }}@if($q->valid_until)<br>Valid until {{ $q->valid_until->format('d M Y') }}@endif</p>
<table width="100%" cellspacing="0" cellpadding="5" border="1" style="border-color:#dbe5f5">
<tr style="background:#eef3fc"><th align="left">Description</th><th>Qty</th><th align="right">Unit</th><th align="right">Amount</th></tr>
@foreach ($q->items as $i)<tr><td>{{ $i->description }}@if($i->is_custom) (custom)@endif</td><td align="center">{{ $i->quantity }}</td><td align="right">{{ \App\Support\Money::format($i->unit_price) }}</td><td align="right">{{ \App\Support\Money::format($i->unit_price * $i->quantity) }}</td></tr>@endforeach
<tr><td colspan="3">Subtotal</td><td align="right">{{ \App\Support\Money::format($q->subtotal) }}</td></tr>
@foreach ($q->adjustments as $a)<tr><td colspan="3">{{ $a->label }}</td><td align="right">−{{ $a->type === 'percent' ? $a->value . '%' : \App\Support\Money::format($a->value) }}</td></tr>@endforeach
<tr><td colspan="3"><b>Total</b></td><td align="right"><b>{{ \App\Support\Money::format($q->total) }}</b></td></tr></table>
<p><b>Payment terms:</b> {{ $q->payment_terms }}</p></body></html>
