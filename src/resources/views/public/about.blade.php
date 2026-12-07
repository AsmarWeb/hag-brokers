<x-market-layout>
    <section class="mx-auto max-w-6xl px-5 py-14 sm:py-20">
        <div class="max-w-3xl">
            <p class="text-xs font-bold uppercase tracking-[.25em] text-cyan-600 dark:text-cyan-300">{{ __('public_pages.about.eyebrow') }}</p>
            <h1 class="mt-4 text-3xl font-black leading-tight text-slate-900 dark:text-white sm:text-5xl">{{ __('public_pages.about.title') }}</h1>
            <p class="mt-6 text-base leading-8 text-slate-600 dark:text-slate-300">{{ __('public_pages.about.intro') }}</p>
            <p class="mt-4 text-sm font-semibold text-slate-500 dark:text-slate-400">{{ config('hag_company.legal_name.'.(app()->getLocale() === 'ar' ? 'ar' : 'en')) }}</p>
        </div>

        <div class="mt-12 grid gap-6 lg:grid-cols-2">
            <article class="rounded-3xl border border-slate-200 bg-white p-7 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('public_pages.about.how_title') }}</h2>
                <p class="mt-4 leading-8 text-slate-600 dark:text-slate-300">{{ __('public_pages.about.how_body') }}</p>
            </article>
            <article class="rounded-3xl border border-slate-200 bg-white p-7 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ __('public_pages.about.services_title') }}</h2>
                <ul class="mt-4 space-y-3 text-slate-600 dark:text-slate-300">
                    @foreach (__('public_pages.about.services') as $service)
                        <li class="flex gap-3"><span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-cyan-500"></span><span>{{ $service }}</span></li>
                    @endforeach
                </ul>
            </article>
        </div>

        <div class="mt-10 flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('quick-rfq.create') }}" class="inline-flex items-center justify-center rounded-xl bg-cyan-500 px-6 py-3 font-bold text-slate-950 transition hover:bg-cyan-400">{{ __('public_pages.about.cta') }}</a>
            <a href="{{ route('contact.show') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 px-6 py-3 font-bold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">{{ __('public_pages.nav.contact') }}</a>
        </div>
    </section>
</x-market-layout>
