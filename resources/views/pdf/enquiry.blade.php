<html><body style="font-family:DejaVu Sans,sans-serif;font-size:12px;color:#0f1b3a">
<h1 style="color:#1460e0;margin:0">AD Digital Tech Agency</h1><p style="margin:0">Project Summary — {{ $e->reference }}</p><hr>
<p><b>{{ $e->client->full_name }}</b> {{ $e->client->organisation }}<br>{{ $e->client->email }} · {{ $e->client->phone }}</p>
<table width="100%" cellspacing="0" cellpadding="5" border="1" style="border-color:#dbe5f5">
<tr style="background:#eef3fc"><th align="left">Item</th><th align="left">Type</th><th align="right">Price</th></tr>
@foreach ($e->items as $i)<tr><td>{{ $i->name_snapshot }}</td><td>{{ $i->item_type }}</td><td align="right">{{ \App\Support\Money::format($i->price_snapshot) }}</td></tr>@endforeach
@foreach ($e->price_snapshot['discounts'] ?? [] as $d)<tr><td colspan="2">{{ $d['label'] }}</td><td align="right">−{{ \App\Support\Money::format($d['amount']) }}</td></tr>@endforeach
<tr><td colspan="2"><b>Estimated total</b></td><td align="right"><b>{{ \App\Support\Money::format($e->estimated_total) }}</b></td></tr></table>
<p style="font-size:10px;color:#666">{{ config('planner.estimate_disclaimer') }}</p></body></html>
