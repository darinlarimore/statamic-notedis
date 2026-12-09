<?php

namespace Notedis\StatamicNotedis\Tags;

use Notedis\StatamicNotedis\Http\Controllers\SettingsController;
use Statamic\Tags\Tags;

class Notedis extends Tags
{
    protected static $handle = 'notedis';

    /**
     * The {{ notedis }} tag.
     *
     * @return string
     */
    public function index()
    {
        return $this->widget();
    }

    /**
     * The {{ notedis:widget }} tag.
     *
     * @return string
     */
    public function widget()
    {
        $siteKey = $this->params->get('site_key', SettingsController::getSettingValue('site_key'));

        if (empty($siteKey)) {
            return '<!-- Notedis: Site key not configured -->';
        }

        // Check if logged in only mode is enabled
        if (SettingsController::getSettingValue('logged_in_only', false) && ! auth()->check()) {
            return '<!-- Notedis: Logged in users only -->';
        }

        $configJson = json_encode(SettingsController::widgetConfig($this->configOverrides($siteKey)));
        $widgetSource = $this->params->get('source', SettingsController::getSettingValue('widget_source', 'local'));

        $scriptSrc = SettingsController::widgetScriptUrl($widgetSource);

        return <<<HTML
<script>
    window.notedisConfig = {$configJson};
</script>
<script src="{$scriptSrc}"></script>
HTML;
    }

    /**
     * Collect the config values a tag may override through its parameters, so
     * they can be passed to SettingsController::widgetConfig().
     *
     * @return array<string, mixed>
     */
    protected function configOverrides(string $siteKey): array
    {
        $overrides = ['siteKey' => $siteKey];

        foreach (['api_url' => 'apiUrl', 'position' => 'position', 'color' => 'color', 'source' => 'source'] as $param => $key) {
            if ($this->params->has($param)) {
                $overrides[$key] = $this->params->get($param);
            }
        }

        return $overrides;
    }

    /**
     * The `{{ notedis:config }}` tag - the per-visitor decision only.
     *
     * Rendered inside a `{{ nocache }}` region so the logged-in check runs on
     * every request. It deliberately emits no `<script src>`: Statamic swaps
     * nocache regions in with `setHTMLUnsafe()`, and the HTML spec marks
     * scripts parsed from a string as already-executed, so a loader placed
     * here would sit in the DOM and never run.
     */
    public function config()
    {
        $siteKey = $this->params->get('site_key', SettingsController::getSettingValue('site_key'));

        if (empty($siteKey)) {
            return '';
        }

        if (SettingsController::getSettingValue('logged_in_only', false) && ! auth()->check()) {
            return '';
        }

        $config = json_encode(SettingsController::widgetConfig($this->configOverrides($siteKey)));

        return '<span data-notedis-config=\''.htmlspecialchars($config, ENT_QUOTES).'\'></span>';
    }

    /**
     * The {{ notedis:button }} tag - renders just the config without script.
     * Useful if you want to load the script separately.
     *
     * @return string
     */
    public function button()
    {
        $siteKey = $this->params->get('site_key', SettingsController::getSettingValue('site_key'));

        if (empty($siteKey)) {
            return '';
        }

        $configJson = json_encode(SettingsController::widgetConfig($this->configOverrides($siteKey)));

        return <<<HTML
<script>
    window.notedisConfig = {$configJson};
</script>
HTML;
    }

    /**
     * The {{ notedis:script }} tag - renders just the script tag.
     * Use with {{ notedis:button }} for more control.
     *
     * @return string
     */
    public function script()
    {
        $widgetSource = $this->params->get('source', SettingsController::getSettingValue('widget_source', 'local'));

        $scriptSrc = SettingsController::widgetScriptUrl($widgetSource);

        return "<script src=\"{$scriptSrc}\"></script>";
    }
}
