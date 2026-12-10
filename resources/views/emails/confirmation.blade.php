<div style="font-family:Arial,sans-serif;max-width:560px">
<h2 style="color:#0a2a6b">Thank you, {{ $enquiry->client->full_name }}!</h2>
<p>We received your project request. Your reference is <b>{{ $enquiry->reference }}</b>.</p>
<p>Estimated cost: <b>{{ \App\Support\Money::format($enquiry->estimated_total) }}</b></p>
<p style="font-size:12px;color:#666">{{ config('planner.estimate_disclaimer') }}</p>
<p>Our team will review your requirements and send an official quotation.</p><p>— AD Digital Tech Agency</p></div>
