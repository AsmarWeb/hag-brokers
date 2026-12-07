<x-market-layout>
    @php($isAr = app()->getLocale() === 'ar')
    @php($company = config('hag_company'))
    <section class="mx-auto max-w-6xl px-5 py-12 sm:py-16">
        <div class="max-w-3xl">
            <p class="text-xs font-bold uppercase tracking-[.25em] text-cyan-600 dark:text-cyan-300">{{ __('public_pages.contact.eyebrow') }}</p>
            <h1 class="mt-4 text-3xl font-black text-slate-900 dark:text-white sm:text-5xl">{{ __('public_pages.contact.title') }}</h1>
            <p class="mt-5 leading-8 text-slate-600 dark:text-slate-300">{{ __('public_pages.contact.intro') }}</p>
        </div>

        @if (session('contact_success'))
            <div role="status" class="mt-8 rounded-2xl border border-emerald-300 bg-emerald-50 p-4 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">{{ session('contact_success') }}</div>
        @endif

        <div class="mt-10 grid items-start gap-8 lg:grid-cols-[1.1fr_.9fr]">
            <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('public_pages.contact.form_title') }}</h2>
                <form method="POST" action="{{ route('contact.store') }}" class="mt-6 space-y-5">
                    @csrf
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="contact-name" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('public_pages.contact.name') }} *</label>
                            <input id="contact-name" name="name" value="{{ old('name') }}" required maxlength="150" autocomplete="name" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-cyan-500 focus:ring-cyan-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="contact-company" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('public_pages.contact.company') }}</label>
                            <input id="contact-company" name="company_name" value="{{ old('company_name') }}" maxlength="200" autocomplete="organization" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-cyan-500 focus:ring-cyan-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            @error('company_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="contact-email" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('public_pages.contact.email') }} *</label>
                            <input id="contact-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-cyan-500 focus:ring-cyan-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="contact-phone" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('public_pages.contact.phone') }}</label>
                            <input id="contact-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="50" autocomplete="tel" dir="ltr" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-cyan-500 focus:ring-cyan-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            @error('phone')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label for="contact-subject" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('public_pages.contact.subject') }} *</label>
                        <select id="contact-subject" name="subject" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-cyan-500 focus:ring-cyan-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="">—</option>
                            @foreach (__('public_pages.contact.subjects') as $value => $label)
                                <option value="{{ $value }}" @selected(old('subject') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('subject')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="contact-message" class="mb-2 block text-sm font-semibold text-slate-700 dark:text-slate-200">{{ __('public_pages.contact.message') }} *</label>
                        <textarea id="contact-message" name="message" rows="6" required minlength="20" maxlength="4000" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-slate-900 focus:border-cyan-500 focus:ring-cyan-500 dark:border-slate-700 dark:bg-slate-950 dark:text-white">{{ old('message') }}</textarea>
                        @error('message')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex items-start gap-3">
                        <input id="privacy-accepted" type="checkbox" name="privacy_accepted" value="1" required @checked(old('privacy_accepted')) class="mt-1 rounded border-slate-300 text-cyan-600 focus:ring-cyan-500">
                        <label for="privacy-accepted" class="text-sm leading-6 text-slate-600 dark:text-slate-300">{{ __('public_pages.contact.privacy_accept') }} <a href="{{ route('legal.show', 'privacy') }}" class="font-semibold text-cyan-700 underline dark:text-cyan-300">{{ __('public_pages.legal.privacy') }}</a>.</label>
                    </div>
                    @error('privacy_accepted')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                    <div class="absolute -left-[10000px] h-px w-px overflow-hidden" aria-hidden="true">
                        <label for="contact-website">{{ __('public_pages.contact.honeypot') }}</label>
                        <input id="contact-website" name="website" type="text" value="" tabindex="-1" autocomplete="off">
                    </div>
                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-cyan-500 px-6 py-3.5 font-bold text-slate-950 transition hover:bg-cyan-400 sm:w-auto">{{ __('public_pages.contact.send') }}</button>
                </form>
            </div>

            <aside class="space-y-5">
                <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('public_pages.contact.office_title') }}</h2>
                    <p class="mt-5 text-sm font-semibold text-slate-500 dark:text-slate-400">{{ __('public_pages.legal.email') }}</p>
                    <a href="mailto:{{ $company['email'] }}" class="mt-1 block break-all font-semibold text-cyan-700 dark:text-cyan-300">{{ $company['email'] }}</a>
                    <p class="mt-5 text-sm font-semibold text-slate-500 dark:text-slate-400">{{ __('public_pages.legal.phone') }}</p>
                    <a href="tel:{{ $company['phone_uri'] }}" dir="ltr" class="mt-1 inline-block font-semibold text-cyan-700 dark:text-cyan-300">{{ $company['phone'] }}</a>
                    <p class="mt-5 text-sm font-semibold text-slate-500 dark:text-slate-400">{{ __('public_pages.legal.address') }}</p>
                    <p class="mt-1 leading-7 text-slate-700 dark:text-slate-200">{{ $company['address'][$isAr ? 'ar' : 'en'] }}</p>
                    <a href="{{ $company['maps_url'] }}" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex rounded-xl border border-cyan-600/30 px-4 py-2.5 text-sm font-bold text-cyan-700 hover:bg-cyan-50 dark:text-cyan-300 dark:hover:bg-cyan-950/30">{{ __('public_pages.legal.open_map') }}</a>
                    <p class="mt-3 text-xs leading-5 text-slate-500">{{ __('public_pages.contact.map_note') }}</p>
                </div>
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                    <iframe title="{{ __('public_pages.contact.office_title') }}" src="{{ $company['maps_embed_url'] }}" class="h-64 w-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            </aside>
        </div>
    </section>
</x-market-layout>
