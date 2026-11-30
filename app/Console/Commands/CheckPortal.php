<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\StaffScheduleService;
use Illuminate\Console\Command;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// Checks that a role can log in and see its pages. If not, it shows the exact error and where it is.
class CheckPortal extends Command
{
    protected $signature = 'portal:check {role=groomer : vet, groomer, frontdesk, admin or client} {--create : create a test account for the role when there is none}';

    protected $description = 'Check that a role can log in and see its interface';

    private const VIEWS = [
        'groomer' => ['layouts.staff-portal', 'groomer.dashboard', 'schedule.staff', 'schedule._line_actions', 'settings'],
        'vet' => ['layouts.staff-portal', 'vet.dashboard', 'schedule.staff', 'schedule._line_actions', 'vet.ehr', 'settings'],
        'frontdesk' => ['layouts.frontdesk-portal', 'frontdesk.schedule', 'settings'],
        'admin' => ['layouts.admin-portal', 'admin.billing', 'settings'],
        'client' => ['layouts.client-portal', 'client.pet_profile', 'settings'],
    ];

    private const ROUTES = [
        'groomer' => ['groomer.dashboard', 'groomer.schedule', 'groomer.schedule.service.done', 'groomer.schedule.noshow', 'settings'],
        'vet' => ['vet.dashboard', 'vet.schedule', 'vet.ehr', 'vet.schedule.service.done', 'vet.schedule.noshow', 'settings'],
        'frontdesk' => ['frontdesk.dashboard', 'frontdesk.schedule', 'frontdesk.schedule.noshow', 'settings'],
        'admin' => ['admin.dashboard', 'admin.billing', 'settings'],
        'client' => ['client.dashboard', 'client.notifications', 'settings'],
    ];

    public function handle(): int
    {
        $role = $this->argument('role');

        if (!isset(self::VIEWS[$role])) {
            $this->error('The role must be one of: vet, groomer, frontdesk, admin, client.');

            return self::FAILURE;
        }

        $ok = true;

        // ---- 1. Accounts ----
        $this->info("1. {$role} accounts");
        $users = User::where('role', $role)->get();

        if ($users->isEmpty()) {
            if ($this->option('create')) {
                try {
                    $created = $this->createTestUser($role);
                    $users = collect([$created]);
                    $this->line("   Created a test account: {$created->email} / password123");
                } catch (\Throwable $e) {
                    $this->error('   Could not create the account: ' . $e->getMessage());

                    return self::FAILURE;
                }
            } else {
                $this->error("   There is no account with the role \"{$role}\".");
                $this->line("   Create one in Admin > User Management, or run: php artisan portal:check {$role} --create");

                return self::FAILURE;
            }
        }

        $this->table(
            ['ID', 'Email', 'Role', 'Active', 'Email verified'],
            $users->map(fn ($u) => [$u->id, $u->email, $u->role, $u->is_active ? 'yes' : 'NO', $u->email_verified_at ? 'yes' : 'no'])->all()
        );

        if ($users->every(fn ($u) => !$u->is_active)) {
            $this->error('   Every account of this role is deactivated, so nobody can log in. Activate one in User Management.');
            $ok = false;
        }

        // ---- 2. Routes ----
        $this->info('2. Routes');
        foreach (self::ROUTES[$role] as $name) {
            if (Route::has($name)) {
                $this->line("   ✔ {$name}");
            } else {
                $this->error("   ✖ the route \"{$name}\" does not exist (routes/web.php is missing a line)");
                $ok = false;
            }
        }
        $this->line('   After logging in, the system sends a ' . $role . ' to: ' . (Route::has($role . '.dashboard') ? route($role . '.dashboard') : '(no dashboard route)'));

        // ---- 3. View files ----
        $this->info('3. View files');
        foreach (self::VIEWS[$role] as $view) {
            if (view()->exists($view)) {
                $this->line("   ✔ {$view}");
            } else {
                $this->error("   ✖ the view \"{$view}\" is missing: resources/views/" . str_replace('.', '/', $view) . '.blade.php');
                $ok = false;
            }
        }

        // ---- 4. Open the pages as this user ----
        if (in_array($role, ['groomer', 'vet'], true)) {
            $this->info('4. Opening the pages as ' . $users->first()->email);

            $user = $users->first(fn ($u) => $u->is_active) ?? $users->first();
            Auth::login($user);
            $staff = app(StaffScheduleService::class);

            $targets = $role === 'groomer'
                ? [
                    ['dashboard', 'Quick links', fn () => app(\App\Http\Controllers\Groomer\DashboardController::class)->index($staff)],
                    ['schedule', 'My Schedule', fn () => app(\App\Http\Controllers\Groomer\ScheduleController::class)->index(Request::create('/groomer/schedule', 'GET'), $staff)],
                ]
                : [
                    ['dashboard', 'Welcome, Dr.', fn () => app(\App\Http\Controllers\Vet\DashboardController::class)->index($staff)],
                    ['schedule', 'My Schedule', fn () => app(\App\Http\Controllers\Vet\ScheduleController::class)->index(Request::create('/vet/schedule', 'GET'), $staff)],
                ];

            foreach ($targets as [$label, $marker, $open]) {
                try {
                    $result = $open();

                    if ($result instanceof RedirectResponse) {
                        $this->warn("   ! the {$label} controller only redirects to " . $result->getTargetUrl() . ' (it is an old version of the file)');
                        $ok = false;

                        continue;
                    }

                    $html = $result->render();

                    if (!str_contains($html, $marker)) {
                        $this->warn("   ! the {$label} page opens, but it is not the new design (an old view file?)");
                        $ok = false;
                    } else {
                        $this->line("   ✔ the {$label} page opens without errors");
                    }
                } catch (\Throwable $e) {
                    $ok = false;
                    $this->error("   ✖ the {$label} page fails: " . $e->getMessage());
                    $this->line('     in ' . str_replace(base_path() . DIRECTORY_SEPARATOR, '', $e->getFile()) . ' on line ' . $e->getLine());
                }
            }
        }

        $this->newLine();

        if ($ok) {
            $this->info("Everything for the {$role} portal is in place.");
            $this->line('If the browser still shows nothing: clear it with php artisan optimize:clear, log in again, and look for the ☰ button at the top left (the menu can be hidden).');

            return self::SUCCESS;
        }

        $this->error('Something is wrong (see the ✖ and ! lines above). Send me those lines and I will fix it.');

        return self::FAILURE;
    }

    private function createTestUser(string $role): User
    {
        $data = [
            'first_name' => ucfirst($role),
            'last_name' => 'Test',
            'email' => $role . '@furrhouse.com',
            'password' => Hash::make('password123'),
            'role' => $role,
            'contact_number' => '09170000000',
            'is_active' => true,
            'email_verified_at' => now(),
        ];

        return User::forceCreate(array_intersect_key($data, array_flip(Schema::getColumnListing('users'))));
    }
}