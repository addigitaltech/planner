<?php

namespace Tests\Feature;

use App\Filament\Resources\RoleResource;
use App\Filament\Resources\RoleResource\Pages\EditRole;
use App\Filament\Resources\RoleResource\Pages\ListRoles;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function test_guest_is_redirected_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_inactive_user_cannot_access_the_admin_panel(): void
    {
        $user = $this->userWithPermissions(['panel.access', 'projects.manage'], isActive: false);

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_user_without_panel_access_cannot_access_the_admin_panel(): void
    {
        $user = $this->userWithPermissions(['projects.manage']);

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_user_with_only_panel_access_cannot_access_the_admin_panel(): void
    {
        $user = $this->userWithPermissions(['panel.access']);

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_active_user_with_panel_access_and_approved_management_permission_can_enter(): void
    {
        $user = $this->userWithPermissions(['panel.access', 'projects.manage']);

        $this->assertTrue($user->canAccessPanel(Filament::getPanel('admin')));
        $this->actingAs($user)->get('/admin')->assertOk();
    }

    public function test_user_without_settings_manage_cannot_mutate_user_or_role_resources_directly(): void
    {
        $user = $this->userWithPermissions(['panel.access', 'projects.manage']);
        $this->actingAs($user);

        $role = Role::create(['name' => 'Content Editor', 'guard_name' => 'web']);

        foreach ([UserResource::class, RoleResource::class] as $resource) {
            $this->assertFalse($resource::canCreate(), $resource.' must deny direct create authorization.');
            $this->assertFalse($resource::canEdit($role), $resource.' must deny direct edit authorization.');
            $this->assertFalse($resource::canDelete($role), $resource.' must deny direct delete authorization.');
            $this->assertFalse($resource::canDeleteAny(), $resource.' must deny direct bulk-delete authorization.');
        }

        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
    }

    public function test_super_admin_role_cannot_be_deleted_through_resource_authorization(): void
    {
        $user = $this->userWithPermissions(['panel.access', 'settings.manage']);
        $this->actingAs($user);

        $superAdmin = Role::create(['name' => 'Super Admin', 'guard_name' => 'web']);
        $ordinaryRole = Role::create(['name' => 'Content Editor', 'guard_name' => 'web']);

        $this->assertFalse(RoleResource::canDelete($superAdmin));
        $this->assertTrue(RoleResource::canDelete($ordinaryRole));
    }

    public function test_actual_delete_actions_deny_users_without_settings_manage_and_allow_settings_managers(): void
    {
        $unprivileged = $this->userWithPermissions(['panel.access', 'projects.manage']);
        $privileged = $this->userWithPermissions(['panel.access', 'settings.manage']);
        $subject = $this->userWithPermissions(['panel.access', 'projects.manage']);
        $role = Role::create(['name' => 'Content Editor', 'guard_name' => 'web']);

        foreach ([
            [new EditUser(), $subject],
            [new EditRole(), $role],
        ] as [$page, $record]) {
            $this->actingAs($unprivileged);
            $deniedAction = DeleteAction::make()->record($record)->livewire($page);
            $this->assertFalse($deniedAction->isAuthorized());

            $this->actingAs($privileged);
            $allowedAction = DeleteAction::make()->record($record)->livewire($page);
            $this->assertTrue($allowedAction->isAuthorized());
        }
    }

    public function test_actual_role_bulk_delete_authorization_checks_permission_and_each_record(): void
    {
        $unprivileged = $this->userWithPermissions(['panel.access', 'projects.manage']);
        $privileged = $this->userWithPermissions(['panel.access', 'settings.manage']);
        $page = new ListRoles();
        $superAdmin = Role::create(['name' => 'Super Admin', 'guard_name' => 'web']);
        $ordinaryRole = Role::create(['name' => 'Content Editor', 'guard_name' => 'web']);

        $this->actingAs($unprivileged);
        $this->assertFalse(DeleteBulkAction::make()->livewire($page)->isAuthorized());

        $this->actingAs($privileged);
        $bulkAction = DeleteBulkAction::make()->authorizeIndividualRecords()->livewire($page);
        $this->assertTrue($bulkAction->isAuthorized());
        $this->assertFalse($bulkAction->getIndividualRecordAuthorizationResponse($superAdmin)->allowed());
        $this->assertTrue($bulkAction->getIndividualRecordAuthorizationResponse($ordinaryRole)->allowed());
    }

    /** @param list<string> $permissionNames */
    private function userWithPermissions(array $permissionNames, bool $isActive = true): User
    {
        $user = User::create([
            'name' => 'Test Staff',
            'email' => uniqid('staff-', true).'@example.test',
            'password' => 'local-test-password',
            'is_active' => $isActive,
        ]);

        foreach ($permissionNames as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
            $user->givePermissionTo($permission);
        }

        return $user;
    }
}
