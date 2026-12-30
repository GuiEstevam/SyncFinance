<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected User $otherUser;

    protected Transaction $transaction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $this->user->id]);
        $this->transaction = Transaction::factory()->create([
            'created_by' => $this->user->id,
            'category_id' => $category->id,
        ]);
    }

    public function test_can_create_comment(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('comments.store', $this->transaction), [
                'comment' => 'Meu comentário na transação',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('comment_sync.action', 'created');
        $response->assertSessionHas('comment_sync.transaction_id', $this->transaction->id);
        $this->assertDatabaseHas('transaction_comments', [
            'transaction_id' => $this->transaction->id,
            'user_id' => $this->user->id,
            'comment' => 'Meu comentário na transação',
        ]);
    }

    public function test_partner_can_comment_on_transaction(): void
    {
        $this->user->update(['partner_id' => $this->otherUser->id]);
        $this->otherUser->update(['partner_id' => $this->user->id]);

        $this->actingAs($this->otherUser)
            ->post(route('comments.store', $this->transaction), ['comment' => 'Comentário do parceiro'])
            ->assertRedirect();

        $this->assertDatabaseHas('transaction_comments', [
            'transaction_id' => $this->transaction->id,
            'user_id' => $this->otherUser->id,
        ]);
    }

    private function partnerComment(): TransactionComment
    {
        $this->user->update(['partner_id' => $this->otherUser->id]);
        $this->otherUser->update(['partner_id' => $this->user->id]);

        return TransactionComment::create([
            'transaction_id' => $this->transaction->id,
            'user_id' => $this->otherUser->id,
            'comment' => 'Comentário do parceiro',
        ]);
    }

    private function unlinkPartners(): void
    {
        $this->user->update(['partner_id' => null]);
        $this->otherUser->update(['partner_id' => null]);
    }

    public function test_partner_can_update_and_delete_own_comment_while_linked(): void
    {
        $comment = $this->partnerComment();

        $this->actingAs($this->otherUser)
            ->patch(route('comments.update', $comment), ['comment' => 'Editado'])
            ->assertRedirect();
        $this->assertSame('Editado', $comment->refresh()->comment);

        $this->actingAs($this->otherUser)
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect();
        $this->assertDatabaseMissing('transaction_comments', ['id' => $comment->id]);
    }

    public function test_former_partner_cannot_update_comment(): void
    {
        $comment = $this->partnerComment();
        $this->unlinkPartners();

        $this->actingAs($this->otherUser)
            ->patch(route('comments.update', $comment), ['comment' => 'Depois do vínculo'])
            ->assertForbidden();

        $this->assertSame('Comentário do parceiro', $comment->refresh()->comment);
    }

    public function test_former_partner_cannot_delete_comment(): void
    {
        $comment = $this->partnerComment();
        $this->unlinkPartners();

        $this->actingAs($this->otherUser)
            ->delete(route('comments.destroy', $comment))
            ->assertForbidden();

        $this->assertDatabaseHas('transaction_comments', [
            'id' => $comment->id,
            'comment' => 'Comentário do parceiro',
        ]);
    }

    public function test_user_cannot_comment_on_strangers_transaction(): void
    {
        $this->actingAs($this->otherUser)
            ->post(route('comments.store', $this->transaction), ['comment' => 'Intruso'])
            ->assertForbidden();

        $this->assertDatabaseCount('transaction_comments', 0);
    }

    public function test_can_update_comment(): void
    {
        $comment = TransactionComment::create([
            'transaction_id' => $this->transaction->id,
            'user_id' => $this->user->id,
            'comment' => 'Comentário original',
        ]);

        $response = $this->actingAs($this->user)
            ->patch(route('comments.update', $comment), [
                'comment' => 'Comentário atualizado',
            ]);

        $response->assertRedirect();
        $comment->refresh();
        $this->assertSame('Comentário atualizado', $comment->comment);
    }

    public function test_can_delete_comment(): void
    {
        $comment = TransactionComment::create([
            'transaction_id' => $this->transaction->id,
            'user_id' => $this->user->id,
            'comment' => 'Comentário para excluir',
        ]);

        $response = $this->actingAs($this->user)
            ->delete(route('comments.destroy', $comment));

        $response->assertRedirect();
        $this->assertDatabaseMissing('transaction_comments', ['id' => $comment->id]);
    }

    public function test_can_list_comments_via_transaction(): void
    {
        TransactionComment::create([
            'transaction_id' => $this->transaction->id,
            'user_id' => $this->user->id,
            'comment' => 'Comentário 1',
        ]);

        $this->assertDatabaseCount('transaction_comments', 1);
    }

    public function test_user_cannot_update_another_users_comment(): void
    {
        $comment = TransactionComment::create([
            'transaction_id' => $this->transaction->id,
            'user_id' => $this->user->id,
            'comment' => 'Comentário do dono',
        ]);

        $response = $this->actingAs($this->otherUser)
            ->patch(route('comments.update', $comment), [
                'comment' => 'Tentativa de alteração',
            ]);

        $response->assertForbidden();
        $comment->refresh();
        $this->assertSame('Comentário do dono', $comment->comment);
    }

    public function test_user_cannot_delete_another_users_comment(): void
    {
        $comment = TransactionComment::create([
            'transaction_id' => $this->transaction->id,
            'user_id' => $this->user->id,
            'comment' => 'Comentário do dono',
        ]);

        $response = $this->actingAs($this->otherUser)
            ->delete(route('comments.destroy', $comment));

        $response->assertForbidden();
        $this->assertDatabaseHas('transaction_comments', ['id' => $comment->id]);
    }

    public function test_guest_cannot_create_comment(): void
    {
        $response = $this->post(route('comments.store', $this->transaction), [
            'comment' => 'Comentário anônimo',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('transaction_comments', 0);
    }

    public function test_comment_creation_requires_comment_field(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('comments.store', $this->transaction), [
                'comment' => '',
            ]);

        $response->assertSessionHasErrors('comment');
        $this->assertDatabaseCount('transaction_comments', 0);
    }
}
