<?php if (!defined('ABSPATH')) exit;rl_header(); ?>
<main id="main" class="wrap section"><header class="section-heading"><h1><?php echo is_home()?'Geschichten und Rückblicke':wp_kses_post(get_the_archive_title()); ?></h1></header>
<?php if (have_posts()): ?><div class="grid"><?php while (have_posts()):the_post();rl_card(get_the_ID());endwhile; ?></div><?php the_posts_pagination();else: ?><p>Hier gibt es gerade keine öffentlichen Beiträge.</p><?php endif; ?>
</main><?php rl_footer(); ?>
