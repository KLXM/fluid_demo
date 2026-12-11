<?php

namespace Klxm\FluidDemo\Places;

use Klxm\Maps\AsMapsSource;
use Klxm\Maps\MapsSource;

if (!interface_exists(MapsSource::class)) {
    return;
}

/** The same places with the English texts (column text_en) – the profile picks it on English pages */
#[AsMapsSource(Places::SOURCE_EN, label: 'Places (example, English)')]
final class PlacesSourceEn extends PlacesSource
{
    protected function textColumn(): string
    {
        return 'text_en';
    }
}
