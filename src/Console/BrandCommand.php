<?php

namespace Klxm\FluidDemo\Console;

use Klxm\Fluid\FluidAddon;
use Klxm\Fluid\Kit;
use Klxm\Fluid\Settings;
use Klxm\Routes\Website;
use Klxm\WebApp\Settings as WebAppSettings;
use Redaxo\Core\Content\Category;
use Redaxo\Core\Console\AbstractCommand;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\Language\Language;
use Redaxo\Core\MediaPool\Media;
use Redaxo\Core\MediaPool\MediaHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpFoundation\File\File;
use Yakamara\YRewrite\YRewrite;

use function class_exists;
use function dirname;

/**
 * Look of fluid.klxm.de: kit NativeCSS with preset „Oranje“, word mark „fluid“ in script (like „Native“ in the NativeCSS logo) as
 * logo, the drop icon as favicon and app icon (klxm/webapp). Keeps everything else (content, other settings).
 */
#[AsCommand(name: 'fluid-demo:brand', description: 'Look of fluid.klxm.de: NativeCSS with preset „Oranje“, word mark „fluid“ and favicon')]
final class BrandCommand extends AbstractCommand
{
    public const string ICON = 'fluid-icon.svg';

    /** the drop as PNG (512 px, rendered in a browser: Imagick draws its gradient black) – source of the app icons */
    public const string ICON_PNG = 'fluid-icon-512.png';

    /** word mark „fluid“ (Dancing Script as paths), light and dark – logo of the website */
    public const string WORDMARK = 'fluid-wordmark-light.svg';

    public const string WORDMARK_DARK = 'fluid-wordmark-dark.svg';

    /** word mark „fluid plus“ in blue – logo of the section „plus“ */
    public const string PLUS_WORDMARK = 'fluid-plus-wordmark-light.svg';

    public const string PLUS_WORDMARK_DARK = 'fluid-plus-wordmark-dark.svg';

    /** section „plus“: the website's look, orange tones in the blue of the word mark „fluid plus“ */
    public const array PLUS_BLUE = [
        'accent' => '#1D5FD0', 'accent@dark' => '#7CB0FF',
        'accent_strong' => '#1E40AF', 'accent_strong@dark' => '#BFDBFE',
        'on_accent' => '#FFFFFF', 'on_accent@dark' => '#0B1630',
        'highlight' => '#DBEAFE', 'highlight@dark' => '#172554',
        'secondary' => '#3B82F6', 'secondary@dark' => '#93C5FD',
        'on_secondary' => '#0B1630', 'on_secondary@dark' => '#0B1630',
    ];

    public function __invoke(SymfonyStyle $io, #[Option(description: 'Keep the current design values (only favicon and word mark)')] bool $keepDesign = false,
        #[Option(description: 'Take only the secondary colour of „Oranje“ (light and dark), keep all other design values')] bool $secondary = false,
        #[Option(description: 'Section „plus“ (main category): the website\'s look in blue with the word mark „fluid plus“')] bool $plus = false): int
    {
        if (null === Kit::get('native')) {
            $io->error('Kit NativeCSS missing (fluid_plus).');

            return self::FAILURE;
        }
        // icon and word marks into the media pool; existing ones get the current file of this package
        foreach ([self::ICON => 'fluid', self::ICON_PNG => 'fluid (App-Icon)', self::WORDMARK => 'fluid (Wortmarke)', self::WORDMARK_DARK => 'fluid (Wortmarke, dunkel)',
            self::PLUS_WORDMARK => 'fluid plus (Wortmarke)', self::PLUS_WORDMARK_DARK => 'fluid plus (Wortmarke, dunkel)'] as $file => $title) {
            $source = dirname(__DIR__, 2) . '/assets/brand/' . $file;
            if (null !== Media::get($file)) {
                copy($source, Path::media($file));
                continue;
            }
            $tmp = sys_get_temp_dir() . '/' . $file;
            copy($source, $tmp);
            MediaHandler::add(['category_id' => null, 'title' => $title, 'file' => new File($tmp)], subindexing: false);
            @unlink($tmp);
            $io->note($file . ' added to the media pool.');
        }
        if ($plus) {
            return $this->plus($io);
        }
        $addon = FluidAddon::instance();
        $site = (array) $addon->getConfig(Settings::CONFIG, []);
        $addon->setConfig(Settings::CONFIG, ['kit' => 'native', 'favicon' => self::ICON, 'logo' => self::WORDMARK, 'logo_dark' => self::WORDMARK_DARK, 'short_name' => 'fluid'] + $site);
        Kit::reset();
        $native = Kit::get('native');
        $preset = (array) ($native->design()->def()['presets']['oranje']['values'] ?? []);
        if ($secondary) {
            $keys = ['secondary', 'on_secondary', 'secondary@dark', 'on_secondary@dark'];
            $native->design()->save(array_intersect_key($preset, array_flip($keys)) + $native->design()->values());
            $io->success('Secondary colour of „Oranje“ taken over: ' . ($preset['secondary'] ?? '?') . ' / ' . ($preset['secondary@dark'] ?? '?') . '.');

            return self::SUCCESS;
        }
        if (!$keepDesign) {
            $native->design()->save($preset);
        }
        $this->appIcon($io);
        $io->success('Kit NativeCSS' . ($keepDesign ? '' : ' with „Oranje“') . ', word mark „fluid“ as logo, favicon ' . self::ICON . '.');

        return self::SUCCESS;
    }

    /** The drop as favicon and app icon of the main website (klxm/webapp), installable with offline mode */
    private function appIcon(SymfonyStyle $io): void
    {
        if (!class_exists(WebAppSettings::class)) {
            return;
        }
        YRewrite::init();
        foreach (Website::domains() as $name => $domain) {
            if (0 !== $domain->getMountId()) {
                continue;   // websites of their own in a category (e.g. the Bulma kit) keep their icon
            }
            $s = clone WebAppSettings::app((string) $name);
            $s->active = true;
            $s->mode = 'image';
            $s->image = Media::get(self::ICON_PNG);
            $s->svg = Media::get(self::ICON);
            $s->shape = 'square';
            $s->bg = '#ffffff';
            $s->theme = '#f97316';
            $s->dark = true;
            $s->themeDark = '#1c1917';
            $s->background = '#fff7ed';
            $s->manifest = true;
            $s->offline = true;
            WebAppSettings::saveApp((string) $name, $s);
            foreach (Language::getAllIds() as $languageId) {
                $l = clone WebAppSettings::appLanguage((string) $name, $languageId);
                if ('' === trim($l->name)) {
                    $l->name = 'fluid';
                    WebAppSettings::saveAppLanguage((string) $name, $languageId, $l);
                }
            }
            $io->note('App icon (drop) for ' . $name . '.');
        }
    }

    /** Section „plus“: own style (website values, blue instead of orange) and word mark, for the main category „plus“ */
    private function plus(SymfonyStyle $io): int
    {
        $cat = null;
        foreach (Category::getRootCategories() as $c) {
            if ('plus' === mb_strtolower(trim($c->name))) {
                $cat = $c;
                break;
            }
        }
        if (null === $cat) {
            $io->error('Main category „plus“ not found.');

            return self::FAILURE;
        }
        $design = Kit::get('native')->design();
        $design->saveArea($cat->id, self::PLUS_BLUE + $design->siteValues(), true, self::PLUS_WORDMARK, self::PLUS_WORDMARK_DARK);
        $io->success('Section „plus“ (' . $cat->id . '): website look in blue, word mark „fluid plus“.');

        return self::SUCCESS;
    }
}
