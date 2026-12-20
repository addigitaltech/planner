<?php
namespace App\Livewire;

use App\Mail\EnquiryConfirmation;
use App\Models\{Category, Client, Enquiry, Feature, HostingOption, Page, Question, SavedConfiguration, Setting, User};
use App\Notifications\NewEnquiry;
use App\Services\{DependencyEngine, PricingEngine};
use Illuminate\Support\Facades\{DB, Mail, RateLimiter};
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class Planner extends Component
{
    use WithFileUploads;
    public array $answers = [];         // question_id => answer
    public array $uploads = [];         // question_id => TemporaryUploadedFile

    public int $step = 1;               // 1 type, 2 pages & features, 3 summary, 4 details, 5 success
    public array $chosen = [];          // user-chosen node keys e.g. "category:2", "feature:7"
    public array $excluded = [];        // auto_select items the user opted out of
    public array $hosting = [];
    public array $quantities = [];
    public array $details = ['design_style' => 'Modern corporate', 'resources' => [], 'country' => 'Nigeria'];
    public ?string $learn = null;       // node key shown in the Learn More modal
    public ?array $confirm = null;      // pending removal needing a decision
    public ?string $notice = null;
    public string $idem = '';
    public ?string $reference = null;
    public ?string $resumeUrl = null;

    public function mount(?string $token = null): void
    {
        $this->idem = (string) Str::uuid();
        if ($token && ($c = SavedConfiguration::where('resume_token', $token)->where('expires_at', '>', now())->first())) {
            foreach (['step', 'chosen', 'excluded', 'hosting', 'quantities', 'details', 'answers'] as $k) {
                if (isset($c->state[$k])) $this->$k = $c->state[$k];
            }
            $this->step = min($this->step, 4);
        }
    }

    private function engine(): DependencyEngine { return app(DependencyEngine::class); }

    private function resolved(): array
    {
        $engine = $this->engine();
        $seed = $this->chosen;
        $res = $engine->resolve($seed, $this->excluded);

        // Required pages can themselves pull mandatory/auto-selected children.
        do {
            $previousCount = count($seed);
            $cats = $this->ids($res['selected'], 'category');
            $required = DB::table('category_pages')->whereIn('category_id', $cats)
                ->where('is_required', true)->pluck('page_id')->map(fn ($id) => 'page:' . $id)->all();
            $seed = array_values(array_unique([...$seed, ...$required]));
            $res = $engine->resolve($seed, $this->excluded);
        } while (count($seed) > $previousCount);

        foreach ($seed as $key) {
            if (! in_array($key, $this->chosen, true)) $res['origin'][$key] = 'mandatory';
        }
        return $res;
    }

    private function ids(array $keys, string $type): array
    {
        return collect($keys)->filter(fn ($k) => str_starts_with($k, "$type:"))->map(fn ($k) => (int) substr($k, strlen($type) + 1))->values()->all();
    }

    private function selection(array $res): array
    {
        return ['categories' => $this->ids($res['selected'], 'category'), 'pages' => $this->ids($res['selected'], 'page'),
            'features' => $this->ids($res['selected'], 'feature'), 'hosting' => array_map('intval', $this->hosting), 'quantities' => $this->quantities];
    }

    public function toggle(string $key): void
    {
        $this->notice = null;
        if (preg_match('/^(category|page|feature):[1-9][0-9]*$/D', $key) !== 1) {
            $this->notice = 'That selection is not available.';
            return;
        }
        $res = $this->resolved();
        if (! in_array($key, $this->chosen, true) && in_array($key, $res['selected'], true)) {
            // auto-added item: mandatory ones are locked, auto_select ones can be opted out of
            if ($this->engine()->requiredBy($res['selected'], $key)) { $this->notice = 'This item is required by something you selected.'; return; }
            $this->excluded[] = $key; return;
        }
        if (in_array($key, $this->chosen, true)) { $this->remove($key); return; }
        $this->chosen[] = $key;
        $this->excluded = array_values(array_diff($this->excluded, [$key]));
    }

    private function remove(string $key): void
    {
        $res = $this->resolved();
        if ($by = $this->engine()->requiredBy($res['selected'], $key)) {
            $this->notice = 'Required by ' . implode(', ', array_map(fn ($k) => $this->label($k), $by)) . '. Remove that first.'; return;
        }
        $impact = $this->engine()->removalImpact($this->chosen, $key, $this->excluded);
        $ask = array_keys(array_filter($impact, fn ($v) => $v === 'ask'));
        if ($ask) { $this->confirm = ['key' => $key, 'ask' => $ask]; return; }
        $this->applyRemoval($key, array_keys(array_filter($impact, fn ($v) => $v === 'keep')));
    }

    private function applyRemoval(string $key, array $keep): void
    {
        $this->chosen = array_values(array_diff($this->chosen, [$key]));
        foreach ($keep as $k) if (! in_array($k, $this->chosen, true)) $this->chosen[] = $k;
        $this->confirm = null;
    }

    public function resolveConfirm(bool $removeDependents): void
    {
        if (! $this->confirm) return;
        $this->applyRemoval($this->confirm['key'], $removeDependents ? [] : $this->confirm['ask']);
    }

    public function toggleHosting(int $id): void
    {
        $this->hosting = in_array($id, $this->hosting) ? array_values(array_diff($this->hosting, [$id])) : [...$this->hosting, $id];
    }

    private function visibleQuestions(array $catIds)
    {
        return Question::where(fn ($q) => $q->whereNull('category_id')->orWhereIn('category_id', $catIds))->orderBy('sort_order')->get()
            ->filter(function ($q) {
                $c = $q->show_if;
                if (! $c || empty($c['question_id'])) return true;
                $a = $this->answers[$c['question_id']] ?? null;
                return is_array($a) ? in_array($c['equals'] ?? null, $a) : (string) $a === (string) ($c['equals'] ?? '');
            })->values();
    }

    public function go(int $step): void
    {
        if ($step < 1 || $step > 4 || $step > $this->step + 1) {
            $this->notice = 'That planner step is not available.';
            return;
        }
        if ($step >= 3 && $this->step === 2) {
            $res = $this->resolved();
            $missing = false;
            foreach ($this->visibleQuestions($this->ids($res['selected'], 'category')) as $q) {
                $has = $q->type === 'file' ? isset($this->uploads[$q->id]) : filled($this->answers[$q->id] ?? null);
                if ($q->is_required && ! $has) {
                    $field = $q->type === 'file' ? "uploads.{$q->id}" : "answers.{$q->id}";
                    $this->addError($field, 'This question is required.');
                    $missing = true;
                }
            }
            if ($missing) { $this->notice = 'Please answer the required questions.'; return; }
        }
        if ($step >= 2 && ! collect($this->chosen)->contains(fn ($k) => str_starts_with($k, 'category:'))) { $this->notice = 'Choose at least one project type.'; return; }
        $this->notice = null; $this->step = $step;
    }

    private function label(string $key): string
    {
        [$t, $i] = explode(':', $key);
        return \App\Support\Catalogue::label($t, (int) $i);
    }

    public function saveForLater(): void
    {
        $this->validate(['details.email' => 'required|email']);
        $c = SavedConfiguration::create(['resume_token' => Str::random(64), 'email' => $this->details['email'], 'expires_at' => now()->addDays(30),
            'state' => ['step' => $this->step, 'answers' => $this->answers, 'chosen' => $this->chosen, 'excluded' => $this->excluded, 'hosting' => $this->hosting, 'quantities' => $this->quantities, 'details' => collect($this->details)->except(['phone', 'whatsapp'])->all()]]);
        $this->resumeUrl = route('planner.resume', $c->resume_token);
    }

    public function submit()
    {
        $this->validate([
            'details.full_name' => 'required|string|max:150', 'details.email' => 'required|email|max:190',
            'details.phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\\-\\s]{7,}$/'], 'details.whatsapp' => 'nullable|string|max:30',
            'details.organisation' => 'nullable|string|max:190', 'details.organisation_type' => 'nullable|string|max:80',
            'details.city' => 'required|string|max:100', 'details.state' => 'required|string|max:100', 'details.country' => 'required|string|max:100',
            'details.website_url' => 'nullable|url|max:190', 'details.description' => 'nullable|string|max:3000', 'details.budget_range' => 'nullable|string|max:60',
            'details.preferred_date' => 'nullable|date|after:today', 'details.timeline' => 'nullable|string|max:60', 'details.consent' => 'accepted',
            'details.hp' => 'prohibited', // honeypot
        ], ['details.consent.accepted' => 'Please accept the terms and privacy policy.']);

        $rl = 'enquiry:' . request()->ip();
        if (RateLimiter::tooManyAttempts($rl, 5)) { $this->notice = 'Too many submissions. Please try again later.'; return; }
        RateLimiter::hit($rl, 3600);

        if ($existing = Enquiry::where('idempotency_key', hash('sha256', $this->idem))->first()) { // double-click / refresh safe
            $this->reference = $existing->reference; $this->step = 5; return;
        }
        $res = $this->resolved();
        if (! $this->ids($res['selected'], 'category')) {
            $this->notice = 'Choose at least one project type before submitting.';
            return;
        }
        $missing = false;
        foreach ($this->visibleQuestions($this->ids($res['selected'], 'category')) as $question) {
            $hasAnswer = $question->type === 'file'
                ? isset($this->uploads[$question->id])
                : filled($this->answers[$question->id] ?? null);
            if ($question->is_required && ! $hasAnswer) {
                $field = $question->type === 'file' ? "uploads.{$question->id}" : "answers.{$question->id}";
                $this->addError($field, 'This question is required.');
                $missing = true;
            }
        }
        if ($missing) {
            $this->notice = 'Please answer the required questions.';
            return;
        }
        if ($problems = $this->engine()->validate($res['selected'])) { $this->notice = 'Invalid configuration: ' . implode('; ', $problems); return; }
        $quote = app(PricingEngine::class)->quote($this->selection($res));   // recalculated on the server
        if ($quote['rejected']) { $this->notice = 'Some selected items are no longer available. Please review your selection.'; return; }

        $this->validate(['uploads.*' => 'file|max:5120|mimes:pdf,jpg,jpeg,png,doc,docx']);
        $answers = [];
        foreach ($this->visibleQuestions($this->ids($res['selected'], 'category')) as $qu) {
            $val = $qu->type === 'file' ? (isset($this->uploads[$qu->id]) ? $this->uploads[$qu->id]->store('enquiry-uploads', 'local') : null) : ($this->answers[$qu->id] ?? null);
            $answers[] = ['question_id' => $qu->id, 'question' => $qu->label, 'type' => $qu->type, 'answer' => $val];
        }
        $d = $this->details;
        $enquiry = DB::transaction(function () use ($d, $res, $quote, $answers) {
            $client = Client::create(['full_name' => $d['full_name'], 'email' => $d['email'], 'phone' => $d['phone'], 'whatsapp' => $d['whatsapp'] ?? null,
                'organisation' => $d['organisation'] ?? null, 'organisation_type' => $d['organisation_type'] ?? null, 'city' => $d['city'], 'state' => $d['state'],
                'country' => $d['country'], 'website_url' => $d['website_url'] ?? null, 'consented_at' => now()]);
            $e = Enquiry::create(['reference' => 'TMP-' . Str::uuid(), 'idempotency_key' => hash('sha256', $this->idem), 'client_id' => $client->id, 'status' => 'new',
                'description' => $d['description'] ?? null, 'budget_range' => $d['budget_range'] ?? null, 'preferred_date' => $d['preferred_date'] ?? null,
                'timeline' => $d['timeline'] ?? null, 'design_style' => $d['design_style'] ?? null, 'resources' => $d['resources'] ?? [],
                'hosting' => $this->hosting, 'answers' => $answers, 'price_snapshot' => $quote, 'config_snapshot' => ['chosen' => $this->chosen, 'origin' => $res['origin'], 'recommended_unselected' => array_keys($res['recommended'])],
                'estimated_total' => $quote['total'], 'submitted_at' => now()]);
            $e->update(['reference' => sprintf('ADT-%d-%04d', now()->year, $e->id)]);
            foreach ($quote['lines'] as $l) {
                $e->items()->create(['item_type' => $l['type'], 'item_id' => $l['id'], 'name_snapshot' => $l['name'], 'price_snapshot' => $l['amount'],
                    'origin' => $res['origin']["{$l['type']}:{$l['id']}"] ?? 'selected']);
            }
            return $e;
        });

        try {   // the enquiry is already saved; a mail outage must not fail the client's submission
            User::role(['Super Admin', 'Admin', 'Sales Rep'])->get()->each->notify(new NewEnquiry($enquiry));
            Mail::to($enquiry->client->email)->queue(new EnquiryConfirmation($enquiry));
        } catch (\Throwable $e) { report($e); }
        $this->reference = $enquiry->reference; $this->step = 5;
    }

    public function render()
    {
        $res = $this->resolved();
        $catIds = $this->ids($res['selected'], 'category');
        $quote = app(PricingEngine::class)->quote($this->selection($res));
        $prices = \App\Models\PriceVersion::current()->orderBy('effective_from')->get()->keyBy(fn ($p) => $p->item_type . ':' . $p->item_id);

        $pages = Page::where('is_active', true)->whereHas('categories', fn ($q) => $q->whereIn('project_categories.id', $catIds))->orderBy('id')->get();
        $featIds = DB::table('category_features')->whereIn('category_id', $catIds)->pluck('feature_id')->merge($this->ids($res['selected'], 'feature'))->merge(collect($res['recommended'])->keys()->filter(fn ($k) => str_starts_with($k, 'feature:'))->map(fn ($k) => (int) substr($k, 8)))->unique();
        $features = Feature::where('is_active', true)->whereIn('id', $featIds)->with('group')->orderBy('sort_order')->get()->groupBy(fn ($f) => $f->group->name);
        $requiredPageIds = DB::table('category_pages')->whereIn('category_id', $catIds)->where('is_required', true)->pluck('page_id')->all();

        return view('livewire.planner', [
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(), 'pages' => $pages, 'features' => $features,
            'hostingOptions' => HostingOption::where('is_active', true)->get(), 'res' => $res, 'quote' => $quote, 'prices' => $prices,
            'questions' => $this->visibleQuestions($catIds), 'requiredPageIds' => $requiredPageIds, 'learnFeature' => $this->learn ? Feature::find((int) substr($this->learn, 8)) : null,
        ]);
    }
}
