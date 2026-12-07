    <footer class="border-t border-white/5 bg-[#040a12]">

        <div class="mx-auto max-w-7xl px-5 py-12 lg:px-8">

            <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-4">

                <div>

                    <div class="flex items-center gap-3">

                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-400/10 text-cyan-300">
                            HAG
                        </div>

                        <div>
                            <p class="font-black">
                                HAG <span class="text-cyan-300">BROKERS</span>
                            </p>

                            <p class="text-[9px] uppercase tracking-widest text-slate-600">
                                {{ (app()->getLocale() === 'ar') ? 'وساطة الشحن البحري' : 'Sea Freight Brokerage' }}
                            </p>
                        </div>

                    </div>

                    <p class="mt-5 text-sm leading-7 text-slate-500">
                        {{ (app()->getLocale() === 'ar') ? 'وساطة وتنسيق للشحن البحري تربط العملاء بخيارات الناقلين والشركاء اللوجستيين المتاحة.' : 'Sea freight brokerage and coordination connecting customers with available carrier and logistics partner options.' }}
                    </p>

                </div>

                <div>

                    <h3 class="font-bold">
                        {{ (app()->getLocale() === 'ar') ? 'المنصة' : 'Platform' }}
                    </h3>

                    <div class="mt-5 space-y-3 text-sm text-slate-500">

                        <a href="{{ url('/#quote-request') }}" class="block hover:text-cyan-300">
                            {{ (app()->getLocale() === 'ar') ? 'طلبات الشحن' : 'Cargo Requests' }}
                        </a>

                        <a href="{{ url('/#tracking') }}" class="block hover:text-cyan-300">
                            {{ (app()->getLocale() === 'ar') ? 'تتبع الشحنات' : 'Tracking' }}
                        </a>

                        <a href="{{ url('/#services') }}" class="block hover:text-cyan-300">
                            {{ (app()->getLocale() === 'ar') ? 'الخدمات' : 'Services' }}
                        </a>

                        <a href="{{ route('maritime-board.index') }}" class="block hover:text-cyan-300">
                            {{ __('maritime_board.title') }}
                        </a>

                    </div>

                </div>

                <div>

                    <h3 class="font-bold">
                        {{ (app()->getLocale() === 'ar') ? 'الخليج' : 'Gulf' }}
                    </h3>

                    <div class="mt-5 space-y-3 text-sm text-slate-500">

                        <a href="{{ url('/#ports') }}" class="block hover:text-cyan-300">
                            {{ (app()->getLocale() === 'ar') ? 'الموانئ الخليجية' : 'Gulf Ports' }}
                        </a>

                        <a href="{{ route('freight.sailings') }}" class="block hover:text-cyan-300">
                            {{ (app()->getLocale() === 'ar') ? 'جداول الإبحار' : 'Sailing Schedules' }}
                        </a>

                        <a href="{{ url('/#partners') }}" class="block hover:text-cyan-300">
                            {{ (app()->getLocale() === 'ar') ? 'الشركاء' : 'Partners' }}
                        </a>

                    </div>

                </div>

                <div>

                    <h3 class="font-bold">
                        {{ (app()->getLocale() === 'ar') ? 'تواصل' : 'Contact' }}
                    </h3>

                    <div class="mt-5 space-y-3 text-sm text-slate-500">

                        <a href="{{ route('quotations.create') }}" class="block hover:text-cyan-300">
                            {{ (app()->getLocale() === 'ar') ? 'طلب عرض شحن' : 'Request a Quote' }}
                        </a>

                        @guest

                            <a href="{{ route('login') }}" class="block hover:text-cyan-300">
                                {{ (app()->getLocale() === 'ar') ? 'تسجيل الدخول' : 'Login' }}
                            </a>

                        @endguest

                    </div>

                </div>

            </div>

            <section class="mt-10 grid gap-6 rounded-2xl border border-white/10 bg-white/[.03] p-6 text-sm md:grid-cols-2 lg:grid-cols-3">
                <div class="lg:col-span-1">
                    <h3 class="font-bold text-slate-200">{{ __('public_pages.legal.registered_details') }}</h3>
                    <p class="mt-3 leading-6 text-slate-400">{{ config('hag_company.legal_name.'.(app()->getLocale() === 'ar' ? 'ar' : 'en')) }}</p>
                    <dl class="mt-4 space-y-2 text-xs text-slate-500">
                        <div class="flex flex-wrap gap-2"><dt>{{ __('public_pages.legal.company_number') }}:</dt><dd dir="ltr">{{ config('hag_company.company_number') }}</dd></div>
                        <div class="flex flex-wrap gap-2"><dt>{{ __('public_pages.legal.license_number') }}:</dt><dd dir="ltr">{{ config('hag_company.license_number') }}</dd></div>
                        <div class="flex flex-wrap gap-2"><dt>{{ __('public_pages.legal.vat_number') }}:</dt><dd dir="ltr">{{ config('hag_company.vat_number') }}</dd></div>
                    </dl>
                </div>
                <div>
                    <h3 class="font-bold text-slate-200">{{ __('public_pages.nav.contact') }}</h3>
                    <div class="mt-3 space-y-2 text-slate-400">
                        <a href="mailto:{{ config('hag_company.email') }}" class="block break-all hover:text-cyan-300">{{ config('hag_company.email') }}</a>
                        <a href="tel:{{ config('hag_company.phone_uri') }}" dir="ltr" class="inline-block hover:text-cyan-300">{{ config('hag_company.phone') }}</a>
                        <p class="leading-6">{{ config('hag_company.address.'.(app()->getLocale() === 'ar' ? 'ar' : 'en')) }}</p>
                        <a href="{{ config('hag_company.maps_url') }}" target="_blank" rel="noopener noreferrer" class="inline-block text-cyan-300 underline">{{ __('public_pages.legal.open_map') }}</a>
                    </div>
                </div>
                <div>
                    <h3 class="font-bold text-slate-200">{{ app()->getLocale() === 'ar' ? 'معلومات قانونية' : 'Legal information' }}</h3>
                    <div class="mt-3 space-y-2">
                        <a href="{{ route('legal.show', 'terms') }}" class="block text-slate-400 hover:text-cyan-300">{{ __('public_pages.legal.terms') }}</a>
                        <a href="{{ route('legal.show', 'privacy') }}" class="block text-slate-400 hover:text-cyan-300">{{ __('public_pages.legal.privacy') }}</a>
                        <a href="{{ route('quick-rfq.create') }}" class="block text-slate-400 hover:text-cyan-300">{{ app()->getLocale() === 'ar' ? 'طلب شحن سريع' : 'Quick RFQ' }}</a>
                        <a href="{{ route('about') }}" class="block text-slate-400 hover:text-cyan-300">{{ __('public_pages.nav.about') }}</a>
                        <a href="{{ route('contact.show') }}" class="block text-slate-400 hover:text-cyan-300">{{ __('public_pages.nav.contact') }}</a>
                    </div>
                </div>
            </section>

            <div
                class="mt-12 flex flex-col gap-4 border-t border-white/5 pt-7 text-xs text-slate-600 sm:flex-row sm:items-center sm:justify-between">

                <p>
                    © {{ date('Y') }} HAG Brokers.
                    {{ (app()->getLocale() === 'ar') ? 'جميع الحقوق محفوظة.' : 'All rights reserved.' }}
                </p>

                <p>
                    {{ (app()->getLocale() === 'ar') ? 'وساطة وتنسيق الشحن البحري — حسب توفر الناقل والشريك والبيانات.' : 'Sea freight brokerage & coordination — subject to carrier, partner and data availability.' }}
                </p>

            </div>

        </div>
        @if (!empty($androidRelease))
            <div class="mx-auto max-w-7xl px-5 py-5"><a
                    href="{{ route('app.download', ['lang' => (app()->getLocale() === 'ar') ? 'ar' : 'en']) }}"
                    class="text-cyan-300 underline">{{ __('public_experience.download_android') }} ↓</a></div>
        @endif
    </footer>
