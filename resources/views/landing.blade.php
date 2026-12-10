@php
    use App\Models\{Faq, Setting, Testimonial};
    $s = fn ($k, $d = null) => Setting::get($k, $d);
    $faqs = Faq::where('is_active', 1)->orderBy('sort_order')->get();
    $tests = Testimonial::where('is_active', 1)->get();
@endphp
<x-layouts.app>
<div class="mx-auto max-w-5xl px-4 py-6">
    <section class="rounded-3xl bg-gradient-to-r from-blue-900 to-blue-600 p-8 text-white sm:p-14">
        <h1 class="text-3xl font-extrabold leading-tight sm:text-5xl">{{ $s('hero_title', 'Build Your Ideal Website. Choose Your Features. Know Your Cost.') }}</h1>
        <p class="mt-4 max-w-xl text-blue-100">{{ $s('hero_subtitle', 'Tell us what you want to achieve. Select your preferred website pages and functionality, explore available options and receive an instant project estimate.') }}</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('planner') }}" class="rounded-xl bg-white px-6 py-3 font-semibold text-blue-900">Start Planning</a>
            <a href="#categories" class="rounded-xl border border-white px-6 py-3 font-semibold">Explore Our Services</a>
        </div>
    </section>
    <section id="categories" class="my-10"><h2 class="mb-4 text-2xl font-bold text-blue-900">What We Build</h2>
        <div class="grid gap-3 sm:grid-cols-3">@foreach (\App\Models\Category::where('is_active', 1)->orderBy('sort_order')->get() as $c)<a href="{{ route('planner') }}" class="rounded-2xl border bg-white p-4"><div class="text-2xl">{{ $c->icon }}</div><div class="font-semibold">{{ $c->name }}</div><p class="text-sm text-slate-500">{{ $c->description }}</p></a>@endforeach</div></section>
    <section id="how" class="my-10">
        <h2 class="mb-4 text-2xl font-bold text-blue-900">How It Works</h2>
        <div class="grid gap-3 sm:grid-cols-4">
            @foreach ([['1','Choose your project','Pick one or more project types.'],['2','Select pages & features','Dependencies are handled for you.'],['3','See live pricing','The estimate updates as you choose.'],['4','Submit & get a quote','We review and send a formal quotation.']] as $st)
                <div class="rounded-2xl border bg-white p-4"><div class="text-2xl font-bold text-blue-600">{{ $st[0] }}</div><div class="font-semibold">{{ $st[1] }}</div><p class="text-sm text-slate-500">{{ $st[2] }}</p></div>
            @endforeach
        </div>
    </section>
    @if ($tests->isNotEmpty())<section class="my-10"><h2 class="mb-4 text-2xl font-bold text-blue-900">Testimonials</h2><div class="grid gap-3 sm:grid-cols-2">@foreach ($tests as $t)<blockquote class="rounded-2xl border bg-white p-4 text-slate-700">“{{ $t->body }}”<footer class="mt-2 text-sm font-semibold">— {{ $t->author }}</footer></blockquote>@endforeach</div></section>@endif
    <section id="faq" class="my-10"><h2 class="mb-4 text-2xl font-bold text-blue-900">Frequently Asked Questions</h2>
        @foreach ($faqs as $f)<details class="mb-2 rounded-xl border bg-white p-4"><summary class="cursor-pointer font-semibold">{{ $f->question }}</summary><p class="mt-2 text-slate-600">{{ $f->answer }}</p></details>@endforeach
    </section>
    <footer class="my-8 rounded-2xl bg-blue-900 p-6 text-sm text-blue-100"><b class="text-white">{{ $s('company_name', 'AD Digital Tech Agency') }}</b><br>{{ $s('company_address') }} {{ $s('company_phone') }} · {{ $s('company_email', 'info@addigitaltech.com.ng') }}<br><a class="underline" href="https://addigitaltech.com.ng">addigitaltech.com.ng</a></footer>
</div>
</x-layouts.app>
