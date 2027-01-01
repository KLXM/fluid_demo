<?php

namespace Klxm\FluidDemo\Picks;

use Klxm\DataPicker\DataPickerAddon;
use Klxm\DataPicker\Field\DataPicker;
use Klxm\Fluid\Field\AsFluidBlock;
use Klxm\Fluid\Field\Text;
use Klxm\Fluid\Field\Textarea;
use Klxm\FluidDemo\Demo;
use Klxm\FluidDemo\Places\Places;
use Klxm\FluidPlus\Kit\Native\FluidBlock;
use Redaxo\Core\Content\AsModule;
use Redaxo\Core\Translation\I18n;
use Redaxo\Core\Translation\Translatable;
use Yakamara\YForm\Data\Record;

use function Redaxo\Core\View\escape;

// Only with klxm/data_picker (the field) and the demo source
if (!class_exists(DataPickerAddon::class) || !class_exists(PlacesSource::class)) {
    return;
}

/**
 * Demo element „Ausgewählte Orte“: places chosen with klxm/data_picker (search, order by dragging), shown as cards.
 * Shows how an element stores record ids and resolves them in output().
 */
#[AsModule('fluid_demo.places_picks', new Translatable('fluid_demo_picks_block'))]
#[AsFluidBlock(
    icon: 'map-pin',
    group: new Translatable('fluid_block_group_content'),
    help: new Translatable('fluid_demo_picks_help'),
    requires: 'data_picker',
)]
final class PlacesPicks extends FluidBlock
{
    #[Text(new Translatable('fluid_field_eyebrow'), maxLength: 60, width: 'half')]
    public string $eyebrow = '';

    #[Text(new Translatable('fluid_field_title'), maxLength: 110, width: 'half')]
    public string $title = '';

    #[Textarea(new Translatable('fluid_field_intro'), maxLength: 400, rows: 2)]
    public string $intro = '';

    /** @var list<int> */
    #[DataPicker(new Translatable('fluid_demo_picks_places'), source: 'fluid_demo_places', multiple: true, max: 12, note: new Translatable('fluid_demo_picks_places_note'))]
    public array $places = [];

    public function output(): string
    {
        $places = DataPicker::resolve('fluid_demo_places', $this->places);
        $english = str_starts_with(Demo::locale(), 'en');
        $out = '<div class="wrap">' . fluid_head($this->context());
        if ([] === $places) {
            return $out . (is_editing() ? '<p class="empty-hint">' . I18n::msg('fluid_demo_picks_empty') . '</p>' : '') . '</div>';
        }
        $out .= '<ul class="ncss-grid nv-cards nv-cards--image" role="list">';
        foreach ($places as $place) {
            if (!$place instanceof Record) {
                continue;
            }
            $text = trim((string) $place->get($english ? 'text_en' : 'text')) ?: trim((string) $place->get('text'));
            $category = (string) $place->get('category');
            $out .= '<li class="nv-cards__item" data-reveal><article class="ncss-card ncss-border ncss-radius-lg ncss-shadow-sm"><div class="ncss-card-body">'
                . ('' !== $category ? '<p class="nv-card__eyebrow">' . escape(Places::t('cat_' . $category)) . '</p>' : '')
                . '<h3 class="nv-card__title">' . escape((string) $place->get('name')) . '</h3>'
                . ('' !== $text ? '<p class="nv-card__text">' . escape($text) . '</p>' : '')
                . ('' !== trim((string) $place->get('address')) ? '<p class="nv-card__text"><small>' . escape((string) $place->get('address')) . '</small></p>' : '')
                . '</div></article></li>';
        }

        return $out . '</ul></div>';
    }
}
