<?php

namespace Tests\Feature;

use App\Actions\Jetstream\DeleteUser;
use App\Models\PartnerInvitation;
use App\Models\User;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PartnerInvitationTest extends TestCase
{
    use RefreshDatabase;

    private const SENT = 'Se houver uma conta com este e-mail, ela receberá o convite.';

    private const UNAVAILABLE = 'Este convite não está mais disponível.';

    private User $ana;

    private User $bruno;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ana = User::factory()->create(['name' => 'Ana', 'email' => 'ana@example.test']);
        $this->bruno = User::factory()->create(['name' => 'Bruno', 'email' => 'bruno@example.test']);
    }

    public function test_invitation_shares_nothing_until_it_is_accepted(): void
    {
        $this->invite($this->ana, ' Bruno@Example.test ')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', self::SENT);

        $this->assertPartners(null, null);
        $invitation = PartnerInvitation::sole();

        $this->assertSame(
            ['sent' => ['id' => $invitation->id, 'email' => 'bruno@example.test', 'expires_at' => now()->addDays(7)->toDateString()], 'received' => []],
            $this->screen($this->ana)
        );
        $this->assertSame(
            ['sent' => null, 'received' => [['id' => $invitation->id, 'name' => 'Ana', 'email' => 'ana@example.test', 'expires_at' => now()->addDays(7)->toDateString()]]],
            $this->screen($this->bruno)
        );

        $notice = $this->bruno->notifications()->sole();
        $this->assertSame('partner_invitation', $notice->type);
        $this->assertSame('/partner', $notice->data['link']);
        $this->assertSame($this->ana->id, $notice->data['actor_id']);

        $this->answer($this->bruno, 'accept', $invitation)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertPartners($this->bruno->id, $this->ana->id);
        $this->assertSame(['partner_invitation_accepted'], $this->ana->notifications()->pluck('type')->all());
        $this->assertSame(0, $this->bruno->notifications()->count());
        $this->assertNull($this->screen($this->ana->fresh()));
    }

    public function test_sender_cannot_tell_whether_the_account_exists_or_is_taken(): void
    {
        $this->couple($this->bruno, User::factory()->create());

        foreach (['ninguem@example.test', $this->bruno->email] as $email) {
            $this->invite($this->ana, $email)->assertSessionHasNoErrors()->assertSessionHas('success', self::SENT);

            $this->assertSame($email, $this->screen($this->ana)['sent']['email']);
            $this->answer($this->ana, 'cancel', PartnerInvitation::latest('id')->first())->assertSessionHasNoErrors();
        }

        $this->assertSame(0, $this->bruno->notifications()->count());
        $this->assertSame(0, PartnerInvitation::whereNotNull('invitee_id')->count());
    }

    public function test_old_search_and_direct_link_are_gone(): void
    {
        $this->assertFalse(Route::has('partner.search'));
        $this->assertFalse(Route::has('partner.link'));
        $this->actingAs($this->ana)->post('/partner/link', ['partner_id' => $this->bruno->id])->assertNotFound();
        $this->assertPartners(null, null);
    }

    public function test_invalid_requests_are_refused(): void
    {
        $this->invite($this->ana, 'ANA@example.test')
            ->assertSessionHasErrors(['email' => 'Você não pode ser parceiro de si mesmo.']);
        $this->invite($this->ana, 'nao-e-email')->assertSessionHasErrors('email');

        $this->invite($this->ana, $this->bruno->email)->assertSessionHasNoErrors();
        $this->invite($this->ana, 'outra@example.test')
            ->assertSessionHasErrors(['email' => 'Você já tem um convite pendente. Cancele-o para enviar outro.']);

        $this->couple($this->bruno, User::factory()->create());
        $this->invite($this->bruno, 'outra@example.test')
            ->assertSessionHasErrors(['email' => 'Você já possui um parceiro vinculado.']);

        $this->assertSame(1, PartnerInvitation::count());
    }

    public function test_decline_notifies_without_the_name_and_blocks_a_new_invitation_for_seven_days(): void
    {
        $this->freezeSecond();
        $this->invite($this->ana, $this->bruno->email);
        $this->answer($this->bruno, 'decline', PartnerInvitation::sole())->assertSessionHas('success', 'Convite recusado.');

        $this->assertPartners(null, null);
        $notice = $this->ana->notifications()->sole();
        $this->assertSame('partner_invitation_declined', $notice->type);
        $this->assertSame('Seu convite para bruno@example.test foi recusado.', $notice->message);

        $this->invite($this->ana, $this->bruno->email)->assertSessionHasErrors('email');
        // A recusa não impede convidar outra pessoa, nem quem recusou de convidar
        $this->invite($this->bruno, $this->ana->email)->assertSessionHasNoErrors();

        $this->travel(7)->days();
        $this->invite($this->ana, $this->bruno->email)->assertSessionHasNoErrors();
    }

    public function test_cancel_removes_the_invitation_and_its_notice(): void
    {
        $this->invite($this->ana, $this->bruno->email);
        $invitation = PartnerInvitation::sole();

        $this->answer($this->ana, 'cancel', $invitation)->assertSessionHas('success', 'Convite cancelado.');

        $this->assertSame(0, $this->bruno->notifications()->count());
        $this->assertUnavailable($this->bruno, 'accept', $invitation);
        $this->assertPartners(null, null);
        $this->invite($this->ana, $this->bruno->email)->assertSessionHasNoErrors();
    }

    public function test_expired_invitation_disappears_and_cannot_be_accepted(): void
    {
        $this->freezeSecond();
        $this->invite($this->ana, $this->bruno->email);
        $this->travel(7)->days();

        $this->assertSame(['sent' => null, 'received' => []], $this->screen($this->ana));
        $this->assertSame(['sent' => null, 'received' => []], $this->screen($this->bruno));
        $this->assertUnavailable($this->bruno, 'accept', PartnerInvitation::sole());
        $this->assertPartners(null, null);
        $this->invite($this->ana, $this->bruno->email)->assertSessionHasNoErrors();
    }

    public function test_only_the_people_involved_can_act_on_an_invitation(): void
    {
        $this->invite($this->ana, $this->bruno->email);
        $invitation = PartnerInvitation::sole();
        $stranger = User::factory()->create();

        foreach (['accept', 'decline', 'cancel'] as $action) {
            $this->assertUnavailable($stranger, $action, $invitation);
        }
        // Quem convidou não aceita por quem recebeu, e quem recebeu não cancela
        $this->assertUnavailable($this->ana, 'accept', $invitation);
        $this->assertUnavailable($this->ana, 'decline', $invitation);
        $this->assertUnavailable($this->bruno, 'cancel', $invitation);

        $this->assertSame('pending', $invitation->fresh()->status);
        $this->assertPartners(null, null);
    }

    public function test_accepting_closes_the_other_invitations_without_revealing_the_link(): void
    {
        $carla = User::factory()->create();
        $this->invite($this->ana, $this->bruno->email);
        $accepted = PartnerInvitation::sole();
        $this->invite($carla, $this->bruno->email);
        $fromCarla = PartnerInvitation::latest('id')->first();
        $this->invite($this->bruno, $carla->email);
        $fromBruno = PartnerInvitation::latest('id')->first();

        $this->answer($this->bruno, 'accept', $accepted)->assertSessionHasNoErrors();

        $this->assertSame('cancelled', $fromBruno->fresh()->status);
        $this->assertSame([], $this->screen($carla)['received']);
        $this->assertSame(0, $carla->notifications()->count());
        // Para Carla, o convite dela segue pendente
        $this->assertSame($fromCarla->id, $this->screen($carla)['sent']['id']);
        $this->assertNull($fromCarla->fresh()->invitee_id);

        $this->answer($this->bruno->fresh(), 'accept', $fromCarla)
            ->assertSessionHasErrors(['invitation' => 'Você já possui um parceiro vinculado.']);
    }

    public function test_accept_is_refused_when_the_inviter_got_a_partner_meanwhile(): void
    {
        $third = User::factory()->create();
        $this->invite($this->ana, $this->bruno->email);
        $invitation = PartnerInvitation::sole();

        // Outra requisição vincula Ana depois da entrada no serviço
        Event::listen(TransactionBeginning::class, fn () => DB::table('users')
            ->where('id', $this->ana->id)->update(['partner_id' => $third->id]));

        $this->answer($this->bruno, 'accept', $invitation)
            ->assertSessionHasErrors(['invitation' => 'Quem convidou você já se vinculou a outra pessoa.']);

        $this->assertPartners($third->id, null);
    }

    public function test_accept_rolls_back_when_the_second_write_fails(): void
    {
        $this->invite($this->ana, $this->bruno->email);
        $updates = 0;
        User::updating(function () use (&$updates) {
            if (++$updates === 2) {
                throw new \RuntimeException('falha simulada');
            }
        });

        $this->answer($this->bruno, 'accept', PartnerInvitation::sole())->assertStatus(500);

        $this->assertPartners(null, null);
        $this->assertSame('pending', PartnerInvitation::sole()->status);
    }

    public function test_accept_and_unlink_lock_both_users_in_id_order(): void
    {
        $this->invite($this->bruno, $this->ana->email);

        // O SQLite ignora lockForUpdate; a gramática abaixo o torna visível no SQL
        $connection = DB::connection();
        $connection->setQueryGrammar(new class($connection) extends SQLiteGrammar
        {
            protected function compileLock(Builder $query, $value)
            {
                return $value ? '/* for update */' : '';
            }
        });

        $locked = [];
        DB::listen(function ($query) use (&$locked) {
            if (str_contains($query->sql, '/* for update */')) {
                $locked[] = $query->sql;
            }
        });

        $this->answer($this->ana, 'accept', PartnerInvitation::sole());
        $this->actingAs($this->bruno->fresh())->delete(route('partner.unlink'))->assertSessionHasNoErrors();

        $this->assertCount(3, $locked);
        $this->assertStringContainsString('from "partner_invitations"', $locked[1]);
        foreach ([$locked[0], $locked[2]] as $sql) {
            $this->assertStringContainsString('from "users"', $sql);
            $this->assertStringContainsString('order by "id" asc', $sql);
        }
    }

    public function test_deleting_an_account_removes_its_invitations_and_notices(): void
    {
        $this->invite($this->ana, $this->bruno->email);
        app(DeleteUser::class)->delete($this->ana);

        $this->assertSame(0, PartnerInvitation::count());
        $this->assertSame(0, $this->bruno->notifications()->count());

        $carla = User::factory()->create();
        $this->invite($carla, $this->bruno->email);
        app(DeleteUser::class)->delete($this->bruno);

        $this->assertSame(0, PartnerInvitation::count());
    }

    public function test_invitations_are_rate_limited_per_user(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->invite($this->ana, 'nao-e-email')->assertSessionHasErrors('email');
        }

        $message = 'Muitas tentativas. Aguarde um momento e tente novamente.';

        // Na tela (Inertia) volta com o erro, sem abrir a resposta crua num modal
        $this->from(route('partner.index'))
            ->withHeader('X-Inertia', 'true')
            ->post(route('partner.invitations.store'), ['email' => $this->bruno->email])
            ->assertRedirect(route('partner.index'))
            ->assertHeader('Retry-After')
            ->assertSessionHasErrors(['http_error' => $message]);

        $this->flushHeaders();
        $this->invite($this->bruno, $this->ana->email)->assertSessionHas('success', self::SENT);
    }

    private function invite(User $from, string $email)
    {
        return $this->fresh($from)->post(route('partner.invitations.store'), ['email' => $email]);
    }

    private function answer(User $user, string $action, PartnerInvitation $invitation)
    {
        $url = route("partner.invitations.{$action}", $invitation->id);

        return $action === 'cancel' ? $this->fresh($user)->delete($url) : $this->fresh($user)->post($url);
    }

    private function assertUnavailable(User $user, string $action, PartnerInvitation $invitation): void
    {
        $this->answer($user, $action, $invitation)->assertSessionHasErrors(['invitation' => self::UNAVAILABLE]);
    }

    /** Sessão limpa a cada pedido, para um aviso não valer pelo seguinte */
    private function fresh(User $user): static
    {
        $this->flushSession();

        return $this->actingAs($user);
    }

    private function screen(User $user): ?array
    {
        return $this->fresh($user)->get(route('partner.index'))->assertOk()->viewData('page')['props']['invitations'];
    }

    private function couple(User $a, User $b): void
    {
        $a->update(['partner_id' => $b->id]);
        $b->update(['partner_id' => $a->id]);
    }

    private function assertPartners(?int $ofAna, ?int $ofBruno): void
    {
        $this->assertSame($ofAna, $this->ana->fresh()->partner_id);
        $this->assertSame($ofBruno, $this->bruno->fresh()->partner_id);
    }
}
