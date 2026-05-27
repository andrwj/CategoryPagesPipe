# CategoryPagesPipe

A MediaWiki extension that provides two parser functions returning a pipe-delimited (`|`) string of page titles — either from a given category or matching a given title prefix.

The returned string can be combined with other MediaWiki parser functions such as `{{#switch:}}` and `{{#ifeq:}}`, or used with templates and tools like `DynamicPageList` to build dynamic wiki content.

---

## Features

| Magic Word           | Description                                                                       |
| -------------------- | --------------------------------------------------------------------------------- |
| `#categorypagespipe` | Returns a pipe-delimited list of pages belonging to a specified category          |
| `#prefixpagespipe`   | Returns a pipe-delimited list of pages whose titles begin with a specified prefix |

---

## Requirements

- **MediaWiki**: 1.43 or later (MediaWiki 1.45.x recommended)
- **PHP**: 8.1 or later

---

## Installation

1. Clone or copy the extension into your MediaWiki `extensions/` directory.

   ```bash
   cd /path/to/mediawiki/extensions
   git clone https://github.com/your-repo/CategoryPagesPipe.git
   ```

2. Add the following line to the bottom of your `LocalSettings.php` file.

   ```php
   wfLoadExtension( 'CategoryPagesPipe' );
   ```

3. Restart your web server or flush the cache as needed.

---

## Usage

### `#categorypagespipe`

Returns a `|`-delimited string of page titles that belong to the specified category.

**Syntax**

```
{{#categorypagespipe: category name | limit (optional, default 200) }}
```

**Parameters**

| Parameter     | Required | Default | Description                                  |
| ------------- | -------- | ------- | -------------------------------------------- |
| Category name | Required | —       | Category name without the `Category:` prefix |
| Limit         | Optional | `200`   | Maximum number of pages to return (1–1000)   |

**Examples**

```
{{#categorypagespipe: Cities in Korea }}
{{#categorypagespipe: Cities in Korea | 50 }}
```

**Example Output**

```
Busan | Daegu | Incheon | Seoul
```

---

### `#prefixpagespipe`

Returns a `|`-delimited string of page titles that start with the specified prefix.

**Syntax**

```
{{#prefixpagespipe: prefix | limit (optional, default 200) | namespace (optional) }}
```

**Parameters**

| Parameter | Required | Default                   | Description                                                       |
| --------- | -------- | ------------------------- | ----------------------------------------------------------------- |
| Prefix    | Required | —                         | The title prefix to search for. Supports `Namespace:Title` format |
| Limit     | Optional | `200`                     | Maximum number of pages to return (1–1000)                        |
| Namespace | Optional | Auto-detected from prefix | Canonical namespace name (e.g., `Template`, `Help`)               |

> **Note**: If the prefix contains a `Namespace:` part, the namespace is detected automatically.
> An explicit third argument overrides auto-detection.

**Examples**

```
{{#prefixpagespipe: Seoul }}
{{#prefixpagespipe: Template:Help | 30 }}
{{#prefixpagespipe: Guide | 100 | Help }}
```

**Example Output**

```
Seoul | Seoul City Hall | Seoul Metro
```

---

## Example Use Case

### Listing pages from a category

```wikitext
{{#categorypagespipe: Featured Articles | 10 }}
```

The pipe-delimited result can be passed directly into `{{#switch:}}` or similar constructs to build dynamic, data-driven wiki pages.

---

## Performance Considerations

- Both functions are registered as **expensive parser functions** and are subject to MediaWiki's `$wgExpensiveParserFunctionLimit`.
- The default result limit is `200`; the maximum configurable value is `1000`.
- All database queries are executed against the **read-only replica database**.
- On large wikis or pages with high transclusion rates, relying on the **parser cache** is strongly recommended.

---

## File Structure

```
CategoryPagesPipe/
├── extension.json                      # Extension metadata and configuration
├── CategoryPagesPipe.i18n.magic.php    # Magic word definitions
├── src/
│   └── Hooks.php                       # Parser function handlers
├── README.md                           # Korean documentation
└── README.en.md                        # English documentation (this file)
```

---

## License

This extension is distributed under the [GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html) license.
