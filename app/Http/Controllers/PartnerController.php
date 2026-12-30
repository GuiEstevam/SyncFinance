<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\NotificationService;
use App\Services\PartnerInvitationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PartnerController extends Controller
{
    /**
     * Exibir página de configuração de parceiro
     */
    public function index(Request $request, PartnerInvitationService $invitations)
    {
        $user = $request->user();

        return Inertia::render('Profile/PartnerSettings', [
            'user' => $user->only(['auto_approve_limit', 'auto_approve_amount']),
            'partner' => $user->partner?->only(['id', 'name', 'profile_photo_url']),
            'hasPartner' => $user->hasPartner(),
            'invitations' => $user->hasPartner() ? null : $invitations->forUser($user),
        ]);
    }

    /**
     * Desvincular parceiro
     */
    public function unlink(Request $request, NotificationService $notifications)
    {
        $userId = $request->user()->id;
        $partnerId = $request->user()->partner_id;

        if ($partnerId === null) {
            return back()->withErrors(['partner' => 'Você não possui um parceiro vinculado.']);
        }

        $error = DB::transaction(function () use ($userId, $partnerId, $notifications) {
            $users = User::lockInOrder([$userId, $partnerId]);
            $user = $users->get($userId);

            // O vínculo pode ter mudado entre a leitura e o bloqueio
            if ($user->partner_id !== $partnerId) {
                return 'Seu vínculo de parceiro mudou. Atualize a página e tente novamente.';
            }

            $partner = $users->get($partnerId);
            $user->update(['partner_id' => null]);

            // Só limpa o outro lado se ele ainda apontar para este usuário
            if ($partner && $partner->partner_id === $user->id) {
                $partner->update(['partner_id' => null]);

                $notifications->create(
                    $partner,
                    NotificationService::TYPE_PARTNER_UNLINKED,
                    'Contas desvinculadas',
                    "{$user->name} desfez o vínculo entre as contas de vocês.",
                    ['actor_id' => $user->id, 'link' => route('partner.index', absolute: false)]
                );
            }

            return null;
        });

        if ($error) {
            return back()->withErrors(['partner' => $error]);
        }

        return back()->with('success', 'Parceiro desvinculado com sucesso!');
    }

    /**
     * Configurar limites de auto-aprovação
     */
    public function updateAutoApproveSettings(Request $request)
    {
        $request->validate([
            'auto_approve_limit' => 'boolean',
            'auto_approve_amount' => 'nullable|numeric|min:0|max:10000',
        ]);

        $user = $request->user();

        $user->update([
            'auto_approve_limit' => $request->boolean('auto_approve_limit'),
            'auto_approve_amount' => $request->auto_approve_amount,
        ]);

        return back()->with('success', 'Configurações de auto-aprovação atualizadas!');
    }
}
