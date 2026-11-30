<?php
/**
 * CBVehicles Collection of items to display that are compatible with the current item (determined through attached hitch)
 *
 * @package CB_Vehicles
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $post;

if ( ! $post instanceof WP_Post || \CommonsBooking\Wordpress\CustomPostType\Item::getPostType() !== $post->post_type ) {
	return;
}

$current_item     = new \CommonsBooking\Model\Item( $post->ID );
$compatible_items = \CBVehicles\Repository\Item::getCompatible( $current_item->ID );

if ( empty( $compatible_items ) ) {
	return;
}

$prefix      = CB_VEHICLES_METABOX_PREFIX;
$form_factor = $current_item->getMeta( $prefix . 'form_factor' );

$title = $form_factor === 'bicycle_trailer'
	? __( 'Compatible bikes', 'cb-vehicles' )
	: __( 'Compatible trailers', 'cb-vehicles' );

$current_location_id = 0;
$current_locations   = \CommonsBooking\Repository\Location::getByItem( $current_item->ID, true );
if ( ! empty( $current_locations ) ) {
	$current_location    = reset( $current_locations );
	$current_location_id = $current_location->ID;
}

$start_date = date( 'Y-m-d' );
$end_date   = date( 'Y-m-d', strtotime( '+6 days' ) );

$groups = array(
	'same'  => array(
		'title' => __( 'At the same location', 'cb-vehicles' ),
		'items' => array(),
	),
	'other' => array(
		'title' => __( 'At other locations', 'cb-vehicles' ),
		'items' => array(),
	),
);

foreach ( $compatible_items as $compatible_item ) {
	$locations = \CommonsBooking\Repository\Location::getByItem( $compatible_item->ID, true );
	if ( empty( $locations ) ) {
		continue;
	}

	$location = reset( $locations );
	$group    = 'other';

	foreach ( $locations as $compatible_location ) {
		if ( $current_location_id && (int) $compatible_location->ID === (int) $current_location_id ) {
			$location = $compatible_location;
			$group    = 'same';
			break;
		}
	}

	$availability_data = \CommonsBooking\Map\MapItemAvailable::create_items_availabilities(
		array(
			$location->ID => array(
				'items' => array(
					$compatible_item->ID => array( 'id' => $compatible_item->ID ),
				),
			),
		),
		$start_date,
		$end_date
	);
	$availability      = $availability_data[ $location->ID ]['items'][ $compatible_item->ID ]['availability'] ?? array();

	$groups[ $group ]['items'][] = array(
		'item'         => $compatible_item,
		'location'     => $location,
		'availability' => $availability,
	);
}

if ( empty( $groups['same']['items'] ) && empty( $groups['other']['items'] ) ) {
	return;
}
?>
<button type="button" class="accordion">
	<b><i class="icon-link"></i> <?php echo esc_html( $title ); ?></b>
</button>
<div class="panel cb-vehicles-compatible-items">
	<?php foreach ( $groups as $group_key => $group ) : ?>
		<?php if ( ! empty( $group['items'] ) ) : ?>
			<div class="cb-vehicles-compatible-items__group" data-cb-vehicles-group="<?php echo esc_attr( $group_key ); ?>">
				<h3 class="cb-vehicles-compatible-items__location"><?php echo esc_html( $group['title'] ); ?></h3>
				<div class="grid__wrapper">
					<?php foreach ( $group['items'] as $entry ) : ?>
						<?php
						$compatible_item = $entry['item'];
						$location        = $entry['location'];
						$availability    = $entry['availability'];
						$address         = $location->formattedAddressOneLine();
						$permalink       = get_permalink( $compatible_item->ID );
						$title           = $compatible_item->post_title;
						$thumbnail_url   = get_the_post_thumbnail_url( $compatible_item->ID, 'medium' );
						$meta_class      = wp_is_mobile()
							? 'card__meta card__meta--last'
							: 'card__meta card__meta--last card__hidden';
						?>
						<div class="grid">
							<div class="card">
								<div class="card__image">
									<?php if ( $thumbnail_url ) : ?>
										<img src="<?php echo esc_url( $thumbnail_url ); ?>" alt="<?php echo esc_attr( $title ); ?>">
									<?php endif; ?>
									<div class="card__overlay card__overlay--blue">
										<div class="card__overlay-content">
											<a href="<?php echo esc_url( $permalink ); ?>" class="card__title"><?php echo esc_html( $title ); ?></a>
											<ul class="<?php echo esc_attr( $meta_class ); ?>">
												<?php if ( $address ) : ?>
													<li>
														<a href="<?php echo esc_url( $permalink ); ?>">
															<svg class="cb-vehicles-map-marker" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512" aria-hidden="true" focusable="false">
																<path fill="currentColor" d="M172.268 501.67C26.97 291.031 0 269.413 0 192 0 85.961 85.961 0 192 0s192 85.961 192 192c0 77.413-26.97 99.031-172.268 309.67-9.535 13.774-29.93 13.773-39.464 0z"/>
															</svg>
															<?php echo esc_html( $address ); ?>
														</a>
													</li>
												<?php endif; ?>
												<?php if ( ! empty( $availability ) ) : ?>
													<li>
														<div class="cb-postgrid-item-availability">
															<?php foreach ( $availability as $day ) : ?>
																<?php
																$date_parts = explode( '-', $day['date'] );
																$status     = $day['status'];

																if ( 'location-holiday' === $status ) {
																	$status = 'location-closed';
																} elseif ( 'locked' === $status ) {
																	$status = 'no-timeframe';
																}
																?>
																<div class="cb-postgrid-item-availability-day <?php echo esc_attr( $status ); ?>">
																	<div class="cb-postgrid-availability-days"><?php echo esc_html( $date_parts[2] ?? '' ); ?></div>
																	<div class="cb-postgrid-availability-month"><?php echo esc_html( $date_parts[1] ?? '' ); ?></div>
																</div>
															<?php endforeach; ?>
														</div>
													</li>
												<?php endif; ?>
											</ul>
										</div>
									</div>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>
	<?php endforeach; ?>
</div>
