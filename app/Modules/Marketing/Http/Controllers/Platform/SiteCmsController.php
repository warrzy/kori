<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Modules\Marketing\Enums\LeadStatus;
use App\Modules\Marketing\Enums\LeadType;
use App\Modules\Marketing\Enums\PageStatus;
use App\Modules\Marketing\Models\FaqItem;
use App\Modules\Marketing\Models\SiteLead;
use App\Modules\Marketing\Models\SiteMedia;
use App\Modules\Marketing\Models\SitePage;
use App\Modules\Marketing\Models\SiteSetting;
use App\Modules\Marketing\Models\SubscriptionIntent;
use App\Modules\Platform\Services\PlatformAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CMS Super Admin — site commercial (R-MKT-02, R-PLA-03).
 */
final class SiteCmsController extends Controller
{
    /** Slug réservé à l'éditeur `/super-admin/site/accueil` — non renommable via l'éditeur pages. */
    public const string HOME_SLUG = 'home';

    public function __construct(private readonly PlatformAudit $audit) {}

    public function dashboard(): Response
    {
        return Inertia::render('Platform/Site/Dashboard', [
            'stats' => [
                'pages' => SitePage::query()->count(),
                'pages_published' => SitePage::query()->where('status', PageStatus::Published)->count(),
                'faqs' => FaqItem::query()->count(),
                'leads_new' => SiteLead::query()->where('status', LeadStatus::New)->count(),
                'contacts_new' => SiteLead::query()->where('type', LeadType::Contact)->where('status', LeadStatus::New)->count(),
                'demos_new' => SiteLead::query()->where('type', LeadType::Demo)->where('status', LeadStatus::New)->count(),
                'intents_submitted' => SubscriptionIntent::query()->where('status', 'submitted')->count(),
                'media' => SiteMedia::query()->count(),
            ],
        ]);
    }

    /**
     * Édition de la page d'accueil publique (slug `home`) — brouillon / publication / aperçu.
     */
    public function home(): Response
    {
        $page = $this->homePage();

        return Inertia::render('Platform/Site/Home', [
            'page' => $page->toPresentation(),
            'previewUrl' => route('platform.site.pages.preview', $page),
        ]);
    }

    public function updateHome(Request $request): RedirectResponse
    {
        $page = $this->homePage();
        $data = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'status' => ['required', Rule::enum(PageStatus::class)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'array'],
            'body.hero_title' => ['nullable', 'string', 'max:200'],
            'body.hero_subtitle' => ['nullable', 'string', 'max:500'],
            'body.content' => ['nullable', 'string', 'max:20000'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ]);

        $status = $data['status'] ?? null;
        $isPublished = $status === PageStatus::Published || $status === PageStatus::Published->value;
        if ($isPublished) {
            $data['published_at'] = $page->published_at ?? now();
        }

        // Slug fixe pour l'accueil public — jamais modifié ici.
        $data['slug'] = self::HOME_SLUG;
        $page->update($data);
        $this->audit->log('platform.site_home_updated', $page, ['changes' => array_keys($page->getChanges())]);

        return back()->with('success', 'Page d\'accueil enregistrée.');
    }

    public function pages(): Response
    {
        // L'accueil s'édite uniquement via /super-admin/site/accueil (slug verrouillé).
        $pages = SitePage::query()
            ->where('slug', '!=', self::HOME_SLUG)
            ->orderBy('slug')
            ->get()
            ->map(fn (SitePage $p) => $p->toPresentation())
            ->all();

        return Inertia::render('Platform/Site/Pages', [
            'pages' => $pages,
            'homeEditorUrl' => route('platform.site.home'),
        ]);
    }

    public function storePage(Request $request): RedirectResponse
    {
        $data = $this->validatePage($request);
        abort_if(($data['slug'] ?? null) === self::HOME_SLUG, 422, 'La page d\'accueil s\'édite depuis /super-admin/site/accueil.');

        $page = SitePage::query()->create($data);
        $this->audit->log('platform.site_page_created', $page);

        return back()->with('success', 'Page « '.$page->title.' » créée.');
    }

    public function updatePage(Request $request, SitePage $page): RedirectResponse
    {
        abort_if($page->slug === self::HOME_SLUG, 422, 'La page d\'accueil s\'édite depuis /super-admin/site/accueil.');

        $data = $this->validatePage($request, $page);
        abort_if(($data['slug'] ?? null) === self::HOME_SLUG, 422, 'Le slug « home » est réservé à la page d\'accueil.');

        $page->update($data);
        $this->audit->log('platform.site_page_updated', $page, ['changes' => array_keys($page->getChanges())]);

        return back()->with('success', 'Page « '.$page->title.' » mise à jour.');
    }

    public function publishPage(SitePage $page): RedirectResponse
    {
        // Accueil : publication autorisée (boutons de /accueil) ; slug inchangé.
        $page->forceFill([
            'status' => PageStatus::Published,
            'published_at' => $page->published_at ?? now(),
        ])->save();
        $this->audit->log('platform.site_page_published', $page);

        return back()->with('success', 'Page publiée.');
    }

    public function unpublishPage(SitePage $page): RedirectResponse
    {
        $page->forceFill(['status' => PageStatus::Draft])->save();
        $this->audit->log('platform.site_page_unpublished', $page);

        return back()->with('success', 'Page repassée en brouillon.');
    }

    public function previewPage(SitePage $page): Response
    {
        return Inertia::render('Marketing/Site/Preview', [
            'cms' => $page->toPresentation(),
            'preview' => true,
            'nav' => [],
            'seo' => [
                'title' => '[Aperçu] '.$page->title,
                'description' => $page->seo_description ?? '',
                'noindex' => true,
            ],
        ]);
    }

    public function faqs(): Response
    {
        return Inertia::render('Platform/Site/Faqs', [
            'faqs' => FaqItem::query()->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (FaqItem $f) => $f->toPresentation())->all(),
        ]);
    }

    public function storeFaq(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:5', 'max:255'],
            'answer' => ['required', 'string', 'min:5', 'max:10000'],
            'category' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_published' => ['required', 'boolean'],
        ]);
        $faq = FaqItem::query()->create($data);
        $this->audit->log('platform.site_faq_created', $faq);

        return back()->with('success', 'Question FAQ ajoutée.');
    }

    public function updateFaq(Request $request, FaqItem $faq): RedirectResponse
    {
        $data = $request->validate([
            'question' => ['required', 'string', 'min:5', 'max:255'],
            'answer' => ['required', 'string', 'min:5', 'max:10000'],
            'category' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_published' => ['required', 'boolean'],
        ]);
        $faq->update($data);
        $this->audit->log('platform.site_faq_updated', $faq);

        return back()->with('success', 'Question FAQ mise à jour.');
    }

    public function destroyFaq(FaqItem $faq): RedirectResponse
    {
        $this->audit->log('platform.site_faq_deleted', $faq);
        $faq->delete();

        return back()->with('success', 'Question FAQ supprimée.');
    }

    public function seo(): Response
    {
        return Inertia::render('Platform/Site/Seo', [
            'seoDefaults' => SiteSetting::getValue('seo_defaults', [
                'title' => 'KORI CAISSE — Gestion de caisse OHADA',
                'description' => 'Solution SaaS de gestion de caisse pour l\'espace OHADA.',
            ]),
            'leadsNotifyEmail' => SiteSetting::getValue('leads_notify_email', ''),
            'isProduction' => app()->isProduction(),
        ]);
    }

    public function updateSeo(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'seo_defaults.title' => ['required', 'string', 'max:120'],
            'seo_defaults.description' => ['required', 'string', 'max:320'],
            'leads_notify_email' => ['nullable', 'email:filter', 'max:255'],
        ]);
        SiteSetting::putValue('seo_defaults', $data['seo_defaults']);
        SiteSetting::putValue('leads_notify_email', $data['leads_notify_email'] ?? null);
        $this->audit->log('platform.site_seo_updated');

        return back()->with('success', 'Paramètres SEO enregistrés.');
    }

    public function contacts(): Response
    {
        return $this->leadsIndex(LeadType::Contact->value, 'Contacts', 'Messages du formulaire contact');
    }

    public function demoRequests(): Response
    {
        return $this->leadsIndex(LeadType::Demo->value, 'Demandes de démonstration', 'Demandes démo du site commercial');
    }

    public function leads(Request $request): Response
    {
        $type = $request->string('type')->toString();

        return $this->leadsIndex(
            $type !== '' && LeadType::tryFrom($type) ? $type : '',
            'Demandes',
            'Contact, démo, devis, partenariat',
        );
    }

    private function leadsIndex(string $type, string $title, string $subtitle): Response
    {
        $q = SiteLead::query()->orderByDesc('id');
        if ($type !== '') {
            $q->where('type', $type);
        }

        return Inertia::render('Platform/Site/Leads', [
            'leads' => $q->limit(100)->get()->map(fn (SiteLead $l) => $l->toPresentation())->all(),
            'filter' => $type,
            'types' => array_map(fn (LeadType $t) => ['value' => $t->value, 'label' => $t->label()], LeadType::cases()),
            'sectionTitle' => $title,
            'sectionSubtitle' => $subtitle,
        ]);
    }

    /**
     * Résout la page d'accueil sans jamais écraser un contenu déjà enregistré.
     * firstOrCreate n'écrit les valeurs par défaut que si le slug `home` est absent.
     */
    private function homePage(): SitePage
    {
        return SitePage::query()->firstOrCreate(
            ['slug' => self::HOME_SLUG],
            [
                'title' => 'Accueil',
                'status' => PageStatus::Draft,
                'excerpt' => null,
                'body' => [
                    'hero_title' => "La caisse claire pour l'espace OHADA",
                    'hero_subtitle' => "KORI CAISSE aide les entreprises d'Afrique de l'Ouest et Centrale à ouvrir, suivre et clôturer leurs caisses avec traçabilité.",
                    'content' => '',
                ],
                'seo_title' => 'KORI CAISSE — Gestion de caisse OHADA',
                'seo_description' => 'Solution SaaS de gestion de caisse pour les entreprises d\'Afrique de l\'Ouest et Centrale, conforme OHADA / SYSCOHADA.',
                'published_at' => null,
            ],
        );
    }

    public function markLeadHandled(SiteLead $lead): RedirectResponse
    {
        $lead->forceFill(['status' => LeadStatus::Handled])->save();
        $this->audit->log('platform.site_lead_handled', $lead);

        return back()->with('success', 'Demande marquée comme traitée.');
    }

    public function media(): Response
    {
        return Inertia::render('Platform/Site/Media', [
            'media' => SiteMedia::query()->orderByDesc('id')->limit(100)->get()
                ->map(fn (SiteMedia $m) => $m->toPresentation())->all(),
        ]);
    }

    public function uploadMedia(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,gif,svg,pdf'],
            'alt' => ['nullable', 'string', 'max:255'],
        ], [
            'file.required' => 'Choisissez un fichier.',
            'file.max' => 'Le fichier ne doit pas dépasser 5 Mo.',
            'file.mimes' => 'Formats acceptés : JPG, PNG, WebP, GIF, SVG, PDF.',
        ]);

        $file = $request->file('file');
        $disk = 'local';
        $path = $file->store('site-media/'.now()->format('Y/m'), $disk);

        $media = SiteMedia::query()->create([
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize() ?: 0,
            'alt' => $request->input('alt'),
            'uploaded_by' => $request->user()?->getAuthIdentifier(),
        ]);
        $this->audit->log('platform.site_media_uploaded', $media);

        return back()->with('success', 'Média téléversé.');
    }

    public function downloadMedia(SiteMedia $media): StreamedResponse
    {
        abort_unless(Storage::disk($media->disk)->exists($media->path), 404);

        return Storage::disk($media->disk)->download($media->path, $media->original_name);
    }

    public function destroyMedia(SiteMedia $media): RedirectResponse
    {
        Storage::disk($media->disk)->delete($media->path);
        $this->audit->log('platform.site_media_deleted', $media);
        $media->delete();

        return back()->with('success', 'Média supprimé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePage(Request $request, ?SitePage $page = null): array
    {
        $data = $request->validate([
            'slug' => [
                'required',
                'string',
                'regex:/^[a-z0-9-]{2,80}$/',
                Rule::notIn([self::HOME_SLUG]),
                Rule::unique('site_pages', 'slug')->ignore($page?->id),
            ],
            'title' => ['required', 'string', 'min:2', 'max:160'],
            'status' => ['required', Rule::enum(PageStatus::class)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'array'],
            'body.hero_title' => ['nullable', 'string', 'max:200'],
            'body.hero_subtitle' => ['nullable', 'string', 'max:500'],
            'body.content' => ['nullable', 'string', 'max:20000'],
            'body.sections' => ['nullable', 'array'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'og_image_path' => ['nullable', 'string', 'max:255'],
        ], [
            'slug.regex' => 'Le slug ne contient que des minuscules, chiffres et tirets.',
            'slug.not_in' => 'Le slug « home » est réservé — éditez l\'accueil depuis /super-admin/site/accueil.',
        ]);

        $status = $data['status'] ?? null;
        $isPublished = $status === PageStatus::Published || $status === PageStatus::Published->value;
        if ($isPublished) {
            $data['published_at'] = $page !== null && $page->published_at !== null ? $page->published_at : now();
        }

        return $data;
    }
}
