<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'name' => 'Test User',
            'monthly_budget' => 5000,
            'auto_approve_limit' => true,
            'auto_approve_amount' => 100,
            'theme_preference' => 'light',
        ]);
    }

    public function test_authenticated_user_can_view_settings_index(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('settings.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Settings/Index')
            ->has('user')
            ->where('user.id', $this->user->id)
            ->where('user.name', 'Test User')
        );
    }

    public function test_guest_cannot_view_settings(): void
    {
        $response = $this->get(route('settings.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_can_update_general_settings(): void
    {
        $response = $this->actingAs($this->user)
            ->patch(route('settings.update'), [
                'name' => 'Nome Atualizado',
                'monthly_budget' => 6000,
            ]);

        $response->assertRedirect();
        $this->user->refresh();
        $this->assertSame('Nome Atualizado', $this->user->name);
        $this->assertSame(6000.0, (float) $this->user->monthly_budget);
    }

    public function test_can_update_notification_settings(): void
    {
        $prefs = [
            'email_transaction_created' => false,
            'email_transaction_approved' => true,
            'email_transaction_rejected' => true,
            'email_goal_upcoming' => false,
            'email_goal_achieved' => true,
            'email_partner_action' => false,
        ];

        $response = $this->actingAs($this->user)
            ->patch(route('settings.update-notifications'), $prefs);

        $response->assertRedirect();
        $this->user->refresh();
        $this->assertSame($prefs, $this->user->notification_preferences);
    }

    public function test_can_update_approval_settings(): void
    {
        $response = $this->actingAs($this->user)
            ->patch(route('settings.update-approval'), [
                'auto_approve_limit' => false,
                'auto_approve_amount' => 200,
            ]);

        $response->assertRedirect();
        $this->user->refresh();
        $this->assertFalse($this->user->auto_approve_limit);
        $this->assertSame(200.0, (float) $this->user->auto_approve_amount);
    }

    public function test_can_update_theme(): void
    {
        $response = $this->actingAs($this->user)
            ->patch(route('settings.update-theme'), [
                'theme' => 'dark',
            ]);

        $response->assertRedirect();
        $this->user->refresh();
        $this->assertSame('dark', $this->user->theme_preference);
    }

    public function test_theme_saves_mode_and_color_scheme_for_other_devices(): void
    {
        $this->actingAs($this->user)
            ->patchJson(route('settings.update-theme'), ['theme' => 'dark', 'color_scheme' => 'azul'])
            ->assertNoContent();

        $this->assertSame('dark-azul', $this->user->refresh()->theme_preference);

        // A primeira pintura em outro aparelho já recebe o tema da conta
        $this->get(route('dashboard'))->assertSee(".exec('dark-azul' ||", false);
    }

    public function test_color_scheme_must_be_valid(): void
    {
        $this->actingAs($this->user)
            ->patchJson(route('settings.update-theme'), ['theme' => 'dark', 'color_scheme' => 'verde'])
            ->assertJsonValidationErrors('color_scheme');

        $this->assertSame('light', $this->user->refresh()->theme_preference);
    }

    public function test_user_without_photo_does_not_use_external_avatar(): void
    {
        $this->assertSame('', $this->user->profile_photo_url);
    }

    public function test_theme_must_be_valid(): void
    {
        $response = $this->actingAs($this->user)
            ->patch(route('settings.update-theme'), [
                'theme' => 'invalid_theme',
            ]);

        $response->assertSessionHasErrors('theme');
        $this->user->refresh();
        $this->assertSame('light', $this->user->theme_preference);
    }

    public function test_guest_cannot_update_settings(): void
    {
        $response = $this->patch(route('settings.update'), [
            'name' => 'Hacker',
            'monthly_budget' => 99999,
        ]);

        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function settings_screen_does_not_offer_email_notifications_while_none_is_sent()
    {
        $screen = file_get_contents(resource_path('js/Pages/Settings/Index.vue'));

        preg_match('/const tabs = \[(.*?)\n\];/s', $screen, $tabs);
        preg_match_all("/component: (\w+)/", $tabs[1] ?? '', $components);
        $this->assertSame(['GeneralSettings', 'ApprovalSettings', 'ThemeSettings'], $components[1]);
        $this->assertStringNotContainsString('import NotificationSettings', $screen);
    }

    /** @test */
    public function saving_other_settings_keeps_the_stored_notification_preferences()
    {
        $prefs = ['email_transaction_created' => false, 'email_goal_achieved' => true];
        $this->user->update(['notification_preferences' => $prefs]);

        $this->actingAs($this->user)
            ->patch(route('settings.update-approval'), ['auto_approve_limit' => true, 'auto_approve_amount' => 100])
            ->assertSessionHasNoErrors();
        $this->patch(route('settings.update-theme'), ['theme' => 'dark'])->assertSessionHasNoErrors();

        $this->assertSame($prefs, $this->user->fresh()->notification_preferences);
    }
}
