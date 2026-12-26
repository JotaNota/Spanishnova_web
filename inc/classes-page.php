<?php
if (!defined('ABSPATH')) exit;

/** The suffix can arise from a duplicate WordPress page. Never replace an unrelated page. */
function spanishnova_is_classes_record($post) {
    return $post instanceof WP_Post && $post->post_type === 'page' &&
        (int) $post->post_parent === 0 &&
        in_array($post->post_name, ['classes', 'classes-2'], true) &&
        (strtolower(trim($post->post_title)) === 'classes' ||
         strpos($post->post_content, 'sn-classes-layout') !== false);
}
function spanishnova_classes_record($slug) {
    $post = get_page_by_path($slug, OBJECT, 'page');
    return spanishnova_is_classes_record($post) && $post->post_status === 'publish' &&
        $post->post_password === '' ? $post : null;
}
function spanishnova_classes_url() {
    $page = spanishnova_classes_record('classes') ?: spanishnova_classes_record('classes-2');
    return $page ? get_permalink($page) : home_url('/classes/');
}
function spanishnova_is_classes_page() {
    return is_page(['classes', 'classes-2']) && spanishnova_is_classes_record(get_queried_object());
}

/** Normalize only an identified published Classes page, only if the clean path is vacant. */
add_action('admin_init', function () {
    if (wp_doing_ajax() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') return;
    $page = spanishnova_classes_record('classes-2');
    if (!$page || get_page_by_path('classes', OBJECT, 'page') ||
        !current_user_can('edit_post', $page->ID)) return;
    if (wp_unique_post_slug('classes', $page->ID, $page->post_status, 'page', 0) !== 'classes') return;
    $updated = wp_update_post(['ID' => $page->ID, 'post_name' => 'classes'], true);
    if (!is_wp_error($updated) && get_post_field('post_name', $updated) === 'classes') {
        update_post_meta($updated, '_sn_classes_alias_migrated', 'classes-2');
    }
});

/** Repair a missing Classes page after a migration without replacing existing records. */
function spanishnova_ensure_classes_page() {
    if (wp_doing_ajax() || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' ||
        !current_user_can('publish_pages')) return;
    // Respect existing drafts, protected pages and unrelated pages at either path.
    if (get_page_by_path('classes', OBJECT, 'page') ||
        get_page_by_path('classes-2', OBJECT, 'page')) return;
    $file = get_template_directory() . '/content/wordpress-pages/classes.html';
    if (!is_readable($file)) return;
    $content = file_get_contents($file);
    if (!is_string($content) || trim($content) === '') return;
    if (wp_unique_post_slug('classes', 0, 'publish', 'page', 0) !== 'classes') return;
    wp_insert_post([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => 'Classes',
        'post_name' => 'classes',
        'post_content' => $content,
    ], true);
}
add_action('admin_init', 'spanishnova_ensure_classes_page', 20);

/** Preserve the old public link. Non-Classes pages are left untouched. */
add_action('template_redirect', function () {
    $clean = spanishnova_classes_record('classes');
    if (!$clean || is_preview()) return;
    $alias = is_page('classes-2') && spanishnova_is_classes_page();
    if (is_404() && get_post_meta($clean->ID, '_sn_classes_alias_migrated', true) === 'classes-2') {
        $path = wp_parse_url(wp_unslash($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $old = wp_parse_url(home_url('/classes-2/'), PHP_URL_PATH);
        $alias = is_string($path) && is_string($old) && untrailingslashit($path) === untrailingslashit($old);
    }
    if ($alias) {
        wp_safe_redirect(get_permalink($clean), 301);
        exit;
    }
}, 1);

/** One source of copy for each inquiry; no email or arbitrary message is placed in a URL. */
function spanishnova_class_inquiry($key) {
    $presets = [
        'monthly' => ['heading'=>'Ask about monthly plans','message'=>"Hello, I'd like information about the monthly Spanish class plans. Could you send me your availability?",'subject'=>'SpanishNova — Monthly class plans','args'=>['sn_inquiry'=>'classes','sn_plan'=>'monthly']],
        'quarterly' => ['heading'=>'Ask about quarterly plans','message'=>"Hello, I'm interested in a quarterly Spanish class plan. Could you send me your availability?",'subject'=>'SpanishNova — Quarterly class plans','args'=>['sn_inquiry'=>'classes','sn_plan'=>'quarterly']],
        'promotion' => ['heading'=>'Ask about the 4 × 2 promotion','message'=>"Hello, I'm interested in the 4 × 2 promotion (4 classes for USD 30). Is it available this month?",'subject'=>'SpanishNova — 4 × 2 promotion','args'=>['sn_inquiry'=>'promotion']],
        'general' => ['heading'=>'Questions about Spanish classes','message'=>"Hello, I'd like to know more about Spanish classes. Could you send me more information?",'subject'=>'SpanishNova — Class inquiry','args'=>['sn_inquiry'=>'general']],
    ];
    return $presets[$key] ?? null;
}
function spanishnova_requested_class_inquiry() {
    $kind = isset($_GET['sn_inquiry']) && is_string($_GET['sn_inquiry']) ? sanitize_key(wp_unslash($_GET['sn_inquiry'])) : '';
    $plan = isset($_GET['sn_plan']) && is_string($_GET['sn_plan']) ? sanitize_key(wp_unslash($_GET['sn_plan'])) : '';
    return $kind === 'classes' && in_array($plan, ['monthly','quarterly'], true) ? $plan :
        (in_array($kind, ['promotion','general'], true) ? $kind : '');
}
add_action('template_redirect', function () {
    if (is_page('contact') && spanishnova_requested_class_inquiry()) nocache_headers();
});
function spanishnova_render_class_inquiry($key) {
    $preset = spanishnova_class_inquiry($key);
    if (!$preset) return;
    $status = isset($_GET['sn_contact_status']) && is_string($_GET['sn_contact_status']) ? sanitize_key(wp_unslash($_GET['sn_contact_status'])) : '';
    ?>
    <section class="sn-inquiry-section" aria-labelledby="sn-inquiry-title">
      <h2 id="sn-inquiry-title"><?php echo esc_html($preset['heading']); ?></h2>
      <?php if ($status === 'sent') : ?>
        <p role="status">Message sent. Thank you!</p>
        <p><a href="<?php echo esc_url(spanishnova_classes_url()); ?>">Back to classes</a></p>
      <?php else : ?>
        <?php if ($status === 'error') : ?><p role="alert">Your message could not be sent. Please try again.</p><?php endif; ?>
        <form class="sn-inquiry-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
          <input type="hidden" name="action" value="spanishnova_class_inquiry">
          <input type="hidden" name="sn_inquiry_key" value="<?php echo esc_attr($key); ?>">
          <?php wp_nonce_field('spanishnova_contact', 'nonce', false); ?>
          <div class="sn-contact-hp" aria-hidden="true"><label for="sn-inquiry-website">Website</label><input type="text" id="sn-inquiry-website" name="website" tabindex="-1" autocomplete="off"></div>
          <label for="sn-inquiry-email">Your email</label>
          <input id="sn-inquiry-email" type="email" name="email" autocomplete="email" maxlength="254" required>
          <label for="sn-inquiry-message">Message</label>
          <textarea id="sn-inquiry-message" name="message" rows="5" maxlength="3000" required><?php echo esc_textarea($preset['message']); ?></textarea>
          <button type="submit">Send inquiry</button>
        </form>
        <p><a href="<?php echo esc_url(spanishnova_classes_url()); ?>">Back to classes</a></p>
      <?php endif; ?>
    </section>
    <?php
}

/** Only the Classes page uses its maintained theme fragment; other WP page bodies remain editable. */
function spanishnova_render_classes_content() {
    $file = get_template_directory() . '/content/wordpress-pages/classes.html';
    if (post_password_required() || !is_readable($file)) {
        the_content();
        return;
    }
    $html = file_get_contents($file);
    if (!is_string($html) || $html === '') { the_content(); return; }
    // The trusted theme fragment uses portable root-relative links.
    echo str_replace('href="/contact/', 'href="' . esc_url(home_url('/contact/')), $html);
    spanishnova_render_booking_form();
}

function spanishnova_booking_plans() {
    return ['single'=>'Single class — USD 15','monthly-2'=>'Monthly: 2 classes per week — USD 100','monthly-4'=>'Monthly: 4 classes per week — USD 180','quarterly-2'=>'Quarterly: 2 classes per week — USD 280','quarterly-4'=>'Quarterly: 4 classes per week — USD 500','promotion'=>'4 × 2 promotion — USD 30'];
}
function spanishnova_booking_options($promo) {
    return $promo ? [['Friday','Saturday'],['09:00','10:00','11:00','17:00','18:00','19:00']] : [['Monday','Tuesday','Wednesday','Thursday'],['09:00','11:00','12:00','17:00','18:00','20:30','21:00']];
}
add_action('template_redirect', function(){ if (spanishnova_is_classes_page()) nocache_headers(); });
function spanishnova_render_booking_form() {
    $status = isset($_GET['booking']) && is_string($_GET['booking']) ? sanitize_key(wp_unslash($_GET['booking'])) : '';
    ?>
    <section id="sn-booking" class="sn-inquiry-section" aria-labelledby="sn-booking-title">
      <div class="sn-book-layout">
      <aside class="sn-book-availability" aria-label="Weekly availability">
        <h2>Weekly availability</h2>
        <p id="sn-book-timezone">Buenos Aires time (UTC−3)</p>
        <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $i=>$day): ?>
          <div class="sn-book-availability-row" data-weekday="<?php echo $i; ?>">
            <strong><?php echo esc_html($day); ?></strong>
            <div><?php if ($i < 4): ?><span>09:00–10:00 · 11:00–13:00</span><span>17:00–19:00 · 20:30–22:00</span><?php elseif ($i < 6): ?><span>09:00–12:00 · 17:00–20:00</span><small>4 × 2 promotion only</small><?php else: ?><span>Unavailable</span><?php endif; ?></div>
          </div>
        <?php endforeach; ?>
      </aside>
      <div class="sn-book-form-panel">
      <h2 id="sn-booking-title">Book your classes</h2>
      <?php if ($status === 'sent'): ?><p role="status">Booking request sent. Thank you!</p><?php elseif ($status === 'error'): ?><p role="alert">Your request could not be sent. Please check your details and try again.</p><?php endif; ?>
      <form class="sn-inquiry-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="spanishnova_booking">
        <?php wp_nonce_field('spanishnova_contact','nonce',false); ?>
        <div class="sn-contact-hp" aria-hidden="true"><label for="sn-book-website">Website</label><input id="sn-book-website" name="website" tabindex="-1" autocomplete="off"></div>
        <label for="sn-book-plan">Selected plan</label>
        <select id="sn-book-plan" name="plan" required><?php foreach (spanishnova_booking_plans() as $key=>$label): ?><option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?></select>
        <div class="sn-book-grid">
        <div><label for="sn-book-name">Name</label><input id="sn-book-name" name="name" autocomplete="name" maxlength="120" required></div>
        <div><label for="sn-book-email">Email</label><input id="sn-book-email" type="email" name="email" autocomplete="email" maxlength="254" required></div>
        <input type="hidden" id="sn-book-zone" name="zone" value="America/Argentina/Buenos_Aires">
        <div><label for="sn-book-level">Spanish level</label><select id="sn-book-level" name="level"><?php foreach (['Not sure','Complete beginner','A1','A2','B1','B2','C1','C2'] as $level): ?><option><?php echo esc_html($level); ?></option><?php endforeach; ?></select></div>
        <div><label for="sn-book-day">Preferred day</label><select id="sn-book-day" name="day" required><option value="">Select a day</option><?php foreach (array_merge(spanishnova_booking_options(false)[0],spanishnova_booking_options(true)[0]) as $day): ?><option><?php echo esc_html($day); ?></option><?php endforeach; ?></select></div>
        <div><label for="sn-book-hour">Preferred time (UTC−3)</label><select id="sn-book-hour" name="hour" required><option value="">Select a time</option><?php foreach (array_unique(array_merge(spanishnova_booking_options(false)[1],spanishnova_booking_options(true)[1])) as $hour): ?><option><?php echo esc_html($hour); ?></option><?php endforeach; ?></select></div>
        </div>
        <label for="sn-book-goals">Additional availability and learning goals (optional)</label><textarea id="sn-book-goals" name="goals" maxlength="1800" rows="4"></textarea>
        <button type="submit">Request booking</button>
        <p>No payment is required at this stage.</p>
      </form>
      </div></div>
    </section>
    <?php
}
function spanishnova_handle_booking() {
    $get = function($key) { return isset($_POST[$key]) && is_string($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : ''; };
    $plan=$get('plan'); $plans=spanishnova_booking_plans(); $options=spanishnova_booking_options($plan==='promotion');
    $ok=isset($plans[$plan]) && in_array($get('day'),$options[0],true) && in_array($get('hour'),$options[1],true) && $get('name')!=='' && $get('zone')!=='';
    $status='error';
    if ($ok) {
        $_POST['message']=wp_slash("Booking request: ".$plans[$plan]."\nPreferred day: ".$get('day')."\nPreferred time (UTC−3): ".$get('hour')."\nCountry / time zone: ".$get('zone')."\nSpanish level: ".$get('level')."\nAdditional availability and goals: ".$get('goals'));
        $result=spanishnova_contact_result();
        if ($result['status']===200) $status='sent';
    }
    wp_safe_redirect(add_query_arg('booking',$status,spanishnova_classes_url()).'#sn-booking',303);
    exit;
}
add_action('admin_post_spanishnova_booking','spanishnova_handle_booking');
add_action('admin_post_nopriv_spanishnova_booking','spanishnova_handle_booking');
