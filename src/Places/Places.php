<?php

namespace Klxm\FluidDemo\Places;

use Klxm\FluidDemo\Demo;
use Redaxo\Core\Translation\I18n;

/**
 * Demo „Orte (Beispiel)“: about 25 places in Cologne for the maps demo (page „Karten“) – table rex_yf_place (YForm),
 * map data source fluid_demo_places (+ _en with the English texts) and map profile fluid_demo.places.
 * Landmarks are public places; cafés are fictional.
 */
final class Places
{
    public const string TABLE = 'rex_yf_place';

    public const string SOURCE = 'fluid_demo_places';

    public const string SOURCE_EN = 'fluid_demo_places_en';

    public const string PROFILE = 'fluid_demo.places';

    /** Category key → pin symbol and colour of the map (labels: lang keys fluid_demo_places_cat_*) */
    public const array CATEGORIES = [
        'sight' => ['icon' => 'camera', 'color' => '#c0392b'],
        'museum' => ['icon' => 'museum', 'color' => '#7b3fa0'],
        'park' => ['icon' => 'playground', 'color' => '#2e7d32'],
        'cafe' => ['icon' => 'cafe', 'color' => '#8e5b2b'],
        'station' => ['icon' => 'train', 'color' => '#1d5fd0'],
    ];

    /**
     * Sample rows: name, category, address, position (lat,lng), text (de), text_en, url.
     *
     * @return list<array{name: string, category: string, address: string, position: string, text: string, text_en: string, url: string}>
     */
    public static function rows(): array
    {
        $r = static fn (string $name, string $cat, string $address, string $pos, string $de, string $en, string $url = ''): array
            => ['name' => $name, 'category' => $cat, 'address' => $address, 'position' => $pos, 'text' => $de, 'text_en' => $en, 'url' => $url];

        return [
            $r('Kölner Dom', 'sight', 'Domkloster 4, 50667 Köln', '50.941278,6.958281', 'Gotische Kathedrale und Wahrzeichen der Stadt, UNESCO-Welterbe.', 'Gothic cathedral and landmark of the city, UNESCO World Heritage.', 'https://de.wikipedia.org/wiki/K%C3%B6lner_Dom'),
            $r('Hohenzollernbrücke', 'sight', 'Hohenzollernbrücke, 50679 Köln', '50.941300,6.965800', 'Eisenbahnbrücke über den Rhein mit Tausenden Liebesschlössern.', 'Railway bridge across the Rhine with thousands of love locks.', 'https://de.wikipedia.org/wiki/Hohenzollernbr%C3%BCcke'),
            $r('Groß St. Martin', 'sight', 'An Groß St. Martin 9, 50667 Köln', '50.938500,6.962000', 'Romanische Kirche in der Altstadt am Rhein.', 'Romanesque church in the old town by the Rhine.', 'https://de.wikipedia.org/wiki/Gro%C3%9F_St._Martin'),
            $r('Historisches Rathaus', 'sight', 'Rathausplatz 2, 50667 Köln', '50.938100,6.959000', 'Eines der ältesten Rathäuser Deutschlands mit Renaissance-Laube.', 'One of the oldest town halls in Germany with a Renaissance loggia.'),
            $r('Kranhäuser im Rheinauhafen', 'sight', 'Im Zollhafen, 50678 Köln', '50.927500,6.966000', 'Drei Bürogebäude in Form von Hafenkränen.', 'Three office buildings shaped like harbour cranes.'),
            $r('Museum Ludwig', 'museum', 'Heinrich-Böll-Platz, 50667 Köln', '50.940800,6.960500', 'Kunst des 20. und 21. Jahrhunderts, Pop Art und Picasso.', 'Art of the 20th and 21st century, Pop Art and Picasso.', 'https://de.wikipedia.org/wiki/Museum_Ludwig'),
            $r('Römisch-Germanisches Museum', 'museum', 'Roncalliplatz 4, 50667 Köln', '50.940500,6.959000', 'Funde aus dem römischen Köln, darunter das Dionysos-Mosaik.', 'Finds from Roman Cologne, including the Dionysus mosaic.'),
            $r('Wallraf-Richartz-Museum', 'museum', 'Obenmarspforten, 50667 Köln', '50.937500,6.958500', 'Malerei vom Mittelalter bis zum Impressionismus.', 'Paintings from the Middle Ages to Impressionism.'),
            $r('Schokoladenmuseum', 'museum', 'Am Schokoladenmuseum 1a, 50678 Köln', '50.932200,6.964200', 'Geschichte der Schokolade mit Schokoladenbrunnen.', 'History of chocolate with a chocolate fountain.'),
            $r('Kolumba', 'museum', 'Kolumbastraße 4, 50667 Köln', '50.938600,6.953000', 'Kunstmuseum des Erzbistums auf den Ruinen einer Kirche.', 'Art museum of the archdiocese built on the ruins of a church.'),
            $r('Rautenstrauch-Joest-Museum', 'museum', 'Cäcilienstraße 29–33, 50676 Köln', '50.933000,6.944000', 'Museum für Kulturen der Welt.', 'Museum of world cultures.'),
            $r('Stadtgarten', 'park', 'Venloer Straße 40, 50672 Köln', '50.944000,6.937000', 'Ältester Park der Stadt mit Biergarten.', 'Oldest park in the city with a beer garden.'),
            $r('Rheinpark', 'park', 'Auenweg, 50679 Köln', '50.948000,6.977000', 'Großer Park am rechten Rheinufer mit Blick auf den Dom.', 'Large park on the right bank of the Rhine with a view of the cathedral.'),
            $r('Volksgarten', 'park', 'Volksgartenstraße, 50677 Köln', '50.920500,6.945000', 'Park mit Weiher und Ruderbooten in der Südstadt.', 'Park with a pond and rowing boats in the south of the city.'),
            $r('Aachener Weiher', 'park', 'Aachener Straße, 50674 Köln', '50.935500,6.932000', 'Wiese am Weiher, beliebt an Sommerabenden.', 'Lawn by the pond, popular on summer evenings.'),
            $r('Flora und Botanischer Garten', 'park', 'Am Botanischen Garten 1a, 50735 Köln', '50.958500,6.970000', 'Gärten und Gewächshäuser mit über 10.000 Pflanzenarten.', 'Gardens and greenhouses with more than 10,000 plant species.'),
            $r('Römerpark', 'park', 'Titusstraße, 50678 Köln', '50.924000,6.959000', 'Kleiner Park in der Südstadt mit altem Baumbestand.', 'Small park in the south of the city with old trees.'),
            $r('Café Domblick', 'cafe', 'Am Hof 12, 50667 Köln', '50.939800,6.957500', 'Erfundenes Café: Kuchen und Blick auf den Dom.', 'Fictional café: cake and a view of the cathedral.'),
            $r('Rösterei Brüsseler Platz', 'cafe', 'Brüsseler Platz 7, 50672 Köln', '50.938600,6.936200', 'Erfundene Kaffeerösterei im Belgischen Viertel.', 'Fictional coffee roastery in the Belgian Quarter.'),
            $r('Rheincafé Deutz', 'cafe', 'Deutzer Werft 3, 50679 Köln', '50.936000,6.971000', 'Erfundenes Café am Rheinufer, Terrasse mit Domblick.', 'Fictional café on the riverbank, terrace with a view of the cathedral.'),
            $r('Café Chlodwig', 'cafe', 'Chlodwigplatz 5, 50678 Köln', '50.922600,6.958500', 'Erfundenes Café in der Südstadt, Frühstück bis 15 Uhr.', 'Fictional café in the south of the city, breakfast until 3 pm.'),
            $r('Kaffeehaus Ehrenfeld', 'cafe', 'Venloer Straße 300, 50823 Köln', '50.950000,6.920000', 'Erfundenes Kaffeehaus mit Lesecke.', 'Fictional coffee house with a reading corner.'),
            $r('Köln Hauptbahnhof', 'station', 'Trankgasse 11, 50667 Köln', '50.943000,6.958900', 'Fernbahnhof direkt neben dem Dom.', 'Main railway station right next to the cathedral.'),
            $r('Köln Messe/Deutz', 'station', 'Ottoplatz 7, 50679 Köln', '50.940600,6.975000', 'Bahnhof auf der rechten Rheinseite, nahe der Messe.', 'Station on the right bank of the Rhine, near the trade fair.'),
            $r('Köln Süd', 'station', 'Zülpicher Straße, 50937 Köln', '50.926500,6.937800', 'Bahnhof am Universitätsviertel.', 'Station by the university quarter.'),
            $r('Köln-Ehrenfeld', 'station', 'Bartholomäus-Schink-Straße, 50825 Köln', '50.951600,6.917500', 'Bahnhof im lebendigen Stadtteil Ehrenfeld.', 'Station in the lively district of Ehrenfeld.'),
        ];
    }

    /** Page language: German or English (texts of the source and the profile) */
    public static function english(): bool
    {
        return str_starts_with(Demo::locale(), 'en');
    }

    /** Text of the demo places in the language of the page (keys fluid_demo_places_* without prefix) */
    public static function t(string $key): string
    {
        return I18n::rawMsgInLocale('fluid_demo_places_' . $key, Demo::locale());
    }
}
