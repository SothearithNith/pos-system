<?php

use Illuminate\Support\Facades\App;

if (!function_exists('db_translation')) {
    function db_translation($item, $field = 'description')
    {
        if (!$item || !$field) {
            return null;
        }

        $locale = App::getLocale();

        $localeField = $field . '_' . ($locale === 'en' ? 'en' : 'kh');

        if (!empty($item->{$localeField})) {
            return $item->{$localeField};
        }

        $fallbackField = $field . '_' . ($locale === 'en' ? 'kh' : 'en');

        return $item->{$fallbackField} ?? null;
    }
}
