<?php

namespace Tests\Feature;

use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteContentAdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_open_site_content_management(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.content.index'))->assertForbidden();
    }

    public function test_site_admin_cannot_publish_a_testimonial_without_approval(): void
    {
        config()->set('qevanto.admin_emails', ['admin@example.test']);
        $admin = User::factory()->create(['email' => 'admin@example.test']);

        $response = $this->actingAs($admin)->from(route('admin.content.index'))->post(route('admin.content.testimonials.store'), [
            'name' => 'A real customer',
            'quote' => 'This is a quote that needs explicit permission.',
            'published' => 1,
        ]);

        $response->assertSessionHasErrors('approved');
        $this->assertDatabaseCount('testimonials', 0);
    }

    public function test_site_admin_can_publish_a_product_article(): void
    {
        config()->set('qevanto.admin_emails', ['admin@example.test']);
        $admin = User::factory()->create(['email' => 'admin@example.test']);

        $this->actingAs($admin)->get(route('admin.content.index'))->assertOk()->assertSee('Site content');
        $response = $this->actingAs($admin)->post(route('admin.content.posts.store'), [
            'title' => 'Keeping evaluation evidence clear',
            'slug' => 'keeping-evaluation-evidence-clear',
            'excerpt' => 'A short product note about evaluations.',
            'body' => 'Begin with one objective. Record the outcome and explain what the available evidence supports.',
            'category' => 'Practice',
            'status' => 'published',
        ]);

        $response->assertSessionHas('status', 'Blog post saved.');
        $this->get(route('blog.show', 'keeping-evaluation-evidence-clear'))
            ->assertOk()
            ->assertSee('Keeping evaluation evidence clear')
            ->assertSee('what the available evidence supports');
    }

    public function test_public_home_only_shows_approved_and_published_testimonials(): void
    {
        Testimonial::create(['name' => 'Hidden draft', 'quote' => 'This must stay private.', 'approved' => true, 'published' => false]);
        Testimonial::create(['name' => 'Approved customer', 'quote' => 'Our reviews now have clear context.', 'approved' => true, 'published' => true]);

        $response = $this->get(route('home'));

        $response->assertOk()->assertSee('Approved customer')->assertSee('Our reviews now have clear context.')->assertDontSee('This must stay private.');
    }
}
