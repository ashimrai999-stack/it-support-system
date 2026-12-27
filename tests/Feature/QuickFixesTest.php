<?php

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

class QuickFixesTest extends TestCase
{
    use RefreshDatabase;


    // The CI workflow must never point the tests at the real database.
    public function test_the_ci_workflow_runs_the_tests_on_the_test_database(): void
    {
        $yaml = file_get_contents(base_path('.github/workflows/ci.yml'));

        // No database name at the job level (it would override phpunit.xml).
        $this->assertDoesNotMatchRegularExpression('/^    env:\s*\n(?:      .*\n)*?      DB_DATABASE:/m', $yaml);

        // The test step sets the test database explicitly.
        $this->assertMatchesRegularExpression(
            '/Tests \(on the separate test database\)\s*\n\s+env:\s*\n\s+DB_DATABASE: it_support_test\s*\n\s+run: php artisan test/',
            $yaml
        );
    }




    // B1: a fresh install must have the sessions table.
    public function test_the_sessions_and_password_reset_tables_exist(): void
    {
        $this->assertTrue(Schema::hasTable('sessions'));
        $this->assertTrue(Schema::hasTable('password_reset_tokens'));
        $this->assertTrue(Schema::hasColumns('sessions', [
            'id', 'user_id', 'ip_address', 'user_agent', 'payload', 'last_activity',
        ]));
    }

    // B2 and S4: .env.example is ready for a fresh MySQL install.
    public function test_the_env_example_is_ready_for_a_fresh_install(): void
    {
        $env = file_get_contents(base_path('.env.example'));

        $this->assertStringContainsString('DB_CONNECTION=mysql', $env);
        $this->assertStringNotContainsString('sqlite', strtolower($env));
        $this->assertStringContainsString('APP_NAME="IT Support and Help Desk"', $env);
        $this->assertStringNotContainsString('APP_NAME=Laravel', $env);
        $this->assertStringContainsString('APP_TIMEZONE=Asia/Kathmandu', $env);
        $this->assertMatchesRegularExpression('/^SESSION_DRIVER=(file|database)\s*$/m', $env);
    }

    // N1: nothing may come before <?php, or cookies and redirects break.
    public function test_no_php_file_has_output_before_the_php_tag(): void
    {
        $files = Finder::create()->files()
            ->in([
                base_path('app'), base_path('routes'), base_path('config'),
                base_path('database'), base_path('bootstrap'), base_path('tests'),
            ])
            ->name('*.php')
            ->notName('*.blade.php');

        $bad = [];

        foreach ($files as $file) {
            if (! str_starts_with($file->getContents(), '<?php')) {
                $bad[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $bad, 'These files do not start with <?php: '.implode(', ', $bad));
    }

    // B4: times use the Nepal time zone.
    public function test_the_app_uses_the_kathmandu_time_zone(): void
    {
        $this->assertSame('Asia/Kathmandu', config('app.timezone'));
        $this->assertSame('Asia/Kathmandu', now()->timezoneName);
        $this->assertSame('+05:45', now()->format('P'));
    }

    // B6: a list where a single word is expected is ignored, never a 500 error.
    public function test_array_filters_in_the_address_never_crash_a_page(): void
    {
        $urls = [
            '/tickets?search[]=x',
            '/tickets?status[]=open&priority[]=high&category_id[]=1&branch_id[]=1',
            '/tickets?mine[]=1&group[]=active',
            '/admin/users?search[]=x&role[]=admin&status[]=active',
            '/admin/articles?search[]=x&visibility[]=public&status[]=draft',
            '/admin/audit-logs?search[]=x&action[]=created&model[]=Ticket&user_id[]=1&from[]=a&to[]=b',
            '/admin/reports?from[]=2026-01-01&to[]=2026-02-01',
            '/help?search[]=x&category[]=y',
        ];

        $admin = $this->makeUser(Role::Admin);

        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $this->actingAs($this->makeUser(Role::Requester))->get('/tickets?search[]=x')->assertOk();
        $this->actingAs($this->makeUser(Role::Technician))->get('/tickets?search[]=x&mine[]=1')->assertOk();
    }

    public function test_a_normal_filter_still_works(): void
    {
        $requester = $this->makeUser(Role::Requester);
        $this->makeTicket($requester, ['title' => 'Printer jam']);
        $this->makeTicket($requester, ['title' => 'Wifi down']);

        $this->actingAs($this->makeUser(Role::Admin))
            ->get('/tickets?search=Printer')
            ->assertSee('Printer jam')
            ->assertDontSee('Wifi down');
    }

    // B7: the losing technician sees a friendly message, not a bare 403.
    public function test_the_losing_technician_sees_a_friendly_message(): void
    {
        $ticket = $this->makeTicket($this->makeUser(Role::Requester));
        $winner = $this->makeUser(Role::Technician);
        $loser = $this->makeUser(Role::Technician);

        $this->actingAs($winner)->post(route('tickets.claim', $ticket))
            ->assertRedirect(route('tickets.show', $ticket));

        $this->actingAs($loser)->post(route('tickets.claim', $ticket))
            ->assertRedirect(route('technician.dashboard'))
            ->assertSessionHas('error', 'Sorry, this ticket was just taken by someone else.');

        $this->assertEquals($winner->id, $ticket->fresh()->assigned_to);
    }

    public function test_only_technicians_can_claim(): void
    {
        $ticket = $this->makeTicket($this->makeUser(Role::Requester));

        $this->actingAs($this->makeUser(Role::Admin))->post(route('tickets.claim', $ticket))->assertForbidden();
        $this->actingAs($this->makeUser(Role::Requester))->post(route('tickets.claim', $ticket))->assertForbidden();
        $this->assertNull($ticket->fresh()->assigned_to);
    }
}
