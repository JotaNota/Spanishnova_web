<?php
// Route hierarchy is maintained in route-inventory.csv; linked Vocabulary slugs live in its roadmap.
if (!defined('ABSPATH')) { exit; }
/** Stable public level labels and valid WordPress route links. */
function spanishnova_learning_levels() {
  return [
    'starter' => ['code'=>'A1', 'name'=>'Starter'],
    'beginner' => ['code'=>'A2', 'name'=>'Beginner'],
    'intermediate' => ['code'=>'B1', 'name'=>'Intermediate'],
    'upper-intermediate' => ['code'=>'B2', 'name'=>'Upper-intermediate'],
    'advanced' => ['code'=>'C1', 'name'=>'Advanced'],
    'proficiency' => ['code'=>'C2', 'name'=>'Proficiency'],
  ];
}
function spanishnova_level_label($slug) {
  $level = spanishnova_learning_levels()[$slug] ?? null;
  return $level ? $level['code'] . ' · ' . $level['name'] : '';
}
function spanishnova_learning_level_links() {
  static $cache = [];
  $site = get_current_blog_id();
  if (isset($cache[$site])) return $cache[$site];
  $links = [];
  foreach (spanishnova_learning_levels() as $slug => $level) {
    $term = get_term_by('slug', $slug, 'level_tax');
    if (!$term || is_wp_error($term)) continue;
    $url = get_term_link($term);
    if (!$url || is_wp_error($url)) continue;
    $links[$slug] = $level + ['slug'=>$slug, 'label'=>spanishnova_level_label($slug), 'url'=>$url];
  }
  return $cache[$site] = $links;
}
function spanishnova_next_level_slug($slug) {
  $order = array_keys(spanishnova_learning_levels());
  $i = array_search($slug, $order, true);
  return $i === false ? '' : ($order[$i + 1] ?? '');
}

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
  $routes = array_fill_keys(array_keys(spanishnova_learning_levels()), []);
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
  $current_unit = $routes;
  $level_map = [];
  foreach (spanishnova_learning_levels() as $slug => $definition) $level_map[$definition['code']] = $slug;
  while (($row = fgetcsv($handle)) !== false) {
    $v = static function($k) use($row,$cols) { return trim((string)($row[$cols[$k]] ?? '')); };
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
