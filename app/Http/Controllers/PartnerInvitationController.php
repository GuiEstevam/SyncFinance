<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendPartnerInvitationRequest;
use App\Services\PartnerInvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PartnerInvitationController extends Controller
{
    public function __construct(private PartnerInvitationService $invitations) {}

    public function store(SendPartnerInvitationRequest $request): RedirectResponse
    {
        return $this->respond(
            $this->invitations->send($request->user(), $request->validated('email')),
            'Se houver uma conta com este e-mail, ela receberá o convite.',
            'email'
        );
    }

    public function accept(Request $request, int $invitation): RedirectResponse
    {
        return $this->respond(
            $this->invitations->accept($request->user(), $invitation),
            'Convite aceito. As contas de vocês estão vinculadas!'
        );
    }

    public function decline(Request $request, int $invitation): RedirectResponse
    {
        return $this->respond($this->invitations->decline($request->user(), $invitation), 'Convite recusado.');
    }

    public function cancel(Request $request, int $invitation): RedirectResponse
    {
        return $this->respond($this->invitations->cancel($request->user(), $invitation), 'Convite cancelado.');
    }

    private function respond(?string $error, string $success, string $key = 'invitation'): RedirectResponse
    {
        return $error
            ? back()->withErrors([$key => $error])
            : back()->with('success', $success);
    }
}
