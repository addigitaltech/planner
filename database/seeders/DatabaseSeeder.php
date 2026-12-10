<?php
namespace Database\Seeders;

use App\Models\{Category, Dependency, Discount, Feature, FeatureCategory, HostingOption, Package, Page, PriceInternal, PriceVersion, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, Hash};
use Illuminate\Support\Str;
use Spatie\Permission\Models\{Permission, Role};

class DatabaseSeeder extends Seeder
{
    private function n(int $naira): int { return $naira * 100; } // naira -> kobo

    private function price(string $type, int $id, string $method, int $naira = 0, int $cost = 0, bool $recurring = false): void
    {
        $p = PriceVersion::create(['item_type' => $type, 'item_id' => $id, 'method' => $method, 'amount' => $this->n($naira), 'is_recurring' => $recurring, 'effective_from' => now()->subMinute()]);
        PriceInternal::create(['price_version_id' => $p->id, 'internal_cost' => $this->n($cost)]);
    }

    public function run(): void
    {
        $adminPassword = (string) env('ADMIN_PASSWORD', '');
        $adminEmail = (string) env('ADMIN_EMAIL', '');
        if ($adminPassword !== '' && strlen($adminPassword) < 16) {
            throw new \InvalidArgumentException('ADMIN_PASSWORD must contain at least 16 characters when creating the first administrator.');
        }
        if ($adminPassword !== '' && ! filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Set a valid ADMIN_EMAIL in the private environment file when creating the first administrator.');
        }

        // ---- Roles & permissions ----
        $perms = ['panel.access', 'catalogue.manage', 'pricing.manage', 'pricing.internal.view', 'enquiries.manage', 'quotations.manage', 'projects.manage', 'finance.manage', 'settings.manage'];
        foreach ($perms as $p) Permission::findOrCreate($p);
        $matrix = ['Super Admin' => $perms,
            'Admin' => ['panel.access', 'catalogue.manage', 'pricing.manage', 'pricing.internal.view', 'enquiries.manage', 'quotations.manage', 'projects.manage'],
            'Sales Rep' => ['panel.access', 'enquiries.manage', 'quotations.manage'],   // no internal pricing
            'Developer' => ['panel.access', 'projects.manage'],                        // no finance
            'Accountant' => ['panel.access', 'finance.manage', 'projects.manage']];
        foreach ($matrix as $role => $ps) Role::findOrCreate($role)->syncPermissions($ps);

        if ($adminPassword !== '') {
            $admin = User::firstOrCreate(['email' => $adminEmail], [
                'name' => (string) env('ADMIN_NAME', 'Super Admin'),
                'password' => $adminPassword,
                'is_active' => true,
            ]);
            $admin->assignRole('Super Admin');
        }

        // ---- Catalogue (sample data; editable in the admin panel) ----
        $cats = [['biz', 'Business Website', '💼', 'Establish your brand online', 120000], ['sch', 'School Website', '🎓', 'Showcase your school and connect with families', 165000],
            ['eco', 'E-commerce Website', '🛒', 'Sell products and manage orders online', 250000], ['chu', 'Church Website', '⛪', 'Connect your congregation', 140000],
            ['hos', 'Hospital Website', '🏥', 'Help patients access services', 220000], ['por', 'Portfolio Website', '🎨', 'Showcase your work', 90000],
            ['blg', 'Blog & News Website', '📰', 'Publish articles and updates', 110000], ['rea', 'Real Estate Website', '🏠', 'Showcase property listings', 200000],
            ['htl', 'Hotel Website', '🏨', 'Promote rooms and bookings', 210000], ['cwa', 'Custom Web Application', '🖥️', 'A solution built around your workflow', 0],
            ['mob', 'Mobile Application', '📱', 'Android and iOS apps', 0], ['sms', 'School Management System', '👩‍🏫', 'Manage academic and administrative operations', 0],
            ['cbt', 'CBT Examination System', '📝', 'Create and manage online exams', 300000], ['cms', 'Church Management System', '🕊️', 'Members, giving, attendance', 0],
            ['cbs', 'Custom Business Software', '⚙️', 'Bespoke software for your operations', 0]];
        $C = [];
        foreach ($cats as $i => [$slug, $name, $icon, $desc, $base]) {
            $c = Category::create(['slug' => $slug, 'name' => $name, 'icon' => $icon, 'description' => $desc, 'sort_order' => $i, 'is_active' => true]);
            $C[$slug] = $c->id; $this->price('category', $c->id, $base ? 'starting' : 'custom', $base, (int) ($base * .6));
        }

        $P = [];
        foreach ([['Home', 0], ['About Us', 15000], ['Services', 15000], ['Contact', 10000], ['FAQ', 8000], ['Gallery', 20000], ['News & Events', 25000], ['Admissions', 25000], ['Academics', 20000], ['Staff Directory', 20000], ['Shop', 0], ['Cart & Checkout', 0], ['Privacy Policy', 5000]] as [$name, $price]) {
            $pg = Page::create(['name' => $name, 'purpose' => "The {$name} page"]); $P[$name] = $pg->id;
            $this->price('page', $pg->id, $price ? 'fixed' : 'free', $price, (int) ($price * .5));
        }
        $common = ['Home', 'About Us', 'Services', 'Contact', 'FAQ', 'Gallery', 'Privacy Policy'];
        foreach ($C as $slug => $cid) {
            foreach ($common as $i => $pn) DB::table('category_pages')->insert(['category_id' => $cid, 'page_id' => $P[$pn], 'is_required' => $pn === 'Home', 'sort_order' => $i]);
        }
        foreach (['sch', 'sms'] as $s) foreach (['News & Events', 'Admissions', 'Academics', 'Staff Directory'] as $pn) DB::table('category_pages')->insert(['category_id' => $C[$s], 'page_id' => $P[$pn], 'is_required' => false, 'sort_order' => 20]);
        foreach (['Shop', 'Cart & Checkout'] as $pn) DB::table('category_pages')->insert(['category_id' => $C['eco'], 'page_id' => $P[$pn], 'is_required' => true, 'sort_order' => 30]);

        $G = []; foreach (['Education', 'Payments', 'Communication', 'Marketing & SEO', 'E-commerce', 'Administration'] as $i => $g) $G[$g] = FeatureCategory::create(['name' => $g, 'sort_order' => $i])->id;
        $feats = [
            ['adm', 'Online Admission', 'Education', '📝', 50000, 'Parents apply online and upload documents.', ['sch', 'sms']],
            ['rp', 'Student Result Portal', 'Education', '🎓', 200000, 'Students and parents check results online.', ['sch', 'sms']],
            ['sdb', 'Student Database', 'Education', '🗂️', 60000, 'Central record of every student.', ['sch', 'sms']],
            ['rc', 'Result Computation', 'Education', '🧮', 40000, 'Automatic grades and positions.', ['sch', 'sms']],
            ['cbtf', 'CBT Examination', 'Education', '🖥️', 150000, 'Computer-based tests with auto marking.', ['sch', 'sms', 'cbt']],
            ['pay', 'Payment Integration', 'Payments', '💳', 40000, 'Accept payments via Paystack, Flutterwave or Monnify.', ['sch', 'eco', 'biz', 'hos', 'htl', 'rea', 'chu']],
            ['txn', 'Transaction Management', 'Payments', '📒', 25000, 'Track and verify every payment.', []],
            ['ins', 'Installment Payment', 'Payments', '🗓️', 30000, 'Let customers pay in stages.', ['sch', 'eco']],
            ['wa', 'WhatsApp Integration', 'Communication', '💬', 0, 'Click-to-chat on every page.', null],
            ['seo', 'SEO Optimisation', 'Marketing & SEO', '🔍', 35000, 'Rank higher on Google.', null],
            ['blgf', 'Blog / News Manager', 'Communication', '📰', 30000, 'Publish posts from an admin panel.', ['sch', 'blg', 'biz', 'chu']],
            ['cart', 'Product Catalogue & Cart', 'E-commerce', '🛍️', 0, 'Products, cart and orders.', ['eco']],
        ];
        $F = [];
        foreach ($feats as $i => [$slug, $name, $grp, $icon, $price, $desc, $in]) {
            $f = Feature::create(['feature_category_id' => $G[$grp], 'slug' => $slug, 'name' => $name, 'icon' => $icon, 'short_description' => $desc, 'detailed_explanation' => $desc, 'sort_order' => $i,
                'included_functions' => ['Admin management', 'Secure access', 'Email notifications']]);
            $F[$slug] = $f->id; $this->price('feature', $f->id, $price ? 'fixed' : 'free', $price, (int) ($price * .55));
            foreach (($in === null ? array_keys($C) : $in) as $s) DB::table('category_features')->insertOrIgnore(['category_id' => $C[$s], 'feature_id' => $f->id]);
        }

        $dep = fn ($pt, $pid, $ct, $cid, $rule, $why, $rm = 'ask') => Dependency::create(['parent_type' => $pt, 'parent_id' => $pid, 'child_type' => $ct, 'child_id' => $cid, 'rule' => $rule, 'on_parent_removed' => $rm, 'reason' => $why]);
        foreach (['rp' => 'Result Portal', 'adm' => 'Online Admission'] as $k => $n) $dep('category', $C['sch'], 'feature', $F[$k], 'recommend', "Most schools choose $n");
        $dep('category', $C['sch'], 'feature', $F['sdb'], 'recommend', 'Foundation for results and admissions');
        $dep('feature', $F['rp'], 'feature', $F['sdb'], 'mandatory', 'Results are stored against student records', 'ask');
        $dep('feature', $F['rp'], 'feature', $F['rc'], 'recommend', 'Computes grades and positions automatically');
        $dep('feature', $F['cbtf'], 'feature', $F['sdb'], 'mandatory', 'Exams need student records', 'ask');
        $dep('feature', $F['pay'], 'feature', $F['txn'], 'auto_select', 'Every payment needs a transaction log', 'cascade');
        $dep('feature', $F['pay'], 'feature', $F['ins'], 'recommend', 'Installments raise completion rates');
        $dep('feature', $F['ins'], 'feature', $F['pay'], 'mandatory', 'Installments need a payment gateway', 'ask');
        $dep('category', $C['eco'], 'feature', $F['cart'], 'mandatory', 'Core of an online store', 'ask');
        $dep('feature', $F['cart'], 'feature', $F['pay'], 'recommend', 'Take payment at checkout');

        foreach ([['Domain registration (.com.ng)', 12000, true], ['Shared hosting', 35000, true], ['SSL certificate', 0, false], ['Business email', 15000, true], ['Deployment & setup', 20000, false]] as [$n, $pr, $rec]) {
            $h = HostingOption::create(['name' => $n]); $this->price('hosting', $h->id, $pr ? 'fixed' : 'free', $pr, (int) ($pr * .7), $rec);
        }

        Discount::create(['name' => 'Bundle discount (5+ items)', 'type' => 'percent', 'value' => 5, 'min_items' => 5]);
        $pkg = Package::create(['name' => 'School Essentials Bundle', 'price' => $this->n(280000)]);
        foreach (['rp', 'adm', 'sdb'] as $k) DB::table('package_items')->insert(['package_id' => $pkg->id, 'item_type' => 'feature', 'item_id' => $F[$k]]);

        $ask = fn ($cat, $label, $type, $opts = null, $req = false, $show = null) => \App\Models\Question::create(['category_id' => $cat ? $C[$cat] : null, 'label' => $label, 'type' => $type, 'options' => $opts, 'is_required' => $req, 'show_if' => $show]);
        $ask('sch', 'What type of school is it?', 'dropdown', ['Nursery', 'Primary', 'Secondary', 'Tertiary'], true);
        $rp = $ask('sch', 'Do you already have a result portal?', 'yesno');
        $ask('sch', 'Which system do you use now?', 'text', null, false, ['question_id' => $rp->id, 'equals' => 'Yes']);
        $ask('eco', 'How many products do you expect to list?', 'number', null, true);
        $ask('biz', 'How many services do you offer?', 'number');
        $ask(null, 'Upload your logo or brand guide (optional)', 'file');
        foreach (['company_name' => 'AD Digital Tech Agency', 'company_email' => 'info@addigitaltech.com.ng', 'whatsapp' => '2348012345678', 'tax_percent' => 0, 'deposit_percent' => 60, 'quote_validity_days' => 30, 'payment_gateways' => []] as $k => $v) \App\Models\Setting::put($k, $v);

        DB::table('faqs')->insert([
            ['question' => 'Is the price final?', 'answer' => config('planner.estimate_disclaimer'), 'sort_order' => 1, 'is_active' => 1],
            ['question' => 'Can I change my selections later?', 'answer' => 'Yes. Your quotation can be adjusted after a short consultation.', 'sort_order' => 2, 'is_active' => 1],
            ['question' => 'Are hosting and domain included?', 'answer' => 'They are priced separately so you only pay for what you need.', 'sort_order' => 3, 'is_active' => 1]]);
    }
}
