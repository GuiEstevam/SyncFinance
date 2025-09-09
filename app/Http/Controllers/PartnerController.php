<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'user' => $user,
            'partner' => $user->partner,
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
        ]);

        $user = $request->user();
        $searchEmail = $request->email;

        // Não pode buscar a si mesmo
        if ($searchEmail === $user->email) {
            return response()->json([
                'error' => 'Você não pode ser parceiro de si mesmo.'
            ], 422);
        }

        $foundUser = User::where('email', $searchEmail)->first();

        // Verificar se já é parceiro de alguém
        if ($foundUser->hasPartner()) {
            return response()->json([
                'error' => 'Este usuário já possui um parceiro.'
            ], 422);
        }

        return response()->json([
            'user' => [
                'id' => $foundUser->id,
                'name' => $foundUser->name,
                'email' => $foundUser->email,
            ]
        ]);
    }

    /**
     * Vincular usuário como parceiro
     */
    public function link(Request $request)
    {
        $request->validate([
            'partner_id' => 'required|exists:users,id',
        ]);

        $user = $request->user();
        $partnerId = $request->partner_id;

        // Validações de negócio
        if ($partnerId === $user->id) {
            return back()->withErrors(['partner_id' => 'Você não pode ser parceiro de si mesmo.']);
        }

        $partner = User::find($partnerId);

        if ($partner->hasPartner()) {
            return back()->withErrors(['partner_id' => 'Este usuário já possui um parceiro.']);
        }

        // Vincular parceiros (bidirecional)
        $user->update(['partner_id' => $partnerId]);
        $partner->update(['partner_id' => $user->id]);

        return back()->with('success', 'Parceiro vinculado com sucesso!');
    }

    /**
     * Desvincular parceiro
     */
    public function unlink(Request $request)
    {
        $user = $request->user();

        if (!$user->hasPartner()) {
            return back()->withErrors(['partner' => 'Você não possui um parceiro vinculado.']);
        }

        $partner = $user->partner;

        // Desvincular parceiros (bidirecional)
        $user->update(['partner_id' => null]);
        $partner->update(['partner_id' => null]);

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