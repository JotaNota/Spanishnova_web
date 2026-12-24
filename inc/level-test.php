<?php
if (!defined('ABSPATH')) exit;
/* This is a short diagnostic of written grammar and vocabulary, not a CEFR certification. */
function spanishnova_level_test_questions() {
    return [
        'A1'=>[
            ['Hola, ¿cómo ___ llamas?',['te','se','me'],0],
            ['Yo ___ de Canadá.',['estoy','soy','es'],1],
            ['En la clase ___ diez estudiantes.',['son','están','hay'],2],
            ['El plural de «la ciudad» es:',['las ciudades','los ciudades','las ciudads'],0],
        ],
        'A2'=>[
            ['Ayer nosotros ___ al cine.',['vamos','fuimos','iremos'],1],
            ['¿Dónde está Ana? No ___ veo.',['le','lo','la'],2],
            ['Me levanto ___ las ocho.',['a','por','en'],0],
            ['Mañana ___ a preparar la cena.',['fui','voy','iba'],1],
        ],
        'B1'=>[
            ['Cuando era niño, ___ al parque todos los días.',['fui','iré','iba'],2],
            ['Espero que tú ___ venir mañana.',['puedas','puedes','podías'],0],
            ['Ya ___ terminado el trabajo.',['soy','he','estoy'],1],
            ['Te llamo ___ confirmar la reserva.',['por','desde','para'],2],
        ],
        'B2'=>[
            ['Si tuviera más tiempo, ___ otro idioma.',['aprendería','aprenderé','aprendí'],0],
            ['Aunque ___ frío mañana, saldremos.',['hace','haga','hacía'],1],
            ['No me había dado cuenta de que ___ las llaves en casa.',['dejaré','deje','había dejado'],2],
            ['El informe ___ por el equipo ayer.',['fue redactado','ha redactado','estaba redactando'],0],
        ],
        'C1'=>[
            ['Me sorprendió que no ___ nada cuando le preguntaron.',['dijo','dijera','dirá'],1],
            ['De haberlo sabido, no ___ aceptado la propuesta.',['he','había','habría'],2],
            ['No es que no ___ ayudarte; es que hoy no tengo tiempo.',['quiera','quiero','querré'],0],
            ['«Con todo, aceptó la propuesta» expresa:',['causa','contraste','finalidad'],1],
        ],
        'C2'=>[
            ['«No por mucho madrugar amanece más temprano» implica que:',['hay que levantarse tarde','madrugar impide trabajar','no todo resultado se acelera con esfuerzo'],2],
            ['«De ahí que convenga revisar las cifras» introduce:',['una consecuencia','una condición','una cita literal'],0],
            ['«No cabe sino reconsiderar la propuesta» equivale a:',['no se puede reconsiderar','la única opción es reconsiderarla','se reconsideró antes'],1],
            ['«Aun cuando se admita esa premisa, la conclusión no se sigue» expresa:',['una confirmación','una causa','una concesión con objeción'],2],
        ],
    ];
}
function spanishnova_level_test_urls() {
    $slugs = ['A1'=>'starter','A2'=>'beginner','B1'=>'intermediate','B2'=>'upper-intermediate','C1'=>'advanced','C2'=>'proficiency'];
    $urls = [];
    foreach ($slugs as $code=>$slug) {
        $term = get_term_by('slug', $slug, 'level_tax');
        if (is_wp_error($term)) $term = null;
        $link = $term ? get_term_link($term) : null;
        $available = $term ? get_posts(['post_type'=>spanishnova_lesson_types(),'post_status'=>'publish','posts_per_page'=>1,'fields'=>'ids','tax_query'=>[['taxonomy'=>'level_tax','field'=>'term_id','terms'=>$term->term_id]]]) : [];
        $urls[$code] = $available && $link && !is_wp_error($link) ? $link : home_url('/#sn-level-heading');
    }
    return $urls;
}
