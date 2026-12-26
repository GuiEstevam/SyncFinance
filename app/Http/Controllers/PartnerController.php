<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PartnerController extends Controller
{
    /**
     * Exibir página de configuração de parceiro
     */
    public function index(Request $request)
    {
        $user = $request->user();

        return Inertia::render('Profile/PartnerSettings', [
            'user' => $user->only(['auto_approve_limit', 'auto_approve_amount']),
            'partner' => $user->partner?->only(['id', 'name', 'profile_photo_url']),
            'hasPartner' => $user->hasPartner(),
        ]);
    }

    /**
     * Buscar usuário por email para vincular como parceiro
     */
    public function search(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ], [
            'email.exists' => 'Nenhum usuário encontrado com este e-mail.',
        ]);

        $user = $request->user();
        $searchEmail = $request->email;

        // Não pode buscar a si mesmo
        if ($searchEmail === $user->email) {
            return response()->json([
                'error' => 'Você não pode ser parceiro de si mesmo.',
            ], 422);
        }

        $foundUser = User::where('email', $searchEmail)->first();

        // Verificar se já é parceiro de alguém
        if ($foundUser->hasPartner()) {
            return response()->json([
                'error' => 'Este usuário já possui um parceiro.',
            ], 422);
        }

        return response()->json([
            'user' => [
                'id' => $foundUser->id,
                'name' => $foundUser->name,
                'email' => $foundUser->email,
            ],
        ]);
    }

    /**
     * Vincular usuário como parceiro
     */
    public function link(Request $request)
    {
        $request->validate([
            'partner_id' => 'required|integer|exists:users,id',
        ]);

        $userId = $request->user()->id;
        $partnerId = $request->integer('partner_id');

        if ($partnerId === $userId) {
            return back()->withErrors(['partner_id' => 'Você não pode ser parceiro de si mesmo.']);
        }

        // As regras são verificadas com os dois registros bloqueados para evitar corrida
        $error = DB::transaction(function () use ($userId, $partnerId) {
            $users = $this->lockUsers([$userId, $partnerId]);
            $user = $users->get($userId);
            $partner = $users->get($partnerId);

            if ($user->hasPartner()) {
                return 'Você já possui um parceiro vinculado.';
            }

            if (! $partner || $partner->hasPartner()) {
                return 'Este usuário já possui um parceiro.';
            }

            // Vincular parceiros (bidirecional)
            $user->update(['partner_id' => $partner->id]);
            $partner->update(['partner_id' => $user->id]);

            return null;
        });

        if ($error) {
            return back()->withErrors(['partner_id' => $error]);
        }

        return back()->with('success', 'Parceiro vinculado com sucesso!');
    }

    /**
     * Desvincular parceiro
     */
    public function unlink(Request $request)
    {
        $userId = $request->user()->id;
        $partnerId = $request->user()->partner_id;

        if ($partnerId === null) {
            return back()->withErrors(['partner' => 'Você não possui um parceiro vinculado.']);
        }

        $error = DB::transaction(function () use ($userId, $partnerId) {
            $users = $this->lockUsers([$userId, $partnerId]);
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

    /**
     * Bloquear os usuários sempre em ordem de id, para evitar deadlock
     */
    private function lockUsers(array $ids): Collection
    {
        return User::whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }
}
