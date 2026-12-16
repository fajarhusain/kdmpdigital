<?php

namespace App\Modules\PublicPortal\Http\Controllers;

use App\Modules\Core\Models\Person;
use App\Modules\Fertilizer\Models\Farmer;
use App\Modules\LPG\Models\LpgDistribution;
use App\Modules\LPG\Models\LpgRegistration;
use App\Modules\LPG\Services\DistributionService;
use App\Modules\LPG\Services\QuotaPolicyService;
use App\Modules\PublicPortal\Models\Announcement;
use App\Modules\PublicPortal\Models\Complaint;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountController
{
    public function dashboard(Request $request, QuotaPolicyService $policies, DistributionService $distributions): View
    {
        $user = $request->user();

        $person = Person::query()->where('user_id', $user->getKey())->with(['families'])->first();
        $registration = $person === null ? null : LpgRegistration::query()
            ->where('person_id', $person->getKey())
            ->with(['family'])
            ->first();

        $lpgHistory = $registration === null ? collect() : LpgDistribution::query()
            ->where('registration_id', $registration->getKey())
            ->orderByDesc('distributed_at')
            ->get();

        $farmer = Farmer::query()->where('person_id', $person?->getKey())->first();

        return view('public.account', [
            'person' => $person,
            'registration' => $registration,
            'lpgHistory' => $lpgHistory,
            'quotaPolicy' => $policies->activeOn(),
            'nextAllowed' => $registration ? $distributions->nextAllowedDate($registration) : null,
            'farmer' => $farmer,
            'allocations' => $farmer?->allocations()->with('fertilizer')->get() ?? collect(),
            'complaints' => Complaint::query()->where('user_id', $user->getKey())->latest()->get(),
            'announcements' => Announcement::published()->latest('published_at')->limit(5)->get(),
        ]);
    }

    public function storeComplaint(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $complaint = Complaint::create([
            'ticket_number' => 'ADU-'.now()->format('Ymd').'-'.str_pad((string) (Complaint::query()->count() + 1), 4, '0', STR_PAD_LEFT),
            'user_id' => $request->user()->getKey(),
            'subject' => $data['subject'],
            'message' => $data['message'],
        ]);

        return redirect()->route('portal.complaint', $complaint)
            ->with('status', 'Pengaduan terkirim dengan nomor tiket '.$complaint->ticket_number.'.');
    }

    public function complaint(Request $request, Complaint $complaint): View
    {
        abort_unless($complaint->user_id === $request->user()->getKey(), 403);

        return view('public.complaint', ['complaint' => $complaint->load('replies.user')]);
    }
}
