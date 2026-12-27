<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateNotificationSettingsRequest;
use App\Http\Requests\UpdateSettingsRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SettingsController extends Controller
{
    /**
     * Display the settings page.
     */
    public function index()
    {
        $user = Auth::user();

        return Inertia::render('Settings/Index', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'monthly_budget' => $user->monthly_budget,
                'auto_approve_limit' => $user->auto_approve_limit,
                'auto_approve_amount' => $user->auto_approve_amount,
                'theme_preference' => $user->theme_preference ?? 'light',
                'notification_preferences' => $user->notification_preferences ?? [
                    'email_transaction_created' => true,
                    'email_transaction_approved' => true,
                    'email_transaction_rejected' => true,
                    'email_goal_upcoming' => true,
                    'email_goal_achieved' => true,
                    'email_partner_action' => true,
                ],
            ],
        ]);
    }

    /**
     * Update general settings.
     */
    public function update(UpdateSettingsRequest $request)
    {
        $user = Auth::user();

        $user->update($request->validated());

        return redirect()->back()
            ->with('success', 'Configurações atualizadas com sucesso!');
    }

    /**
     * Update notification settings.
     */
    public function updateNotifications(UpdateNotificationSettingsRequest $request)
    {
        $user = Auth::user();

        $user->update([
            'notification_preferences' => $request->validated(),
        ]);

        return redirect()->back()
            ->with('success', 'Configurações de notificação atualizadas com sucesso!');
    }

    /**
     * Update approval settings.
     */
    public function updateApprovalSettings(Request $request)
    {
        $request->validate([
            'auto_approve_limit' => 'boolean',
            'auto_approve_amount' => 'nullable|numeric|min:0|max:10000',
        ]);

        $user = Auth::user();

        $user->update([
            'auto_approve_limit' => $request->boolean('auto_approve_limit'),
            'auto_approve_amount' => $request->auto_approve_amount,
        ]);

        return redirect()->back()
            ->with('success', 'Configurações de aprovação atualizadas com sucesso!');
    }

    /**
     * Update theme preference.
     */
    public function updateTheme(Request $request)
    {
        $request->validate([
            'theme' => 'required|in:light,dark',
            'color_scheme' => 'nullable|in:marca,rosa,azul',
        ]);

        $user = Auth::user();

        $user->update([
            // Ex.: "dark-azul". Lido em resources/js/utils/accountTheme.js e app.blade.php
            'theme_preference' => implode('-', array_filter([$request->theme, $request->color_scheme])),
        ]);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->back()
            ->with('success', 'Tema atualizado com sucesso!');
    }
}
