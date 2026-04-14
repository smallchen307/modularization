<?php

namespace Modules\Email\Services;

use Illuminate\Support\Facades\Log;

class TemplateRenderer
{
    /**
     * Replace {{key}} placeholders with htmlspecialchars-escaped values.
     * Missing variables are left as-is and logged as warnings.
     */
    public function render(string $template, array $vars): string
    {
        return preg_replace_callback('/\{\{([a-zA-Z0-9_]+)\}\}/', function (array $matches) use ($vars) {
            $key = $matches[1];

            if (! array_key_exists($key, $vars)) {
                Log::warning("EmailTemplateRenderer: variable [{$key}] not provided — leaving placeholder.");
                return $matches[0];
            }

            return htmlspecialchars((string) $vars[$key], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }, $template);
    }
}
