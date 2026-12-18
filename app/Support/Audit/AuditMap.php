<?php

namespace App\Support\Audit;

class AuditMap
{
    public static function all(): array
    {
        static $map = null;

        if ($map !== null) {
            return $map;
        }

        $sections = ['actions', 'entities', 'fields', 'sensitive'];
        $map = array_fill_keys($sections, []);

        $files = glob(__DIR__.'/Map/*.php') ?: [];
        sort($files, SORT_STRING);

        foreach ($files as $file) {
            $part = require $file;
            foreach ($sections as $section) {
                if (isset($part[$section]) && is_array($part[$section])) {
                    $map[$section] = array_replace($map[$section], $part[$section]);
                }
            }
        }

        return $map;
    }
}
