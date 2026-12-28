<?php
if (!defined('ABSPATH')) exit;
/*
 * Adaptive diagnostic of written grammar and reading, not a CEFR certification.
 * Questions live in level-test-questions.json. In "choose" questions the first option is the correct one;
 * the page shuffles them. Each question names the lesson (slug) that teaches it, and its module comes
 * from route-inventory.csv, so the test follows any reordering of the route.
 */
function spanishnova_level_test_questions() {
    $file = get_template_directory() . '/inc/level-test-questions.json';
    $questions = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
    return is_array($questions) ? $questions : [];
}
/** Levels with their modules, questions and links to published lessons only. */
function spanishnova_level_test_data() {
    $questions = spanishnova_level_test_questions();
    $curriculum = spanishnova_level_curriculum();
    $published = sn_curriculum_index();
    $links = spanishnova_learning_level_links();
    $levels = [];
    foreach (spanishnova_learning_levels() as $slug => $level) {
        if (empty($questions[$level['code']])) continue;
        $modules = [];
        $module_of = [];
        foreach ($curriculum[$slug] ?? [] as $module) {
            $modules[$module['number']] = ['number' => $module['number'], 'name' => $module['label'], 'url' => ''];
            foreach ($module['units'] as $unit) {
                foreach ($unit['lessons'] as $lesson) $module_of[$lesson['slug']] = $module['number'];
            }
        }
        $lesson_urls = [];
        foreach ($published[$slug] ?? [] as $row) {
            $url = get_permalink($row['id']);
            if (!$url) continue;
            $lesson_urls[get_post_field('post_name', $row['id'])] = $url;
            // The first published lesson is where the learner starts the module.
            if (isset($modules[$row['module']]) && $modules[$row['module']]['url'] === '') $modules[$row['module']]['url'] = $url;
        }
        $items = [];
        foreach ($questions[$level['code']] as $question) {
            $question['module'] = $module_of[$question['slug']] ?? 0;
            $question['url'] = $lesson_urls[$question['slug']] ?? '';
            unset($question['slug']);
            $items[] = $question;
        }
        $levels[] = [
            'code' => $level['code'],
            'name' => $level['name'],
            'url' => $lesson_urls ? ($links[$slug]['url'] ?? '') : '',
            'modules' => array_values($modules),
            'questions' => $items,
        ];
    }
    return ['levels' => $levels, 'home' => home_url('/#sn-level-heading')];
}
