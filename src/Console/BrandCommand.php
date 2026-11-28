<?php

namespace Klxm\FluidDemo\Console;

use Klxm\Fluid\FluidAddon;
use Klxm\Fluid\Kit;
use Klxm\Fluid\Settings;
use Redaxo\Core\Console\AbstractCommand;
use Redaxo\Core\Filesystem\Path;
use Redaxo\Core\MediaPool\Media;
use Redaxo\Core\MediaPool\MediaHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpFoundation\File\File;

use function dirname;

/**
 * Look of fluid.klxm.de: kit NativeCSS with preset „Oranje“, word mark „fluid“ in script (like „Native“ in the NativeCSS logo) as
 * logo, the drop icon as favicon. Keeps everything else (content, other settings).
 */
#[AsCommand(name: 'fluid-demo:brand', description: 'Look of fluid.klxm.de: NativeCSS with preset „Oranje“, word mark „fluid“ and favicon')]
final class BrandCommand extends AbstractCommand
{
    public const string ICON = 'fluid-icon.svg';

    /** word mark „fluid“ (Dancing Script as paths), light and dark – logo of the website */
    public const string WORDMARK = 'fluid-wordmark-light.svg';

    public const string WORDMARK_DARK = 'fluid-wordmark-dark.svg';

    public function __invoke(SymfonyStyle $io, #[Option(description: 'Keep the current design values (only favicon and word mark)')] bool $keepDesign = false,
        #[Option(description: 'Take only the secondary colour of „Oranje“ (light and dark), keep all other design values')] bool $secondary = false): int
    {
        if (null === Kit::get('native')) {
            $io->error('Kit NativeCSS missing (fluid_plus).');

            return self::FAILURE;
        }
        // icon and word marks into the media pool; existing ones get the current file of this package
        foreach ([self::ICON => 'fluid', self::WORDMARK => 'fluid (Wortmarke)', self::WORDMARK_DARK => 'fluid (Wortmarke, dunkel)'] as $file => $title) {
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
        $io->success('Kit NativeCSS' . ($keepDesign ? '' : ' with „Oranje“') . ', word mark „fluid“ as logo, favicon ' . self::ICON . '.');

        return self::SUCCESS;
    }
}
