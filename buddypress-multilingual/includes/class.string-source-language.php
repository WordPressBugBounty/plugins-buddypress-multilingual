<?php

namespace WPML\BuddyPress;

class StringSourceLanguage {

	public static function get( $context, $name ) {
		$language = apply_filters( 'wpml_get_string_language', null, $context, $name );

		return $language ?: apply_filters( 'wpml_default_language', null );
	}
}
