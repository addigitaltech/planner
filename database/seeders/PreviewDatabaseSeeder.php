<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Dependency;
use App\Models\Feature;
use App\Models\FeatureCategory;
use App\Models\HostingOption;
use App\Models\Page;
use App\Models\PriceInternal;
use App\Models\PriceVersion;
use App\Models\Question;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Idempotent test data for the isolated Render/Neon preview only.
 *
 * Required private environment variables:
 *   PREVIEW_SEEDING_ENABLED=true
 *   PREVIEW_ADMIN_EMAIL=... and PREVIEW_ADMIN_PASSWORD=... (minimum 16 characters)
 * Optional: PREVIEW_ADMIN_NAME=Preview Administrator
 * For multiple admins, set PREVIEW_ADMIN_USERS_JSON to a JSON array of name/email/password objects.
 *
 * Explicit invocation (APP_ENV=production requires --force):
 *   php artisan db:seed --class='Database\\Seeders\\PreviewDatabaseSeeder' --force
 *
 * This seeder never creates clients, enquiries, quotations, projects, or payments.
 */
class PreviewDatabaseSeeder extends Seeder
{
    /** @var array<string, int> */
    private array $categoryIds = [];

    /** @var array<string, int> */
    private array $pageIds = [];

    /** @var array<string, int> */
    private array $groupIds = [];

    /** @var array<string, int> */
    private array $featureIds = [];

    public function run(): void
    {
        $this->assertPreviewDatabase();
        $admins = $this->adminCredentials();

        DB::transaction(function () use ($admins): void {
            $this->assertPaymentsRemainDisabled();
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $superAdmin = $this->seedRoles();
            foreach ($admins as $admin) {
                $this->seedAdmin($admin, $superAdmin);
            }
            $this->seedCatalogue();
            $this->seedSettings();

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });

        $this->command?->info('Preview administrator account(s), roles, and baseline catalogue are ready. No test enquiries or projects were created.');
    }

    private function assertPreviewDatabase(): void
    {
        if (! filter_var($this->environmentValue('PREVIEW_SEEDING_ENABLED'), FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException('Preview seeding is disabled. Set PREVIEW_SEEDING_ENABLED=true in the private preview environment.');
        }

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql') {
            throw new RuntimeException('Preview seeding only supports the isolated Neon PostgreSQL database. No seed data was written.');
        }

        $host = $connection->getConfig('host');
        if (! is_string($host) || $host === '') {
            $url = $connection->getConfig('url') ?: $this->environmentValue('DB_URL');
            $host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;
        }
        if (! is_string($host) || ! str_ends_with(strtolower($host), '.neon.tech')) {
            throw new RuntimeException('Preview seeding refused: the configured PostgreSQL host is not a Neon endpoint. No seed data was written.');
        }

        try {
            $database = $connection->selectOne('select current_database() as database_name');
        } catch (Throwable) {
            throw new RuntimeException('Preview seeding refused: the database target could not be verified. No seed data was written.');
        }

        if (($database->database_name ?? null) !== 'planner_preview') {
            throw new RuntimeException('Preview seeding is restricted to the planner_preview database. No seed data was written.');
        }

        foreach ([
            'migrations', 'users', 'permissions', 'roles', 'model_has_permissions', 'model_has_roles', 'role_has_permissions',
            'project_categories', 'feature_categories', 'features', 'website_pages', 'category_pages', 'category_features',
            'feature_dependencies', 'questions', 'hosting_options', 'faqs', 'price_versions', 'price_internal', 'system_settings',
        ] as $table) {
            if (! $connection->getSchemaBuilder()->hasTable($table)) {
                throw new RuntimeException('Preview seeding refused: the database schema is incomplete. Run reviewed migrations first.');
            }
        }
    }

    /** @return list<array{name: string, email: string, password: string}> */
    private function adminCredentials(): array
    {
        $json = trim($this->environmentValue('PREVIEW_ADMIN_USERS_JSON'));
        if ($json !== '') {
            try {
                $admins = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw new InvalidArgumentException('PREVIEW_ADMIN_USERS_JSON must be valid JSON. No seed data was written.');
            }
            if (! is_array($admins) || ! array_is_list($admins) || $admins === []) {
                throw new InvalidArgumentException('PREVIEW_ADMIN_USERS_JSON must be a non-empty JSON list. No seed data was written.');
            }
        } else {
            $admins = [[
                'name' => $this->environmentValue('PREVIEW_ADMIN_NAME', 'Preview Administrator'),
                'email' => $this->environmentValue('PREVIEW_ADMIN_EMAIL'),
                'password' => $this->environmentValue('PREVIEW_ADMIN_PASSWORD'),
            ]];
        }

        $validated = [];
        $seenEmails = [];
        foreach ($admins as $admin) {
            if (! is_array($admin)) {
                throw new InvalidArgumentException('Each preview admin must contain a name, email, and password. No seed data was written.');
            }

            $email = strtolower(trim((string) ($admin['email'] ?? '')));
            $password = (string) ($admin['password'] ?? '');
            $name = trim((string) ($admin['name'] ?? 'Preview Administrator'));

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Every preview admin must have a valid email address. No seed data was written.');
            }
            if (strlen($password) < 16) {
                throw new InvalidArgumentException('Every preview admin password must contain at least 16 characters. No seed data was written.');
            }
            if ($name === '') {
                throw new InvalidArgumentException('Every preview admin must have a non-empty name. No seed data was written.');
            }
            if (isset($seenEmails[$email])) {
                throw new InvalidArgumentException('Preview admin email addresses must be unique. No seed data was written.');
            }

            $seenEmails[$email] = true;
            $validated[] = ['name' => $name, 'email' => $email, 'password' => $password];
        }

        return $validated;
    }

    private function environmentValue(string $key, string $default = ''): string
    {
        $value = getenv($key);
        if ($value !== false) {
            return (string) $value;
        }

        return (string) ($_ENV[$key] ?? $_SERVER[$key] ?? $default);
    }

    private function assertPaymentsRemainDisabled(): void
    {
        $setting = Setting::query()->whereKey('payment_gateways')->first();
        if ($setting && ! empty($setting->value['v'] ?? [])) {
            throw new RuntimeException('Preview seeding refused because payment gateways are already configured. Disable them manually before proceeding.');
        }
    }

    private function seedRoles(): Role
    {
        $matrix = [
            'Super Admin' => ['panel.access', 'catalogue.manage', 'pricing.manage', 'pricing.internal.view', 'enquiries.manage', 'quotations.manage', 'projects.manage', 'finance.manage', 'settings.manage'],
            'Admin' => ['panel.access', 'catalogue.manage', 'pricing.manage', 'pricing.internal.view', 'enquiries.manage', 'quotations.manage', 'projects.manage'],
            'Sales Rep' => ['panel.access', 'enquiries.manage', 'quotations.manage'],
            'Developer' => ['panel.access', 'projects.manage'],
            'Accountant' => ['panel.access', 'finance.manage', 'projects.manage'],
        ];
        $guard = (string) config('auth.defaults.guard', 'web');
        $permissions = [];

        foreach (array_unique(array_merge(...array_values($matrix))) as $permissionName) {
            $permissions[$permissionName] = Permission::findOrCreate($permissionName, $guard);
        }

        foreach ($matrix as $roleName => $permissionNames) {
            $role = Role::findOrCreate($roleName, $guard);
            foreach ($permissionNames as $permissionName) {
                if (! $role->hasPermissionTo($permissions[$permissionName])) {
                    $role->givePermissionTo($permissions[$permissionName]);
                }
            }
        }

        return Role::findOrCreate('Super Admin', $guard);
    }

    /** @param array{name: string, email: string, password: string} $credentials */
    private function seedAdmin(array $credentials, Role $role): void
    {
        $email = $credentials['email'];
        $user = User::query()->where('email', $email)->first();

        if ($user) {
            if (! $user->hasRole($role) || ! $user->is_active) {
                throw new RuntimeException('The configured preview admin email belongs to an existing non-admin or inactive account. Review it manually; the account was not changed.');
            }

            // Existing admin name and password are deliberately left unchanged on reruns.
            return;
        }

        $user = User::create([
            'name' => $credentials['name'],
            'email' => $email,
            'password' => Hash::make($credentials['password']),
            'is_active' => true,
        ]);
        $user->assignRole($role);
    }

    private function seedCatalogue(): void
    {
        $categories = [
            ['slug' => 'preview-business-website', 'name' => 'Business Website', 'icon' => 'briefcase', 'description' => 'A clear, professional home for a business online.', 'price' => 120000],
            ['slug' => 'preview-school-website', 'name' => 'School Website', 'icon' => 'academic-cap', 'description' => 'Share school information and help families find key services.', 'price' => 165000],
            ['slug' => 'preview-ecommerce-website', 'name' => 'E-commerce Website', 'icon' => 'shopping-cart', 'description' => 'Showcase products and test a basic online-store estimate.', 'price' => 250000],
        ];

        foreach ($categories as $sort => $data) {
            $category = Category::withTrashed()->where('slug', $data['slug'])->first();
            if (! $category) {
                $category = Category::create([
                    'slug' => $data['slug'],
                    'name' => $data['name'],
                    'icon' => $data['icon'],
                    'description' => $data['description'],
                    'sort_order' => $sort,
                    'is_active' => true,
                ]);
            } elseif ($category->trashed()) {
                $category->restore();
            }

            $this->categoryIds[$data['slug']] = (int) $category->id;
            $this->seedPrice('category', (int) $category->id, 'starting', $data['price'], (int) round($data['price'] * 0.6));
        }

        $pages = [
            ['name' => 'Home', 'purpose' => 'Introduce the organization and guide visitors to key information.', 'price' => 0],
            ['name' => 'About Us', 'purpose' => 'Explain the organization, its people, and its story.', 'price' => 15000],
            ['name' => 'Contact', 'purpose' => 'Show contact details and provide a simple enquiry form.', 'price' => 10000],
            ['name' => 'Admissions', 'purpose' => 'Explain admissions and provide application information.', 'price' => 25000],
            ['name' => 'Shop', 'purpose' => 'Present products in a simple online catalogue.', 'price' => 20000],
            ['name' => 'Cart & Checkout', 'purpose' => 'Let customers review a sample order and checkout flow.', 'price' => 25000],
        ];

        foreach ($pages as $data) {
            $page = Page::query()->where('name', $data['name'])->first();
            if (! $page) {
                $page = Page::create([
                    'name' => $data['name'],
                    'purpose' => $data['purpose'],
                    'is_active' => true,
                ]);
            }
            $this->pageIds[$data['name']] = (int) $page->id;
            $this->seedPrice('page', (int) $page->id, $data['price'] === 0 ? 'free' : 'fixed', $data['price'], (int) round($data['price'] * 0.5));
        }

        $pageAssociations = [
            'preview-business-website' => ['Home', 'About Us', 'Contact'],
            'preview-school-website' => ['Home', 'About Us', 'Contact', 'Admissions'],
            'preview-ecommerce-website' => ['Home', 'About Us', 'Contact', 'Shop', 'Cart & Checkout'],
        ];
        foreach ($pageAssociations as $slug => $pageNames) {
            foreach ($pageNames as $sort => $pageName) {
                DB::table('category_pages')->insertOrIgnore([
                    'category_id' => $this->categoryIds[$slug],
                    'page_id' => $this->pageIds[$pageName],
                    'is_required' => $pageName === 'Home' || ($slug === 'preview-ecommerce-website' && $pageName === 'Cart & Checkout'),
                    'sort_order' => $sort,
                ]);
            }
        }

        foreach (['Core', 'Growth', 'Education', 'E-commerce', 'Payments'] as $sort => $name) {
            $group = FeatureCategory::query()->firstOrCreate(['name' => $name], ['sort_order' => $sort]);
            $this->groupIds[$name] = (int) $group->id;
        }

        $features = [
            ['slug' => 'preview-contact-form', 'name' => 'Contact Form', 'group' => 'Core', 'description' => 'Let visitors send enquiries from the website.', 'price' => 20000, 'categories' => ['preview-business-website', 'preview-school-website', 'preview-ecommerce-website']],
            ['slug' => 'preview-search-optimisation', 'name' => 'Search Optimisation', 'group' => 'Growth', 'description' => 'Set up page metadata and technical search basics.', 'price' => 35000, 'categories' => ['preview-business-website', 'preview-school-website', 'preview-ecommerce-website']],
            ['slug' => 'preview-online-admission', 'name' => 'Online Admission', 'group' => 'Education', 'description' => 'Collect and review admission enquiries online.', 'price' => 50000, 'categories' => ['preview-school-website']],
            ['slug' => 'preview-result-portal', 'name' => 'Student Result Portal', 'group' => 'Education', 'description' => 'Provide a secure place for students and families to view results.', 'price' => 75000, 'categories' => ['preview-school-website']],
            ['slug' => 'preview-product-catalogue', 'name' => 'Product Catalogue & Cart', 'group' => 'E-commerce', 'description' => 'Show product listings and a test cart flow.', 'price' => 65000, 'categories' => ['preview-ecommerce-website']],
            ['slug' => 'preview-payment-integration', 'name' => 'Payment Integration', 'group' => 'Payments', 'description' => 'Estimate the work for a payment integration; no gateway is enabled by this seed.', 'price' => 40000, 'categories' => ['preview-ecommerce-website']],
            ['slug' => 'preview-transaction-management', 'name' => 'Transaction Management', 'group' => 'Payments', 'description' => 'Track and review payment transactions.', 'price' => 25000, 'categories' => ['preview-ecommerce-website']],
        ];

        foreach ($features as $sort => $data) {
            $feature = Feature::withTrashed()->where('slug', $data['slug'])->first();
            if (! $feature) {
                $feature = Feature::create([
                    'feature_category_id' => $this->groupIds[$data['group']],
                    'slug' => $data['slug'],
                    'name' => $data['name'],
                    'short_description' => $data['description'],
                    'detailed_explanation' => $data['description'],
                    'included_functions' => ['Preview-ready configuration', 'Responsive interface'],
                    'sort_order' => $sort,
                    'is_active' => true,
                ]);
            } elseif ($feature->trashed()) {
                $feature->restore();
            }

            $this->featureIds[$data['slug']] = (int) $feature->id;
            $this->seedPrice('feature', (int) $feature->id, 'fixed', $data['price'], (int) round($data['price'] * 0.55));

            foreach ($data['categories'] as $categorySlug) {
                DB::table('category_features')->insertOrIgnore([
                    'category_id' => $this->categoryIds[$categorySlug],
                    'feature_id' => $feature->id,
                ]);
            }
        }

        $this->seedDependency('preview-school-website', 'preview-online-admission', 'recommend', 'Online admission is a common school website feature.');
        $this->seedDependency('preview-school-website', 'preview-result-portal', 'recommend', 'A result portal can help families access academic results.');
        $this->seedDependency('preview-ecommerce-website', 'preview-product-catalogue', 'mandatory', 'An online store needs its product catalogue and cart.');
        $this->seedDependency('preview-payment-integration', 'preview-transaction-management', 'auto_select', 'Payments need a transaction record.', 'cascade');

        foreach ([
            ['name' => 'Domain registration (.com.ng)', 'description' => 'Annual domain registration, subject to availability.', 'price' => 12000],
            ['name' => 'Shared hosting', 'description' => 'Annual shared hosting for a standard website.', 'price' => 35000],
        ] as $data) {
            $option = HostingOption::query()->firstOrCreate(['name' => $data['name']], [
                'description' => $data['description'],
                'is_active' => true,
            ]);
            $this->seedPrice('hosting', (int) $option->id, 'fixed', $data['price'], (int) round($data['price'] * 0.7), true);
        }

        $this->seedQuestion(null, 'Do you already have a domain name?', 'yesno', null, false);
        $this->seedQuestion($this->categoryIds['preview-school-website'], 'What type of school is it?', 'dropdown', ['Nursery', 'Primary', 'Secondary', 'Tertiary'], true);
        $this->seedQuestion($this->categoryIds['preview-ecommerce-website'], 'How many products do you expect to list?', 'number', null, true);

        foreach ([
            ['question' => 'Is the price final?', 'answer' => config('planner.estimate_disclaimer'), 'sort_order' => 1],
            ['question' => 'Can I change my selections later?', 'answer' => 'Yes. Requirements can be reviewed before a formal quotation is issued.', 'sort_order' => 2],
        ] as $faq) {
            if (! DB::table('faqs')->where('question', $faq['question'])->exists()) {
                DB::table('faqs')->insert($faq + ['is_active' => true]);
            }
        }
    }

    private function seedPrice(string $type, int $id, string $method, int $naira, int $costNaira, bool $recurring = false): void
    {
        $price = PriceVersion::current()
            ->where('item_type', $type)
            ->where('item_id', $id)
            ->orderByDesc('effective_from')
            ->first();

        if (! $price) {
            $price = PriceVersion::create([
                'item_type' => $type,
                'item_id' => $id,
                'method' => $method,
                'amount' => $naira * 100,
                'is_recurring' => $recurring,
                'currency' => 'NGN',
                'effective_from' => now()->subMinute(),
            ]);
        }

        PriceInternal::query()->firstOrCreate(
            ['price_version_id' => $price->id],
            ['internal_cost' => $costNaira * 100],
        );
    }

    private function seedDependency(string $parentCategorySlug, string $childFeatureSlug, string $rule, string $reason, string $onRemoved = 'ask'): void
    {
        $parentType = str_starts_with($parentCategorySlug, 'preview-') && isset($this->categoryIds[$parentCategorySlug]) ? 'category' : 'feature';
        $parentId = $parentType === 'category'
            ? $this->categoryIds[$parentCategorySlug]
            : $this->featureIds[$parentCategorySlug];
        $childId = $this->featureIds[$childFeatureSlug];

        Dependency::query()->firstOrCreate(
            [
                'parent_type' => $parentType,
                'parent_id' => $parentId,
                'child_type' => 'feature',
                'child_id' => $childId,
            ],
            [
                'rule' => $rule,
                'on_parent_removed' => $onRemoved,
                'reason' => $reason,
                'is_active' => true,
            ],
        );
    }

    private function seedQuestion(?int $categoryId, string $label, string $type, ?array $options, bool $required): void
    {
        $query = Question::query()->where('label', $label);
        $categoryId === null ? $query->whereNull('category_id') : $query->where('category_id', $categoryId);
        if (! $query->exists()) {
            Question::create([
                'category_id' => $categoryId,
                'label' => $label,
                'type' => $type,
                'options' => $options,
                'is_required' => $required,
                'sort_order' => 0,
            ]);
        }
    }

    private function seedSettings(): void
    {
        foreach ([
            'company_name' => 'AD Smart Project Planner Preview',
            'company_email' => 'preview@example.invalid',
            'tax_percent' => 0,
            'deposit_percent' => 60,
            'quote_validity_days' => 30,
            'payment_gateways' => [],
        ] as $key => $value) {
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => ['v' => $value], 'updated_at' => now()],
            );
        }

        cache()->forget('settings.all');
    }
}
