<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\HelpArticle;
use App\Models\HelpDeskSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpDeskTest extends TestCase
{
    use RefreshDatabase;

    private function article(array $attributes = []): HelpArticle
    {
        return HelpArticle::create(array_merge([
            'title' => 'Fix a printer jam',
            'category' => 'Printer',
            'body' => 'Open the tray and remove the paper slowly.',
            'is_published' => true,
            'is_public' => true,
        ], $attributes));
    }

    public function test_the_login_page_shows_contact_details_and_only_public_articles(): void
    {
        HelpDeskSetting::current()->update(['phone' => '9800000000', 'email' => 'help@test.com']);

        $this->article();
        $this->article(['title' => 'Internal VPN steps', 'is_public' => false]);
        $this->article(['title' => 'Draft article', 'is_published' => false]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('9800000000')
            ->assertSee('help@test.com')
            ->assertSee('Fix a printer jam')
            ->assertDontSee('Internal VPN steps')
            ->assertDontSee('Draft article');
    }

    public function test_guests_can_read_only_public_published_articles(): void
    {
        $public = $this->article();
        $internal = $this->article(['title' => 'Internal VPN steps', 'is_public' => false]);
        $draft = $this->article(['title' => 'Draft article', 'is_published' => false]);

        $this->get(route('help.show', $public))->assertOk()->assertSee('Fix a printer jam');
        $this->get(route('help.show', $internal))->assertNotFound();
        $this->get(route('help.show', $draft))->assertNotFound();
        $this->get(route('help.index'))->assertRedirect(route('login'));
    }

    public function test_signed_in_users_can_read_internal_articles_but_never_drafts(): void
    {
        $internal = $this->article(['title' => 'Internal VPN steps', 'is_public' => false]);
        $draft = $this->article(['title' => 'Draft article', 'is_published' => false]);

        foreach ([Role::Admin, Role::Technician, Role::Requester] as $role) {
            $this->actingAs($this->makeUser($role));

            $this->get(route('help.index'))->assertOk()->assertSee('Internal VPN steps')->assertDontSee('Draft article');
            $this->get(route('help.show', $internal))->assertOk();
            $this->get(route('help.show', $draft))->assertNotFound();
        }
    }

    public function test_the_knowledge_base_search_works(): void
    {
        $this->article();
        $this->article(['title' => 'Reset your email password', 'category' => 'Email', 'body' => 'Ask the help desk.']);

        $this->actingAs($this->makeUser(Role::Requester))
            ->get(route('help.index', ['q' => 'printer']))
            ->assertSee('Fix a printer jam')
            ->assertDontSee('Reset your email password');
    }

    public function test_only_admins_can_manage_articles_and_contact_details(): void
    {
        $article = $this->article();

        foreach ([Role::Technician, Role::Requester] as $role) {
            $this->actingAs($this->makeUser($role));

            $this->get(route('admin.help-articles.index'))->assertForbidden();
            $this->get(route('admin.help-articles.create'))->assertForbidden();
            $this->post(route('admin.help-articles.store'), [])->assertForbidden();
            $this->delete(route('admin.help-articles.destroy', $article))->assertForbidden();
            $this->get(route('admin.help-settings.edit'))->assertForbidden();
        }

        $this->assertSame(1, HelpArticle::count());
    }

    public function test_an_admin_can_add_edit_and_delete_an_article(): void
    {
        $this->actingAs($this->makeUser(Role::Admin));

        $this->post(route('admin.help-articles.store'), [
            'title' => 'Connect to the office WiFi',
            'category' => 'Network',
            'body' => 'Choose the office network and enter the key from the notice board.',
            'is_published' => 1,
            'is_public' => 0,
        ])->assertRedirect(route('admin.help-articles.index'));

        $article = HelpArticle::firstOrFail();
        $this->assertTrue($article->is_published);
        $this->assertFalse($article->is_public);

        $this->put(route('admin.help-articles.update', $article), [
            'title' => 'Connect to the office WiFi',
            'category' => 'Network',
            'body' => 'Choose the office network and enter the key from the notice board.',
            'is_published' => 1,
            'is_public' => 1,
        ])->assertRedirect(route('admin.help-articles.index'));

        $this->assertTrue($article->fresh()->is_public);

        $this->delete(route('admin.help-articles.destroy', $article))
            ->assertRedirect(route('admin.help-articles.index'));
        $this->assertSame(0, HelpArticle::count());
    }

    public function test_the_article_form_is_validated(): void
    {
        $this->actingAs($this->makeUser(Role::Admin));

        $this->post(route('admin.help-articles.store'), [])
            ->assertSessionHasErrors(['title', 'body']);

        $this->post(route('admin.help-articles.store'), ['title' => 'Short', 'body' => 'tiny'])
            ->assertSessionHasErrors('body');

        $this->assertSame(0, HelpArticle::count());
    }

    public function test_article_text_is_escaped_but_line_breaks_are_kept(): void
    {
        $article = $this->article(['body' => "Step one\n<script>alert('xss')</script>"]);

        $this->get(route('help.show', $article))
            ->assertOk()
            ->assertDontSee("<script>alert('xss')</script>", false)
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('<br />', false);
    }

    public function test_an_admin_can_save_the_contact_details(): void
    {
        $this->actingAs($this->makeUser(Role::Admin));

        $this->put(route('admin.help-settings.update'), [
            'phone' => '021-123456',
            'email' => 'support@test.com',
            'working_hours' => 'Sun to Fri, 9 to 5',
            'location' => 'Head Office, 2nd floor',
        ])->assertRedirect(route('admin.help-settings.edit'));

        $this->assertSame('021-123456', HelpDeskSetting::current()->phone);

        $this->put(route('admin.help-settings.update'), ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');
    }
}