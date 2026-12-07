<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class PublicContactController extends Controller
{
    public function show(): View
    {
        return view('public.contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:200'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'subject' => ['required', Rule::in(['general', 'freight', 'chartering', 'partnership', 'other'])],
            'message' => ['required', 'string', 'min:20', 'max:4000'],
            'privacy_accepted' => ['accepted'],
            'website' => ['prohibited'],
        ]);

        $reference = 'HAGC-'.now('Asia/Dubai')->format('ymd').'-'.Str::upper(Str::random(6));
        $subjectLabel = __('public_pages.contact.subjects.'.$data['subject']);

        $lead = Lead::create([
            'company_name' => filled($data['company_name'] ?? null) ? trim($data['company_name']) : trim($data['name']),
            'contact_person' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => filled($data['phone'] ?? null) ? trim($data['phone']) : null,
            'source' => 'website',
            'status' => 'new',
            'assigned_to' => null,
            'notes' => implode("\n", [
                'Website Contact Request | '.$reference,
                'Subject: '.$data['subject'],
                'Subject Label: '.$subjectLabel,
                'Privacy Policy accepted at: '.now()->toIso8601String(),
                '',
                'Message:',
                trim($data['message']),
            ]),
        ]);

        NotificationService::admins(
            'contact.received',
            __('public_pages.contact.admin_title'),
            __('public_pages.contact.admin_message', ['reference' => $reference]),
            $lead,
            ['url' => route('admin.leads.show', $lead)]
        );

        return redirect()
            ->route('contact.show')
            ->with('contact_success', __('public_pages.contact.success', ['reference' => $reference]));
    }
}
