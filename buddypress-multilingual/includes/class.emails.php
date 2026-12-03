<?php

namespace WPML\BuddyPress;

class Emails implements \IWPML_Backend_Action, \IWPML_Frontend_Action {

	public function add_hooks() {
		add_filter( 'bp_get_email_args', [ $this, 'fallbackToDefaultLanguage' ], PHP_INT_MAX );
		add_action( 'bp_send_email', [ $this, 'useRecipientLanguage' ], 10, 2 );
	}

	public function useRecipientLanguage( $email, $emailType ) {
		$recipients = $email->get_to();
		$recipient  = $recipients ? reset( $recipients ) : null;
		$address    = $recipient ? $recipient->get_address() : '';

		if ( ! $address ) {
			return;
		}

		$language = apply_filters( 'wpml_user_language', null, $address );
		if ( ! $language || apply_filters( 'wpml_current_language', null ) === $language ) {
			return;
		}

		do_action( 'wpml_switch_language_for_email', $address );
		try {
			$translated = bp_get_email( $emailType );
			if ( is_wp_error( $translated ) ) {
				return;
			}

			$post    = $translated->get_post_object();
			$current = $email->get_post_object();
			if ( (int) $current->ID !== (int) $post->ID ) {
				$email->set_post_object( $post );
			}
		} finally {
			do_action( 'wpml_restore_language_from_email' );
		}
	}

	public function fallbackToDefaultLanguage( $args ) {
		$currentLanguage = apply_filters( 'wpml_current_language', null );
		$defaultLanguage = apply_filters( 'wpml_default_language', null );

		if ( ! $currentLanguage || ! $defaultLanguage || $currentLanguage === $defaultLanguage ) {
			return $args;
		}

		if ( $this->findEmailIds( $args ) ) {
			return $args;
		}

		do_action( 'wpml_switch_language', $defaultLanguage );
		$ids = $this->findEmailIds( $args );
		do_action( 'wpml_switch_language', null );

		if ( ! $ids ) {
			return $args;
		}

		$args['post__in']         = $ids;
		$args['suppress_filters'] = true;

		return $args;
	}

	private function findEmailIds( $args ) {
		$args['fields']        = 'ids';
		$args['no_found_rows'] = true;

		return array_map( 'intval', get_posts( $args ) );
	}
}
