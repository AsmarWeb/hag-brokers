<x-market-layout>
@php
    $isAr = app()->isLocale('ar');
    $direction = $isAr ? 'rtl' : 'ltr';
    $requestTypes = [
        'vessel_chartering' => __('quick_rfq.types.vessel_chartering'),
        'bulk_cargo' => __('quick_rfq.types.bulk_cargo'),
        'general_cargo' => __('quick_rfq.types.general_cargo'),
        'container_transport' => __('quick_rfq.types.container_transport'),
    ];
    $field = 'w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 shadow-sm focus:border-cyan-500 focus:ring-cyan-500 dark:border-slate-700 dark:bg-slate-800 dark:text-white';
@endphp
<section class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:py-14" dir="{{ $direction }}">
    <div class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-xl dark:border-slate-800 dark:bg-slate-900">
        <header class="bg-[#071522] px-6 py-8 text-white sm:px-9">
            <p class="text-xs font-black tracking-[.2em] text-cyan-300">HAG BROKERS · QUICK RFQ</p>
            <h1 class="mt-3 text-3xl font-black">{{ __('quick_rfq.title') }}</h1>
            <p class="mt-3 max-w-2xl text-sm leading-7 text-slate-300">{{ __('quick_rfq.intro') }}</p>
            @if($listing)
                <div class="mt-6 rounded-2xl border border-cyan-300/20 bg-white/5 p-4">
                    <p class="text-xs font-bold text-cyan-200">{{ __('quick_rfq.linked_listing') }} · {{ $listing->public_reference }}</p>
                    <p class="mt-2 font-bold">{{ $listingTitle }}</p>
                    @if($listing instanceof \App\Models\MarineCargoListing)
                        <p class="mt-1 text-sm text-slate-300">{{ $listing->public_description }}</p>
                        <p class="mt-2 text-xs text-slate-400">{{ $listing->loadingPort?->name }} → {{ $listing->dischargingPort?->name }} · {{ number_format((float) $listing->quantity, 3) }} MT</p>
                    @else
                        <p class="mt-1 text-sm text-slate-300">{{ __('maritime_board.vessel_types.'.$listing->vessel_type) }} · {{ number_format((float) $listing->dwt_capacity, 0) }} DWT</p>
                        <p class="mt-2 text-xs text-slate-400">{{ $listing->currentPort?->name ?: $listing->current_position }} · {{ $listing->preferred_trading_area }}</p>
                    @endif
                </div>
            @endif
        </header>

        <div class="space-y-6 p-5 sm:p-9">
            @if(session('quick_rfq_success'))
                <div role="status" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-sm leading-7 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
                    <strong>{{ __('quick_rfq.received') }}</strong>
                    <p class="mt-1">{{ session('quick_rfq_success') }}</p>
                    <a href="{{ route('maritime-board.index') }}" class="mt-3 inline-flex font-bold underline">{{ __('quick_rfq.back_to_board') }}</a>
                </div>
            @else
                @if($errors->any())
                    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200">
                        <p class="font-bold">{{ __('quick_rfq.validation_heading') }}</p>
                        <ul class="mt-2 list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('quick-rfq.store') }}" class="space-y-7">
                    @csrf
                    <input type="hidden" name="request_key" value="{{ $requestKey }}">
                    @if($kind && $reference)
                        <input type="hidden" name="board_kind" value="{{ $kind }}">
                        <input type="hidden" name="board_reference" value="{{ $reference }}">
                    @endif

                    <section class="space-y-4">
                        <div>
                            <h2 class="text-lg font-black text-slate-900 dark:text-white">{{ __('quick_rfq.request_section') }}</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('quick_rfq.request_section_help') }}</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.request_type') }} *
                                <select name="request_type" required class="{{ $field }}">
                                    @foreach($requestTypes as $value => $label)
                                        <option value="{{ $value }}" @selected(old('request_type', $defaultRequestType) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.cargo_type') }}
                                <select name="cargo_type" class="{{ $field }}">
                                    <option value="">{{ __('quick_rfq.not_sure') }}</option>
                                    @foreach(__('maritime_board.cargo_types') as $value => $label)
                                        <option value="{{ $value }}" @selected(old('cargo_type', $listing instanceof \App\Models\MarineCargoListing ? $listing->cargo_type : '') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.vessel_type') }}
                                <select name="vessel_type" class="{{ $field }}">
                                    <option value="">{{ __('quick_rfq.not_sure') }}</option>
                                    @foreach(__('maritime_board.vessel_types') as $value => $label)
                                        <option value="{{ $value }}" @selected(old('vessel_type') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.quantity') }}
                                    <input name="quantity" type="number" min="0.001" step="0.001" value="{{ old('quantity') }}" class="{{ $field }}" inputmode="decimal">
                                </label>
                                <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.quantity_unit') }}
                                    <select name="quantity_unit" class="{{ $field }}">
                                        <option value="MT" @selected(old('quantity_unit', 'MT') === 'MT')>MT</option>
                                        <option value="TEU" @selected(old('quantity_unit') === 'TEU')>TEU</option>
                                        <option value="Containers" @selected(old('quantity_unit') === 'Containers')>{{ __('quick_rfq.containers') }}</option>
                                    </select>
                                </label>
                            </div>
                        </div>
                    </section>

                    <section class="space-y-4 border-t border-slate-200 pt-6 dark:border-slate-800">
                        <div>
                            <h2 class="text-lg font-black text-slate-900 dark:text-white">{{ __('quick_rfq.route_section') }}</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('quick_rfq.route_help') }}</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.origin_port') }} *
                                <select name="origin_port_id" class="{{ $field }}">
                                    <option value="">{{ __('maritime_board.select_port') }}</option>
                                    @foreach($ports as $port)
                                        <option value="{{ $port->id }}" @selected((string) old('origin_port_id', $listing instanceof \App\Models\MarineCargoListing ? $listing->loading_port_id : '') === (string) $port->id)>{{ $port->name }}{{ $port->country_code ? ' · '.$port->country_code : '' }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.destination_port') }} *
                                <select name="destination_port_id" class="{{ $field }}">
                                    <option value="">{{ __('maritime_board.select_port') }}</option>
                                    @foreach($ports as $port)
                                        <option value="{{ $port->id }}" @selected((string) old('destination_port_id', $listing instanceof \App\Models\MarineCargoListing ? $listing->discharging_port_id : '') === (string) $port->id)>{{ $port->name }}{{ $port->country_code ? ' · '.$port->country_code : '' }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                    </section>

                    <section class="space-y-4 border-t border-slate-200 pt-6 dark:border-slate-800">
                        <div>
                            <h2 class="text-lg font-black text-slate-900 dark:text-white">{{ __('quick_rfq.contact_section') }}</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ __('quick_rfq.contact_help') }}</p>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.name') }} *
                                <input name="name" value="{{ old('name', auth()->user()?->name) }}" required maxlength="150" autocomplete="name" class="{{ $field }}">
                            </label>
                            <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.company_name') }}
                                <input name="company_name" value="{{ old('company_name') }}" maxlength="200" autocomplete="organization" class="{{ $field }}">
                            </label>
                            <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.phone') }} *
                                <input name="phone" type="tel" value="{{ old('phone', auth()->user()?->phone) }}" required maxlength="50" autocomplete="tel" placeholder="+971 50 000 0000" dir="ltr" class="{{ $field }}">
                            </label>
                            <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.email') }} @if($kind) * @endif
                                <input name="email" type="email" value="{{ old('email', auth()->user()?->email) }}" maxlength="255" autocomplete="email" @if($kind) required @endif dir="ltr" class="{{ $field }}">
                            </label>
                        </div>
                    </section>

                    <section class="space-y-3 border-t border-slate-200 pt-6 dark:border-slate-800">
                        <label class="grid gap-2 text-sm font-bold text-slate-700 dark:text-slate-200">{{ __('quick_rfq.notes') }} *
                            <textarea name="notes" rows="5" required minlength="20" maxlength="4000" placeholder="{{ __('quick_rfq.notes_placeholder') }}" class="{{ $field }}">{{ old('notes') }}</textarea>
                        </label>
                        <div class="absolute -left-[10000px] top-auto h-px w-px overflow-hidden" aria-hidden="true">
                            <label>{{ __('quick_rfq.website') }} <input name="website" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <label class="flex items-start gap-3 rounded-xl bg-slate-50 p-4 text-sm leading-6 text-slate-700 dark:bg-slate-800/60 dark:text-slate-300">
                            <input type="checkbox" name="terms_accepted" value="1" required @checked(old('terms_accepted')) class="mt-1 rounded border-slate-300">
                            <span>{{ __('quick_rfq.terms') }} <a href="{{ route('legal.show', 'terms') }}" target="_blank" rel="noopener" class="font-bold text-cyan-700 underline dark:text-cyan-300">{{ __('quick_rfq.terms_link') }}</a></span>
                        </label>
                        <p class="text-xs leading-6 text-slate-500 dark:text-slate-400">{{ __('quick_rfq.privacy_note') }}</p>
                    </section>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="rounded-xl bg-cyan-300 px-7 py-3 font-black text-slate-950 transition hover:bg-cyan-200">{{ __('quick_rfq.submit') }}</button>
                        <a href="{{ route('maritime-board.index', ['tab' => $kind === 'vessel' ? 'vessels' : 'cargoes']) }}" class="rounded-xl border border-slate-300 px-6 py-3 text-sm font-bold text-slate-600 dark:border-slate-700 dark:text-slate-300">{{ __('quick_rfq.cancel') }}</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
</section>
</x-market-layout>
