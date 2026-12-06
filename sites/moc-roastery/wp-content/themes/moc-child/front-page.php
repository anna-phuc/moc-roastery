<?php
/**
 * Front page: the content of the page set as "Homepage" (Settings › Reading), full width.
 *
 * The sections (hero, best sellers, roasting story, customer quotes, newsletter band) are blocks of the moc-core
 * plugin ("Mộc Roastery" category), edited directly on the canvas in Pages › Home (QC-BACKEND BE-MOC-01, BE-MOC-11).
 * moc-core renders them with the theme's markup; the hero image stays the LCP image (eager, fetchpriority=high).
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main home">
	<?php
	while ( have_posts() ) {
		the_post();
		the_content();
	}
	?>
</main>
<?php
get_footer();
