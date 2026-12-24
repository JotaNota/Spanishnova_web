<?php
$sn_catalog_type=is_post_type_archive(['vocabulary','readings','conversations'])?get_query_var('post_type'):'';
include get_template_directory().'/template-parts/catalog.php';
