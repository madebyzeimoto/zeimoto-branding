<?php
// ==========================================================
// Tests :: Branding Contracts
// ==========================================================
//
// Exercises the plugin public behavior with disposable Kirby fixtures.
//
// ==========================================================

declare(strict_types=1);

namespace Zeimoto\Branding\Tests;

use Kirby\Cms\File;
use Kirby\Data\Json;
use Kirby\Data\Yaml;
use Kirby\Form\Field;
use Kirby\Toolkit\I18n;

final class ContractTest extends PluginTestCase
{
  public function testUnconfiguredMarksAreAbsentAndPaletteIsUsable(): void
  {
    $app = $this->app();
    self::assertNull(zeimotoMark("missing"));
    $class = Field::resolve("zeimoto-color");
    $field = new $class(name: "color", model: $app->site());
    self::assertNotEmpty($field->palettes());
  }

  public function testConfiguredPaletteAndRawAlt(): void
  {
    $app = $this->app(site: ["content" => ["palettes" => "- label: Brand\n  swatches:\n    - name: Accent\n      value: '#123456'"]]);
    $class = Field::resolve("zeimoto-color");
    $field = new $class(name: "color", model: $app->site());
    self::assertSame("#123456", $field->palettes()[0]["swatches"][0]["value"]);
    $file = new File(["filename" => "mark.svg", "parent" => $app->site(), "content" => ["alt" => "A & B"]]);
    self::assertSame("A & B", zeimotoMarkAlt($file));
  }

  public function testBlueprintTextUsesTranslationKeys(): void
  {
    $app = $this->app();
    $core = Json::read($app->root("i18n:translations") . "/en.json");
    $properties = ["label", "title", "name", "help", "placeholder", "empty", "text"];
    // Children of these keys are names chosen by the blueprint, not properties.
    $names = ["fields", "tabs", "columns", "sections", "fieldsets", "options"];
    $problems = [];
    $check = function (string $file, string $key, mixed $value, bool $toggle = false) use (&$check, &$problems, $core): void {
      // A toggle's text is a list of two values, each translated separately.
      if ($key === "text" && is_array($value) && array_is_list($value)) {
        foreach ($value as $item) {
          $check($file, $key, $item, true);
        }
        return;
      }
      $text = is_array($value) && array_keys($value) === ["*"] ? $value["*"] : $value;
      // Kirby's words for a state can read wrongly beside the plugin's, such as
      // German "Gesperrt" for disabled, so the plugin owns both toggle words.
      if ($toggle && is_string($text) && array_key_exists($text, $core)) {
        $problems[] = $file . ": " . $key . " " . json_encode($value) . " is a Kirby core key";
        return;
      }
      if (!is_string($text) || I18n::translate($text, null, "en") === null) {
        $problems[] = $file . ": " . $key . " " . json_encode($value);
      }
    };
    $walk = function (array $data, string $file, bool $named = false) use (&$walk, $check, $properties, $names): void {
      foreach ($data as $key => $value) {
        if (!$named && in_array($key, $properties, true) && $value !== false) {
          $check($file, $key, $value);
          continue;
        }
        if (is_array($value)) {
          $walk($value, $file, !$named && in_array($key, $names, true));
        }
      }
    };
    $root = dirname(__DIR__) . "/blueprints";
    $files = 0;
    foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
      if ($file->getExtension() === "yml") {
        $walk(Yaml::read($file->getPathname()), substr($file->getPathname(), strlen($root) + 1));
        $files++;
      }
    }

    self::assertGreaterThan(0, $files);
    self::assertSame([], $problems);
  }
}
