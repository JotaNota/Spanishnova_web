<?php
// Targeted revision for the existing A1 adjectives lesson, whose body is not in GitHub.
function sn_adj_key($text) {
    return trim(preg_replace('/\s+/u', ' ', $text));
}
function sn_adj_letters($text) {
    return preg_replace('/[^\p{L}\p{N}]+/u', '', $text);
}
function sn_adj_find_label($xpath, $pattern, $required = true) {
    foreach ($xpath->query('//*[@id="sn-adjectives-root"]//*[self::h2 or self::h3 or self::h4 or self::h5 or self::h6 or self::p or self::strong or self::b]') as $node) {
        if (!preg_match($pattern, sn_adj_key($node->textContent))) continue;
        while ($node->parentNode instanceof DOMElement && in_array($node->parentNode->tagName, ['p', 'strong', 'b'], true)
            && sn_adj_key($node->parentNode->textContent) === sn_adj_key($node->textContent)) {
            $node = $node->parentNode;
        }
        return $node;
    }
    if ($required) throw new RuntimeException('Expected heading not found: ' . $pattern);
    return null;
}
function sn_adj_set_text($doc, $node, $label) {
    while ($node->firstChild) $node->removeChild($node->firstChild);
    $node->appendChild($doc->createTextNode($label));
}
function sn_adj_fragment($doc, $html) {
    $fragment = $doc->createDocumentFragment();
    if (!$fragment->appendXML($html)) throw new RuntimeException('Invalid replacement markup.');
    return $fragment;
}
function sn_adj_replace_examples($doc, $heading, $expected, $table) {
    $wanted = sn_adj_letters($expected);
    $found = '';
    $nodes = [];
    for ($node = $heading->nextSibling; $node; $node = $node->nextSibling) {
        if ($node instanceof DOMElement && preg_match('/^h[1-6]$/i', $node->tagName)) break;
        $found .= sn_adj_letters($node->textContent ?? '');
        $nodes[] = $node;
        if ($found === $wanted) break;
        if (strpos($wanted, $found) !== 0) break;
    }
    if ($found !== $wanted || !$nodes) {
        throw new RuntimeException('Examples differ from the reviewed text: ' . sn_adj_key($heading->textContent));
    }
    $heading->parentNode->insertBefore(sn_adj_fragment($doc, $table), $nodes[0]);
    foreach ($nodes as $node) $node->parentNode->removeChild($node);
}

function sn_apply_adjectives_revision($html) {
    if (!class_exists('DOMDocument')) throw new RuntimeException('PHP DOM extension is unavailable.');
    if (strpos($html, 'data-sn-editorial="adjectives-selection"') !== false) return $html;
    $doc = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $loaded = $doc->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body><div id="sn-adjectives-root">' . $html . '</div></body></html>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) throw new RuntimeException('Cannot read lesson HTML.');
    $xpath = new DOMXPath($doc);
    $root = $xpath->query('//*[@id="sn-adjectives-root"]')->item(0);
    if (!$root) throw new RuntimeException('Lesson wrapper missing.');

    $o = sn_adj_find_label($xpath, '~^(?:Adjectives ending in )?-o\s*/\s*-a\s*/\s*-os\s*/\s*-as$~iu');
    $e = sn_adj_find_label($xpath, '~^Adjectives ending in -e$~iu');
    $consonant = sn_adj_find_label($xpath, '~^Adjectives ending in a consonant$~iu');

    sn_adj_replace_examples($doc, $o,
        'un gato negro una gata negra a black male cat a black female cat los gatos negros las gatas negras the black male cats the black female cats',
        '<table><thead><tr><th></th><th>Masculine</th><th>Feminine</th></tr></thead><tbody>'
        . '<tr><th>Singular</th><td>un gato <strong>negro</strong><br/><small>a black male cat</small></td><td>una gata <strong>negra</strong><br/><small>a black female cat</small></td></tr>'
        . '<tr><th>Plural</th><td>los gatos <strong>negros</strong><br/><small>the black male cats</small></td><td>las gatas <strong>negras</strong><br/><small>the black female cats</small></td></tr></tbody></table>');
    sn_adj_replace_examples($doc, $e,
        'un libro interesante una historia interesante an interesting book an interesting story unos libros interesantes unas historias interesantes some interesting books some interesting stories',
        '<table><thead><tr><th></th><th>Masculine</th><th>Feminine</th></tr></thead><tbody>'
        . '<tr><th>Singular</th><td>un libro <strong>interesante</strong><br/><small>an interesting book</small></td><td>una historia <strong>interesante</strong><br/><small>an interesting story</small></td></tr>'
        . '<tr><th>Plural</th><td>unos libros <strong>interesantes</strong><br/><small>some interesting books</small></td><td>unas historias <strong>interesantes</strong><br/><small>some interesting stories</small></td></tr></tbody></table>');
    sn_adj_replace_examples($doc, $consonant,
        'un ejercicio fácil unos ejercicios fáciles an easy exercise some easy exercises',
        '<table><thead><tr><th>Adjective</th><th>Example</th></tr></thead><tbody>'
        . '<tr><td><strong>fácil</strong></td><td>un ejercicio fácil<br/><small>an easy exercise</small></td></tr>'
        . '<tr><td><strong>fáciles</strong></td><td>unos ejercicios fáciles<br/><small>some easy exercises</small></td></tr></tbody></table>');

    // Retain the example sentences; remove labels about the articles.
    foreach (['~^Definite articles:\s*el,\s*la,\s*los,\s*las$~iu',
              '~^Indefinite articles:\s*un,\s*una,\s*unos,\s*unas$~iu',
              '~^Adjectives with the same masculine and feminine form$~iu'] as $pattern) {
        $label = sn_adj_find_label($xpath, $pattern);
        $label->parentNode->removeChild($label);
    }
    $examples = sn_adj_find_label($xpath, '~^Examples in context$~iu', false);
    if ($examples) sn_adj_set_text($doc, $examples, 'Examples');

    $translation = sn_adj_find_label($xpath, '~^Translation and agreement practice$~iu');
    $instruction = sn_adj_find_label($xpath, '~^Write the Spanish phrase or complete the transformation, then reveal the answer\.\s*Check the article, noun and adjective together\.$~iu');
    $instruction->parentNode->removeChild($instruction);
    sn_adj_set_text($doc, $translation, 'Translation');

    $selection = [
        ['el libro', ['roja', 'rojo'], 1],
        ['un ejercicio', ['fácil', 'fáciles'], 0],
        ['la casa', ['blanco', 'blanca'], 1],
        ['los zapatos', ['nuevos', 'nuevo'], 0],
        ['una gata', ['negro', 'negra'], 1],
        ['las mesas', ['pequeñas', 'pequeña'], 0],
        ['unas historias', ['interesante', 'interesantes'], 1],
        ['un reloj', ['caro', 'cara'], 0],
    ];
    $tag = preg_match('/^h[2-6]$/i', $translation->tagName) ? $translation->tagName : 'h3';
    $markup = '<div class="exercise-block" data-sn-editorial="adjectives-selection"><' . $tag . ' class="exercise-title">Choose the correct adjective</' . $tag . '><ol class="exercise-list">';
    foreach ($selection as [$prompt, $choices, $correct]) {
        $markup .= '<li><p>' . htmlspecialchars($prompt, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</p><ol type="a">';
        foreach ($choices as $choice) $markup .= '<li>' . htmlspecialchars($choice, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</li>';
        $markup .= '</ol><details><summary>Respuesta</summary><p>' . htmlspecialchars($choices[$correct], ENT_QUOTES | ENT_XML1, 'UTF-8') . '</p></details></li>';
    }
    $markup .= '</ol></div>';
    $translation->parentNode->insertBefore(sn_adj_fragment($doc, $markup), $translation);

    $result = '';
    foreach ($root->childNodes as $node) $result .= $doc->saveHTML($node);
    return trim($result);
}
