<?php

namespace WPML\BuddyPress;

class ForumActivities implements \IWPML_Frontend_Action, \IWPML_Backend_Action {

	const TYPE_TOPIC = 'bbp_topic_create';
	const TYPE_REPLY = 'bbp_reply_create';

	const PRIORITY_BEFORE_KSES = 0;

	const PRIORITY_AFTER_BUDDYBOSS_TITLE = 11;

	private $originalPostIds = [];

	public function add_hooks() {
		add_filter( 'bp_get_activity_content_body', [ $this, 'useTranslation' ], self::PRIORITY_BEFORE_KSES, 2 );
		add_filter( 'bp_get_activity_content_body', [ $this, 'restoreOriginalPostId' ], self::PRIORITY_AFTER_BUDDYBOSS_TITLE, 2 );
	}

	public function useTranslation( $content, $activity ) {
		if ( ! isset( $activity->type ) || ! in_array( $activity->type, [ self::TYPE_TOPIC, self::TYPE_REPLY ], true ) ) {
			return $content;
		}

		$field  = $this->getPostIdField( $activity );
		$postId = (int) $activity->$field;
		$post   = get_post( $postId );

		if ( ! $post ) {
			return $content;
		}

		$translationId = (int) apply_filters( 'wpml_object_id', $postId, $post->post_type, true );
		$translation   = $translationId !== $postId ? get_post( $translationId ) : null;

		if ( ! $translation || ! $this->isVisibleLike( $translation, $post ) ) {
			return $content;
		}

		$this->originalPostIds[ (int) $activity->id ] = $postId;
		$activity->$field                             = $translationId;

		return $this->applyExcerptFilter( $activity->type, $translation->post_content );
	}

	public function restoreOriginalPostId( $content, $activity ) {
		$activityId = (int) ( $activity->id ?? 0 );

		if ( isset( $this->originalPostIds[ $activityId ] ) ) {
			$field            = $this->getPostIdField( $activity );
			$activity->$field = $this->originalPostIds[ $activityId ];
			unset( $this->originalPostIds[ $activityId ] );
		}

		return $content;
	}

	private function getPostIdField( $activity ): string {
		return 'groups' === ( $activity->component ?? null ) ? 'secondary_item_id' : 'item_id';
	}

	private function isVisibleLike( $translation, $post ): bool {
		if ( $translation->post_status === $post->post_status ) {
			return true;
		}

		$status = get_post_status_object( $translation->post_status );

		return $status && $status->public;
	}

	private function applyExcerptFilter( string $type, string $content ) {
		return self::TYPE_TOPIC === $type
			? apply_filters( 'bbp_activity_topic_create_excerpt', $content )
			: apply_filters( 'bbp_activity_reply_create_excerpt', $content );
	}
}
