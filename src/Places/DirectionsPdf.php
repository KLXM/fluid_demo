<?php

namespace Klxm\FluidDemo\Places;

use Klxm\Maps\Geo;
use Klxm\Maps\Maps;
use Klxm\Maps\Point;
use Klxm\Pdf\Pdf;
use Override;
use Redaxo\Core\ApiFunction\ApiFunction;
use Redaxo\Core\ApiFunction\AsApiFunction;
use Redaxo\Core\ApiFunction\Result;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Filesystem\Dir;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Http\Response;
use Redaxo\Core\Translation\I18n;
use Throwable;

use function Redaxo\Core\View\escape;

/**
 * Demo PDF „Anfahrt“ (klxm/pdf + klxm/maps): street map at Cologne Cathedral and the five nearest places of
 * „Orte (Beispiel)“ with a second map. Public GET endpoint index.php?rex-api-call=fluid_demo_pdf&lang=de|en – the
 * PDF is cached for a day in the addon cache (no rendering per request). Without klxm/pdf: 404.
 */
#[AsApiFunction('fluid_demo_pdf')]
final class DirectionsPdf extends ApiFunction
{
    /** Kölner Dom */
    public const array TARGET = [50.941278, 6.958281];

    /** Cache lifetime of the generated PDF (seconds) */
    private const int TTL = 86400;

    protected bool $published = true;
    protected bool $requiresCsrfProtection = false;

    /** PDF demo possible: klxm/pdf and klxm/maps (SVG) installed */
    public static function available(): bool
    {
        return class_exists(Pdf::class) && class_exists(Maps::class) && method_exists(Maps::class, 'static');
    }

    /** Address of the PDF in a language (de, en) */
    public static function url(string $lang = 'de'): string
    {
        return 'index.php?rex-api-call=fluid_demo_pdf&lang=' . ('en' === $lang ? 'en' : 'de');
    }

    #[Override]
    public function execute(): Result
    {
        if (PHP_SESSION_ACTIVE === session_status()) {
            session_write_close();
        }
        if (!self::available()) {
            Response::setStatus(Response::HTTP_NOT_FOUND);
            Response::sendContent('Not found', 'text/plain');
            exit;
        }
        $lang = 'en' === ($_GET['lang'] ?? '') ? 'en' : 'de';
        $places = self::places();
        $file = Path::addonCache('fluid_demo', 'pdf/directions-' . $lang . '-' . md5((string) json_encode($places) . filemtime(__FILE__)) . '.pdf');
        if (!is_file($file) || filemtime($file) < time() - self::TTL) {
            Dir::create(dirname($file));
            File::put($file, self::render($lang, $places));
        }
        Response::cleanOutputBuffers();
        Response::setHeader('Content-Disposition', 'inline; filename="' . self::text('pdf_filename', $lang) . '.pdf"');
        Response::setHeader('X-Robots-Tag', 'noindex');
        Response::sendCacheControl('public, max-age=3600');
        Response::sendContent((string) File::get($file), 'application/pdf');
        exit;
    }

    /**
     * The five places of the demo table nearest to the cathedral (without the cathedral itself).
     *
     * @return list<array{name: string, address: string, lat: float, lng: float, text: string, text_en: string, km: float}>
     */
    private static function places(): array
    {
        try {
            $rows = Sql::factory()->getArray('SELECT name, address, position, text, text_en FROM ' . Places::TABLE . ' WHERE online = 1');
        } catch (Throwable) {
            return [];
        }
        $target = new Point(...self::TARGET);
        $out = [];
        foreach ($rows as $row) {
            $p = Geo::parse((string) $row['position']);
            if (null === $p || Geo::distance($p, $target) < 0.05) {
                continue;
            }
            $out[] = ['name' => (string) $row['name'], 'address' => (string) $row['address'], 'lat' => $p->lat, 'lng' => $p->lng,
                'text' => (string) $row['text'], 'text_en' => (string) $row['text_en'], 'km' => Geo::distance($p, $target)];
        }
        usort($out, static fn (array $a, array $b): int => $a['km'] <=> $b['km']);

        return array_slice($out, 0, 5);
    }

    /** @param list<array{name: string, address: string, lat: float, lng: float, text: string, text_en: string, km: float}> $places */
    private static function render(string $lang, array $places): string
    {
        $t = static fn (string $key): string => escape(self::text($key, $lang));
        $target = new Point(...self::TARGET);
        $options = ['print' => true, 'language' => $lang];
        $map = Maps::static($target, 15, 800, 360, 'auto', [
            ['lat' => $target->lat, 'lng' => $target->lng, 'title' => self::text('pdf_target', $lang), 'label' => self::text('pdf_target', $lang)],
        ], $options + ['title' => self::text('pdf_map1', $lang)]);

        $html = '<style>body{font-family:sans-serif;font-size:10.5pt;color:#1f2933}h1{font-size:20pt;margin:0 0 4pt}h2{font-size:13pt;margin:16pt 0 6pt}'
            . '.lead{color:#52606d;margin:0 0 10pt}.map{width:100%;margin:6pt 0}table{width:100%;border-collapse:collapse}'
            . 'td,th{text-align:left;vertical-align:top;padding:4pt 6pt;border-bottom:0.5pt solid #cbd2d9}th{font-size:9pt;color:#52606d}'
            . '.n{width:14pt;font-weight:bold}.note{margin-top:14pt;font-size:8.5pt;color:#7b8794}</style>'
            . '<h1>' . $t('pdf_title') . '</h1>'
            . '<p class="lead">' . $t('pdf_address') . '</p>'
            . '<p>' . $t('pdf_intro') . '</p>'
            . '<div class="map">' . Pdf::svg($map, '170mm', '76.5mm', self::text('pdf_map1', $lang)) . '</div>';

        if ([] !== $places) {
            $markers = [];
            $rows = '';
            foreach ($places as $i => $p) {
                $n = (string) ($i + 1);
                $markers[] = ['lat' => $p['lat'], 'lng' => $p['lng'], 'title' => $p['name'], 'label' => $n . ' ' . $p['name']];
                $rows .= '<tr><td class="n">' . $n . '</td><td><strong>' . escape($p['name']) . '</strong><br>' . escape($p['address']) . '</td>'
                    . '<td>' . escape('en' === $lang ? $p['text_en'] : $p['text']) . '</td>'
                    . '<td>' . escape(number_format($p['km'], 1, 'en' === $lang ? '.' : ',', '')) . ' km</td></tr>';
            }
            $lat = array_sum(array_column($places, 'lat')) / count($places);
            $lng = array_sum(array_column($places, 'lng')) / count($places);
            $map2 = Maps::static(new Point(($lat + $target->lat) / 2, ($lng + $target->lng) / 2), 14.4, 800, 300, 'auto', $markers, $options + ['title' => self::text('pdf_map2', $lang)]);
            $html .= '<h2>' . $t('pdf_places') . '</h2><div class="map">' . Pdf::svg($map2, '170mm', '63.75mm', self::text('pdf_map2', $lang)) . '</div>'
                . '<table><thead><tr><th></th><th>' . $t('pdf_col_place') . '</th><th>' . $t('pdf_col_text') . '</th><th>' . $t('pdf_col_distance') . '</th></tr></thead><tbody>' . $rows . '</tbody></table>';
        }
        $html .= '<p class="note">' . $t('pdf_note') . '</p>';

        return Pdf::fromHtml($html)
            ->title(self::text('pdf_title', $lang))
            ->pageNumbers(self::text('pdf_page', $lang))
            ->output();
    }

    private static function text(string $key, string $lang): string
    {
        return I18n::rawMsgInLocale('fluid_demo_' . $key, 'en' === $lang ? 'en_gb' : 'de_de');
    }
}
