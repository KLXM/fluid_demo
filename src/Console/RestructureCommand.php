<?php

namespace Klxm\FluidDemo\Console;

use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ArticleHandler;
use Redaxo\Core\Content\Category;
use Redaxo\Core\Content\CategoryHandler;
use Redaxo\Core\Database\Sql;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Console\AbstractCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Menu of fluid.klxm.de as of 28.11.2026: fluid · plus · REDAXO 6 · News. Moves existing pages (found by their title in the
 * start language) – routes keeps the old addresses as 301 redirects. Idempotent. New pages and texts come from
 * `fluid:demo --set=redaxo6 --page=…` (run that first for „plus“ and „Erweitern“).
 */
#[AsCommand(name: 'fluid-demo:restructure', description: 'Menu of fluid.klxm.de: fluid · plus · REDAXO 6 · News (moves existing pages)')]
final class RestructureCommand extends AbstractCommand
{
    /** title => new parent title (null = top level) */
    private const array MOVE = [
        'Native Module' => 'fluid',
        'Elemente' => 'plus', 'Abschnitte & Spalten' => 'plus', 'Diagramme' => 'plus', 'Video' => 'plus', 'Adressen' => 'plus', 'Daten' => 'plus',
        'Presse' => 'Daten', 'Projekte' => 'Daten', 'Anmeldung' => 'Daten',
    ];

    /** order per level: parent title => list of titles */
    private const array ORDER = [
        '' => ['fluid', 'plus', 'REDAXO 6', 'News'],
        'fluid' => ['Bearbeiten', 'Native Module', 'fluid-Projekt', 'Eigenes Kit', 'Erweitern'],
        'plus' => ['Elemente', 'Abschnitte & Spalten', 'Diagramme', 'Video', 'Adressen', 'Daten'],
        'Daten' => ['Presse', 'Projekte'],
    ];

    /** fill-in posts without relation to the product: offline (not deleted) */
    private const array OFFLINE = ['Rückblick: Sommerfest'];

    public function __invoke(SymfonyStyle $io): int
    {
        $start = Language::getStartId();
        $find = static function (string $title) use ($start): ?int {
            $row = Sql::factory()->getArray('SELECT article_id FROM rex_article_translation WHERE name = ? AND language_id = ? ORDER BY article_id LIMIT 1', [$title, $start]);

            return isset($row[0]) ? (int) $row[0]['article_id'] : null;
        };
        foreach (self::MOVE as $title => $parentTitle) {
            $id = $find($title);
            $parent = $find($parentTitle);
            if (null === $id || null === $parent) {
                $io->warning('Not found: ' . (null === $id ? $title : $parentTitle));
                continue;
            }
            if (null !== ($cat = Category::get($id))) {
                if ($cat->parentId !== $parent) {
                    CategoryHandler::move($id, $parent);
                    $io->note($title . ' → ' . $parentTitle);
                }
            } elseif (null !== ($art = Article::get($id, $start)) && $art->categoryId !== $parent) {
                ArticleHandler::move($id, $art->categoryId ?: null, $parent);
                $io->note($title . ' → ' . $parentTitle);
            }
        }
        foreach (self::ORDER as $titles) {
            foreach ($titles as $i => $title) {
                if (null !== ($id = $find($title)) && null !== Category::get($id)) {
                    CategoryHandler::edit($id, $start, ['priority' => $i + 1]);
                }
            }
        }
        foreach (self::OFFLINE as $title) {
            if (null !== ($id = $find($title))) {
                foreach (Language::getAll() as $l) {
                    ArticleHandler::changeStatus($id, $l->id, 0);
                }
                $io->note($title . ' offline');
            }
        }
        $io->success('Menu: fluid · plus · REDAXO 6 · News.');

        return self::SUCCESS;
    }
}
