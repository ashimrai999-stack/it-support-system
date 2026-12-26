<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Article;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpDeskTest extends TestCase
{
    use RefreshDatabase;

    private function article(array $overrides = []): Article
    {
        return Article::create(array_merge([
            'title' => 'How to reset the printer',
            'category' => 'Printer',
            'body' => 'Turn it off and on again, then wait one minute.',
            'visibility' => 'public',
            'is_published' => true,
        ], $overrides));
    }

    private function articleForm(array $overrides = []): array
    {
        return array_merge([
            'title' => 'WiFi tips',
            'category' => 'Network',
            'body' => 'Restart the router and wait two minutes.',
            'visibility' => 'public',
            'is_published' => 1,
        ], $overrides);
    }

    // ---------- Login page and public pages ----------

    public function test_the_login_page_shows_the_help_desk_panel_with_public_articles_only(): void
    {
        Setting::put('help_phone', '9800011111');
        Setting::put('help_announcement', 'Email will be down tonight');
        $this->article(['title' => 'Public printer tip']);
        $this->article(['title' => 'Secret staff procedure', 'visibility' => 'internal']);
        $this->article(['title' => 'Hidden draft', 'is_published' => false]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('9800011111')
            ->assertSee('Email will be down tonight')
            ->assertSee('Public printer tip')
            ->assertDontSee('Secret staff procedure')
            ->assertDontSee('Hidden draft');
    }

    public function test_the_login_page_still_works_with_no_help_desk_data(): void
    {
        $this->get('/login')->assertOk()->assertSee('No help articles yet.');
    }

    public function test_guests_can_read_public_articles_only(): void
    {
        $public = $this->article();
        $internal = $this->article(['title' => 'Staff only tip', 'visibility' => 'internal']);

        $this->get(route('help.show', $public))->assertOk()->assertSee('How to reset the printer');
        $this->get(route('help.show', $internal))->assertRedirect(route('login'));

        $this->get(route('help.index'))
            ->assertOk()
            ->assertSee('How to reset the printer')
            ->assertDontSee('Staff only tip');
    }

    public function test_logged_in_users_can_read_internal_articles(): void
    {
        $this->article();
        $internal = $this->article(['title' => 'Staff only tip', 'visibility' => 'internal']);

        $this->actingAs($this->makeUser(Role::Requester))
            ->get(route('help.index'))
            ->assertOk()
            ->assertSee('How to reset the printer')
            ->assertSee('Staff only tip');

        $this->get(route('help.show', $internal))->assertOk()->assertSee('Staff only tip');
    }

    public function test_unpublished_drafts_are_visible_to_the_admin_only(): void
    {
        $draft = $this->article(['title' => 'Draft idea', 'is_published' => false]);

        $this->get(route('help.show', $draft))->assertNotFound();
        $this->actingAs($this->makeUser(Role::Requester))->get(route('help.show', $draft))->assertNotFound();
        $this->actingAs($this->makeUser(Role::Technician))->get(route('help.show', $draft))->assertNotFound();
        $this->actingAs($this->makeUser(Role::Admin))->get(route('help.show', $draft))->assertOk();
    }

    public function test_the_help_search_narrows_the_list(): void
    {
        $this->article(['title' => 'Printer jam fix']);
        $this->article(['title' => 'VPN setup guide', 'category' => 'Network', 'body' => 'Install the client first.']);

        $this->get(route('help.index', ['search' => 'VPN']))
            ->assertSee('VPN setup guide')
            ->assertDontSee('Printer jam fix');

        $this->get(route('help.index', ['category' => 'Printer']))
            ->assertSee('Printer jam fix')
            ->assertDontSee('VPN setup guide');
    }

    public function test_article_text_is_escaped(): void
    {
        $article = $this->article(['body' => '<script>alert(1)</script>']);

        $this->get(route('help.show', $article))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    // ---------- Admin: knowledge base ----------

    public function test_only_an_admin_can_manage_the_knowledge_base(): void
    {
        $article = $this->article();

        $this->get(route('admin.articles.index'))->assertRedirect(route('login'));

        foreach ([Role::Technician, Role::Requester] as $role) {
            $this->actingAs($this->makeUser($role));
            $this->get(route('admin.articles.index'))->assertForbidden();
            $this->get(route('admin.articles.create'))->assertForbidden();
            $this->post(route('admin.articles.store'), $this->articleForm())->assertForbidden();
            $this->delete(route('admin.articles.destroy', $article))->assertForbidden();
            $this->get(route('admin.help-settings.edit'))->assertForbidden();
        }

        $this->assertSame(1, Article::count());
    }

    public function test_an_admin_can_create_edit_and_delete_an_article(): void
    {
        $admin = $this->makeUser(Role::Admin);

        $this->actingAs($admin)
            ->post(route('admin.articles.store'), $this->articleForm())
            ->assertRedirect(route('admin.articles.index'));

        $article = Article::firstOrFail();
        $this->assertSame('public', $article->visibility);
        $this->assertTrue($article->is_published);
        $this->assertEquals($admin->id, $article->created_by);

        // An unticked "published" checkbox means draft.
        $this->put(route('admin.articles.update', $article), $this->articleForm([
            'title' => 'WiFi tips (new)',
            'visibility' => 'internal',
            'is_published' => null,
        ]))->assertRedirect(route('admin.articles.index'));

        $article->refresh();
        $this->assertSame('WiFi tips (new)', $article->title);
        $this->assertSame('internal', $article->visibility);
        $this->assertFalse($article->is_published);

        $this->delete(route('admin.articles.destroy', $article))->assertSessionHas('success');
        $this->assertSame(0, Article::count());
    }

    public function test_the_article_form_is_validated(): void
    {
        $this->actingAs($this->makeUser(Role::Admin));

        $this->post(route('admin.articles.store'), [])
            ->assertSessionHasErrors(['title', 'body', 'visibility']);

        $this->post(route('admin.articles.store'), $this->articleForm(['visibility' => 'everyone']))
            ->assertSessionHasErrors('visibility');

        $this->post(route('admin.articles.store'), $this->articleForm(['body' => 'short']))
            ->assertSessionHasErrors('body');

        $this->assertSame(0, Article::count());
    }

    public function test_article_changes_are_written_to_the_audit_log(): void
    {
        $admin = $this->makeUser(Role::Admin);

        $this->actingAs($admin)->post(route('admin.articles.store'), $this->articleForm());

        $article = Article::firstOrFail();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'created',
            'auditable_type' => Article::class,
            'auditable_id' => $article->id,
            'user_id' => $admin->id,
            'description' => 'Article WiFi tips created',
        ]);
    }

    // ---------- Admin: contact details ----------

    public function test_an_admin_can_save_the_contact_details(): void
    {
        $this->actingAs($this->makeUser(Role::Admin))
            ->put(route('admin.help-settings.update'), [
                'help_phone' => '+977 21-123456, 9800000000',
                'help_email' => 'helpdesk@company.com',
                'help_hours' => 'Sun - Fri, 10 AM - 5 PM',
                'help_location' => 'Head Office',
                'help_announcement' => 'Printer maintenance on Friday',
            ])->assertRedirect(route('admin.help-settings.edit'));

        $details = Setting::helpDesk();
        $this->assertSame('+977 21-123456, 9800000000', $details['help_phone']);
        $this->assertSame('helpdesk@company.com', $details['help_email']);
        $this->assertSame('Printer maintenance on Friday', $details['help_announcement']);
    }

    public function test_the_contact_details_are_validated(): void
    {
        $this->actingAs($this->makeUser(Role::Admin))
            ->put(route('admin.help-settings.update'), [
                'help_phone' => 'call me please',
                'help_email' => 'not-an-email',
                'help_announcement' => str_repeat('a', 301),
            ])->assertSessionHasErrors(['help_phone', 'help_email', 'help_announcement']);
    }

    public function test_clearing_a_field_hides_it_on_the_login_page(): void
    {
        Setting::put('help_phone', '9800011111');

        $this->actingAs($this->makeUser(Role::Admin))
            ->put(route('admin.help-settings.update'), ['help_phone' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull(Setting::helpDesk()['help_phone']);
    }
}
