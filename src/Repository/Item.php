<?php
/**
 * Item repository extensions to find compatible vehicles by hitch.
 *
 * @package CB_Vehicles
 */

namespace CBVehicles\Repository;

use CommonsBooking\Model\Item as ItemModel;
use CommonsBooking\Settings\Settings;

/**
 * Repository for items with cb-vehicles specific query helpers.
 */
class Item extends \CommonsBooking\Repository\Item {

	/**
	 * Maps an item's form factor to the form factors that can be attached to it.
	 *
	 * @var array<string, string[]>
	 */
	public const COMPATIBLE_FORM_FACTORS = array(
		'bicycle'          => array( 'bicycle_trailer' ),
		'cargo_bicycle'    => array( 'bicycle_trailer' ),
		'adaptive_bicycle' => array( 'bicycle_trailer' ),
		'bicycle_trailer'  => array( 'bicycle', 'cargo_bicycle', 'adaptive_bicycle' ),
	);

	/**
	 * Meta key of the hitch type.
	 */
	private const HITCH_TYPE_META_KEY = CB_VEHICLES_METABOX_PREFIX . 'hitch_type';

	/**
	 * Returns all items that have at least one of the given hitch types.
	 *
	 * @param string[] $hitchTypes  Hitch types to search for.
	 * @param string[] $formFactors Optional form factors the items must have.
	 * @param bool     $bookable    Whether only bookable items should be returned.
	 *
	 * @return \CommonsBooking\Model\Item[]
	 */
	public static function getByHitch( array $hitchTypes, array $formFactors = array(), bool $bookable = true ): array {
		$hitchTypes = array_filter( array_map( 'strval', $hitchTypes ) );
		if ( empty( $hitchTypes ) ) {
			return array();
		}

		$items = array();
		foreach ( self::get() as $item ) {
			if ( $bookable && ! $item->isBookable() ) {
				continue;
			}

			$formFactor = $item->getMeta( CB_VEHICLES_METABOX_PREFIX . 'form_factor' );
			if ( ! empty( $formFactors ) && ! in_array( $formFactor, $formFactors, true ) ) {
				continue;
			}

			if ( empty( array_intersect( $hitchTypes, self::getHitchTypes( $item ) ) ) ) {
				continue;
			}

			$items[] = $item;
		}

		return $items;
	}

	/**
	 * Returns the items that can be attached to the given item.
	 *
	 * Compatibility is determined by the hitches defined for both items and
	 * the item form factors (bicycles and bicycle trailers). Optionally, the
	 * trailer weight is checked against the capacity of the bicycle hitch.
	 *
	 * @param int  $itemId   ID of the item to find compatible items for.
	 * @param bool $bookable Whether only bookable items should be returned.
	 *
	 * @return \CommonsBooking\Model\Item[]
	 */
	public static function getCompatible( int $itemId, bool $bookable = true ): array {
		$item       = new ItemModel( $itemId );
		$formFactor = $item->getMeta( CB_VEHICLES_METABOX_PREFIX . 'form_factor' );

		if ( ! isset( self::COMPATIBLE_FORM_FACTORS[ $formFactor ] ) ) {
			return array();
		}

		$compatibleItems = self::getByHitch(
			self::getHitchTypes( $item ),
			self::COMPATIBLE_FORM_FACTORS[ $formFactor ],
			$bookable
		);

		$compatibleItems = array_values(
			array_filter(
				$compatibleItems,
				static function ( ItemModel $compatibleItem ) use ( $itemId ) {
					return $compatibleItem->ID !== $itemId;
				}
			)
		);

		if ( Settings::getOption( 'commonsbooking_options_cb_vehicles', 'check_hitch_capacity' ) === 'on' ) {
			$compatibleItems = array_values(
				array_filter(
					$compatibleItems,
					static function ( ItemModel $compatibleItem ) use ( $item ) {
						return self::isHitchCapacityCompatible( $item, $compatibleItem );
					}
				)
			);
		}

		return $compatibleItems;
	}

	/**
	 * Checks whether the hitch capacity of the bicycle can tow the trailer.
	 *
	 * The calculation is only performed when both the trailer weight and the
	 * hitch capacity are available. Otherwise the items are considered
	 * compatible.
	 *
	 * @param ItemModel $item           The item the compatible items are searched for.
	 * @param ItemModel $compatibleItem The potential compatible item.
	 *
	 * @return bool
	 */
	public static function isHitchCapacityCompatible( ItemModel $item, ItemModel $compatibleItem ): bool {
		$itemIsTrailer = $item->getMeta( CB_VEHICLES_METABOX_PREFIX . 'form_factor' ) === 'bicycle_trailer';
		$bike          = $itemIsTrailer ? $compatibleItem : $item;
		$trailer       = $itemIsTrailer ? $item : $compatibleItem;

		if ( $trailer->getMeta( CB_VEHICLES_METABOX_PREFIX . 'form_factor' ) !== 'bicycle_trailer' ) {
			return true;
		}

		$emptyWeight       = $trailer->getMeta( CB_VEHICLES_METABOX_PREFIX . 'empty_weight' );
		$cargoLoadCapacity = $trailer->getMeta( CB_VEHICLES_METABOX_PREFIX . 'cargo_load_capacity' );

		if ( ! is_numeric( $emptyWeight ) || ! is_numeric( $cargoLoadCapacity ) ) {
			return true;
		}

		$trailerWeight = (int) $emptyWeight + (int) $cargoLoadCapacity;
		if ( $trailerWeight <= 0 ) {
			return true;
		}

		$sharedHitchTypes = array_intersect(
			self::getHitchTypes( $bike ),
			self::getHitchTypes( $trailer )
		);

		$maxCapacity = 0;
		foreach ( $sharedHitchTypes as $hitchType ) {
			$maxCapacity = max( $maxCapacity, self::getHitchCapacity( $bike, $hitchType ) );
		}

		if ( $maxCapacity <= 0 ) {
			return true;
		}

		return $trailerWeight <= $maxCapacity;
	}

	/**
	 * Returns the maximum towing capacity of a bicycle for the given hitch.
	 *
	 * @param ItemModel $item      Item to read the hitch capacity from.
	 * @param string    $hitchType Hitch type to look up.
	 *
	 * @return int The capacity in kilograms, 0 when it is not defined.
	 */
	public static function getHitchCapacity( ItemModel $item, string $hitchType ): int {
		$capacity = 0;
		foreach ( self::getHitches( $item ) as $hitch ) {
			if ( $hitch['type'] === $hitchType && $hitch['capacity'] !== null ) {
				$capacity = max( $capacity, $hitch['capacity'] );
			}
		}

		return $capacity;
	}

	/**
	 * Returns the hitches that are attached to an item.
	 *
	 * @param ItemModel $item Item to read the hitches from.
	 *
	 * @return array<int, array{type: string, capacity: int|null}>
	 */
	public static function getHitches( ItemModel $item ): array {
		$hitches = $item->getMeta( CB_VEHICLES_METABOX_PREFIX . 'hitches' );
		if ( ! is_array( $hitches ) ) {
			return array();
		}

		$itemHitches = array();
		foreach ( $hitches as $hitch ) {
			if ( ! is_array( $hitch ) ) {
				continue;
			}

			$hitchType = $hitch[ self::HITCH_TYPE_META_KEY ] ?? '';
			if ( ! $hitchType ) {
				continue;
			}

			$hitchCapacity = $hitch[ CB_VEHICLES_METABOX_PREFIX . 'hitch_capacity' ] ?? null;

			$itemHitches[] = array(
				'type'     => (string) $hitchType,
				'capacity' => is_numeric( $hitchCapacity ) ? (int) $hitchCapacity : null,
			);
		}

		return $itemHitches;
	}

	/**
	 * Returns the hitch types that are attached to an item.
	 *
	 * @param ItemModel $item Item to read the hitches from.
	 *
	 * @return string[]
	 */
	public static function getHitchTypes( ItemModel $item ): array {
		return array_values( array_unique( array_column( self::getHitches( $item ), 'type' ) ) );
	}
}
