<?php

namespace WPML\BuddyPress;

use WPML\FP\Obj;

class Activities implements \IWPML_Frontend_Action, \IWPML_Backend_Action, \IWPML_DIC_Action {

	private $wpdb;

	const ACTIVITY_FEED_POST_TYPE_PREFIX           = 'new_blog_';
	const ACTIVITY_FEED_POST_TYPE_LIKE_PLACEHOLDER = 'new_blog_%';
	const ELEMENT_TYPE_LIKE_PLACEHOLDER            = 'post_%';

	const ACTIVITY_AJAX_ACTIONS = [ 'activity_filter', 'activity_get_older_updates', 'activity_widget_filter' ];

	private $activityTypes;

	public function __construct( \wpdb $wpdb ) {
		$this->wpdb = $wpdb;
	}

	private function maybeAddActivityQueryFilters() {
		if ( ! is_admin() ) {
			return true;
		}

		if ( ! defined( 'DOING_AJAX' ) || ! DOING_AJAX ) {
			return false;
		}

		$action   = Obj::prop( 'action', $_POST );
		$screenId = Obj::prop( 'screen_id', $_POST );

		if ( in_array( $action, self::ACTIVITY_AJAX_ACTIONS, true ) ) {
			return true;
		}

		return 'heartbeat' === $action && 'front' === $screenId;
	}

	public function add_hooks() {
		if ( $this->maybeAddActivityQueryFilters() ) {
			add_filter( 'bp_activity_get_join_sql', [ $this, 'getJoinSql' ] );
			add_filter( 'bp_activity_get_where_conditions', [ $this, 'getWhereConditions' ] );
		}
		add_action( 'init', [ $this, 'forceTranslatedPostsActivities' ], 1 );
	}

	private function getCurrentLanguage() {
		return apply_filters( 'wpml_current_language', null );
	}

	private function getDefaultLanguage() {
		return apply_filters( 'wpml_default_language', null );
	}

	private function getPostTypeActivityTypes( $postType ) {
		if ( 'post' === $postType ) {
			return [
				'post'    => [ 'new_blog_post' ],
				'comment' => [ 'new_blog_comment' ],
			];
		}

		$types = [
			'post'    => [ self::ACTIVITY_FEED_POST_TYPE_PREFIX . $postType ],
			'comment' => [],
		];

		$tracking = bp_activity_get_post_type_tracking_args( $postType );

		$types['post'][] = $tracking && ! empty( $tracking->action_id ) ? $tracking->action_id : 'new_' . $postType;

		if ( $tracking && ! empty( $tracking->comment_action_id ) ) {
			$types['comment'][] = $tracking->comment_action_id;
		}

		return $types;
	}

	private function getActivityTypes() {
		if ( null !== $this->activityTypes ) {
			return $this->activityTypes;
		}

		$result = [
			'translated'   => [],
			'asTranslated' => [],
			'comment'      => [],
		];

		foreach ( get_post_types() as $postType ) {
			if ( apply_filters( 'wpml_is_display_as_translated_post_type', false, $postType ) ) {
				$mode = 'asTranslated';
			} elseif ( apply_filters( 'wpml_is_translated_post_type', false, $postType ) ) {
				$mode = 'translated';
			} else {
				continue;
			}

			$types = $this->getPostTypeActivityTypes( $postType );

			$result[ $mode ]   = array_merge( $result[ $mode ], $types['post'], $types['comment'] );
			$result['comment'] = array_merge( $result['comment'], $types['comment'] );
		}

		$this->activityTypes = array_map( 'array_unique', $result );

		return $this->activityTypes;
	}

	public function getJoinSql( $joinSql ) {
		$currentLanguage = $this->getCurrentLanguage();
		$defaultLanguage = $this->getDefaultLanguage();

		if ( ! $currentLanguage || ! $defaultLanguage ) {
			return $joinSql;
		}

		$types        = $this->getActivityTypes();
		$allTypes     = array_merge( $types['translated'], $types['asTranslated'] );
		$commentTypes = $types['comment'];

		if ( ! $allTypes ) {
			return $joinSql;
		}

		$allTypesIn = wpml_prepare_in( $allTypes );

		if ( $commentTypes ) {
			$commentTypesIn = wpml_prepare_in( $commentTypes );

			$joinSql .= "
			LEFT JOIN {$this->wpdb->comments} bpml_comments
			ON bpml_comments.comment_ID = a.secondary_item_id
			AND a.type IN ({$commentTypesIn})
			";

			$elementId = "IF( a.type IN ({$commentTypesIn}), bpml_comments.comment_post_ID, a.secondary_item_id )";
		} else {
			$elementId = 'a.secondary_item_id';
		}

		$joinSql .= "
			LEFT JOIN {$this->wpdb->prefix}icl_translations bpml_translations
			ON bpml_translations.element_id = {$elementId}
			AND bpml_translations.element_type LIKE '" . self::ELEMENT_TYPE_LIKE_PLACEHOLDER . "'
			AND a.type IN ({$allTypesIn})
			";

		return $joinSql;
	}

	public function getWhereConditions( $whereConditions ) {
		$currentLanguage = $this->getCurrentLanguage();
		$defaultLanguage = $this->getDefaultLanguage();

		if ( ! $currentLanguage || ! $defaultLanguage ) {
			return $whereConditions;
		}

		$typesByTranslationMode = $this->getActivityTypes();
		$multilingualConditions = [ 'bpml_translations.element_id IS NULL' ];

		if ( ! empty( $typesByTranslationMode['translated'] ) ) {
			$multilingualConditions[] = $this->wpdb->prepare(
				'( a.type IN (' . wpml_prepare_in( $typesByTranslationMode['translated'] ) . ') AND bpml_translations.language_code = %s )',
				$currentLanguage
			);
		}

		if ( ! empty( $typesByTranslationMode['asTranslated'] ) ) {
			if ( $currentLanguage === $defaultLanguage ) {
				$multilingualConditions[] = $this->wpdb->prepare(
					'( a.type IN (' . wpml_prepare_in( $typesByTranslationMode['asTranslated'] ) . ') AND bpml_translations.language_code = %s )',
					$currentLanguage
				);
			} else {
				$multilingualConditions[]  = $this->wpdb->prepare(
					"(
						a.type IN (" . wpml_prepare_in( $typesByTranslationMode['asTranslated'] ) . ") 
						AND (
							bpml_translations.language_code = %s
							OR (
								bpml_translations.language_code = %s
								AND (
									( SELECT COUNT( element_id )
										FROM {$this->wpdb->prefix}icl_translations
										WHERE trid = bpml_translations.trid
										AND language_code = %s
									) = 0
								)
							)
						)
					)",
					$currentLanguage,
					$defaultLanguage,
					$currentLanguage
				);
			}
		}

		$multilingualConditionsSql                      = '( ' . implode( ' OR ', $multilingualConditions ) . ' )';
		$whereConditions[ 'bpml_activity_by_language' ] = $multilingualConditionsSql;

		return $whereConditions;
	}

	public function forceTranslatedPostsActivities() {
		if ( ! class_exists( 'BB_WPML_Helpers' ) || ! method_exists( 'BB_WPML_Helpers', 'instance' ) ) {
			return;
		}
		$bbWpmlHelpers = \BB_WPML_Helpers::instance();
		if ( ! method_exists( $bbWpmlHelpers, 'bb_prevent_translated_post_activities' ) ) {
			return;
		}
		remove_filter( 'bp_init', array( $bbWpmlHelpers, 'bb_prevent_translated_post_activities' ) );
	}

}
