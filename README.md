# zeimoto Branding

`zeimoto/branding` owns the site's visual-identity data: logo marks and color
palettes. It supplies the site Branding tab, the `zeimoto-color` Panel field, and
two global helpers for resolving marks. It does not style the public frontend.

## Installation

Requires PHP 8.5 and Kirby 6.
The Composer package is `zeimoto/branding` and installs into
`site/plugins/zeimoto-branding`. Release versions come from Git tags.

Once published on Packagist:

```sh
composer require zeimoto/branding
```

For manual installation, copy this plugin into `site/plugins/zeimoto-branding`.
See the integration requirements below before using its public surfaces.
The plugin is distributed under the MIT license; see [LICENSE](LICENSE).

## Branding tab

The plugin registers the blueprint `tabs/branding/site`. Mount it in the site
blueprint:

```yaml
tabs:
  branding: tabs/branding/site
```

The tab stores two structures on the site: `palettes` (a label and its named
hex `swatches`) and `marks` (a name, a slug, and one file).

## Helpers

```php
$mark = zeimotoMark("wordmark");
$alt  = $mark ? zeimotoMarkAlt($mark) : null;
```

- `zeimotoMark(string $slug): File|null` returns the file of the mark with that
  slug, or `null` when the slug is unknown or has no file.
- `zeimotoMarkAlt(File $mark): string` returns the file's `alt` text, falling
  back to the matching mark's name, then to an empty string.

Both return raw values; escape at output. Check for `null` before emitting markup.

## Color field

```yaml
type: zeimoto-color
label: Theme Light Mode
```

The field extends Kirby's `color` field and offers the site's palettes as
swatches. Palettes always come from the Branding tab, never from the blueprint.
When none are defined it offers black and white.

## Compiler compatibility

The palette field uses a render function and works with
`panel.vue.compiler` set to `false`. No runtime template compilation or extra
build step is required.

## Integration

There are no plugin options and no build step; Kirby loads `index.js` and
`index.css` in the Panel.

The Marks file field uses the host's `files/image` upload blueprint. Supply that
blueprint (and any definitions it extends) to control upload validation and file
metadata. The kit provides it at `site/blueprints/files/image.yml`.

## Development environment

Develop this plugin in its own clone, linked into the zeimoto Kirby Kit with the
kit's `npm run plugins:link`. Set `ZEIMOTO_KIT_DIR` to the kit root: the formatter
launcher uses the kit's PHP-CS-Fixer installation and rules, and currently
requires Herd's PHP 8.5 on macOS. Run `composer install` in the clone for Kirby
classes in autocomplete and `composer test` for the plugin's own suite. IDE stubs
are included; local dependencies, editor settings, caches, private notes, and
`.env` are ignored.

Install Composer and npm dependencies at the kit root. From that root, check this
plugin with:

```sh
node tools/check-style.mjs --plugin site/plugins/zeimoto-branding
```

## Behavior tests

Run `composer install` and `composer test` from this repository. Tests boot Kirby
with disposable runtime directories and never load project secrets or send real
mail. The host kit can also run this suite with `composer test:plugins`.
Panel text lives in `languages/blueprints/en.php`. The contract tests fail when
blueprint text is a literal string or names a key that does not resolve, or when
a toggle's text uses a Kirby core key instead of a plugin key.

Run `node --test tests/*.test.mjs` for the owned JavaScript behavior tests.
