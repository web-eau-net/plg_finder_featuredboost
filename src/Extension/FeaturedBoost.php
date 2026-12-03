<?php
/**
 * @package     Webeau.Plugin
 * @subpackage  Finder.FeaturedBoost
 * @copyright   (C) 2026 web-eau.net
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Ranks featured articles ahead of the others in Smart Search results, while keeping
 * the relevance ranking. Right after an article is indexed, the weight of each of its
 * terms is multiplied by a boost factor, so its relevance score is multiplied by the
 * same factor: featured articles keep their order among themselves, and so do the others.
 * Compatible with Joomla 4.4 / 5 / 6.
 */

namespace Webeau\Plugin\Finder\FeaturedBoost\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;
use Joomla\Event\EventInterface;
use Joomla\Event\Priority;
use Joomla\Event\SubscriberInterface;

final class FeaturedBoost extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    /** URL stored by the core Content finder plugin for an article */
    private const URL_PREFIX = 'index.php?option=com_content&view=article&id=';

    /** Name of the property added to the indexed item */
    private const PROPERTY = 'featured_boost';

    /** @var int[]|null Featured article ids, loaded once per request */
    private $featuredIds;

    public static function getSubscribedEvents(): array
    {
        return [
            'onPrepareFinderContent'  => ['onPrepareFinderContent', Priority::MIN],
            'onFinderIndexAfterIndex' => 'onFinderIndexAfterIndex',
        ];
    }

    /**
     * Called for every item being indexed (full index, incremental index, article save).
     *
     * The boost is stored on the item. It becomes part of the item's signature, so the
     * indexer processes the article again whenever it is featured or unfeatured, or when
     * the boost factor changes, even if its content has not changed.
     */
    public function onPrepareFinderContent(EventInterface $event): void
    {
        $item = method_exists($event, 'getItem') ? $event->getItem() : $this->argument($event, 'item', 0);
        $id   = $this->articleId($item);

        if (!$id) {
            return;
        }

        $item->{self::PROPERTY} = \in_array($id, $this->featuredIds(), true) ? $this->factor() : 1.0;
    }

    /**
     * Called by the indexer right after an item has been indexed: its term weights
     * have just been written, so they are multiplied by the boost factor.
     */
    public function onFinderIndexAfterIndex(EventInterface $event): void
    {
        $item   = $this->argument($event, 'item', 0);
        $linkId = (int) $this->argument($event, 'linkId', 1);
        $boost  = \is_object($item) ? (float) ($item->{self::PROPERTY} ?? 1) : 1.0;

        if (!$linkId || $boost <= 1 || !$this->articleId($item)) {
            return;
        }

        $db    = $this->getDatabase();
        $query = $this->newQuery()
            ->update($db->quoteName('#__finder_links_terms'))
            // number_format: a dot as decimal separator whatever the PHP locale
            ->set($db->quoteName('weight') . ' = ' . $db->quoteName('weight') . ' * ' . number_format($boost, 2, '.', ''))
            ->where($db->quoteName('link_id') . ' = :linkid')
            ->bind(':linkid', $linkId, ParameterType::INTEGER);

        $db->setQuery($query)->execute();
    }

    private function articleId($item): int
    {
        if (!\is_object($item) || empty($item->url) || strpos((string) $item->url, self::URL_PREFIX) !== 0) {
            return 0;
        }

        return (int) ($item->id ?? 0) ?: (int) substr((string) $item->url, \strlen(self::URL_PREFIX));
    }

    private function factor(): float
    {
        return round(max(1.0, min(1000.0, (float) $this->params->get('factor', 100))), 2);
    }

    /**
     * Featured articles, restricted to the selected categories when there are some.
     *
     * @return int[]
     */
    private function featuredIds(): array
    {
        if ($this->featuredIds !== null) {
            return $this->featuredIds;
        }

        $db    = $this->getDatabase();
        $query = $this->newQuery()
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__content'))
            ->where($db->quoteName('featured') . ' = 1');

        $catids = array_values(array_filter(array_map('intval', (array) $this->params->get('catids', []))));

        if ($catids) {
            $query->whereIn($db->quoteName('catid'), $catids);
        }

        $this->featuredIds = array_map('intval', (array) $db->setQuery($query)->loadColumn());

        return $this->featuredIds;
    }

    private function newQuery()
    {
        $db = $this->getDatabase();

        return method_exists($db, 'createQuery') ? $db->createQuery() : $db->getQuery(true);
    }

    /**
     * Reads an event argument by name, or by position for events dispatched with a plain array.
     */
    private function argument(EventInterface $event, string $name, int $position)
    {
        $args = $event->getArguments();

        if (\array_key_exists($name, $args)) {
            return $args[$name];
        }

        if ($name === 'item' && \array_key_exists('subject', $args)) {
            return $args['subject'];
        }

        return $args[$position] ?? null;
    }
}
