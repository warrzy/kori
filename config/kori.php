<?php

declare(strict_types=1);
use App\Modules\Audit\Providers\AuditServiceProvider;
use App\Modules\Billing\Providers\BillingServiceProvider;
use App\Modules\Cash\Providers\CashServiceProvider;
use App\Modules\CashMovements\Providers\CashMovementsServiceProvider;
use App\Modules\Core\Providers\CoreServiceProvider;
use App\Modules\Dashboard\Providers\DashboardServiceProvider;
use App\Modules\Expenses\Providers\ExpensesServiceProvider;
use App\Modules\Hardware\Providers\HardwareServiceProvider;
use App\Modules\Identity\Providers\IdentityServiceProvider;
use App\Modules\Integrations\Providers\IntegrationsServiceProvider;
use App\Modules\Marketing\Providers\MarketingServiceProvider;
use App\Modules\Messaging\Providers\MessagingServiceProvider;
use App\Modules\Platform\Providers\PlatformServiceProvider;
use App\Modules\Sales\Providers\SalesServiceProvider;
use App\Modules\Tenancy\Providers\TenancyServiceProvider;

/*
|--------------------------------------------------------------------------
| Registre des modules KORI
|--------------------------------------------------------------------------
| Chaque module actif voit son ServiceProvider enregistré et son fichier
| routes.php chargé dans le groupe « web + auth + company ».
| LOT 12 : l'activation sera pilotée par l'abonnement de l'entreprise.
*/

return [
    'modules' => [
        'core' => ['provider' => CoreServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => false],
        // Billing avant les modules métier : les compteurs d'usage s'y enregistrent par tag.
        'billing' => ['provider' => BillingServiceProvider::class, 'lot' => '01.2', 'enabled' => true, 'routes' => false],
        'identity' => ['provider' => IdentityServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => false],
        'tenancy' => ['provider' => TenancyServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => true],
        'cash' => ['provider' => CashServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => true],
        'cash_movements' => ['provider' => CashMovementsServiceProvider::class, 'lot' => '02', 'enabled' => true, 'routes' => true],
        'expenses' => ['provider' => ExpensesServiceProvider::class, 'lot' => '04', 'enabled' => true, 'routes' => true],
        'sales' => ['provider' => SalesServiceProvider::class, 'lot' => '04', 'enabled' => true, 'routes' => true],
        'dashboard' => ['provider' => DashboardServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => true],
        'audit' => ['provider' => AuditServiceProvider::class, 'lot' => '01', 'enabled' => true, 'routes' => true],
        'messaging' => ['provider' => MessagingServiceProvider::class, 'lot' => '01.2', 'enabled' => true, 'routes' => true],
        // Site commercial public + CMS (routes via MarketingServiceProvider::public-routes).
        'marketing' => ['provider' => MarketingServiceProvider::class, 'lot' => '01.4', 'enabled' => true, 'routes' => false],
        'hardware' => ['provider' => HardwareServiceProvider::class, 'lot' => '01.2', 'enabled' => true, 'routes' => true],
        'integrations' => ['provider' => IntegrationsServiceProvider::class, 'lot' => '01.2', 'enabled' => true, 'routes' => true],
        // Super Admin : routes propres (/super-admin, hors groupe « company »), chargées par son provider.
        'platform' => ['provider' => PlatformServiceProvider::class, 'lot' => '01.2', 'enabled' => true, 'routes' => false],
        // 'mobile_money' => LOT 07, 'accounting' => LOT 09, 'sync' => LOT 11
    ],

    // Mot de passe des comptes de démonstration (généré aléatoirement en recette).
    'demo_password' => env('KORI_DEMO_PASSWORD'),

    // Fuseau d'affichage par défaut (R-GEN-04).
    'default_timezone' => 'Africa/Abidjan',

    // SHA de la release déployée (renseigné par deploy/deploy.sh).
    'release' => env('KORI_RELEASE'),

    'billing' => [
        // Offre de l'essai à l'inscription (R-ABO-02) ; modifiable par le Super Admin.
        'default_plan' => env('KORI_DEFAULT_PLAN', 'decouverte'),
        // Délai de grâce avant suspension automatique (R-ABO-06) — décision métier en attente.
        'grace_days' => (int) env('KORI_GRACE_DAYS', 7),
    ],

    'api' => [
        'token_ttl_days' => 90, // R-API-02
    ],

    'platform' => [
        'confirm_password_minutes' => 15, // R-PLA-01
    ],

    'mail' => [
        // Bac à sable actif par défaut hors production (R-MSG-03).
        'sandbox_default' => (bool) env('MAIL_SANDBOX', env('APP_ENV', 'production') !== 'production'),
        // Mailer utilisé en bac à sable (« mailpit » en Docker) ; vide = mailer courant si ce n'est pas smtp.
        'sandbox_mailer' => env('MAIL_SANDBOX_MAILER'),
        // Hors production : forcer le bac à sable sauf dérogation explicite (jamais d'envoi client réel).
        'allow_real_smtp' => (bool) env('MAIL_ALLOW_REAL_SMTP', false),
        // Serveurs SMTP autorisés depuis le Super Admin.
        'allowed_hosts' => ['smtp.hostinger.com', 'smtp.mailersend.net', 'smtp-relay.brevo.com', 'email-smtp.*.amazonaws.com', 'mailpit', 'kori-mailpit', 'localhost', '127.0.0.1'],
    ],

    'marketing' => [
        // Campagnes MailerLite : séparées des e-mails transactionnels (R-MSG-07).
        'mailerlite_api_key' => env('MAILERLITE_API_KEY'),
        'mailerlite_group_id' => env('MAILERLITE_GROUP_ID'),
    ],

    /*
    | Types d'e-mails. configurable=false : e-mail de sécurité toujours envoyé (R-MSG-05).
    | status=planned : architecture prête, événement métier pas encore développé.
    */
    'notifications' => [
        'account.welcome' => ['label' => 'Bienvenue après inscription', 'category' => 'compte', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'account.verify_email' => ['label' => 'Vérification de l\'adresse e-mail', 'category' => 'sécurité', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'account.password_reset' => ['label' => 'Réinitialisation du mot de passe', 'category' => 'sécurité', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'account.password_changed' => ['label' => 'Changement de mot de passe', 'category' => 'sécurité', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'member.invitation' => ['label' => 'Invitation d\'un collaborateur', 'category' => 'équipe', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'member.invitation_accepted' => ['label' => 'Invitation acceptée', 'category' => 'équipe', 'configurable' => true, 'default' => true, 'status' => 'implemented'],
        'member.added' => ['label' => 'Ajout à une entreprise', 'category' => 'équipe', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'cash.session_opened' => ['label' => 'Ouverture de caisse', 'category' => 'caisse', 'configurable' => true, 'default' => false, 'status' => 'implemented'],
        'cash.session_closed' => ['label' => 'Clôture de caisse', 'category' => 'caisse', 'configurable' => true, 'default' => false, 'status' => 'implemented'],
        'cash.difference' => ['label' => 'Écart de caisse', 'category' => 'caisse', 'configurable' => true, 'default' => true, 'status' => 'implemented'],
        'cash.validation_requested' => ['label' => 'Clôture à valider', 'category' => 'caisse', 'configurable' => true, 'default' => true, 'status' => 'implemented'],
        'cash.session_validated' => ['label' => 'Clôture validée', 'category' => 'caisse', 'configurable' => true, 'default' => true, 'status' => 'implemented'],
        'billing.subscription_suspended' => ['label' => 'Suspension de l\'abonnement', 'category' => 'abonnement', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'platform.smtp_test' => ['label' => 'Test d\'envoi', 'category' => 'plateforme', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'platform.company_registered' => ['label' => 'Nouvelle inscription entreprise (admin)', 'category' => 'plateforme', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'marketing.lead_received' => ['label' => 'Demande site (contact / démo / devis)', 'category' => 'marketing', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'marketing.subscription_intent' => ['label' => 'Demande de souscription', 'category' => 'marketing', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'marketing.subscription_ack' => ['label' => 'Accusé de réception souscription (prospect)', 'category' => 'marketing', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'marketing.subscription_reminder' => ['label' => 'Rappel souscription (équipe)', 'category' => 'marketing', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'billing.plan_changed' => ['label' => 'Changement d\'offre (admin)', 'category' => 'abonnement', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'billing.plan_changed_customer' => ['label' => 'Changement d\'offre (client)', 'category' => 'abonnement', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'billing.payment_proof' => ['label' => 'Justificatif de paiement (admin)', 'category' => 'abonnement', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'billing.payment_confirmed' => ['label' => 'Confirmation de paiement (client)', 'category' => 'abonnement', 'configurable' => false, 'default' => true, 'status' => 'implemented'],
        'sales.receipt_pdf' => ['label' => 'Reçu PDF', 'category' => 'ventes', 'configurable' => true, 'default' => true, 'status' => 'planned'],
        'sales.invoice_pdf' => ['label' => 'Facture PDF', 'category' => 'ventes', 'configurable' => true, 'default' => true, 'status' => 'planned'],
        'reports.daily_cash' => ['label' => 'Rapport journalier de caisse', 'category' => 'rapports', 'configurable' => true, 'default' => false, 'status' => 'planned'],
        'reports.monthly' => ['label' => 'Rapport mensuel', 'category' => 'rapports', 'configurable' => true, 'default' => false, 'status' => 'planned'],
        'treasury.alert' => ['label' => 'Alerte de trésorerie', 'category' => 'trésorerie', 'configurable' => true, 'default' => true, 'status' => 'planned'],
        'billing.subscription_expiring' => ['label' => 'Expiration d\'abonnement', 'category' => 'abonnement', 'configurable' => false, 'default' => true, 'status' => 'planned'],
    ],
];
