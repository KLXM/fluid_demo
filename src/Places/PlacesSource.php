<?php

namespace Klxm\FluidDemo\Places;

use Klxm\Maps\AsMapsSource;
use Klxm\Maps\MapsSource;
use Klxm\Maps\MapsSourceBuilder;

// Only with klxm/maps (data sources)
if (!interface_exists(MapsSource::class)) {
    return;
}

/** Places of the demo table „Orte (Beispiel)“ for maps: <vectormap source="fluid_demo_places"> (German texts) */
#[AsMapsSource(Places::SOURCE, label: 'Orte (Beispiel)')]
class PlacesSource implements MapsSource
{
    public function configure(MapsSourceBuilder $s): void
    {
        $s->table(Places::TABLE)
            ->location('position')
            ->title('name')
            ->description($this->textColumn())
            ->link('url')
            ->category('category')
            ->online('online')
            ->orderBy('name');
    }

    protected function textColumn(): string
    {
        return 'text';
    }
}
