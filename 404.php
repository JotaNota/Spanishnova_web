<?php get_header(); ?>
<main class="sn-tools-page">
  <section class="sn-tools-panel">
    <h1>Page not found</h1>
    <p>This page may have moved. Search for a lesson or choose a section.</p>
    <form method="get" action="<?php echo esc_url(home_url('/')); ?>" role="search" class="sn-newsletter-form">
      <label for="sn-404-query">Search lessons</label>
      <input type="search" id="sn-404-query" name="s" required>
      <button type="submit">Search</button>
    </form>
    <ul>
      <li><a href="<?php echo esc_url(home_url('/')); ?>">Home and learning levels</a></li>
      <?php foreach (['grammar'=>'Grammar','vocabulary'=>'Vocabulary','readings'=>'Readings','conversations'=>'Conversations','practice'=>'Practice','resource'=>'Resources'] as $type=>$label) :
        $archive = get_post_type_archive_link($type);
        if ($archive) : ?><li><a href="<?php echo esc_url($archive); ?>"><?php echo esc_html($label); ?></a></li><?php endif; endforeach; ?>
      <li><a href="<?php echo esc_url(spanishnova_tool('level-test')); ?>">Free level test</a></li>
    </ul>
  </section>
</main>
<?php get_footer(); ?>
