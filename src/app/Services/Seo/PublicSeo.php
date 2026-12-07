<?php

namespace App\Services\Seo;

use App\Models\Opportunity;
use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Str;

final class PublicSeo
{
    public function base(): string
    {
        $base = rtrim((string) (config('seo.canonical_url') ?: config('app.url')), '/');
        $parts = parse_url($base);
        if (! is_array($parts) || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new \RuntimeException('Set a valid absolute APP_URL or SEO_CANONICAL_URL.');
        }

        return $base;
    }

    public function url(string $route, array $parameters = [], ?string $language = null): string
    {
        if ($language !== null) {
            $parameters['lang'] = $language;
        }

        // Generate only the named route path; do not inherit request Host or
        // the deployment subdirectory twice when composing the canonical base.
        $generator = new UrlGenerator(app('router')->getRoutes(), request());
        $generator->forceRootUrl('https://seo.invalid');

        return $this->base().$generator->route($route, $parameters, false);
    }

    public function plain(?string $text, int $limit = 160): string
    {
        return Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($text ?? '')) ?? ''), $limit, '…');
    }

    public function languageReturn(Request $request, string $locale): string
    {
        $previous = url()->previous();
        // Keep existing language switch behavior, while fixing language-qualified
        // public pages. Never accept a cross-origin return URL.
        if (parse_url($previous, PHP_URL_HOST) !== $request->getHost()
            || (parse_url($previous, PHP_URL_PORT) ?? ($request->isSecure() ? 443 : 80)) !== $request->getPort()) {
            return $this->url('home', [], $locale);
        }
        $path = parse_url($previous, PHP_URL_PATH) ?: '/';
        parse_str(parse_url($previous, PHP_URL_QUERY) ?? '', $query);
        if (array_key_exists('lang', $query)) {
            $query['lang'] = $locale;
        }

        $basePath = rtrim(parse_url($this->base(), PHP_URL_PATH) ?? '', '/');
        if ($basePath !== '' && ($path === $basePath || str_starts_with($path, $basePath.'/'))) {
            $path = substr($path, strlen($basePath)) ?: '/';
        }

        return $this->base().$path.($query ? '?'.http_build_query($query) : '');
    }

    public function data(Request $request): array
    {
        $route = $request->route()?->getName();
        $language = app()->getLocale() === 'ar' ? 'ar' : 'en';

        // Static public pages are detected by their URI, not route names.
        $isAboutPage = $request->is('about');
        $isContactPage = $request->is('contact');
        $staticPagePath = $isAboutPage ? 'about' : ($isContactPage ? 'contact' : null);

        $public = $staticPagePath !== null
            || in_array($route, ['home', 'maritime-board.index', 'opportunities.index', 'opportunities.show'], true);
        $filtered = $route === 'opportunities.index' && collect(['search', 'type', 'category', 'country', 'subcategory', 'vessel_category', 'currency', 'min_price', 'max_price', 'sort'])->contains(fn ($key) => $request->filled($key));
        $parameters = [];
        $opportunity = $request->route('opportunity');
        if ($route === 'opportunities.show' && $opportunity instanceof Opportunity) {
            $parameters['opportunity'] = $opportunity;
        }
        if ($route === 'opportunities.index' && ! $filtered && $request->integer('page', 1) > 1) {
            $parameters['page'] = $request->integer('page');
        }
        $canonical = $staticPagePath !== null
            ? $this->base().'/'.$staticPagePath.'?lang='.$language
            : ($public ? $this->url($route, $parameters, $language) : $this->base().$request->getPathInfo());
        $description = $language === 'ar' ? 'HAG Brokers منصة وساطة بحرية متخصصة لربط أصحاب البضائع بأصحاب السفن ومشغليها عبر موانئ الخليج والعراق.' : 'HAG Brokers is a dedicated maritime brokerage connecting cargo owners with shipowners and vessel operators across Gulf and Iraqi ports.';
        $title = $language === 'ar' ? 'HAG Brokers | الوساطة البحرية والشحن في الخليج والعراق' : 'HAG Brokers | Maritime Brokerage Across the Gulf & Iraq';

        if (in_array($route, ['opportunities.index', 'opportunities.show'], true)) {
            $description = $language === 'ar'
                ? 'استعرض الفرص التجارية وطلبات التوريد والخدمات والشراكات المنشورة على منصة HAG Brokers.'
                : 'Browse published business opportunities, sourcing requests, services and partnerships on HAG Brokers.';
        }
        if ($route === 'opportunities.index') {
            $title = ($language === 'ar' ? 'سوق الفرص التجارية' : 'Business opportunities marketplace').' | HAG Brokers';
        }
        if ($route === 'maritime-board.index') {
            $title = $language === 'ar' ? 'لوحة الشحنات والسفن المتاحة | HAG Brokers' : 'Available Cargoes & Open Vessels | HAG Brokers';
            $description = $language === 'ar'
                ? 'استعرض طلبات الشحن والسفن المتاحة عبر موانئ الخليج والعراق، مع مراجعة HAG وحماية سرية بيانات الأطراف.'
                : 'Browse reviewed cargo requirements and open vessel positions across Gulf and Iraqi ports, with confidential HAG-mediated inquiries.';
        }
        if ($route === 'leads.create') {
            $title = __('bring_deal.page_title');
            $description = __('bring_deal.intro');
        }
        if ($isAboutPage) {
            $title = $language === 'ar'
                ? 'من نحن | HAG Brokers للوساطة البحرية'
                : 'About HAG Brokers | Maritime Brokerage';
            $description = $language === 'ar'
                ? 'تعرّف على HAG Brokers ودورنا في تنسيق متطلبات الشحن البحري مع مالكي السفن ومشغليها والشركاء اللوجستيين في الخليج والعراق.'
                : 'Learn about HAG Brokers and how we coordinate maritime cargo requirements with shipowners, vessel operators and logistics partners across the Gulf and Iraq.';
        }

        if ($isContactPage) {
            $title = $language === 'ar'
                ? 'تواصل مع HAG Brokers | الوساطة البحرية'
                : 'Contact HAG Brokers | Freight Brokerage';
            $description = $language === 'ar'
                ? 'تواصل مع HAG Brokers بشأن استفسارات الشحن والوساطة البحرية وتنسيق الخيارات المتاحة مع مالكي السفن ومشغليها والشركاء اللوجستيين.'
                : 'Contact HAG Brokers for maritime cargo enquiries, freight brokerage and coordination with available shipowners, vessel operators and logistics partners.';
        }

        $image = trim((string) config('seo.social_image'));
        $imageIsDefault = $image === '';

        if ($imageIsDefault) {
            $image = 'storage/hag-brokers-og.png';
        }

        if (! preg_match('#^https?://#i', $image)) {
            $image = $this->base().'/'.ltrim($image, '/');
        }

        $imageParts = parse_url($image);

        if (
            ! is_array($imageParts)
            || ! in_array($imageParts['scheme'] ?? '', ['http', 'https'], true)
            || empty($imageParts['host'])
            || isset($imageParts['user'])
            || isset($imageParts['pass'])
        ) {
            $image = '';
        }

        $imageAlt = 'HAG Brokers — Maritime brokerage, cargo matching and vessel chartering';
        $imageMimeType = $imageIsDefault ? 'image/png' : null;
        $imageWidth = $imageIsDefault ? 1734 : null;
        $imageHeight = $imageIsDefault ? 907 : null;

        $schemas = [];
        $organization = [
            '@type' => 'Organization',
            '@id' => $this->base().'/#organization',
            'name' => 'HAG Brokers',
            'url' => $this->base().'/',
        ];

        if ($public) {
            $schemas[] = ['@context' => 'https://schema.org'] + $organization;

            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                '@id' => $this->base().'/#website',
                'name' => 'HAG Brokers',
                'url' => $this->base().'/',
                'inLanguage' => ['ar', 'en'],
                'publisher' => ['@id' => $organization['@id']],
            ];
        }

        if ($staticPagePath !== null && $public) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => $isAboutPage ? 'AboutPage' : 'ContactPage',
                '@id' => $canonical.'#webpage',
                'url' => $canonical,
                'name' => $title,
                'description' => $description,
                'inLanguage' => $language,
                'isPartOf' => ['@id' => $this->base().'#website'],
                'publisher' => ['@id' => $organization['@id']],
            ];
        }

        if ($route === 'maritime-board.index' && $public) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                '@id' => $canonical.'#collection',
                'url' => $canonical,
                'name' => $title,
                'description' => $description,
                'inLanguage' => $language,
                'isPartOf' => ['@id' => $this->base().'/#website'],
                'publisher' => ['@id' => $organization['@id']],
            ];
        }

        if ($route === 'opportunities.index' && $public && ! $filtered) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                '@id' => $canonical.'#collection',
                'url' => $canonical,
                'name' => $title,
                'description' => $description,
                'inLanguage' => $language,
                'isPartOf' => ['@id' => $this->base().'/#website'],
                'publisher' => ['@id' => $organization['@id']],
            ];
        }
        if ($route === 'opportunities.show' && $opportunity instanceof Opportunity) {
            $title = $this->plain($opportunity->title, 150).' | HAG Brokers';
            $description = $this->plain($opportunity->description) ?: $description;
            $opportunity->loadMissing('media');
            $images = $opportunity->media->where('type', 'image');

            $cover = $images->firstWhere('is_primary', true)
                ?? $images->first();

            if ($cover) {
                $image = $this->base().'/storage/'.ltrim($cover->path, '/');
                $imageAlt = $this->plain($opportunity->title, 255);
                $imageMimeType = $cover->mime_type ?: null;
                $imageWidth = null;
                $imageHeight = null;
            }
            $page = ['@context' => 'https://schema.org', '@type' => 'WebPage', '@id' => $canonical.'#webpage', 'url' => $canonical, 'name' => $this->plain($opportunity->title, 255), 'description' => $description, 'inLanguage' => $language, 'publisher' => ['@id' => $organization['@id']]];
            if ($opportunity->published_at) {
                $page['datePublished'] = $opportunity->published_at->toAtomString();
            }
            if ($opportunity->seo_updated_at) {
                $page['dateModified'] = $opportunity->seo_updated_at->toAtomString();
            }
            if ($image) {
                $page['primaryImageOfPage'] = [
                    '@type' => 'ImageObject',
                    'url' => $image,
                    'caption' => $imageAlt,
                ];
            }
            $schemas[] = $page;
            $schemas[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $language === 'ar' ? 'الرئيسية' : 'Home', 'item' => $this->url('home', [], $language)],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $language === 'ar' ? 'الفرص التجارية' : 'Opportunities', 'item' => $this->url('opportunities.index', [], $language)],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $this->plain($opportunity->title, 255), 'item' => $canonical],
            ]];
        }
        $alternates = [];
        if ($public && ! $filtered) {
            foreach (['ar', 'en'] as $locale) {
                $alternates[$locale] = $staticPagePath !== null
                    ? $this->base().'/'.$staticPagePath.'?lang='.$locale
                    : $this->url($route, $parameters, $locale);
            }
        }

        if ($alternates) {
            $alternates['x-default'] = $alternates[config('app.locale') === 'ar' ? 'ar' : 'en'];
        }

        return compact(
            'title',
            'description',
            'canonical',
            'alternates',
            'schemas',
            'image',
            'imageAlt',
            'imageMimeType',
            'imageWidth',
            'imageHeight',
            'language'
        ) + [
            'public' => $public,
            'indexable' => $public && ! $filtered && (bool) config('seo.indexing_enabled'),
        ];
    }
}
