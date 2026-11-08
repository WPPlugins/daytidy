<?php
defined('ABSPATH') || exit;

get_header();
?>
<main id="daytidy-offering-main" class="daytidy-single-offering-page">
    <?php
    while (have_posts())
    {
        the_post();
        the_content();
    }
    ?>
</main>
<?php get_footer(); ?>
