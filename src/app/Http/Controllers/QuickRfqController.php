<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\MarineBoardInquiry;
use App\Models\MarineCargoListing;
use App\Models\MarineVesselListing;
use App\Models\Port;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class QuickRfqController extends Controller
{
    public function create(?string $kind = null, ?string $reference = null): View
    {
        $listing = null;
        $listingTitle = null;

        if ($kind !== null || $reference !== null) {
            abort_unless($kind !== null && $reference !== null, 404);
            [$listing, $listingTitle] = $this->publishedListing($kind, $reference);
        }

        $ports = Port::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'country_code']);
        $requestKey = (string) Str::uuid();

        $defaultRequestType = $kind === 'vessel'
            ? 'vessel_chartering'
            : (($listing instanceof MarineCargoListing && in_array($listing->cargo_type, ['dry_bulk', 'breakbulk', 'project'], true))
                ? 'bulk_cargo'
                : (($listing instanceof MarineCargoListing && $listing->cargo_type === 'container') ? 'container_transport' : 'general_cargo'));

        return view('quick-rfq.create', compact('kind', 'reference', 'listing', 'listingTitle', 'ports', 'defaultRequestType', 'requestKey'));
    }

    public function store(Request $request): RedirectResponse
    {
        $hasBoardContext = $request->filled('board_kind') || $request->filled('board_reference');

        $data = $request->validate([
            'request_key' => ['required', 'uuid'],
            'board_kind' => ['nullable', Rule::in(['cargo', 'vessel']), Rule::requiredIf($hasBoardContext)],
            'board_reference' => ['nullable', 'string', 'max:24', Rule::requiredIf($hasBoardContext)],
            'request_type' => ['required', Rule::in(['vessel_chartering', 'bulk_cargo', 'general_cargo', 'container_transport'])],
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:200'],
            'email' => [Rule::requiredIf($hasBoardContext), 'nullable', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'cargo_type' => ['required_unless:request_type,vessel_chartering', 'nullable', Rule::in(MarineCargoListing::CARGO_TYPES)],
            'vessel_type' => ['required_if:request_type,vessel_chartering', 'nullable', Rule::in(MarineVesselListing::VESSEL_TYPES)],
            'quantity' => ['nullable', 'numeric', 'gt:0', 'max:999999999999.999'],
            'quantity_unit' => ['required_with:quantity', 'nullable', Rule::in(['MT', 'TEU', 'Containers'])],
            'origin_port_id' => ['required', 'integer', Rule::exists('ports', 'id')->where('is_active', true)],
            'destination_port_id' => ['required', 'integer', 'different:origin_port_id', Rule::exists('ports', 'id')->where('is_active', true)],
            'notes' => ['required', 'string', 'min:20', 'max:4000'],
            'terms_accepted' => ['accepted'],
            'website' => ['prohibited'],
        ]);

        $submittedKeys = $request->session()->get('quick_rfq_submitted_keys', []);
        if (isset($submittedKeys[$data['request_key']])) {
            $previousReference = $submittedKeys[$data['request_key']];
            if ($hasBoardContext) {
                return redirect()
                    ->route('maritime-board.index', ['tab' => $data['board_kind'] === 'cargo' ? 'cargoes' : 'vessels'])
                    ->with('marine_board_submitted', __('quick_rfq.board_success', ['reference' => $previousReference]));
            }

            return redirect()->route('quick-rfq.create')
                ->with('quick_rfq_success', __('quick_rfq.success', ['reference' => $previousReference]));
        }

        if ($hasBoardContext) {
            [$listing] = $this->publishedListing($data['board_kind'], $data['board_reference']);
            $message = $this->buildRequestMessage($data, $listing);
            $inquiry = MarineBoardInquiry::create([
                'public_reference' => 'IN-'.Str::upper(Str::random(10)),
                'cargo_listing_id' => $listing instanceof MarineCargoListing ? $listing->id : null,
                'vessel_listing_id' => $listing instanceof MarineVesselListing ? $listing->id : null,
                'user_id' => $request->user()?->id,
                'name' => $data['name'],
                'company_name' => $data['company_name'] ?: $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'message' => $message,
                'status' => 'new',
                'terms_accepted_at' => now(),
            ]);

            $submittedKeys[$data['request_key']] = $inquiry->public_reference;
            $request->session()->put('quick_rfq_submitted_keys', $submittedKeys);

            NotificationService::admins(
                'marine_board.inquiry.received',
                __('maritime_board.admin_new_inquiry'),
                __('maritime_board.admin_new_inquiry_message', ['reference' => $inquiry->public_reference]),
                $inquiry,
                ['url' => route('admin.maritime-board.index')]
            );

            return redirect()
                ->route('maritime-board.index', ['tab' => $data['board_kind'] === 'cargo' ? 'cargoes' : 'vessels'])
                ->with('marine_board_submitted', __('quick_rfq.board_success', ['reference' => $inquiry->public_reference]));
        }

        $reference = 'QRFQ-'.now('Asia/Dubai')->format('ymd').'-'.Str::upper(Str::random(6));
        $lead = Lead::create([
            'company_name' => $data['company_name'] ?: $data['name'],
            'contact_person' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'],
            'source' => 'quick_rfq',
            'status' => 'new',
            'assigned_to' => null,
            'notes' => $this->buildRequestMessage($data, null, $reference),
        ]);

        $submittedKeys[$data['request_key']] = $reference;
        $request->session()->put('quick_rfq_submitted_keys', $submittedKeys);

        NotificationService::admins(
            'quick_rfq.received',
            __('quick_rfq.admin_title'),
            __('quick_rfq.admin_message', ['reference' => $reference]),
            $lead,
            ['url' => route('admin.leads.show', $lead)]
        );

        return redirect()
            ->route('quick-rfq.create')
            ->with('quick_rfq_success', __('quick_rfq.success', ['reference' => $reference]));
    }

    /** @return array{0: MarineCargoListing|MarineVesselListing, 1: string} */
    private function publishedListing(string $kind, string $reference): array
    {
        if ($kind === 'cargo') {
            $listing = MarineCargoListing::query()
                ->where('public_reference', $reference)
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->whereDate('laycan_to', '>=', now('Asia/Dubai')->toDateString())
                ->where(fn ($query) => $query->whereNull('closed_at')->orWhere('closed_at', '>', now()))
                ->with(['loadingPort', 'dischargingPort'])
                ->firstOrFail();

            return [$listing, __('maritime_board.available_cargo')];
        }

        if ($kind === 'vessel') {
            $listing = MarineVesselListing::query()
                ->where('public_reference', $reference)
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->whereDate('open_date', '>=', now('Asia/Dubai')->toDateString())
                ->where(fn ($query) => $query->whereNull('closed_at')->orWhere('closed_at', '>', now()))
                ->with('currentPort')
                ->firstOrFail();

            return [$listing, __('maritime_board.open_vessel')];
        }

        abort(404);
    }

    private function buildRequestMessage(array $data, MarineCargoListing|MarineVesselListing|null $listing, ?string $reference = null): string
    {
        $lines = [
            'Quick RFQ'.($reference ? ' | '.$reference : ''),
            'Request Type: '.$data['request_type'],
            'Request Type Label: '.__('quick_rfq.types.'.$data['request_type']),
        ];

        if ($listing) {
            $lines[] = 'Linked Board Listing: '.$listing->public_reference;
            $lines[] = 'Listing Type: '.($listing instanceof MarineCargoListing ? 'Cargo' : 'Open Vessel');
        }

        if (! empty($data['cargo_type'])) {
            $lines[] = 'Cargo Type: '.__('maritime_board.cargo_types.'.$data['cargo_type']);
        }
        if (! empty($data['vessel_type'])) {
            $lines[] = 'Vessel Type: '.__('maritime_board.vessel_types.'.$data['vessel_type']);
        }
        if (! empty($data['quantity'])) {
            $lines[] = 'Estimated Quantity: '.$data['quantity'].' '.($data['quantity_unit'] ?? '');
        }
        if (! empty($data['origin_port_id'])) {
            $lines[] = 'Loading / Origin Port: '.Port::query()->whereKey($data['origin_port_id'])->value('name');
        }
        if (! empty($data['destination_port_id'])) {
            $lines[] = 'Discharging / Destination Port: '.Port::query()->whereKey($data['destination_port_id'])->value('name');
        }

        $lines[] = '';
        $lines[] = 'Request Details:';
        $lines[] = $data['notes'];

        return implode("\n", $lines);
    }
}
