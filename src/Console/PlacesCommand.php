<?php

namespace Klxm\FluidDemo\Console;

use Klxm\FluidDemo\Places\Places;
use Redaxo\Core\Console\AbstractCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Yakamara\YForm\Table\Tables;

use function count;

/**
 * Sample rows of „Orte (Beispiel)“ (rex_yf_place) for the maps demo. The table itself comes from PlacesTable
 * (#[AsTable]) – YForm creates it on `console migrate`.
 */
#[AsCommand(name: 'fluid-demo:places', description: 'Fills the demo table "Orte (Beispiel)" (rex_yf_place) with places in Cologne for the maps demo')]
final class PlacesCommand extends AbstractCommand
{
    public function __invoke(SymfonyStyle $io, #[Option(description: 'Delete the existing rows first and write the sample rows again')] bool $reset = false): int
    {
        if (!class_exists(Tables::class)) {
            $io->error('YForm is missing.');

            return self::FAILURE;
        }
        $table = Tables::find(Places::TABLE);
        if (null === $table) {
            $io->error('Table ' . Places::TABLE . ' missing – it needs YForm and klxm/maps; run `console migrate`.');

            return self::FAILURE;
        }
        if ($table::query()->exists()) {
            if (!$reset) {
                $io->success('Sample places already present (use --reset to write them again).');

                return self::SUCCESS;
            }
            foreach ($table::query()->find() as $record) {
                $record->delete();
            }
        }
        $rows = Places::rows();
        foreach ($rows as $row) {
            $record = $table->newRecord();
            foreach ($row as $key => $value) {
                $record->set($key, $value);
            }
            $record->set('online', true);
            $record->save();
        }
        $io->success(count($rows) . ' sample places in ' . Places::TABLE . '.');

        return self::SUCCESS;
    }
}
