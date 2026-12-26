<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();
    }

    public function test_can_list_notifications(): void
    {
        Notification::create([
            'user_id' => $this->user->id,
            'type' => 'transaction_created',
            'title' => 'Nova transação',
            'message' => 'Parceiro criou uma transação.',
            'data' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('notifications.index'));

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Notifications/Index')
            ->has('notifications')
            ->has('unreadCount')
            ->where('filter', 'all')
        );
    }

    public function test_can_mark_as_read(): void
    {
        $notification = Notification::create([
            'user_id' => $this->user->id,
            'type' => 'transaction_created',
            'title' => 'Nova transação',
            'message' => 'Parceiro criou uma transação.',
            'data' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->patch(route('notifications.mark-read', $notification));

        $response->assertOk();
        $response->assertJson(['success' => true, 'unread_count' => 0]);
        $notification->refresh();
        $this->assertNotNull($notification->read_at);
    }

    public function test_can_mark_all_as_read(): void
    {
        Notification::create([
            'user_id' => $this->user->id,
            'type' => 'transaction_created',
            'title' => 'Nova transação',
            'message' => 'Mensagem.',
            'data' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->patch(route('notifications.mark-all-read'), [], [
                'Accept' => 'application/json',
            ]);

        $response->assertOk();
        $response->assertJson(['success' => true, 'unread_count' => 0]);
        $this->assertSame(0, $this->user->notifications()->unread()->count());
    }

    public function test_unread_count(): void
    {
        Notification::create([
            'user_id' => $this->user->id,
            'type' => 'transaction_created',
            'title' => 'Nova transação',
            'message' => 'Mensagem.',
            'data' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('notifications.unread-count'));

        $response->assertOk();
        $response->assertJson(['count' => 1]);
    }

    public function test_user_cannot_see_another_users_notification(): void
    {
        $notification = Notification::create([
            'user_id' => $this->otherUser->id,
            'type' => 'transaction_created',
            'title' => 'Nova transação',
            'message' => 'Mensagem.',
            'data' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('notifications.show', $notification));

        $response->assertForbidden();
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $notification = Notification::create([
            'user_id' => $this->otherUser->id,
            'type' => 'transaction_created',
            'title' => 'Nova transação',
            'message' => 'Mensagem.',
            'data' => [],
        ]);

        $response = $this->actingAs($this->user)
            ->patch(route('notifications.mark-read', $notification));

        $response->assertForbidden();
        $notification->refresh();
        $this->assertNull($notification->read_at);
    }

    public function test_guest_cannot_list_notifications(): void
    {
        $response = $this->get(route('notifications.index'));

        $response->assertRedirect(route('login'));
    }
}
