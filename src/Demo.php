<?php

namespace Klxm\FluidDemo;

use Klxm\Fluid\Api;
use Klxm\Fluid\ApiError;
use Klxm\Fluid\BlockModule;
use Klxm\Fluid\Editing;
use Klxm\Fluid\Kit;
use Klxm\Fluid\LayoutBlock;
use Klxm\Fluid\Address;
use Redaxo\Core\Addon\ExtensionPoint\AddonsBooted;
use Redaxo\Core\Http\ExtensionPoint\ResponseOutputFilter;
use Yakamara\YRewrite\YRewrite;
use Klxm\Fluid\BlockData;
use Klxm\Fluid\Settings;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleCache;
use Redaxo\Core\Content\ArticleRevision;
use Redaxo\Core\Content\ExtensionPoint\ArticleContentRendering;
use Redaxo\Core\Content\ExtensionPoint\ArticleContentUpdated;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionLevel;
use Redaxo\Core\ExtensionPoint\ExtensionPoint;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Security\BackendLogin;
use Redaxo\Core\Security\User;
use Redaxo\Core\Translation\I18n;
use Throwable;

use function array_key_exists;
use function array_slice;
use function count;
use function in_array;
use function is_array;
use function is_file;
use function is_scalar;
use function preg_match_all;
use function str_starts_with;
use function strlen;

use const ARRAY_FILTER_USE_KEY;
use const ENT_QUOTES;
use const JSON_UNESCAPED_SLASHES;
use const JSON_UNESCAPED_UNICODE;
use const PREG_OFFSET_CAPTURE;

/**
 * Demo für fluid: Besucher probieren das Bearbeiten auf der Website aus – ohne Anmeldung, ohne dass etwas gespeichert wird.
 *
 * Ablauf:
 *  - Admin schaltet die Demo unter Website → Demo ein und wählt einen Benutzer ohne Admin-Rechte (dessen Rechte gelten).
 *  - Besucher sehen einen Knopf „Demo starten“. Erst nach Klick und Prüfung (Gate) gibt es ein Demo-Cookie – vorher
 *    keine Leiste und keinen Gastzugang.
 *  - Mit Cookie meldet fluid den Besucher als Gast an (FLUID_GUEST_USER). Gäste arbeiten in der Live-Fassung, aber nur in
 *    einer Datenbank-Transaktion: Jede Anfrage bereitet die Seite vor (prepare: Offline-Blöcke und interne Felder weg),
 *    spielt die im Browser gemerkten Aktionen ab (localStorage, assets/demo.js), führt die aktuelle Aktion aus und rollt
 *    alles zurück. Gespeichert wird nie etwas. Neue Blöcke bekommen feste IDs (PIN_BASE + n), damit sie bei jedem
 *    Durchlauf gleich heißen.
 *  - Erlaubt sind nur Block-Aktionen, Seiteneinstellungen und Kurzlinks dieser Seite (WRITES, READS); Veröffentlichen
 *    zeigt nur einen Hinweis. Das Routing läuft dabei ohne Cache-Dateien (restorePaths), Titel und Online-Status
 *    bleiben unverändert (guard). Alles andere
 *    lehnt fluid für Gäste ohnehin ab (Api: Gäste nur über FLUID_API_ACTION).
 */
final class Demo
{
    /** German kit texts (source „Sie“) => „du“ form, see FLUID_SITE_TRANSLATIONS */
    private const array DU_TEXTS = [
        'Wie lesen Sie am besten?' => 'Wie liest du am besten?',
        'Wählen Sie, was Ihnen hilft. Sie können alles jederzeit ändern.' => 'Wähl, was dir hilft. Du kannst alles jederzeit ändern.',
        'Ihr Gerät wünscht reduzierte Bewegung – „Voll“ hebt das nur für diese Website auf.' => 'Dein Gerät wünscht reduzierte Bewegung – „Voll“ hebt das nur für diese Website auf.',
        'Alle Einstellungen zurückgesetzt, es gelten die Einstellungen Ihres Geräts.' => 'Alle Einstellungen zurückgesetzt, es gelten die Einstellungen deines Geräts.',
        'Folgen Sie uns' => 'Folge uns',
        'Wonach suchen Sie?' => 'Wonach suchst du?',
        'Beim Abspielen lädt {provider} ({company}) das Video. Dabei werden Daten wie Ihre IP-Adresse an {provider} übertragen.' => 'Beim Abspielen lädt {provider} ({company}) das Video. Dabei werden Daten wie deine IP-Adresse an {provider} übertragen.',
    ];

    public const string POST = 'fluid_demo';
    /** Aktionen, die der Browser sich merkt und bei jeder Anfrage wiederholen lässt */
    public const array WRITES = ['save', 'add', 'move', 'reorder', 'col_move', 'paste', 'duplicate', 'status', 'delete',
        'page_save', 'shortlink_add', 'shortlink_delete'];
    /** Nur lesende Aktionen (ohne Verlauf, Entwürfe, Aktivität, Seitenbaum – dort stünden Namen der Redaktion und Offline-Seiten) */
    public const array READS = ['form', 'preview', 'render', 'copy', 'design', 'page', 'seo_advice'];   // design: nur Vorschau, Speichern (design_save) bleibt gesperrt

    /** Cookie mit dem Kit, das ein Besucher in der Demo ausprobiert */
    public const string KIT_COOKIE = 'fluid_demo_kit';
    private const int PIN_BASE = 1_900_000_000;
    private const int MAX_OPS = 60;
    private const int MAX_BYTES = 200_000;

    private static ?bool $active = null;
    private static bool $running = false;
    private static int $seq = 0;
    private static bool $pinned = false;

    /** Demo eingeschaltet (Einstellung und Demo-Benutzer vorhanden) */
    public static function enabled(): bool
    {
        return (bool) Settings::get('demo', false) && null !== self::user();
    }

    /** Diese Anfrage gehört zu einer gestarteten Demo: Website, Demo an, Demo-Cookie gültig, niemand im Backend angemeldet */
    public static function active(): bool
    {
        return self::$active ??= Core::isFrontend() && self::enabled() && Gate::valid() && null === BackendLogin::createUser();
    }

    /** Benutzer, dessen Rechte die Demo verwendet – nie mit Admin-Rechten */
    public static function user(): ?User
    {
        $login = (string) Settings::get('demo_user', '');
        $user = '' === $login ? null : User::forLogin($login);

        return $user && !$user->admin ? $user : null;
    }

    /** Auswahl für die Einstellung „Demo-Benutzer“: aktive Benutzer ohne Admin-Rechte */
    public static function userOptions(): array
    {
        $out = ['' => I18n::rawMsg('fluid_demo_settings_choose')];
        foreach (Sql::factory()->getArray('SELECT login, name FROM rex_user WHERE admin = 0 AND status = 1 ORDER BY name, login') as $u) {
            $out[(string) $u['login']] = trim((string) $u['name']) ?: (string) $u['login'];
        }

        return $out;
    }

    public static function boot(): void
    {
        // Einstellungen in fluid (Website → Demo, nur Admins)
        Extension::register('FLUID_SETTINGS_SCHEMA', static function (ExtensionPoint $ep): array {
            return (array) $ep->subject + ['demo' => ['label' => I18n::rawMsg('fluid_demo_settings_tab'), 'fields' => [
                ['name' => 'demo', 'label' => I18n::rawMsg('fluid_demo_settings_enable'), 'type' => 'bool', 'default' => false,
                    'help' => I18n::rawMsg('fluid_demo_settings_enable_help')],
                ['name' => 'demo_user', 'label' => I18n::rawMsg('fluid_demo_settings_user'), 'type' => 'select', 'options' => self::userOptions(),
                    'help' => I18n::rawMsg('fluid_demo_settings_user_help')],
                ['name' => 'demo_button', 'label' => I18n::rawMsg('fluid_demo_settings_button'), 'type' => 'text', 'max' => 40, 'placeholder' => I18n::rawMsg('fluid_demo_start')],
                ['name' => 'demo_text', 'label' => I18n::rawMsg('fluid_demo_settings_text'), 'type' => 'text', 'max' => 160, 'placeholder' => I18n::rawMsg('fluid_demo_notice_text')],
                ['name' => 'demo_banner', 'label' => I18n::rawMsg('fluid_demo_settings_banner'), 'type' => 'bool', 'default' => false,
                    'help' => I18n::rawMsg('fluid_demo_settings_banner_help')],
                ['name' => 'demo_banner_text', 'label' => I18n::rawMsg('fluid_demo_settings_banner_text'), 'type' => 'text', 'max' => 200, 'placeholder' => I18n::rawMsg('fluid_demo_banner_text')],
                ['name' => 'demo_operator', 'label' => I18n::rawMsg('fluid_demo_settings_operator'), 'type' => 'text', 'max' => 80, 'width' => 'half', 'placeholder' => I18n::rawMsg('fluid_demo_settings_operator_placeholder')],
                ['name' => 'demo_operator_url', 'label' => I18n::rawMsg('fluid_demo_settings_operator_url'), 'type' => 'text', 'max' => 200, 'width' => 'half', 'placeholder' => 'https://…'],
            ]]];
        });

        if (!Core::isFrontend()) {
            return;
        }

        // Einlass (?fluid_demo_gate=challenge|start|end) – nach allen AddOns
        if ('' !== ($step = Request::get(Gate::PARAM, 'string', ''))) {
            Extension::register(AddonsBooted::class, static fn () => Gate::handle($step));

            return;
        }

        // Gastzugang für fluid – nur mit gültigem Demo-Cookie; Gäste arbeiten in der Live-Fassung (immer zurückgerollt)
        Extension::register('FLUID_GUEST_USER', static function (ExtensionPoint $ep): ?User {
            if (!self::active()) {
                return $ep->subject;
            }
            Editing::guestRevision(ArticleRevision::LIVE);

            return self::user();
        });

        // Kit zum Ausprobieren (Knopf „Kit: …“ in der Leiste): nur in einer gestarteten Demo, nur in diesem Browser.
        // Unbekannte Schlüssel verwirft fluid selbst (Kit::active fällt dann auf die Einstellung zurück).
        Extension::register('FLUID_KIT', static function (ExtensionPoint $ep): string {
            $kit = (string) ($_COOKIE[self::KIT_COOKIE] ?? '');

            return self::active() && preg_match('~^[a-z][a-z0-9-]{1,30}$~', $kit) ? $kit : (string) $ep->subject;
        });

        // The demo addresses visitors with „du“: German texts of the kit in the informal form
        Extension::register('FLUID_SITE_TRANSLATIONS', static function (ExtensionPoint $ep): array {
            $table = (array) $ep->subject;

            return 'de' === $ep->getParam('code') ? self::DU_TEXTS + $table : $table;
        });

        // Aktionen des Editors für Gäste übernehmen
        Extension::register('FLUID_API_ACTION', static function (ExtensionPoint $ep): mixed {
            if (!$ep->getParam('guest') || !self::active()) {
                return $ep->subject;
            }
            if (Gate::limited('api')) {
                throw new ApiError(self::t('too_many_actions'), 429);
            }
            [$result, $state] = self::run($ep->getParam('article'), $ep->getParam('user'), (string) $ep->getParam('action'), $ep->getParam('run'), $ep->getParam('state'));

            return ['result' => ['demo' => true] + $result, 'state' => $state];
        });

        // Editor: Hinweis-Leiste, Skript, keine Auswahl aus Medienpool/Linkmap
        Extension::register('FLUID_EDITOR_CONFIG', static function (ExtensionPoint $ep): array {
            $cfg = (array) $ep->subject;
            if (!self::active() || !Editing::isGuest()) {
                return $cfg;
            }
            /** @var Article $article */
            $article = $ep->getParam('article');
            $addon = DemoAddon::instance();
            // mehrere Kits: Knopf „Kit: …“ schaltet zum nächsten (Cookie, nur dieser Browser)
            // only kits of the same family: one with its own framework and few elements would leave gaps on these pages
            $root = array_last(Kit::active()->lineage());
            $kits = array_filter(Kit::options(), static fn (string $key): bool => array_last(Kit::get($key)?->lineage() ?? []) === $root, ARRAY_FILTER_USE_KEY);
            $kit = Kit::active()->key();
            $kitButton = count($kits) > 1 ? [['label' => self::t('kit_button', $kits[$kit] ?? $kit), 'event' => 'fluid-demo:kit']] : [];
            $cfg['notice'] = ['tag' => self::t('notice_tag'), 'text' => (string) Settings::get('demo_text', '') ?: self::t('notice_text'),
                'buttons' => [...$kitButton, ['label' => self::t('reset'), 'event' => 'fluid-demo:reset', 'hidden' => true], ['label' => self::t('end'), 'event' => 'fluid-demo:end']]];
            $cfg['demo'] = ['key' => 'fluid-demo:' . $article->id . ':' . $article->languageId, 'gate' => self::gateUrl(), 'maxOps' => self::MAX_OPS,
                'kit' => $kit, 'kits' => array_keys($kits), 'kitCookie' => self::KIT_COOKIE, 'texts' => self::scriptTexts()];
            $cfg['scripts'] = [...(array) ($cfg['scripts'] ?? []), $addon->getAssetsUrl('demo.js') . '?v=' . DemoAddon::version('demo.js')];
            // page settings (addresses, SEO, shortlinks): the demo replays them safely, so the role decides (fluid keeps them off for guests)
            $user = self::user();
            $cfg['can'] = ['publish' => true, 'version' => true,
                'editArticle' => null !== $user && $user->hasPerm('editArticle[]'), 'editCategory' => null !== $user && $user->hasPerm('editCategory[]')] + (array) ($cfg['can'] ?? []);

            return $cfg;
        });

        // Neue Blöcke während der Demo auf feste IDs setzen
        Extension::register(ArticleContentUpdated::NAME, static function (ArticleContentUpdated $ep): void {
            if (self::$running && 'slice_added' === $ep->action && $ep->slice) {
                Sql::factory()->setQuery('UPDATE rex_article_slice SET id = ? WHERE id = ?', [self::PIN_BASE + ++self::$seq, $ep->slice->id]);
                self::$pinned = true;
            }
        }, ExtensionLevel::Early);

        // Seite für Gäste: im Bearbeiten-Modus bzw. mit gemerkten Änderungen (POST fluid_demo) unter einer Transaktion rendern
        if ('' === Request::get(Api::PARAM, 'string')) {
            Extension::register(ArticleContentRendering::class, static function (ArticleContentRendering $ep): void {
                $article = Article::getCurrent();
                $ops = self::ops();
                if (!self::active() || !$article || self::$running || (!Editing::requested() && !$ops) || !($user = Editing::user()) || !Editing::isGuest()) {
                    return;
                }
                if (Gate::limited('api')) {
                    return;   // zu viele Anfragen: Seite ohne Änderungen
                }
                $content = $ep->content;
                $content->eval = true;   // aus der Datenbank (Transaktion), nicht aus dem Cache
                $content->sliceRevision = ArticleRevision::LIVE;
                Sql::factory()->beginTransaction();
                self::$running = true;
                self::prepare($article);
                self::replay($article, $user, $ops);
                $finish = static function () use ($article): void {
                    if (!self::$running) {
                        return;
                    }
                    self::$running = false;
                    $sql = Sql::factory();
                    if ($sql->inTransaction()) {
                        $sql->rollBack();
                    }
                    self::restorePaths();
                    self::resetCounter();
                    ArticleCache::delete($article->id, $article->languageId);
                };
                Extension::register(ResponseOutputFilter::class, static function (ExtensionPoint $ep) use ($finish): string {
                    $finish();

                    return (string) $ep->subject;
                }, ExtensionLevel::Late);
                register_shutdown_function($finish);
            });
        }

        // Hinweis „Demo-Website“ ganz oben auf jeder Seite (für alle, unabhängig davon, ob die Demo gestartet ist)
        Extension::register(ResponseOutputFilter::class, static function (ExtensionPoint $ep): string {
            $html = (string) $ep->subject;
            if (!Settings::get('demo_banner', false) || !preg_match('~<body\b[^>]*>~i', $html, $m, PREG_OFFSET_CAPTURE)) {
                return $html;
            }
            $pos = $m[0][1] + strlen($m[0][0]);

            return substr($html, 0, $pos) . self::banner() . substr($html, $pos);
        }, ExtensionLevel::Late);

        // Knopf „Demo starten“ für Besucher (Demo an, noch nicht gestartet, niemand angemeldet)
        Extension::register(ResponseOutputFilter::class, static function (ExtensionPoint $ep): string {
            $html = (string) $ep->subject;
            if (!self::enabled() || Gate::valid() || null !== BackendLogin::createUser() || !str_contains($html, '</body>')) {
                return $html;
            }
            $addon = DemoAddon::instance();
            $label = (string) Settings::get('demo_button', '') ?: self::t('start');
            $tag = '<script src="' . htmlspecialchars($addon->getAssetsUrl('demo-start.js') . '?v=' . DemoAddon::version('demo-start.js')) . '" defer'
                . ' data-gate="' . htmlspecialchars(self::gateUrl()) . '" data-label="' . htmlspecialchars($label)
                . '" data-texts="' . htmlspecialchars((string) json_encode(self::scriptTexts(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"></script>';
            $pos = strripos($html, '</body>');

            return substr($html, 0, $pos) . $tag . substr($html, $pos);
        }, ExtensionLevel::Late);
    }

    /** Streifen „Demo-Website … Betrieben von …“ (eigene Stile, lesbar auf jedem Kit) */
    public static function banner(): string
    {
        $e = static fn (string $v) => htmlspecialchars($v, ENT_QUOTES);
        $text = trim((string) Settings::get('demo_banner_text', '')) ?: self::t('banner_text');
        $name = trim((string) Settings::get('demo_operator', ''));
        $url = trim((string) Settings::get('demo_operator_url', ''));
        $by = '' === $name ? '' : ' <span class="fdb__by">' . self::t('banner_by', preg_match('~^https?://~', $url) ? '<a href="' . $e($url) . '" rel="noopener">' . $e($name) . '</a>' : $e($name)) . '</span>';

        return '<style>.fdb{position:relative;z-index:50;padding:.5rem 1rem;background:#fff4d6;color:#3d2e00;border-bottom:1px solid #e9cf86;font:500 .875rem/1.45 system-ui,sans-serif;text-align:center}'
            . '.fdb strong{color:inherit}.fdb a{color:#3d2e00;font-weight:700;text-decoration:underline;text-underline-offset:.15em}.fdb a:focus-visible{outline:2px solid #3d2e00;outline-offset:2px}.fdb__by{white-space:nowrap}'
            . '@media (prefers-color-scheme:dark){.fdb{background:#3d2e00;color:#fff4d6;border-color:#6b5310}.fdb a{color:#fff4d6}.fdb a:focus-visible{outline-color:#fff4d6}}'
            . '.fdb__start{display:inline-flex;align-items:center;gap:.4rem;min-height:2rem;margin:.15rem 0 .15rem .75rem;padding:0 .9rem;border:0;border-radius:999px;background:#1d2230;color:#fff;font:700 .875rem/1 system-ui,sans-serif;cursor:pointer;vertical-align:middle}'
            . '.fdb__start:hover{background:#2b3245}.fdb__start:focus-visible{outline:3px solid #8a96ff;outline-offset:2px}.fdb__start[hidden]{display:none}</style>'
            . '<div class="fdb" role="note"><strong>' . $e(self::t('banner_label')) . '</strong> ' . $e($text) . $by
            // Knopf zum Start (demo-start.js blendet ihn ein, wenn die Demo startbar ist – ohne JavaScript bleibt er verborgen)
            . '<button type="button" class="fdb__start" data-fluid-demo-start hidden>' . $e((string) Settings::get('demo_button', '') ?: self::t('start')) . ' →</button></div>';
    }

    private static function gateUrl(): string
    {
        // mit der Sprache der Seite, damit der Einlass in ihr antwortet (Gate::handle läuft, bevor fluid die Sprache setzt)
        return Address::base() . '/?' . Gate::LANG . '=' . rawurlencode(self::locale()) . '&' . Gate::PARAM . '=';
    }

    /**
     * Sprache der Texte für Besucher: die Sprache der Seite (Einlass: Parameter fluid_demo_lang), nicht die Backend-Sprache
     * eines angemeldeten Redakteurs.
     */
    public static function locale(): string
    {
        $locales = I18n::getLocales();
        $want = Request::get(Gate::LANG, 'string', '');
        if ('' !== $want && in_array($want, $locales, true)) {
            return $want;
        }
        $code = (string) (Language::getCurrent()->code ?? '');
        foreach ($locales as $l) {
            if ('' !== $code && str_starts_with($l, $code . '_')) {
                return $l;
            }
        }

        return I18n::getLocale();
    }

    /** Text für Besucher (Schlüssel fluid_demo_* ohne Präfix) in der Sprache der Seite, nicht maskiert */
    public static function t(string $key, string|int ...$args): string
    {
        return I18n::rawMsgInLocale('fluid_demo_' . $key, self::locale(), ...$args);
    }

    /**
     * Texte der Skripte (demo-start.js, demo.js) in der Sprache der Seite: Schlüssel fluid_demo_js_* ohne Präfix.
     *
     * @return array<string, string>
     */
    public static function scriptTexts(): array
    {
        $file = DemoAddon::instance()->getPath('lang/de_de.lang');
        if (!is_file($file) || !preg_match_all('~^fluid_demo_js_([a-z0-9_]+)\s*=~m', (string) file_get_contents($file), $m)) {
            return [];
        }
        $out = [];
        foreach ($m[1] as $key) {
            $out[$key] = self::t('js_' . $key);
        }

        return $out;
    }

    /**
     * Aktion des Editors für Gäste: Seite vorbereiten, gemerkte Änderungen wiederholen, Aktion ausführen, Stand ermitteln,
     * alles zurückrollen.
     *
     * @param callable(): array $action
     * @param callable(): array $state
     * @return array{0: array, 1: array}
     */
    public static function run(Article $article, User $user, string $name, callable $action, callable $state): array
    {
        if ('publish' === $name) {
            return [['message' => self::t('publish_note'), 'demo' => 'publish'], ['draft' => true, 'workVersion' => true]];
        }
        if (!in_array($name, self::WRITES, true) && !in_array($name, self::READS, true)) {
            throw new ApiError(self::t('not_available'), 403);
        }
        $sql = Sql::factory();
        $sql->beginTransaction();
        self::$running = true;
        try {
            self::prepare($article);
            self::replay($article, $user, self::ops());
            self::guard($name, $article);
            $result = $action();
            $st = $state();
        } finally {
            self::$running = false;
            $sql->rollBack();
            self::restorePaths();
            self::resetCounter();
            ArticleCache::delete($article->id, $article->languageId);
        }

        return [self::explain($name, $result), $st];
    }

    /**
     * Page settings in the demo: title and online status stay as they are – renaming would write navigation caches
     * (files) outside the transaction, and so would the address (yrewrite). SEO fields and shortlinks only touch the database.
     */
    private static function guard(string $name, Article $article): void
    {
        if ('page_save' === $name) {
            $_POST['name'] = $article->name;
            $_POST['online'] = $article->isOnline() ? '1' : '';
            unset($_POST['slug']);   // yrewrite writes its path file
        }
    }

    /**
     * Results for guests: a changed address or a shortlink only exists while the demo replays this page – addresses
     * themselves are resolved before that, so the editor stays on this page instead of opening the new address.
     *
     * @param array<string, mixed> $result
     * @return array<string, mixed>
     */
    private static function explain(string $name, array $result): array
    {
        return match ($name) {
            'page_save' => ['url' => null, 'reload' => true, 'message' => self::t('page_saved')] + $result,
            'shortlink_add' => ['message' => self::t('shortlink_added')] + $result,
            default => $result,
        };
    }

    /**
     * Zähler für neue Block-IDs zurücksetzen. Die festen IDs neuer Blöcke (PIN_BASE + n) heben bei MariaDB/MySQL 8 den
     * AUTO_INCREMENT dauerhaft an – das Zurückrollen nimmt das nicht zurück. Ohne Rücksetzen bekämen danach auch echte Blöcke
     * IDs ab PIN_BASE und die Demo-IDs kollidierten. „= 1“ setzt den Zähler auf die höchste vorhandene ID + 1 (außerhalb der
     * Transaktion, ALTER TABLE beendet sonst die Transaktion).
     */
    private static function resetCounter(): void
    {
        if (!self::$pinned) {
            return;
        }
        self::$pinned = false;
        try {
            Sql::factory()->setQuery('ALTER TABLE rex_article_slice AUTO_INCREMENT = 1');
        } catch (Throwable) {
            // ohne Recht ALTER: Zähler bleibt hoch – neue echte Blöcke liegen dann im Bereich PIN_BASE (siehe README)
        }
    }

    /**
     * Ausgangsstand der Demo (nur innerhalb der Transaktion): Live-Fassung, wie Besucher sie sehen.
     * Offline-Blöcke und Spalten von Offline-Layouts entfernen, interne Felder leeren (Empfänger, Bestätigungstexte,
     * Platzhalter … – BlockData::TEXT_EXCLUDED und Felder mit 'search' => false).
     */
    private static function prepare(Article $article): void
    {
        $sql = Sql::factory();
        $rows = $sql->getArray('SELECT id, module, data, status, content_section_id FROM rex_article_slice WHERE article_id = ? AND language_id = ? AND revision = ? ORDER BY content_section_id, priority',
            [$article->id, $article->languageId, ArticleRevision::LIVE]);
        $layoutOn = true;
        $section = null;
        foreach ($rows as $r) {
            if ($section !== $r['content_section_id']) {
                [$section, $layoutOn] = [$r['content_section_id'], true];
            }
            $m = BlockModule::classFor((string) $r['module']);
            $on = 1 === (int) $r['status'];
            ['values' => $data, 'tunes' => $tunes] = BlockModule::stored($r['data']);
            $col = (int) ($tunes['col'] ?? 0);
            if (0 === $col) {
                $layoutOn = null === $m || !is_a($m, LayoutBlock::class, true) || $on;
            }
            if (!$on || ($col > 0 && !$layoutOn)) {
                Sql::factory()->setQuery('DELETE FROM rex_article_slice WHERE id = ?', [(int) $r['id']]);
                continue;
            }
            if (null !== $m) {
                $masked = self::mask($m::fields(), $data);
                if ($masked !== $data) {
                    Sql::factory()->setQuery('UPDATE rex_article_slice SET data = ? WHERE id = ?', [BlockModule::encodeStore($masked, $tunes), (int) $r['id']]);
                }
            }
        }
    }

    /** Interne Felder leeren (rekursiv in Wiederholgruppen) */
    private static function mask(array $fields, array $data): array
    {
        foreach ($fields as $f) {
            $name = (string) ($f['name'] ?? '');
            if ('' === $name || !array_key_exists($name, $data)) {
                continue;
            }
            if ('repeater' === ($f['type'] ?? '') && is_array($data[$name])) {
                foreach ($data[$name] as $i => $item) {
                    if (is_array($item)) {
                        $data[$name][$i] = self::mask((array) ($f['fields'] ?? []), $item);
                    }
                }
                continue;
            }
            if (false === ($f['search'] ?? true) || in_array($name, BlockData::TEXT_EXCLUDED, true)) {
                $data[$name] = is_array($data[$name]) ? [] : '';
            }
        }

        return $data;
    }

    /**
     * Gemerkte Aktionen aus der Anfrage (geprüft, gekürzt).
     *
     * @return list<array{a: string, p: array}>
     */
    private static function ops(): array
    {
        $raw = (string) ($_POST[self::POST] ?? '');
        if ('' === $raw || strlen($raw) > self::MAX_BYTES) {
            return [];
        }
        $list = json_decode($raw, true);
        if (!is_array($list)) {
            return [];
        }
        $ops = [];
        foreach (array_slice($list, 0, self::MAX_OPS) as $op) {
            if (!is_array($op) || !in_array($op['a'] ?? null, self::WRITES, true) || !is_array($op['p'] ?? null) || !self::scalars($op['p'])) {
                continue;
            }
            $ops[] = ['a' => (string) $op['a'], 'p' => $op['p']];
        }

        return $ops;
    }

    /** Nur Texte, Zahlen und verschachtelte Listen (keine Objekte, keine Dateien) */
    private static function scalars(array $a, int $depth = 0): bool
    {
        if ($depth > 8) {
            return false;
        }
        foreach ($a as $v) {
            if (is_array($v) ? !self::scalars($v, $depth + 1) : !(is_scalar($v) || null === $v)) {
                return false;
            }
        }

        return true;
    }

    /** @param list<array{a: string, p: array}> $ops */
    private static function replay(Article $article, User $user, array $ops): void
    {
        self::$seq = 0;
        $post = $_POST;
        $get = $_GET[Api::PARAM] ?? null;
        try {
            foreach ($ops as $op) {
                $_POST = $op['p'];
                $_GET[Api::PARAM] = $op['a'];
                try {
                    self::guard($op['a'], $article);
                    Editing::render(static fn () => Api::dispatch($op['a'], $article, $user));
                } catch (Throwable) {
                    // veraltete Aktion (z. B. Block gibt es nicht mehr): überspringen
                }
            }
        } finally {
            $_POST = $post;
            if (null === $get) {
                unset($_GET[Api::PARAM]);
            } else {
                $_GET[Api::PARAM] = $get;
            }
        }
    }

    /** yrewrite wrote its path file from the rolled-back transaction: build it again from the real data */
    private static function restorePaths(): void
    {
        $file = Path::addonCache('yrewrite', 'pathlist.json');
        if (is_file($file) && filemtime($file) >= (int) ($_SERVER['REQUEST_TIME'] ?? 0)) {
            YRewrite::generatePathFile([]);
        }
    }
}
