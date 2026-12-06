<?php
/**
 * Shop layout opener: filter panel (GET form, works without JS), sort, Grid/List view, result status,
 * active filter chips, then opens the results region (closed by moc_child_shop_close()).
 * Data, counts and URLs come from moc-core (includes/shop-filter.php).
 *
 * Layout (CR-01.4): the toolbar row (status + chips, view, sort) sits above both columns from 1024 px,
 * so the filter box and the first product card share one top edge.
 *
 * @package Moc_Child
 */

defined( 'ABSPATH' ) || exit;

global $wp_query;

$moc_child_groups  = moc_core_shop_filter_groups();
$moc_child_state   = moc_core_shop_filter_state();
$moc_child_chosen  = $moc_child_state['terms'];
$moc_child_orderby = moc_core_shop_filter_orderby();
$moc_child_search  = moc_core_shop_filter_search();
$moc_child_total   = (int) $wp_query->found_posts;
$moc_child_n       = moc_core_shop_filter_active_count( $moc_child_state );
$moc_child_action  = '' !== $moc_child_search ? home_url( '/' ) : moc_core_shop_filter_base_url();
$moc_child_bounds  = moc_core_shop_filter_price_bounds();
$moc_child_symbol  = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
$moc_child_has_pr  = '' !== $moc_child_state['min'] || '' !== $moc_child_state['max'];
?>
<div class="shop" id="moc-shop">
	<aside class="shop__filters" aria-label="<?php esc_attr_e( 'Product filters', 'moc' ); ?>">
		<details class="filters" id="moc-filters">
			<summary>
				<?php moc_child_the_icon( 'sliders', 'icon--sm' ); ?>
				<?php
				/* translators: %d: number of active filters. */
				$moc_child_label = $moc_child_n ? sprintf( __( 'Filters (%d)', 'moc' ), $moc_child_n ) : __( 'Filters', 'moc' );
				?>
				<span id="moc-filter-label"><?php echo esc_html( $moc_child_label ); ?></span>
				<?php moc_child_the_icon( 'chevron-down', 'icon--sm' ); ?>
			</summary>
			<form id="moc-filter-form" class="moc-filter-form" action="<?php echo esc_url( $moc_child_action ); ?>" method="get">
				<?php if ( '' !== $moc_child_search ) : ?>
					<input type="hidden" name="s" value="<?php echo esc_attr( $moc_child_search ); ?>">
					<input type="hidden" name="post_type" value="product">
				<?php endif; ?>
				<?php
				foreach ( $moc_child_groups as $moc_child_key => $moc_child_group ) :
					$moc_child_terms = moc_core_shop_filter_context_terms( $moc_child_key );
					if ( ! $moc_child_terms ) {
						continue;
					}
					$moc_child_counts = moc_core_shop_filter_counts( $moc_child_key );
					$moc_child_active = ! empty( $moc_child_chosen[ $moc_child_key ] );
					// LAY-026: each term group can fold. Printed open (works without JavaScript); the script after the
					// form folds the long groups that have no active filter, so the sidebar fits one screen.
					?>
					<details class="fgroup" id="<?php echo esc_attr( 'moc-g-' . $moc_child_key ); ?>" open<?php echo in_array( $moc_child_key, array( 'cat', 'origin', 'brew-method' ), true ) && ! $moc_child_active ? ' data-fold' : ''; ?>>
					<summary class="fgroup__toggle"><span><?php echo esc_html( $moc_child_group['label'] ); ?></span><?php moc_child_the_icon( 'chevron-down', 'icon--sm' ); ?></summary>
					<fieldset>
						<legend class="screen-reader-text"><?php echo esc_html( $moc_child_group['label'] ); ?></legend>
						<?php
						foreach ( $moc_child_terms as $moc_child_term ) :
							$moc_child_id = 'moc-f-' . $moc_child_key . '-' . $moc_child_term->slug;
							$moc_child_c  = isset( $moc_child_counts[ $moc_child_term->slug ] ) ? (int) $moc_child_counts[ $moc_child_term->slug ] : 0;
							?>
							<div class="check<?php echo 0 === $moc_child_c ? ' is-zero' : ''; ?>" id="<?php echo esc_attr( $moc_child_id . '-row' ); ?>">
								<input type="checkbox" id="<?php echo esc_attr( $moc_child_id ); ?>" name="<?php echo esc_attr( 'filter_' . $moc_child_key . '[]' ); ?>" value="<?php echo esc_attr( $moc_child_term->slug ); ?>"<?php checked( in_array( $moc_child_term->slug, $moc_child_chosen[ $moc_child_key ] ?? array(), true ) ); ?>>
								<label for="<?php echo esc_attr( $moc_child_id ); ?>"><?php echo esc_html( $moc_child_term->name ); ?> <span class="count" id="<?php echo esc_attr( $moc_child_id . '-n' ); ?>">(<?php echo esc_html( number_format_i18n( $moc_child_c ) ); ?>)</span></label>
							</div>
						<?php endforeach; ?>
					</fieldset>
					</details>
				<?php endforeach; ?>

				<fieldset class="filters__price">
					<legend><?php esc_html_e( 'Price', 'moc' ); ?></legend>
					<div class="price-range">
						<div class="price-range__field">
							<label for="moc-f-min"><?php esc_html_e( 'Min', 'moc' ); ?></label>
							<span class="price-range__box"><span aria-hidden="true"><?php echo esc_html( $moc_child_symbol ); ?></span><input type="number" id="moc-f-min" name="min_price" inputmode="numeric" min="0" step="1" value="<?php echo esc_attr( $moc_child_state['min'] ); ?>" placeholder="<?php echo esc_attr( $moc_child_bounds ? moc_core_shop_filter_number( $moc_child_bounds[0] ) : '' ); ?>"></span>
						</div>
						<span class="price-range__sep" aria-hidden="true">&ndash;</span>
						<div class="price-range__field">
							<label for="moc-f-max"><?php esc_html_e( 'Max', 'moc' ); ?></label>
							<span class="price-range__box"><span aria-hidden="true"><?php echo esc_html( $moc_child_symbol ); ?></span><input type="number" id="moc-f-max" name="max_price" inputmode="numeric" min="0" step="1" value="<?php echo esc_attr( $moc_child_state['max'] ); ?>" placeholder="<?php echo esc_attr( $moc_child_bounds ? moc_core_shop_filter_number( $moc_child_bounds[1] ) : '' ); ?>"></span>
						</div>
					</div>
				</fieldset>

				<fieldset class="filters__stock">
					<legend><?php esc_html_e( 'Availability', 'moc' ); ?></legend>
					<?php $moc_child_stock_n = moc_core_shop_filter_counts( 'stock' ); ?>
					<div class="check">
						<input type="checkbox" id="moc-f-stock" name="filter_stock" value="instock"<?php checked( $moc_child_state['stock'] ); ?>>
						<label for="moc-f-stock"><?php esc_html_e( 'In stock only', 'moc' ); ?> <span class="count" id="moc-f-stock-n">(<?php echo esc_html( number_format_i18n( isset( $moc_child_stock_n['instock'] ) ? (int) $moc_child_stock_n['instock'] : 0 ) ); ?>)</span></label>
					</div>
				</fieldset>

				<div class="filters__actions">
					<button class="btn btn--primary btn--sm" type="submit"><?php esc_html_e( 'Apply filters', 'moc' ); ?></button>
					<a class="btn btn--secondary btn--sm" href="<?php echo esc_url( moc_core_shop_filter_url( array(), $moc_child_orderby ) ); ?>"><?php esc_html_e( 'Clear', 'moc' ); ?></a>
				</div>
			</form>
		</details>
		<?php
		// LAY-026: fold the marked groups before the first paint (no layout jump). Without JavaScript all groups stay open.
		wp_print_inline_script_tag( "document.querySelectorAll('#moc-filter-form .fgroup[data-fold]').forEach(function(g){g.open=false});" );
		?>
	</aside>

	<div class="shop__sort">
		<label class="screen-reader-text" for="moc-orderby"><?php esc_html_e( 'Sort products', 'moc' ); ?></label>
		<select id="moc-orderby" class="moc-select" name="orderby" form="moc-filter-form">
			<?php foreach ( moc_core_shop_sort_options() as $moc_child_value => $moc_child_label ) : ?>
				<option value="<?php echo esc_attr( $moc_child_value ); ?>"<?php selected( $moc_child_orderby, $moc_child_value ); ?>><?php echo esc_html( $moc_child_label ); ?></option>
			<?php endforeach; ?>
		</select>
		<button class="btn btn--secondary btn--sm moc-sort-go" type="submit" form="moc-filter-form"><?php esc_html_e( 'Sort', 'moc' ); ?></button>
	</div>

	<div class="shop__view" role="group" aria-label="<?php esc_attr_e( 'Product view', 'moc' ); ?>" hidden>
		<button type="button" class="view-btn" data-view="grid" aria-pressed="true" aria-label="<?php esc_attr_e( 'Grid view', 'moc' ); ?>"><?php moc_child_the_icon( 'grid' ); ?></button>
		<button type="button" class="view-btn" data-view="list" aria-pressed="false" aria-label="<?php esc_attr_e( 'List view', 'moc' ); ?>"><?php moc_child_the_icon( 'list' ); ?></button>
	</div>
	<?php
	// CR-01.3: show the Grid/List buttons and apply the saved view before the first paint (no layout jump).
	// Without JavaScript the buttons stay hidden and the grid is shown. Clicks: assets/js/shop-view.js.
	wp_print_inline_script_tag( "(function(s){var v='grid';try{v=localStorage.getItem('mocShopView')==='list'?'list':'grid'}catch(e){}s.classList.toggle('shop--list',v==='list');var b=s.querySelector('.shop__view');b.hidden=false;b.querySelectorAll('[data-view]').forEach(function(x){x.setAttribute('aria-pressed',String(x.getAttribute('data-view')===v))})})(document.getElementById('moc-shop'));" );
	?>

	<div class="shop__chips">
		<?php
		/* translators: %s: number of products. */
		$moc_child_status = sprintf( _n( '%s product', '%s products', $moc_child_total, 'moc' ), number_format_i18n( $moc_child_total ) );
		?>
		<p class="moc-filter-status" role="status" aria-live="polite" tabindex="-1"><strong><?php echo esc_html( $moc_child_status ); ?></strong></p>
		<div class="moc-chips" id="moc-chips">
			<?php if ( $moc_child_n ) : ?>
				<ul class="chips" aria-label="<?php esc_attr_e( 'Active filters', 'moc' ); ?>">
					<?php
					foreach ( $moc_child_chosen as $moc_child_key => $moc_child_slugs ) :
						$moc_child_terms = moc_core_shop_filter_terms( $moc_child_key );
						foreach ( $moc_child_slugs as $moc_child_slug ) :
							$moc_child_rest                   = $moc_child_chosen;
							$moc_child_rest[ $moc_child_key ] = array_values( array_diff( $moc_child_slugs, array( $moc_child_slug ) ) );
							$moc_child_name                   = $moc_child_terms[ $moc_child_slug ]->name;
							?>
							<li><a class="chip chip--x" href="<?php echo esc_url( moc_core_shop_filter_url( $moc_child_rest, $moc_child_orderby, $moc_child_state ) ); ?>" aria-label="<?php /* translators: %s: filter value, e.g. Light. */ echo esc_attr( sprintf( __( 'Remove filter: %s', 'moc' ), $moc_child_name ) ); ?>"><?php echo esc_html( $moc_child_name ); ?><?php moc_child_the_icon( 'close', 'icon--xs' ); ?></a></li>
							<?php
						endforeach;
					endforeach;
					if ( $moc_child_has_pr ) :
						$moc_child_from  = '' !== $moc_child_state['min'] ? $moc_child_symbol . $moc_child_state['min'] : $moc_child_symbol . '0';
						$moc_child_to    = '' !== $moc_child_state['max'] ? $moc_child_symbol . $moc_child_state['max'] : '';
						$moc_child_price = '' !== $moc_child_to ? $moc_child_from . '–' . $moc_child_to : $moc_child_from . '+';
						$moc_child_rest  = array_merge(
							$moc_child_state,
							array(
								'min' => '',
								'max' => '',
							)
						);
						?>
						<li><a class="chip chip--x" href="<?php echo esc_url( moc_core_shop_filter_state_url( $moc_child_rest, $moc_child_orderby ) ); ?>" aria-label="<?php /* translators: %s: price range, e.g. $15–$20. */ echo esc_attr( sprintf( __( 'Remove filter: price %s', 'moc' ), $moc_child_price ) ); ?>"><?php echo esc_html( $moc_child_price ); ?><?php moc_child_the_icon( 'close', 'icon--xs' ); ?></a></li>
						<?php
					endif;
					if ( $moc_child_state['stock'] ) :
						$moc_child_rest = array_merge( $moc_child_state, array( 'stock' => false ) );
						?>
						<li><a class="chip chip--x" href="<?php echo esc_url( moc_core_shop_filter_state_url( $moc_child_rest, $moc_child_orderby ) ); ?>" aria-label="<?php esc_attr_e( 'Remove filter: In stock only', 'moc' ); ?>"><?php esc_html_e( 'In stock only', 'moc' ); ?><?php moc_child_the_icon( 'close', 'icon--xs' ); ?></a></li>
					<?php endif; ?>
				</ul>
				<a class="clear-all" href="<?php echo esc_url( moc_core_shop_filter_url( array(), $moc_child_orderby ) ); ?>"><?php esc_html_e( 'Clear all', 'moc' ); ?></a>
			<?php endif; ?>
		</div>
	</div>

	<section class="shop__grid" id="moc-results" aria-label="<?php esc_attr_e( 'Products', 'moc' ); ?>">
