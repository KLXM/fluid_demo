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
 * Look of fluid.klxm.de: kit NativeCSS with preset „Sand“, word mark „fluid“ with the drop icon (favicon and brand mark)
 * instead of a logo. Keeps everything else (content, other settings).
 */
#[AsCommand(name: 'fluid-demo:brand', description: 'Look of fluid.klxm.de: NativeCSS with preset „Sand“, word mark „fluid“ and favicon')]
final class BrandCommand extends AbstractCommand
{
    public const string ICON = 'fluid-icon.svg';

    public function __invoke(SymfonyStyle $io, #[Option(description: 'Keep the current design values (only favicon and word mark)')] bool $keepDesign = false): int
    {
        if (null === Kit::get('native')) {
            $io->error('Kit NativeCSS missing (fluid_plus).');

            return self::FAILURE;
        }
        // icon into the media pool; an existing one gets the current file of this package
        $source = dirname(__DIR__, 2) . '/assets/brand/' . self::ICON;
        if (null !== Media::get(self::ICON)) {
            copy($source, Path::media(self::ICON));
        } else {
            $tmp = sys_get_temp_dir() . '/' . self::ICON;
            copy($source, $tmp);
            MediaHandler::add(['category_id' => null, 'title' => 'fluid', 'file' => new File($tmp)], subindexing: false);
            @unlink($tmp);
            $io->note('Icon added to the media pool.');
        }
        $addon = FluidAddon::instance();
        $site = (array) $addon->getConfig(Settings::CONFIG, []);
        $addon->setConfig(Settings::CONFIG, ['kit' => 'native', 'favicon' => self::ICON, 'logo' => '', 'logo_dark' => '', 'short_name' => 'fluid'] + $site);
        Kit::reset();
        if (!$keepDesign) {
            $native = Kit::get('native');
            $native->design()->save((array) ($native->design()->def()['presets']['sand']['values'] ?? []));
        }
        $io->success('Kit NativeCSS' . ($keepDesign ? '' : ' with „Sand“') . ', word mark „fluid“, favicon ' . self::ICON . '.');

        return self::SUCCESS;
    }
}
