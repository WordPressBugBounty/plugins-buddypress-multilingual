<?php

namespace WPML\BuddyPress;

use WPML\FP\Obj;

class ActivityTopics implements \IWPML_Backend_Action, \IWPML_Frontend_Action {

	const TEXTDOMAIN = 'Buddypress Multilingual';

	const PRIORITY_AFTER_CACHE_RESET = 20;

	public function add_hooks() {
		add_action( 'bb_topic_after_added', [ $this, 'afterAdded' ] );
		add_action( 'bb_topic_after_updated', [ $this, 'afterUpdated' ] );
		add_action( 'bb_topic_after_updated', [ $this, 'afterRenamed' ], self::PRIORITY_AFTER_CACHE_RESET, 3 );
		add_action( 'bb_topic_deleted', [ $this, 'afterDeleted' ], self::PRIORITY_AFTER_CACHE_RESET, 2 );

		add_filter( 'bb_topics_prefetch_object_data', [ $this, 'translateTopicsData' ] );
		add_filter( 'bb_get_activity_topic_data', [ $this, 'translateTopicData' ] );
	}

	public function afterAdded( $topic ) {
		$this->registerTopicName( $topic );
	}

	public function afterUpdated( $topic ) {
		$this->registerTopicName( $topic );
	}

	public function afterRenamed( $topic, $args = [], $previousTopicId = null ) {
		if ( $previousTopicId && (int) $previousTopicId !== (int) Obj::prop( 'topic_id', $topic ) ) {
			$this->unregisterUnusedTopicName( (int) $previousTopicId );
		}
	}

	public function afterDeleted( $relationshipIds, $topicId ) {
		$this->unregisterUnusedTopicName( (int) $topicId );
	}

	private function unregisterUnusedTopicName( int $topicId ): void {
		if (
			! $topicId
			|| ! function_exists( 'icl_unregister_string' )
			|| ! function_exists( 'bb_topics_manager_instance' )
		) {
			return;
		}

		$relationships = bb_topics_manager_instance()->bb_get_topics(
			[
				'topic_id' => $topicId,
				'fields'   => 'id',
				'per_page' => 1,
			]
		);

		if ( empty( $relationships['topics'] ) ) {
			icl_unregister_string( self::TEXTDOMAIN, self::getName( $topicId, 'name' ) );
		}
	}

	private function registerTopicName( $topic ) {
		$stringName = self::getName( Obj::prop( 'topic_id', $topic ), 'name' );
		do_action(
			'wpml_register_single_string',
			self::TEXTDOMAIN,
			$stringName,
			Sanitizer::plainText( wp_unslash( Obj::prop( 'name', $topic ) ) ),
			false,
			StringSourceLanguage::get( self::TEXTDOMAIN, $stringName )
		);
	}

	public function translateTopicsData( $topics ) {
		foreach ( $topics as &$topic ) {
			$topic = $this->translateTopicData( $topic );
		}

		return $topics;
	}

	public function translateTopicData( $topic ) {
		if ( ! isset( $topic->topic_id ) || ! isset( $topic->name ) ) {
			return $topic;
		}

		$translation = apply_filters(
			'wpml_translate_single_string',
			$topic->name,
			self::TEXTDOMAIN,
			self::getName( $topic->topic_id, 'name' )
		);

		if ( $translation !== $topic->name ) {
			$translation = Sanitizer::plainText( $translation );
		}

		$topic->name = $translation;

		return $topic;
	}

	public static function getName( $topicId, $field ) {
		return sprintf( 'Activity topic #%d %s', $topicId, $field );
	}

}
