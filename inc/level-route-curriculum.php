<?php
// Route hierarchy is maintained in route-inventory.csv; linked Vocabulary slugs live in its roadmap.
if (!defined('ABSPATH')) { exit; }
function spanishnova_vocabulary_route_slugs() {
  $file = get_template_directory() . '/docs/content-system/roadmaps/vocabulary-roadmap.csv';
  $slugs = [];
  if (!is_readable($file)) return $slugs;
  $handle = fopen($file, 'r');
  if (!$handle) return $slugs;
  $headers = fgetcsv($handle);
  if (!$headers) { fclose($handle); return $slugs; }
  $headers[0] = preg_replace('/^\\xEF\\xBB\\xBF/', '', $headers[0]);
  $cols = array_flip($headers);
  foreach (['pk_vocabulary', 'base_slug', 'wp_slug'] as $key) {
    if (!isset($cols[$key])) { fclose($handle); return $slugs; }
  }
  while (($row = fgetcsv($handle)) !== false) {
    $pk = trim((string) ($row[$cols['pk_vocabulary']] ?? ''));
    if ($pk === '') continue;
    $wp_slug = trim((string) ($row[$cols['wp_slug']] ?? ''));
    $base_slug = trim((string) ($row[$cols['base_slug']] ?? ''));
    $slugs[$pk] = $wp_slug !== '' ? $wp_slug : $base_slug;
  }
  fclose($handle);
  return $slugs;
}

function spanishnova_level_curriculum() {
  $file = get_template_directory() . '/docs/content-system/route-plan/route-inventory.csv';
  $routes = ['starter' => [], 'beginner' => [], 'intermediate' => [], 'upper-intermediate' => [], 'advanced' => [], 'proficiency' => []];
  if (!is_readable($file)) return $routes;
  $handle = fopen($file, 'r');
  if (!$handle) return $routes;
  $headers = fgetcsv($handle);
  if (!$headers) { fclose($handle); return $routes; }
  $headers[0] = preg_replace('/^\\xEF\\xBB\\xBF/', '', $headers[0]);
  $cols = array_flip($headers);
  foreach (['Nivel','Módulo','Nombre del módulo','Unidad','Tipo','Lección','CPT','Slug'] as $key) {
    if (!isset($cols[$key])) { fclose($handle); return $routes; }
  }
  $vocabulary_slugs = spanishnova_vocabulary_route_slugs();
  $current_unit = ['starter' => [], 'beginner' => [], 'intermediate' => [], 'upper-intermediate' => [], 'advanced' => [], 'proficiency' => []];
  while (($row = fgetcsv($handle)) !== false) {
    $v = static function($k) use($row,$cols) { return trim((string)($row[$cols[$k]] ?? '')); };
    $level_map = ['A1' => 'starter', 'A2' => 'beginner', 'B1' => 'intermediate', 'B2' => 'upper-intermediate', 'C1' => 'advanced', 'C2' => 'proficiency'];
    $level = $level_map[substr($v('Nivel'), 0, 2)] ?? '';
    $num = (int)$v('Módulo');
    $module = $v('Nombre del módulo');
    $unit = $v('Unidad');
    $kind = $v('Tipo');
    if (!$level || $num < 1 || !$module) continue;
    if (!isset($routes[$level][$num])) $routes[$level][$num] = ['label'=>$module,'number'=>$num,'units'=>[]];
    if ($kind === 'Unidad') {
      if ($unit === '') continue;
      if (!isset($routes[$level][$num]['units'][$unit]))
        $routes[$level][$num]['units'][$unit] = ['title'=>$unit,'lessons'=>[]];
      $current_unit[$level][$num] = $unit;
      continue;
    }
    if ($kind !== 'Lección' || $v('Lección') === '') continue;
    // Starter uses the last declared unit; legacy Beginner rows may repeat the unit name.
    if ($unit === '') $unit = $current_unit[$level][$num] ?? '';
    if ($unit === '') continue;
    if (!isset($routes[$level][$num]['units'][$unit]))
      $routes[$level][$num]['units'][$unit] = ['title'=>$unit,'lessons'=>[]];
    $type = $v('CPT');
    $source_pk = isset($cols['source_pk']) ? $v('source_pk') : '';
    $slug = $v('Slug');
    $linked_vocabulary = strtolower($type) === 'vocabulary' && $source_pk !== '';
    if ($linked_vocabulary && $slug === '') {
      $slug = $vocabulary_slugs[$source_pk] ?? '';
    }
    $routes[$level][$num]['units'][$unit]['lessons'][] = [
      'title' => $v('Lección'), 'type' => $type, 'slug' => $slug,
      'linked_vocabulary' => $linked_vocabulary,
    ];
  }
  fclose($handle);
  foreach ($routes as &$modules) {
    ksort($modules,SORT_NUMERIC); $modules = array_values($modules);
    foreach ($modules as &$module) $module['units'] = array_values($module['units']);
    unset($module);
  }
  unset($modules);
  return $routes;
}
