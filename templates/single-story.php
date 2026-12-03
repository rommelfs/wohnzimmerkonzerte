<?php if (!defined('ABSPATH')) exit;rl_header(); ?>
<main id="main" class="wrap section rl-story-view">
<?php while (have_posts()): the_post(); ?>
<article <?php post_class('rl-story-article'); ?>>
<header class="rl-story-heading"><p class="eyebrow"><time datetime="<?php echo esc_attr(get_the_date(DATE_W3C)); ?>"><?php echo esc_html(get_the_date()); ?></time></p><h1><?php the_title(); ?></h1></header>
<?php if (has_post_thumbnail()): ?><figure class="rl-story-cover"><?php rl_image(get_the_ID(),'large'); ?></figure><?php endif; ?>
<div class="prose rl-story-content"><?php the_content();wp_link_pages(['before'=>'<nav class="rl-story-pages" aria-label="Beitragsseiten">','after'=>'</nav>']); ?></div>
<?php $tags=get_the_tags();if ($tags): ?><ul class="rl-story-tags" aria-label="Schlagwörter"><?php foreach ($tags as $tag): ?><li><?php echo esc_html($tag->name); ?></li><?php endforeach; ?></ul><?php endif; ?>
<footer class="rl-story-back"><a href="<?php echo esc_url(rl_story_home_url()); ?>">Zurück zu den Geschichten und Konzertabenden</a></footer>
</article>
<?php endwhile; ?>
</main><?php rl_footer(); ?>
