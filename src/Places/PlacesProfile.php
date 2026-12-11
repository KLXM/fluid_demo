<?php

namespace Klxm\FluidDemo\Places;

use Klxm\Maps\AsMapsProfile;
use Klxm\Maps\MapsProfile;
use Klxm\Maps\MapsProfileBuilder;

// Only with klxm/maps (profiles)
if (!interface_exists(MapsProfile::class)) {
    return;
}

/**
 * Map profile of the demo: all places of „Orte (Beispiel)“ with groups, search, category filter, „near me“, list,
 * legend and PNG export – texts in the language of the page.
 */
#[AsMapsProfile(Places::PROFILE, label: 'translate:fluid_demo_places_profile', description: 'translate:fluid_demo_places_profile_description')]
final class PlacesProfile implements MapsProfile
{
    public function configure(MapsProfileBuilder $p): void
    {
        $categories = [];
        foreach (Places::CATEGORIES as $key => $rule) {
            $categories[$key] = ['label' => Places::t('cat_' . $key)] + $rule;
        }
        $p->source(Places::english() ? Places::SOURCE_EN : Places::SOURCE)
            ->cluster()
            ->markerList()
            ->markerSearch(true, Places::t('search_placeholder'))
            ->markerFilter()
            ->markerNear()
            ->export(true, Places::t('export_filename'))
            ->fullscreen()
            ->height('520px')
            ->attr('legend', true)
            ->attr('categories', $categories);
    }
}
