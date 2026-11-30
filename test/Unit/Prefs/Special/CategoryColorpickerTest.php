<?php

/**
 * Tests for the category management prefs template rendering.
 *
 * Verifies the category colours page renders native <input type="color">
 * controls (browser builtin colour picker) and no longer emits the legacy
 * PrototypeJS ColorPicker markup.
 *
 * @license   http://www.horde.org/licenses/lgpl LGPL
 * @copyright 2026 Horde LLC (http://www.horde.org)
 * @package   Horde
 */

use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class Horde_Unit_Prefs_Special_CategoryColorpickerTest extends TestCase
{
    /** Template data, consumed because include inherits $this. */
    public array $tpl = [];

    /* Template helper methods (template calls $this->h(), hordeLabel(), hordeImage()). */
    public function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES);
    }

    public function hordeLabel($id, $text): string
    {
        return sprintf('<label for="%s">%s</label>', $this->h($id), $this->h($text));
    }

    public function hordeImage($name): string
    {
        return sprintf('<img src="%s" />', $this->h($name));
    }

    public function __get($name)
    {
        return $this->tpl[$name] ?? null;
    }

    private function _renderTemplate(array $vars): string
    {
        $this->tpl = $vars;
        ob_start();
        include HORDE_BASE . '/templates/prefs/category.html.php';
        return (string) ob_get_clean();
    }

    public function testTemplateRendersNativeColorInputs(): void
    {
        $html = $this->_renderTemplate([
            'default_color' => '#112233',
            'default_fgcolor' => '#000000',
            'default_id' => 'color_default',
            'unfiled_color' => '#445566',
            'unfiled_fgcolor' => '#ffffff',
            'unfiled_id' => 'color_unfiled',
            'categories' => [
                ['color' => '#abcdef', 'fgcolor' => '#000000', 'id' => 'color_cat', 'name' => 'Work'],
            ],
        ]);

        // Default, unfiled and the single per-category control must all be native.
        $this->assertSame(
            3,
            substr_count($html, 'type="color"'),
            'Default, unfiled and per-category controls must all be native color inputs.'
        );
        $this->assertStringContainsString('value="#112233"', $html);
        $this->assertStringContainsString('value="#abcdef"', $html);
    }

    public function testTemplateNoLongerUsesPrototypeColorPicker(): void
    {
        $html = $this->_renderTemplate([
            'default_color' => '#000000',
            'default_fgcolor' => '#ffffff',
            'default_id' => 'color_default',
            'unfiled_color' => '#000000',
            'unfiled_fgcolor' => '#ffffff',
            'unfiled_id' => 'color_unfiled',
            'categories' => [],
        ]);

        $this->assertStringNotContainsString('categoryColorPicker', $html);
        $this->assertStringNotContainsString('new ColorPicker', $html);
    }
}