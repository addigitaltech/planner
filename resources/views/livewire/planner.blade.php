@php($money = fn ($k) => \App\Support\Money::format($k))
@php($steps = ['Project Type', 'Pages & Features', 'Summary', 'Your Details'])
<div class="mx-auto max-w-6xl px-4 py-5">
    @if ($step < 5)
        <ol class="mb-5 flex gap-2 overflow-x-auto text-xs">
            @foreach ($steps as $i => $s)
                <li class="min-w-24 flex-1 border-b-4 py-1 text-center {{ $step === $i + 1 ? 'border-blue-600 font-bold text-blue-700' : ($step > $i + 1 ? 'border-green-500 text-green-700' : 'border-slate-200 text-slate-400') }}">{{ $i + 1 }}. {{ $s }}</li>
            @endforeach
        </ol>
    @endif
    @if ($notice)<div class="mb-3 rounded-xl bg-amber-100 p-3 text-sm text-amber-900">{{ $notice }}</div>@endif

    @if ($step === 5)
        <div class="mx-auto max-w-xl py-10 text-center">
            <div class="text-5xl">✅</div><h1 class="mt-2 text-3xl font-extrabold text-blue-900">Project Request Submitted!</h1>
            <p class="mt-2 text-slate-500">Thank you for choosing AD Digital Tech Agency.</p>
            <div class="mx-auto mt-4 inline-block rounded-xl border-2 border-dashed border-blue-500 bg-white px-5 py-3 text-2xl font-extrabold tracking-wide text-blue-700">{{ $reference }}</div>
            <p class="mt-4">Estimated cost: <b class="text-blue-700">{{ $money($quote['total']) }}</b></p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a class="rounded-xl border border-blue-600 px-5 py-2 text-blue-700" href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('enquiry.pdf', now()->addDays(7), $reference) }}">Download PDF Summary</a>
                <a class="rounded-xl bg-green-600 px-5 py-2 text-white" target="_blank" href="https://wa.me/{{ \App\Models\Setting::get('whatsapp', config('planner.whatsapp')) }}?text={{ urlencode('Hello AD Digital Tech, my enquiry reference is ' . $reference) }}">Chat on WhatsApp</a>
                <a class="rounded-xl bg-blue-600 px-5 py-2 text-white" href="{{ route('home') }}">Back to homepage</a>
            </div>
        </div>
    @else
    <div class="grid gap-5 lg:grid-cols-[1fr_320px]">
        <div>
        @if ($step === 1)
            <h2 class="text-2xl font-bold text-blue-900">What would you like to build?</h2><p class="mb-4 text-slate-500">You can select more than one.</p>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories as $c)
                    @php($k = "category:{$c->id}")@php($on = in_array($k, $chosen))@php($p = $prices->get($k))
                    <button wire:click="toggle('{{ $k }}')" class="relative rounded-2xl border-2 bg-white p-4 text-left {{ $on ? 'border-blue-600 bg-blue-50' : 'border-slate-200' }}">
                        <div class="text-2xl">{{ $c->icon }}</div><div class="font-semibold">{{ $c->name }}</div><p class="text-sm text-slate-500">{{ $c->description }}</p>
                        <p class="mt-1 text-sm font-bold text-blue-700">{{ ! $p || $p->method === 'custom' ? 'Custom quote' : 'From ' . $money($p->amount) }}</p>
                        @if ($on)<span class="absolute right-3 top-3 text-blue-600">✓</span>@endif
                    </button>
                @endforeach
            </div>
            <div class="mt-5 flex justify-end"><button wire:click="go(2)" class="rounded-xl bg-blue-600 px-6 py-2 font-semibold text-white">Continue →</button></div>
        @elseif ($step === 2)
            <h2 class="text-2xl font-bold text-blue-900">Pages & Features</h2>
            @if ($res['recommended'])<div class="my-3 rounded-xl bg-violet-50 p-3 text-sm">💡 <b>Recommended:</b>
                @foreach ($res['recommended'] as $k => $why)<button wire:click="toggle('{{ $k }}')" class="ml-2 underline text-violet-700" title="{{ $why }}">+ {{ \App\Support\Catalogue::label(...explode(':', $k)) }}</button>@endforeach</div>@endif
            <h3 class="mt-4 font-semibold">Website pages</h3>
            <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($pages as $p)
                    @php($k = "page:{$p->id}")@php($on = in_array($k, $res['selected']))@php($req = in_array($p->id, $requiredPageIds))@php($pr = $prices->get($k))
                    <button @disabled($req) wire:click="toggle('{{ $k }}')" class="rounded-xl border-2 bg-white p-3 text-left {{ $on ? 'border-blue-600 bg-blue-50' : 'border-slate-200' }}">
                        <div class="font-medium">{{ $p->name }} @if ($req)<span class="rounded-full bg-red-100 px-2 text-xs text-red-700">Required</span>@endif</div>
                        <div class="text-sm font-bold text-blue-700">{{ ! $pr || in_array($pr->method, ['free']) ? 'Included' : $money($pr->amount) }}</div>
                    </button>
                @endforeach
            </div>
            @foreach ($features as $group => $list)
                <h3 class="mt-6 font-semibold">{{ $group }}</h3>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    @foreach ($list as $f)
                        @php($k = "feature:{$f->id}")@php($on = in_array($k, $res['selected']))@php($origin = $res['origin'][$k] ?? null)@php($pr = $prices->get($k))
                        <div class="rounded-2xl border-2 bg-white p-4 {{ $on ? 'border-blue-600 bg-blue-50' : 'border-slate-200' }}">
                            <div class="flex items-start gap-3"><div class="text-2xl">{{ $f->icon }}</div><div class="flex-1"><div class="font-semibold">{{ $f->name }}</div><p class="text-sm text-slate-500">{{ $f->short_description }}</p></div></div>
                            <div class="mt-1 space-x-1 text-xs">
                                @if ($origin === 'mandatory')<span class="rounded-full bg-red-100 px-2 py-0.5 text-red-700">Required</span>@elseif ($origin === 'auto_select')<span class="rounded-full bg-green-100 px-2 py-0.5 text-green-700">Auto-added</span>@endif
                                @if (isset($res['recommended'][$k]))<span class="rounded-full bg-violet-100 px-2 py-0.5 text-violet-700" title="{{ $res['recommended'][$k] }}">Recommended</span>@endif
                            </div>
                            <div class="mt-2 flex items-center justify-between">
                                <span class="font-bold text-blue-700">{{ ! $pr || $pr->method === 'free' ? 'Free' : ($pr->method === 'custom' ? 'Custom quote' : $money($pr->amount)) }}</span>
                                <button wire:click="toggle('{{ $k }}')" class="rounded-lg px-3 py-1 text-sm font-semibold {{ $on ? 'border border-blue-600 text-blue-700' : 'bg-blue-600 text-white' }}">{{ $on ? 'Remove' : 'Add' }}</button>
                            </div>
                            <button wire:click="$set('learn', '{{ $k }}')" class="mt-1 text-xs text-blue-600 underline">Learn more</button>
                        </div>
                    @endforeach
                </div>
            @endforeach
            @if ($questions->isNotEmpty())
                <h3 class="mt-6 font-semibold">A few quick questions</h3>
                <div class="mt-2 space-y-3 rounded-2xl border bg-white p-4">
                    @foreach ($questions as $qu)
                        <div wire:key="q{{ $qu->id }}"><label class="block text-sm font-medium">{{ $qu->label }}@if ($qu->is_required) *@endif</label>
                        @switch($qu->type)
                            @case('textarea')<textarea wire:model.blur="answers.{{ $qu->id }}" rows="2" class="mt-1 w-full rounded-lg border p-2"></textarea>@break
                            @case('number')<input type="number" wire:model.blur="answers.{{ $qu->id }}" class="mt-1 w-full rounded-lg border p-2">@break
                            @case('date')<input type="date" wire:model.blur="answers.{{ $qu->id }}" class="mt-1 w-full rounded-lg border p-2">@break
                            @case('dropdown')<select wire:model.live="answers.{{ $qu->id }}" class="mt-1 w-full rounded-lg border p-2"><option value="">Select…</option>@foreach ($qu->options ?? [] as $o)<option>{{ $o }}</option>@endforeach</select>@break
                            @case('single')@foreach ($qu->options ?? [] as $o)<label class="mr-4 inline-flex items-center gap-1 text-sm"><input type="radio" wire:model.live="answers.{{ $qu->id }}" value="{{ $o }}"> {{ $o }}</label>@endforeach @break
                            @case('yesno')@foreach (['Yes', 'No'] as $o)<label class="mr-4 inline-flex items-center gap-1 text-sm"><input type="radio" wire:model.live="answers.{{ $qu->id }}" value="{{ $o }}"> {{ $o }}</label>@endforeach @break
                            @case('multi')@foreach ($qu->options ?? [] as $o)<label class="mr-4 inline-flex items-center gap-1 text-sm"><input type="checkbox" wire:model.live="answers.{{ $qu->id }}" value="{{ $o }}"> {{ $o }}</label>@endforeach @break
                            @case('file')<input type="file" wire:model="uploads.{{ $qu->id }}" class="mt-1 text-sm"><span class="text-xs text-slate-500">PDF, image or Word, max 5 MB</span>@error("uploads.{$qu->id}")<span class="block text-xs text-red-600">{{ $message }}</span>@enderror @break
                            @default<input type="text" wire:model.blur="answers.{{ $qu->id }}" class="mt-1 w-full rounded-lg border p-2">
                        @endswitch
                        @error("answers.{$qu->id}")<span class="text-xs text-red-600">{{ $message }}</span>@enderror</div>
                    @endforeach
                </div>
            @endif
            <div class="mt-5 flex justify-between"><button wire:click="go(1)" class="rounded-xl border border-blue-600 px-5 py-2 text-blue-700">← Back</button><button wire:click="go(3)" class="rounded-xl bg-blue-600 px-6 py-2 font-semibold text-white">Next: Summary →</button></div>
        @elseif ($step === 3)
            <h2 class="text-2xl font-bold text-blue-900">Project Summary & Cost Breakdown</h2>
            <div class="mt-3 rounded-2xl border bg-white p-4">
                @foreach (collect($quote['lines'])->where('type', '!=', 'hosting') as $l)<div class="flex justify-between py-1 text-sm"><span>{{ $l['name'] }}@if($l['custom']) <em class="text-amber-600">(custom quote)</em>@endif</span><span>{{ $money($l['amount']) }}</span></div>@endforeach
            </div>
            <h3 class="mt-4 font-semibold">Hosting & deployment <span class="text-xs font-normal text-slate-500">(priced separately)</span></h3>
            <div class="mt-2 rounded-2xl border bg-white p-4">@foreach ($hostingOptions as $h)@php($hp = $prices->get("hosting:{$h->id}"))<label class="flex items-center gap-2 py-1 text-sm"><input type="checkbox" wire:click="toggleHosting({{ $h->id }})" @checked(in_array($h->id, $hosting))> {{ $h->name }} — {{ $hp && $hp->method !== 'free' ? $money($hp->amount) . ($hp->is_recurring ? '/yr' : '') : 'Free' }}</label>@endforeach</div>
            @if ($res['recommended'])<p class="mt-3 text-sm text-slate-500">Recommended but not selected: {{ collect($res['recommended'])->keys()->map(fn ($k) => \App\Support\Catalogue::label(...explode(':', $k)))->join(', ') }}</p>@endif
            <div class="mt-5 flex justify-between"><button wire:click="go(2)" class="rounded-xl border border-blue-600 px-5 py-2 text-blue-700">← Edit Selection</button><button wire:click="go(4)" class="rounded-xl bg-blue-600 px-6 py-2 font-semibold text-white">Continue →</button></div>
        @elseif ($step === 4)
            <h2 class="text-2xl font-bold text-blue-900">Client Information & Submission</h2>
            <form wire:submit="submit" class="mt-3 space-y-3 rounded-2xl border bg-white p-4">
                <input type="text" wire:model="details.hp" class="hidden" tabindex="-1" autocomplete="off">
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ([['full_name','Full name *','text'],['email','Email *','email'],['phone','Phone *','tel'],['whatsapp','WhatsApp','tel'],['organisation','Organisation','text'],['organisation_type','Organisation type','text'],['city','City / town *','text'],['state','State *','text'],['country','Country *','text'],['website_url','Existing website URL','url'],['preferred_date','Preferred completion date','date'],['timeline','Timeline','text']] as [$f, $l, $t])
                        <label class="text-sm font-medium">{{ $l }}<input type="{{ $t }}" wire:model="details.{{ $f }}" class="mt-1 w-full rounded-lg border p-2">@error("details.$f")<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                    @endforeach
                </div>
                <label class="block text-sm font-medium">Design style<select wire:model="details.design_style" class="mt-1 w-full rounded-lg border p-2">@foreach (['Modern corporate','Minimalist','Premium','Creative','Custom design'] as $o)<option>{{ $o }}</option>@endforeach</select></label>
                <fieldset class="text-sm"><legend class="font-medium">What do you already have?</legend>@foreach (['Logo','Website content','Images','Existing website','Domain name'] as $o)<label class="mr-4 inline-flex items-center gap-1"><input type="checkbox" wire:model="details.resources" value="{{ $o }}"> {{ $o }}</label>@endforeach</fieldset>
                <label class="block text-sm font-medium">Budget range<select wire:model="details.budget_range" class="mt-1 w-full rounded-lg border p-2"><option value="">Select…</option>@foreach (['Under ₦300,000','₦300,000 – ₦600,000','₦600,000 – ₦1,000,000','Above ₦1,000,000'] as $o)<option>{{ $o }}</option>@endforeach</select></label>
                <label class="block text-sm font-medium">Project description<textarea wire:model="details.description" rows="3" class="mt-1 w-full rounded-lg border p-2"></textarea></label>
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" wire:model="details.consent" class="mt-1"> I agree to the Terms and Conditions and Privacy Policy (NDPR).</label>@error('details.consent')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
                <div class="flex flex-wrap justify-between gap-2">
                    <button type="button" wire:click="go(3)" class="rounded-xl border border-blue-600 px-5 py-2 text-blue-700">← Back</button>
                    <button type="button" wire:click="saveForLater" class="rounded-xl border px-5 py-2">Save & continue later</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-blue-600 px-6 py-2 font-semibold text-white">Submit Project Request</button>
                </div>
                @if ($resumeUrl)<p class="rounded-lg bg-green-50 p-2 text-sm text-green-800">Resume link (valid 30 days): <a class="underline" href="{{ $resumeUrl }}">{{ $resumeUrl }}</a></p>@endif
            </form>
        @endif
        </div>
        <aside class="h-fit rounded-2xl border bg-white p-4 lg:sticky lg:top-16">
            <h3 class="mb-2 font-bold text-blue-700">Your Project Summary</h3>
            @foreach (collect($quote['lines'])->groupBy('type') as $type => $ls)
                <div class="flex justify-between text-sm"><span class="capitalize">{{ $type }} ({{ $ls->count() }})</span><span>{{ $money($ls->sum('amount')) }}</span></div>
            @endforeach
            @foreach ($quote['discounts'] as $d)<div class="flex justify-between text-sm text-green-700"><span>{{ $d['label'] }}</span><span>−{{ $money($d['amount']) }}</span></div>@endforeach
            <div class="mt-2 flex justify-between border-t-2 pt-2 text-lg font-extrabold text-blue-900"><span>Estimated Total</span><span>{{ $money($quote['total']) }}{{ $quote['has_custom'] ? '+' : '' }}</span></div>
            @if ($quote['tax'])<div class="flex justify-between text-sm"><span>VAT ({{ rtrim(rtrim(number_format($quote['tax_percent'], 2), '0'), '.') }}%)</span><span>{{ $money($quote['tax']) }}</span></div>@endif
            @if ($quote['recurring_total'])<p class="text-xs text-slate-500">+ {{ $money($quote['recurring_total']) }}/year recurring</p>@endif
            <p class="mt-3 rounded-lg bg-amber-50 p-2 text-xs text-slate-600">Your displayed price is an estimate based on your selections. Final pricing may change following technical assessment and confirmation of project requirements.</p>
        </aside>
    </div>
    @endif

    @if ($learnFeature)
        <div class="fixed inset-0 z-30 grid place-items-center bg-black/50 p-4" wire:click.self="$set('learn', null)">
            <div class="max-h-[88vh] w-full max-w-lg overflow-auto rounded-2xl bg-white p-6">
                <div class="text-4xl">{{ $learnFeature->icon }}</div><h3 class="text-xl font-bold">{{ $learnFeature->name }}</h3>
                <p class="mt-1">{{ $learnFeature->detailed_explanation ?: $learnFeature->short_description }}</p>
                @if ($learnFeature->how_it_works)<h4 class="mt-3 font-semibold">How it works</h4><p class="text-slate-600">{{ $learnFeature->how_it_works }}</p>@endif
                @if ($learnFeature->included_functions)<h4 class="mt-3 font-semibold">Included</h4><ul class="ml-5 list-disc text-slate-600">@foreach ($learnFeature->included_functions as $i)<li>{{ $i }}</li>@endforeach</ul>@endif
                @if ($learnFeature->requirements)<h4 class="mt-3 font-semibold">Requirements</h4><p class="text-slate-600">{{ $learnFeature->requirements }}</p>@endif
                <div class="mt-4 flex gap-2"><button wire:click="toggle('{{ $learn }}'); $set('learn', null)" class="rounded-xl bg-blue-600 px-4 py-2 text-white">{{ in_array($learn, $res['selected']) ? 'Remove from Project' : 'Add to Project' }}</button><button wire:click="$set('learn', null)" class="rounded-xl border px-4 py-2">Close</button></div>
            </div>
        </div>
    @endif
    @if ($confirm)
        <div class="fixed inset-0 z-30 grid place-items-center bg-black/50 p-4"><div class="w-full max-w-md rounded-2xl bg-white p-6">
            <h3 class="font-bold">Remove related items too?</h3>
            <p class="mt-1 text-sm text-slate-600">Removing {{ \App\Support\Catalogue::label(...explode(':', $confirm['key'])) }} also affects: {{ collect($confirm['ask'])->map(fn ($k) => \App\Support\Catalogue::label(...explode(':', $k)))->join(', ') }}.</p>
            <div class="mt-4 flex gap-2"><button wire:click="resolveConfirm(true)" class="rounded-xl bg-blue-600 px-4 py-2 text-white">Remove them too</button><button wire:click="resolveConfirm(false)" class="rounded-xl border px-4 py-2">Keep them</button></div>
        </div></div>
    @endif
</div>
