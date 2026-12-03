<?php

namespace WPML\BuddyPress;

class ForumCounts implements \IWPML_Frontend_Action, \IWPML_Backend_Action {

	const COPIED_IDS = [
		'_bbp_topic_id' => 'topic',
		'_bbp_forum_id' => 'forum',
	];

	private $queue = [];

	public function add_hooks() {
		add_action( 'wpml_pro_translation_completed', [ $this, 'countTranslation' ] );
		add_action( 'icl_make_duplicate', [ $this, 'countDuplicate' ], 10, 4 );
		add_action( 'wpml_after_copy_custom_field', [ $this, 'translateIdAfterCopy' ], 10, 3 );
		add_filter( 'wpml_sync_custom_fields_batch_writer_is_safe_callback', [ $this, 'isBatchWriterCallbackSafe' ], 10, 3 );
		add_action( 'shutdown', [ $this, 'countQueued' ] );
	}

	public function countTranslation( $postId ) {
		$this->count( (int) $postId );
	}

	public function countDuplicate( $masterPostId, $language, $postArray, $duplicateId ) {
		$this->count( (int) $duplicateId );
	}

	public function translateIdAfterCopy( $postIdFrom, $postIdTo, $metaKey ) {
		if ( ! isset( self::COPIED_IDS[ $metaKey ] ) ) {
			return;
		}

		$postIdTo = (int) $postIdTo;
		$language = $this->getLanguage( $postIdTo, (string) get_post_type( $postIdTo ) );

		if ( $language ) {
			$this->translateCopiedId( $postIdTo, $metaKey, $language );
		}
	}

	public function isBatchWriterCallbackSafe( $isSafe, $hookName, $callback ) {
		return $isSafe || ( 'wpml_after_copy_custom_field' === $hookName && [ $this, 'translateIdAfterCopy' ] === $callback );
	}

	private function count( int $postId ) {
		if ( ! function_exists( 'bbp_get_topic_post_type' ) ) {
			return;
		}

		$postType = get_post_type( $postId );

		if ( ! in_array( $postType, [ bbp_get_forum_post_type(), bbp_get_topic_post_type(), bbp_get_reply_post_type() ], true ) ) {
			return;
		}

		$language = $this->getLanguage( $postId, $postType );

		if ( ! $language ) {
			return;
		}

		foreach ( array_keys( self::COPIED_IDS ) as $metaKey ) {
			$this->translateCopiedId( $postId, $metaKey, $language );
		}

		do_action( 'wpml_switch_language', $language );

		if ( bbp_get_reply_post_type() === $postType ) {
			$topicId = (int) bbp_get_reply_topic_id( $postId );
			$forumId = (int) bbp_get_reply_forum_id( $postId );
		} elseif ( bbp_get_topic_post_type() === $postType ) {
			$topicId = $postId;
			$forumId = (int) bbp_get_topic_forum_id( $postId );
		} else {
			$topicId = 0;
			$forumId = $postId;
		}

		do_action( 'wpml_switch_language', null );

		$this->queue( $topicId, bbp_get_topic_post_type(), $language );
		$this->queue( $forumId, bbp_get_forum_post_type(), $language );
	}

	public function countQueued() {
		$queue       = $this->queue;
		$this->queue = [];

		foreach ( $queue as $language => $posts ) {
			do_action( 'wpml_switch_language', $language );

			foreach ( $posts as $postId => $postType ) {
				if ( bbp_get_topic_post_type() === $postType ) {
					$this->callBbPress( 'bbp_update_topic_reply_count', $postId );
					$this->callBbPress( 'bbp_update_topic_reply_count_hidden', $postId );
					$this->callBbPress( 'bbp_recalculate_topic_engagements', $postId, true );
					$this->callBbPress( 'bbp_update_topic_voice_count', $postId );
				} else {
					$this->callBbPress( 'bbp_update_forum_reply_count', $postId );
					$this->callBbPress( 'bbp_update_forum_reply_count_hidden', $postId );
				}
			}

			do_action( 'wpml_switch_language', null );
		}
	}

	private function queue( int $postId, string $postType, string $language ) {
		if ( $postId && $this->getLanguage( $postId, $postType ) === $language ) {
			$this->queue[ $language ][ $postId ] = $postType;
		}
	}

	private function callBbPress( string $name, ...$args ) {
		if ( function_exists( $name ) ) {
			$name( ...$args );
		}
	}

	private function getLanguage( int $postId, string $postType ) {
		return apply_filters(
			'wpml_element_language_code',
			null,
			[
				'element_id'   => $postId,
				'element_type' => $postType,
			]
		);
	}

	private function translateCopiedId( int $postId, string $metaKey, string $language ) {
		$id = (int) get_post_meta( $postId, $metaKey, true );

		if ( ! $id ) {
			return;
		}

		$translatedId = (int) apply_filters( 'wpml_object_id', $id, self::COPIED_IDS[ $metaKey ], true, $language );

		if ( $translatedId !== $id ) {
			update_post_meta( $postId, $metaKey, $translatedId );
		}
	}
}
