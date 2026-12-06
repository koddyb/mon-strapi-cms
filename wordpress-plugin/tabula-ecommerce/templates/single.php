<?php
/**
 * Modèle Tabula des articles et des projets (voir Tabula_Singles).
 *
 * @package Tabula
 */

defined( 'ABSPATH' ) || exit;

get_header();
echo '<div class="tb-single-shell">';

while ( have_posts() ) :
	the_post();
	$tb_post    = get_post();
	$tb_project = Tabula_Portfolio::TYPE === $tb_post->post_type;
	$tb_tax     = $tb_project ? Tabula_Portfolio::TAX : 'category';
	$tb_terms   = get_the_terms( $tb_post, $tb_tax );
	$tb_term    = is_array( $tb_terms ) && $tb_terms ? $tb_terms[0] : null;
	$tb_list    = Tabula_Singles::list_url( $tb_post->post_type );
	$tb_builder = Tabula_Singles::built_with_elementor( $tb_post->ID );
	$tb_lead    = has_excerpt( $tb_post ) ? get_the_excerpt( $tb_post ) : '';
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'tb-single tb-single--' . ( $tb_project ? 'projet' : 'article' ) ); ?>>
		<header class="tb-single-hero">
			<div class="tb-single-wrap">
				<?php if ( $tb_list ) : ?>
					<a class="tb-single-back" href="<?php echo esc_url( $tb_list ); ?>"><span aria-hidden="true">←</span> <?php echo esc_html( $tb_project ? __( 'Tous les projets', 'tabula' ) : __( 'Tous les articles', 'tabula' ) ); ?></a>
				<?php endif; ?>
				<p class="tb-single-meta">
					<?php if ( $tb_term ) : ?>
						<span class="tb-single-tag"><?php echo esc_html( $tb_term->name ); ?></span>
					<?php endif; ?>
					<?php if ( ! $tb_project ) : ?>
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
						<span aria-hidden="true">·</span>
						<span><?php echo esc_html( sprintf( /* translators: %d: minutes */ _n( '%d min de lecture', '%d min de lecture', Tabula_Singles::reading_time( $tb_post ), 'tabula' ), Tabula_Singles::reading_time( $tb_post ) ) ); ?></span>
					<?php endif; ?>
				</p>
				<h1 class="tb-single-title"><?php the_title(); ?></h1>
				<?php if ( $tb_lead ) : ?>
					<p class="tb-single-lead"><?php echo esc_html( $tb_lead ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="tb-single-cover">
				<?php the_post_thumbnail( 'full', [ 'class' => 'tb-single-cover-img', 'sizes' => '(max-width: 1320px) 100vw, 1240px' ] ); ?>
			</figure>
		<?php endif; ?>

		<div class="<?php echo esc_attr( $tb_builder ? 'tb-single-builder' : 'tb-single-body tb-prose' ); ?>">
			<?php the_content(); ?>
		</div>

		<?php if ( ! $tb_builder && $tb_list ) : ?>
			<div class="tb-single-end">
				<a class="tb-single-back" href="<?php echo esc_url( $tb_list ); ?>"><span aria-hidden="true">←</span> <?php echo esc_html( $tb_project ? __( 'Tous les projets', 'tabula' ) : __( 'Tous les articles', 'tabula' ) ); ?></a>
			</div>
		<?php endif; ?>
	</article>

	<?php
	$tb_related = Tabula_Grids::render( $tb_project ? 'projets' : 'articles', [
		'count'   => 3,
		'cols'    => 3,
		'exclude' => $tb_post->ID,
		'ratio'   => $tb_project ? '4/3' : '16/9',
	] );
	if ( $tb_related ) :
		?>
		<section class="tb-single-related" aria-labelledby="tb-related-title">
			<div class="tb-single-related-in">
				<div class="tb-single-related-head">
					<h2 id="tb-related-title" class="tb-single-related-title"><?php echo esc_html( $tb_project ? __( 'Autres projets', 'tabula' ) : __( 'À lire aussi', 'tabula' ) ); ?></h2>
					<?php if ( $tb_list ) : ?>
						<a class="tb-single-link" href="<?php echo esc_url( $tb_list ); ?>"><?php echo esc_html( $tb_project ? __( 'Tous les projets', 'tabula' ) : __( 'Tous les articles', 'tabula' ) ); ?></a>
					<?php endif; ?>
				</div>
				<?php echo $tb_related; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendu échappé dans Tabula_Grids. ?>
			</div>
		</section>
		<?php
	endif;
endwhile;

echo '</div>';
get_footer();
