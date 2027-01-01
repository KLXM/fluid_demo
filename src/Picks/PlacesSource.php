<?php

namespace Klxm\FluidDemo\Picks;

use Klxm\DataPicker\Attribute\AsDataPickerSource;
use Klxm\DataPicker\YForm\YFormSource;
use Klxm\FluidDemo\Places\Places;
use Klxm\FluidDemo\Places\PlacesTable;
use Override;
use Redaxo\Core\Security\User;
use Redaxo\Core\Translation\I18n;
use Yakamara\YForm\Data\Query;
use Yakamara\YForm\Data\Record;

// Only with klxm/data_picker and the demo table (YForm + klxm/maps)
if (!class_exists(YFormSource::class) || !class_exists(PlacesTable::class)) {
    return;
}

/**
 * Example of an own data_picker source: the places of the demo table, only online ones, with category and address
 * as second line. The places are public anyway – so every logged-in editor may search them, also without
 * YForm rights on the table.
 */
#[AsDataPickerSource('fluid_demo_places')]
final class PlacesSource extends YFormSource
{
    protected string $table = Places::TABLE;

    #[Override]
    public function label(): string
    {
        return I18n::msg('fluid_demo_picks_source');
    }

    #[Override]
    public function canView(?User $user): bool
    {
        return null !== $user;
    }

    #[Override]
    protected function query(Query $query, int $languageId): void
    {
        $query->where('online', 1);
    }

    #[Override]
    protected function searchFields(): array
    {
        return ['name', 'address', 'text'];
    }

    #[Override]
    protected function hint(Record $record, int $languageId): string
    {
        $category = (string) $record->get('category');

        return implode(' · ', array_filter([
            '' !== $category ? I18n::rawMsg('fluid_demo_places_cat_' . $category) : '',
            (string) $record->get('address'),
        ]));
    }
}
