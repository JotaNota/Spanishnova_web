<?php
// Remove only the six known questions when they form the final lesson section.
function sn_greetings_plain_text($html) {
    $text = html_entity_decode(strip_tags(preg_replace('/<[^>]+>/u', ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/[\s\x{00a0}]+/u', ' ', $text));
}

function sn_remove_greetings_questions($html) {
    $expected = '¿Cómo te llamas? ¿De dónde eres? ¿Dónde vives? ¿Cuántos años tienes? ¿A qué te dedicas? ¿Qué idiomas hablas?';
    $headings = [];
    preg_match_all('~<h([2-6])\b[^>]*>(.*?)</h\1>~isu', $html, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    foreach ($matches as $match) {
        $label = sn_greetings_plain_text($match[2][0]);
        if (preg_match('~^Preguntas\s*[-–—]\s*Questions$~iu', $label)) $headings[] = $match;
    }
    if (!$headings) {
        // A matching label in an unknown markup shape must not be silently ignored.
        if (preg_match('~Preguntas\s*[-–—]\s*Questions~iu', sn_greetings_plain_text($html))) {
            throw new RuntimeException('Questions heading has an unexpected format; no change made.');
        }
        return $html;
    }
    if (count($headings) !== 1) throw new RuntimeException('Ambiguous Questions headings; no change made.');
    $match = $headings[0];
    $start = $match[0][1];
    $end = $start + strlen($match[0][0]);
    $tail = substr($html, $end);
    if (sn_greetings_plain_text($tail) !== $expected) {
        throw new RuntimeException('Final Questions content differs from the six requested questions; no change made.');
    }
    $prefix = substr($html, 0, $start);
    // Remove a dedicated section wrapper or a Gutenberg heading wrapper when present.
    if (preg_match('~<section\b[^>]*>\s*$~iu', $prefix, $wrapper, PREG_OFFSET_CAPTURE)) {
        if (!preg_match('~</section>\s*$~iu', $tail)) throw new RuntimeException('Unexpected section structure; no change made.');
        $prefix = substr($prefix, 0, $wrapper[0][1]);
    } elseif (preg_match('~<!--\s*wp:heading\b[^>]*-->\s*$~iu', $prefix, $wrapper, PREG_OFFSET_CAPTURE)) {
        $prefix = substr($prefix, 0, $wrapper[0][1]);
    } elseif (preg_match('~</(?:section|div|article)>\s*$~iu', $tail)) {
        throw new RuntimeException('Questions are inside an unexpected wrapper; no change made.');
    }
    // A separator directly before the removed final section is no longer needed.
    $prefix = preg_replace('~(?:<!--\s*wp:separator\b[^>]*-->\s*)?<hr\b[^>]*>\s*(?:<!--\s*/wp:separator\s*-->\s*)?$~iu', '', $prefix);
    return rtrim($prefix) . "\n";
}
