# Smart Search - Featured Boost

A Joomla plugin that ranks **featured articles ahead of the others** in Smart Search results, while **keeping the relevance ranking**.

Smart Search sorts results by a relevance score: the sum of the weights of the matching terms. Right after an article is indexed, this plugin multiplies the weight of each of its terms by a boost factor, so a featured article's score is multiplied by the same factor. As a result:

- featured articles that match the search come first, ranked by relevance among themselves;
- the other articles follow, also ranked by relevance;
- pagination works normally, because the ranking is done by the search query itself.

Nothing else changes: articles, the core Smart Search plugins and the search query are not modified. Only the weights stored in the Smart Search index are affected.

## Requirements

- Joomla 4.4, 5.x or 6.x
- Smart Search (com_finder) enabled, with the core *Smart Search - Content* plugin

## Installation

1. Download the latest `plg_finder_featuredboost_x.y.z.zip` from the [Releases](../../releases) page.
2. In the Joomla administrator, go to **System → Install → Extensions** and upload the zip.
3. Enable **Smart Search - Featured Boost** in **System → Plugins**.
4. Go to **Components → Smart Search** and click **Index**.

If your website uses a persistent cache (Redis, Memcached…), clear it in **System → Clear Cache** before indexing: otherwise Joomla may keep loading its old list of plugins, without this one, and the boost is silently not applied.

Updates are then offered through the standard Joomla updater.

## Options

| Option | Default | Description |
|---|---|---|
| Boost factor | 100 | The relevance score of featured articles is multiplied by this factor. 100 puts them first in almost every search; 10 gives a milder boost. |
| Categories | (all) | Only boost featured articles from these categories. |

After changing an option, click **Index** in Smart Search.

## Good to know

- **Saving an article** updates its boost immediately.
- **Featuring or unfeaturing articles from the article list** does not reindex them: click **Index** in Smart Search afterwards. Only the articles whose featured state changed are processed again.
- **Not an absolute guarantee**: a non-featured article whose score is more than *factor* times that of a featured article still comes first. With the default factor of 100, this only happens when the featured article barely matches the search.
- **To remove the boost**, disable the plugin and click **Index**: the articles are indexed again with their normal weights.

## License

GNU General Public License version 2 or later, see [LICENSE](LICENSE).

Developed by [web-eau.net](https://www.web-eau.net) for [TemplateJoomla](https://templatejoomla.com).
