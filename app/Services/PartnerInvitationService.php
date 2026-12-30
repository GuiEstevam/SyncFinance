<?php

namespace App\Services;

use App\Models\PartnerInvitation;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Convite de parceiro: o vínculo só nasce quando a outra pessoa aceita.
 * Os métodos que alteram convites devolvem o motivo da recusa, ou null se deu certo.
 */
class PartnerInvitationService
{
    private const UNAVAILABLE = 'Este convite não está mais disponível.';

    private const HAS_PARTNER = 'Você já possui um parceiro vinculado.';

    public function __construct(private NotificationService $notifications) {}

    /**
     * Convites abertos que a tela Parceiro mostra a quem não tem parceiro
     */
    public function forUser(User $user): array
    {
        $sent = PartnerInvitation::open()->where('inviter_id', $user->id)->latest('id')->first();

        $received = PartnerInvitation::open()
            ->where('invitee_id', $user->id)
            ->with('inviter:id,name,email')
            ->latest('id')
            ->get();

        return [
            'sent' => $sent ? [
                'id' => $sent->id,
                'email' => $sent->email,
                'expires_at' => $sent->expires_at->toDateString(),
            ] : null,
            'received' => $received->map(fn (PartnerInvitation $invitation) => [
                'id' => $invitation->id,
                'name' => $invitation->inviter->name,
                'email' => $invitation->inviter->email,
                'expires_at' => $invitation->expires_at->toDateString(),
            ])->all(),
        ];
    }

    /**
     * O convite é gravado mesmo sem conta com esse e-mail, ou se ela já tiver parceiro:
     * nesses casos fica sem destinatário, e quem convida vê sempre o mesmo resultado.
     */
    public function send(User $user, string $email): ?string
    {
        $inviteeId = User::where('email', $email)->value('id');

        return DB::transaction(function () use ($user, $email, $inviteeId) {
            $users = User::lockInOrder([$user->id, $inviteeId]);
            $inviter = $users->get($user->id);
            $invitee = $users->get($inviteeId);

            if ($inviter->hasPartner()) {
                return self::HAS_PARTNER;
            }

            $sent = fn () => PartnerInvitation::where('inviter_id', $inviter->id);

            if ($sent()->open()->exists()) {
                return 'Você já tem um convite pendente. Cancele-o para enviar outro.';
            }

            $declined = $sent()
                ->where('email', $email)
                ->where('status', PartnerInvitation::STATUS_DECLINED)
                ->where('responded_at', '>', now()->subDays(PartnerInvitation::DAYS))
                ->latest('id')
                ->first();

            if ($declined) {
                $date = $declined->responded_at->addDays(PartnerInvitation::DAYS);

                return "Seu convite para este e-mail foi recusado. Você pode convidar de novo a partir de {$date->format('d/m/Y \à\s H:i')}.";
            }

            $recipient = $invitee && ! $invitee->hasPartner() ? $invitee : null;

            $invitation = PartnerInvitation::create([
                'inviter_id' => $inviter->id,
                'invitee_id' => $recipient?->id,
                'email' => $email,
                'status' => PartnerInvitation::STATUS_PENDING,
                'expires_at' => now()->addDays(PartnerInvitation::DAYS),
            ]);

            if ($recipient) {
                $this->notify(
                    $recipient,
                    $inviter,
                    NotificationService::TYPE_PARTNER_INVITATION,
                    'Convite de parceiro',
                    "{$inviter->name} ({$inviter->email}) convidou você para vincular as contas.",
                    ['invitation_id' => $invitation->id]
                );
            }

            return null;
        });
    }

    public function accept(User $user, int $invitationId): ?string
    {
        if ($user->hasPartner()) {
            return self::HAS_PARTNER;
        }

        return $this->withOpenInvitation($user, $invitationId, 'invitee_id', function ($invitation, $inviter, $invitee) {
            if ($invitee->hasPartner()) {
                return self::HAS_PARTNER;
            }

            if ($inviter->hasPartner()) {
                return 'Quem convidou você já se vinculou a outra pessoa.';
            }

            $inviter->update(['partner_id' => $invitee->id]);
            $invitee->update(['partner_id' => $inviter->id]);

            $invitation->close(PartnerInvitation::STATUS_ACCEPTED);
            $this->notifications->deletePartnerInvitations([$invitation->id]);
            $this->closeOthers([$inviter->id, $invitee->id]);

            $this->notify(
                $inviter,
                $invitee,
                NotificationService::TYPE_PARTNER_INVITATION_ACCEPTED,
                'Convite aceito',
                "{$invitee->name} aceitou seu convite. As contas de vocês estão vinculadas."
            );

            return null;
        });
    }

    public function decline(User $user, int $invitationId): ?string
    {
        return $this->withOpenInvitation($user, $invitationId, 'invitee_id', function ($invitation, $inviter, $invitee) {
            $invitation->close(PartnerInvitation::STATUS_DECLINED);
            $this->notifications->deletePartnerInvitations([$invitation->id]);

            // Só o e-mail digitado: a recusa não revela o nome de quem recusou
            $this->notify(
                $inviter,
                $invitee,
                NotificationService::TYPE_PARTNER_INVITATION_DECLINED,
                'Convite recusado',
                "Seu convite para {$invitation->email} foi recusado."
            );

            return null;
        });
    }

    public function cancel(User $user, int $invitationId): ?string
    {
        return $this->withOpenInvitation($user, $invitationId, 'inviter_id', function ($invitation) {
            $invitation->close(PartnerInvitation::STATUS_CANCELLED);
            $this->notifications->deletePartnerInvitations([$invitation->id]);

            return null;
        });
    }

    /**
     * Bloqueia as pessoas e depois o convite, sempre nessa ordem, e só então confere se ele segue aberto.
     *
     * @param  'inviter_id'|'invitee_id'  $role  papel de quem pede; convite de outra pessoa conta como indisponível
     */
    private function withOpenInvitation(User $user, int $invitationId, string $role, Closure $callback): ?string
    {
        $query = fn () => PartnerInvitation::open()->whereKey($invitationId)->where($role, $user->id);
        $found = $query()->first();

        if (! $found) {
            return self::UNAVAILABLE;
        }

        return DB::transaction(function () use ($query, $found, $callback) {
            $users = User::lockInOrder([$found->inviter_id, $found->invitee_id]);
            $invitation = $query()->lockForUpdate()->first();

            if (! $invitation) {
                return self::UNAVAILABLE;
            }

            return $callback($invitation, $users->get($invitation->inviter_id), $users->get($invitation->invitee_id));
        });
    }

    /**
     * Encerra os outros convites de quem acabou de se vincular. Os recebidos só perdem o
     * destinatário: para quem os enviou, seguem pendentes até vencer, sem revelar o vínculo.
     */
    private function closeOthers(array $coupleIds): void
    {
        $others = PartnerInvitation::where('status', PartnerInvitation::STATUS_PENDING)
            ->where(fn ($query) => $query->whereIn('inviter_id', $coupleIds)->orWhereIn('invitee_id', $coupleIds))
            ->get();

        foreach ($others as $invitation) {
            in_array($invitation->inviter_id, $coupleIds, true)
                ? $invitation->close(PartnerInvitation::STATUS_CANCELLED)
                : $invitation->update(['invitee_id' => null]);
        }

        $this->notifications->deletePartnerInvitations($others->modelKeys());
    }

    private function notify(User $to, User $actor, string $type, string $title, string $message, array $data = []): void
    {
        $this->notifications->create($to, $type, $title, $message, $data + [
            'actor_id' => $actor->id,
            'link' => route('partner.index', absolute: false),
        ]);
    }
}
