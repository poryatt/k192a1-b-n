<?php

/*
 * Loader for view-only Persian audit maps.
 * Domain files live in partials/audit-map/ and are merged left to right.
 * Unknown keys still fall back to the raw key in the view.
 */

$sections = ['actions', 'entities', 'fields', 'sensitive'];
$map = array_fill_keys($sections, []);

foreach (glob(__DIR__.'/audit-map/*.php') ?: [] as $file) {
    $part = require $file;
    foreach ($sections as $section) {
        if (isset($part[$section]) && is_array($part[$section])) {
            $map[$section] = array_replace($map[$section], $part[$section]);
        }
    }
}

return $map;
