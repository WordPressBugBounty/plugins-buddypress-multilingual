<?php
class BPML_XProfile implements \IWPML_Backend_Action, \IWPML_Frontend_Action {

	private $context = \WPML\BuddyPress\Groups::TEXTDOMAIN;

	private $field_string_prefix = 'profile field ';

	private $group_string_prefix = 'profile group ';

	private $deleted_field_options = [];

	private $deleted_field_members = [];

	private $deleted_group_fields = [];

	private $reading_acceptance_page = false;

	const PRIORITY_BEFORE_NAME_REPLACE = 9;
	const FIELD_TYPES_WITH_OPTIONS     = [ 'radio', 'checkbox', 'selectbox', 'multiselectbox', 'gender' ];
	const FIELD_TYPE_WP_BIOGRAPHY      = 'wp-biography';
	const OPTIONS_IN_STORED_ORDER      = true;
	const FIELD_TYPE_WP_TEXTBOX        = 'wp-textbox';
	const FIELD_TYPES_TEXT             = [ 'textarea', 'telephone', 'number', 'textbox', 'url' ];
	const SEARCH_FORM_STRING_PREFIX    = 'profile search form ';
	const META_CLONED_FROM             = '_cloned_from';
	const META_ACCEPTANCE_PAGE         = 'bp_xprofile_checkbox_acceptance_page';

	const USER_FIELDS_CONTEXT = 'Authors';

	const MEMBER_FIELD_VALUE_NAME_FORMAT = 'member %s profile field %s value';

	const XPROFILE_ANYNAME_FIELD_FUNCTIONS = [
		'first_name'   => 'bp_xprofile_firstname_field_id',
		'last_name'    => 'bp_xprofile_lastname_field_id',
		'nickname'     => 'bp_xprofile_nickname_field_id',
		'display_name' => 'bp_xprofile_fullname_field_id',
	];

	public function add_hooks() {

		add_action( 'bp_init', [ $this, 'bp_init' ] );

		\BPML\Request\Ajax::register(
			'bpml_register_fields',
			[
				'capability' => [ 'wpml_manage_string_translation', 'manage_translations', 'bp_moderate' ],
				'nonce'      => [ 'bpml-xprofile', 'nonce' ],
			],
			[ $this, 'ajax_register' ]
		);

		add_action( 'xprofile_fields_saved_field', [ $this, 'saved_field_action' ] );
		add_action( 'xprofile_field_before_delete', [ $this, 'before_delete_field' ] );
		add_action( 'xprofile_field_before_delete', [ $this, 'before_delete_field_data' ], 10, 2 );
		add_action( 'xprofile_field_after_delete', [ $this, 'after_delete_field' ], 10, 2 );
		add_action( 'xprofile_groups_saved_group', [ $this, 'saved_group_action' ] );
		add_action( 'xprofile_group_before_delete', [ $this, 'before_delete_group' ] );
		add_action( 'xprofile_group_after_delete', [ $this, 'after_delete_group' ] );
		add_action( 'update_xprofile_field_meta', [ $this, 'update_alternate_name' ], 10, 4 );
		add_action( 'add_xprofile_field_meta', [ $this, 'add_alternate_name' ], 10, 3 );
		add_action( 'delete_xprofile_field_meta', [ $this, 'delete_alternate_name' ], 10, 3 );
		add_action( 'updated_post_meta', [ $this, 'register_advanced_profile_search_strings' ], 10, 4 );
		add_action( 'xprofile_data_after_save', [ $this, 'register_user_profile_data' ] );
		add_action( 'xprofile_data_before_delete', [ $this, 'unregister_user_profile_data' ] );

		add_filter( 'bp_get_the_profile_field_name', [ $this, 'translate_name' ], self::PRIORITY_BEFORE_NAME_REPLACE );
		add_filter( 'bp_get_the_profile_field_alternate_name', [ $this, 'translate_alternate_name' ] );
		add_filter( 'bp_get_the_profile_field_description', [ $this, 'translate_description' ] );
		add_filter( 'bp_xprofile_field_get_children', [ $this, 'translate_options' ], 10, 3 );
		add_filter( 'bp_get_the_profile_field_options_checkbox', [ $this, 'translate_checkbox' ], 0, 5 );
		add_filter( 'bp_get_the_profile_field_options_radio', [ $this, 'translate_radio' ], 0, 5 );
		add_filter( 'bp_get_the_profile_field_options_multiselect', [ $this, 'translate_multiselect_option' ], 0, 5 );
		add_filter( 'bp_get_the_profile_field_options_select', [ $this, 'translate_select_option' ], 0, 5 );
		add_filter( 'bp_get_the_profile_field_options_select_gender', [ $this, 'translate_select_option' ], 0, 5 );
		add_filter( 'bp_get_the_profile_field_value', [ $this, 'translate_value_profile_view' ], 9, 2 );
		add_filter( 'bp_get_the_profile_group_name', [ $this, 'translate_group_name' ] );
		add_filter( 'bp_get_member_profile_data', [ $this, 'translate_data' ], 10, 2 );
		add_filter( 'get_xprofile_field_metadata', [ $this, 'translate_acceptance_page' ], 10, 3 );
		add_action( 'bp_ps_before_search_form', [ $this, 'translate_advanced_profile_search_strings' ] );

	}

	public function bp_init() {
		if ( isset( $_GET['page'] ) && 'bp-profile-setup' === $_GET['page'] ) {
			if ( $this->is_scan_needed() ) {
				add_action( 'admin_notices', [ $this, 'scan_needed_warning' ] );
				wp_enqueue_script( 'bpml', BPML_RELPATH . '/js/admin.js', [ 'jquery' ], BPML_VERSION, true );
			}
		}
	}

	public function register_fields() {
		$groups = bp_xprofile_get_groups( [ 'fetch_fields' => true ] );
		if ( $groups ) {
			foreach ( $groups as $group ) {
				$this->saved_group_action( $group );
				if ( ! empty( $group->fields ) && is_array( $group->fields ) ) {
					foreach ( $group->fields as $field ) {
						$this->saved_field_action( $field );
						$meta = bp_xprofile_get_meta( $field->id, 'field', 'alternate_name', true );
						if ( $meta ) {
							$this->add_alternate_name( $field->id, 'alternate_name', $meta );
						}
					}
				}
			}
		}
	}

	public function saved_field_action( $field ) {
		if ( empty( $field->id ) ) {
			$field_id = xprofile_get_field_id_from_name( $field->name );
			if ( $field_id ) {
				$field->id = $field_id;
			} else {
				return;
			}
		}
		if ( ! empty( $field->name ) ) {
			$this->register_string( "{$this->field_string_prefix}{$field->id} name", stripslashes( $field->name ) );
		}
		if ( ! empty( $field->description ) ) {
			$this->register_string( "{$this->field_string_prefix}{$field->id} description", stripslashes( $field->description ) );
		}
		if ( in_array( $field->type, self::FIELD_TYPES_WITH_OPTIONS, true ) ) {
			foreach ( $this->get_field_options( $field->id ) as $option ) {
				if ( ! empty( $option->name ) ) {
					$this->register_string( $this->sanitize_option_basename( $option, $field->id ) . ' name', stripslashes( $option->name ) );
				}
				if ( ! empty( $option->description ) ) {
					$this->register_string( $this->sanitize_option_basename( $option, $field->id ) . ' description', stripslashes( $option->description ) );
				}
			}
		}
	}

	public function before_delete_field( $field ) {
		if ( empty( $field->id ) || ! in_array( $field->type, self::FIELD_TYPES_WITH_OPTIONS, true ) ) {
			return;
		}

		$this->deleted_field_options[ (int) $field->id ] = $this->get_field_options( $field->id );
	}

	public function before_delete_field_data( $field, $delete_data = false ) {
		if ( $delete_data ) {
			$this->remember_field_members( $field );
		}
	}

	private function remember_field_members( $field ) {
		if ( empty( $field->id ) || ! in_array( $field->type, self::FIELD_TYPES_TEXT, true ) ) {
			return;
		}

		$this->deleted_field_members[ (int) $field->id ] = $this->get_field_members( (int) $field->id );
	}

	public function after_delete_field( $field, $delete_data = false ) {
		$this->deleted_field_action( $field );

		$members = isset( $this->deleted_field_members[ (int) $field->id ] ) ? $this->deleted_field_members[ (int) $field->id ] : [];
		unset( $this->deleted_field_members[ (int) $field->id ] );

		if ( $delete_data && function_exists( 'icl_unregister_string' ) ) {
			foreach ( $members as $user_id ) {
				icl_unregister_string( $this->context, sprintf( self::MEMBER_FIELD_VALUE_NAME_FORMAT, $user_id, $field->id ) );
			}
		}
	}

	private function get_field_members( int $field_id ): array {
		global $wpdb;

		$bp = buddypress();
		if ( empty( $bp->profile->table_name_data ) ) {
			return [];
		}

		return array_map(
			'intval',
			(array) $wpdb->get_col(
				$wpdb->prepare(
					'SELECT user_id FROM ' . esc_sql( $bp->profile->table_name_data ) . ' WHERE field_id = %d',
					$field_id
				)
			)
		);
	}

	public function deleted_field_action( $field ) {
		if ( function_exists( 'icl_unregister_string' ) ) {
			if ( ! empty( $field->name ) ) {
				icl_unregister_string( $this->context, "{$this->field_string_prefix}{$field->id} name" );
			}
			if ( ! empty( $field->description ) ) {
				icl_unregister_string( $this->context, "{$this->field_string_prefix}{$field->id} description" );
			}
			if ( in_array( $field->type, self::FIELD_TYPES_WITH_OPTIONS, true ) ) {
				$options = isset( $this->deleted_field_options[ (int) $field->id ] )
					? $this->deleted_field_options[ (int) $field->id ]
					: $this->get_field_options( $field->id );
				unset( $this->deleted_field_options[ (int) $field->id ] );

				foreach ( $options as $option ) {
					if ( ! empty( $option->name ) ) {
						icl_unregister_string( $this->context, $this->sanitize_option_basename( $option, $field->id ) . ' name' );
					}
					if ( ! empty( $option->description ) ) {
						icl_unregister_string( $this->context, $this->sanitize_option_basename( $option, $field->id ) . ' description' );
					}
				}
			}
		}
	}

	private function get_field_options( $field_id ) {
		$bp_field = xprofile_get_field( $field_id );

		return $bp_field ? (array) $bp_field->get_children( self::OPTIONS_IN_STORED_ORDER ) : [];
	}

	private function register_string( $name, $value ) {
		do_action(
			'wpml_register_single_string',
			$this->context,
			$name,
			$value,
			false,
			\WPML\BuddyPress\StringSourceLanguage::get( $this->context, $name )
		);
	}

	public function saved_group_action( $group ) {
		if ( ! empty( $group->name ) ) {
			$this->register_string( "{$this->group_string_prefix}{$group->id} name", $group->name );
		}
		if ( ! empty( $group->description ) ) {
			$this->register_string( "{$this->group_string_prefix}{$group->id} description", $group->description );
		}
	}

	public function before_delete_group( $group ) {
		if ( empty( $group->id ) ) {
			return;
		}

		$fields = [];
		foreach ( $this->get_group_field_ids( (int) $group->id ) as $field_id ) {
			$field = xprofile_get_field( $field_id, null, false );
			if ( $field ) {
				$this->before_delete_field( $field );
				if ( $this->is_field_data_deleted_with_group( $group, $field ) ) {
					$this->remember_field_members( $field );
				}
				$fields[] = $field;
			}
		}

		$this->deleted_group_fields[ (int) $group->id ] = $fields;
	}

	public function after_delete_group( $group ) {
		$this->deleted_group_action( $group );

		$fields = isset( $this->deleted_group_fields[ (int) $group->id ] ) ? $this->deleted_group_fields[ (int) $group->id ] : [];
		unset( $this->deleted_group_fields[ (int) $group->id ] );

		foreach ( $fields as $field ) {
			$this->after_delete_field( $field, $this->is_field_data_deleted_with_group( $group, $field ) );
		}
	}

	private function is_field_data_deleted_with_group( $group, $field ): bool {
		if ( bpml_is_buddyboss() ) {
			return ! empty( $group->fields );
		}

		$loaded_ids = array_map(
			function ( $loaded_field ) {
				return (int) $loaded_field->id;
			},
			empty( $group->fields ) ? [] : (array) $group->fields
		);

		return in_array( (int) $field->id, $loaded_ids, true );
	}

	private function get_group_field_ids( int $group_id ): array {
		global $wpdb;

		$bp = buddypress();
		if ( empty( $bp->profile->table_name_fields ) ) {
			return [];
		}

		return array_map(
			'intval',
			(array) $wpdb->get_col(
				$wpdb->prepare(
					'SELECT id FROM ' . esc_sql( $bp->profile->table_name_fields ) . ' WHERE group_id = %d AND parent_id = 0',
					$group_id
				)
			)
		);
	}

	public function deleted_group_action( $group ) {
		if ( function_exists( 'icl_unregister_string' ) ) {
			if ( ! empty( $group->name ) ) {
				icl_unregister_string( $this->context, "{$this->group_string_prefix}{$group->id} name" );
			}
			if ( ! empty( $group->description ) ) {
				icl_unregister_string( $this->context, "{$this->group_string_prefix}{$group->id} description" );
			}
		}
	}

	public function update_alternate_name( $meta_id, $field_id, $key, $value ) {
		$this->add_alternate_name( $field_id, $key, $value );
	}

	public function add_alternate_name( $field_id, $key, $value ) {
		if ( self::META_CLONED_FROM === $key ) {
			if ( function_exists( 'icl_unregister_string' ) ) {
				icl_unregister_string( $this->context, "{$this->field_string_prefix}{$field_id} alternate name" );
			}
			return;
		}

		if ( 'alternate_name' === $key && $value && $this->get_template_field_id( (int) $field_id ) === (int) $field_id ) {
			$this->register_string( "{$this->field_string_prefix}{$field_id} alternate name", stripslashes( $value ) );
		}
	}

	private function get_template_field_id( int $field_id ): int {
		$template_id = (int) $this->get_field_meta( $field_id, self::META_CLONED_FROM );

		return $template_id ?: $field_id;
	}

	private function get_field_meta( int $field_id, string $meta_key ) {
		$filters = array_filter(
			[ 'bp_filter_metaid_column_name', 'bp_xprofile_filter_meta_query' ],
			function ( $callback ) {
				return false !== has_filter( 'query', $callback );
			}
		);

		$value = bp_xprofile_get_meta( $field_id, 'field', $meta_key, true );

		foreach ( $filters as $callback ) {
			add_filter( 'query', $callback );
		}

		return $value;
	}

	public function delete_alternate_name( $meta_ids, $field_id, $key ) {
		if ( function_exists( 'icl_unregister_string' ) ) {
			if ( 'alternate_name' === $key ) {
				icl_unregister_string( $this->context, "{$this->field_string_prefix}{$field_id} alternate name" );
			}
		}
	}

	private function translate( $value, $name ) {
		return stripslashes( apply_filters( 'wpml_translate_single_string', $value, $this->context, $name ) );
	}

	private function translate_label( $value, $name ) {
		$translation = $this->translate( $value, $name );

		if ( $translation === $value ) {
			return $value;
		}

		return \WPML\BuddyPress\Sanitizer::xprofileLabel( $translation );
	}

	public function translate_name( $name ) {
		global $field;

		return $this->translate_label( $name, $this->field_string_prefix . $this->get_template_field_id( (int) $field->id ) . ' name' );
	}

	public function translate_alternate_name( $name ) {
		global $field;

		return $this->translate_label( $name, $this->field_string_prefix . $this->get_template_field_id( (int) $field->id ) . ' alternate name' );
	}

	public function translate_description( $description ) {
		global $field;

		return $this->translate_label( $description, $this->field_string_prefix . $this->get_template_field_id( (int) $field->id ) . ' description' );
	}

	public function translate_options( $options, $for_editing = false, $parent_field = null ) {
		global $field;

		foreach ( $options as &$option ) {
			if ( ! empty( $option->description ) ) {
				$option->description = $this->translate_label( $option->description, $this->sanitize_option_basename( $option, $this->get_template_field_id( (int) $field->id ) ) . ' description' );
			}
		}
		unset( $option );

		if ( ! $for_editing && $parent_field && ! wpml_is_rest_request() ) {
			$options = $this->sortOptionsByTranslatedName( $options, $parent_field );
		}

		return $options;
	}

	private function sortOptionsByTranslatedName( array $options, $parentField ): array {
		if ( ! in_array( $parentField->order_by, [ 'asc', 'desc' ], true ) ) {
			return $options;
		}

		$sortKeys     = [];
		$isTranslated    = false;
		$templateFieldId = $this->get_template_field_id( (int) $parentField->id );
		foreach ( $options as $key => $option ) {
			$name             = $this->translate_option_name( $option, $templateFieldId );
			$isTranslated     = $isTranslated || $name !== $option->name;
			$sortKeys[ $key ] = remove_accents( $name );
		}

		if ( ! $isTranslated ) {
			return $options;
		}

		uksort( $sortKeys, fn( $a, $b ) => strcasecmp( $sortKeys[ $a ], $sortKeys[ $b ] ) ?: $a - $b );

		$sorted = array_map( fn( $key ) => $options[ $key ], array_keys( $sortKeys ) );

		return 'desc' === $parentField->order_by ? array_reverse( $sorted ) : $sorted;
	}

	private function translate_option_name( $option, $field_id ) {
		if ( ! empty( $option->name ) ) {
			return $this->translate( $option->name, $this->sanitize_option_basename( $option, $field_id ) . ' name' );
		}

		return isset( $option->name ) ? $option->name : '';
	}

	private function sanitize_option_basename( $option, $field_id ) {
		$sanitized_string = bpml_sanitize_string_name( $option->name, 30 );

		return $this->field_string_prefix . $field_id . " - option '" . $sanitized_string . "'";
	}

	public function translate_radio( $html, $option, $field_id, $selected, $k ) {
		$label = $this->translate_option_name( $option, $this->get_template_field_id( (int) $field_id ) );

		$rendered_names = array_unique( [ (string) $option->name, esc_html( (string) $option->name ) ] );
		foreach ( $rendered_names as $rendered_name ) {
			$search   = '>' . $rendered_name . '</label>';
			$position = strpos( $html, $search );
			if ( false !== $position ) {
				return substr_replace( $html, '>' . esc_html( $label ) . '</label>', $position, strlen( $search ) );
			}
		}

		return $html;
	}

	public function translate_checkbox( $html, $option, $field_id, $selected, $k ) {
		return $this->translate_radio( $html, $option, $field_id, $selected, $k );
	}

	public function translate_select_option( $html, $option, $field_id, $selected, $k ) {
		$label = esc_html( $this->translate_option_name( $option, $this->get_template_field_id( (int) $field_id ) ) );

		return preg_replace_callback(
			'/"\>(.*)\<\/option\>/',
			function () use ( $label ) {
				return '">' . $label . '</option>';
			},
			$html
		);
	}

	public function translate_multiselect_option( $html, $option, $field_id, $selected, $k ) {
		return $this->translate_select_option( $html, $option, $field_id, $selected, $k );
	}

	public function translate_value_profile_view( $value, $field_type ) {
		global $field;

		if ( in_array( $field_type, self::FIELD_TYPES_WITH_OPTIONS, true ) ) {
			$bp_field          = xprofile_get_field( $field->id );
			$options           = $bp_field->get_children( self::OPTIONS_IN_STORED_ORDER );
			$template_field_id = $this->get_template_field_id( (int) $field->id );
			switch ( $field_type ) {
				case 'radio':
				case 'selectbox':
					$_value = false;
					foreach ( $options as $option ) {
						if ( isset( $option->name ) && $option->name === $field->data->value ) {
							$_value = $this->translate_option_name( $option, $template_field_id );
						}
					}
					if ( $_value ) {
						$_escaped = esc_html( $_value );
						$value = str_replace( ">{$field->data->value}</a>", ">{$_escaped}</a>", $value, $count );
						if ( ! $count ) {
							$value = $_escaped;
						}
					}
					break;

				case 'multiselectbox':
				case 'checkbox':
					foreach ( $options as $option ) {
						$_value   = $this->translate_option_name( $option, $template_field_id );
						$_escaped = esc_html( $_value );
						$value = str_replace( ">{$option->name}</a>", ">{$_escaped}</a>", $value, $count );
						if ( ! $count && strpos( $value, $option->name ) !== false ) {
							$_ex_values = explode( ',', $value );
							if ( ! empty( $_ex_values ) ) {
								foreach ( $_ex_values as &$v ) {
									if ( trim( $v ) === $option->name ) {
										$v = $_escaped;
									}
								}
								$value = implode( ', ', $_ex_values );
							}
						}
					}
					break;

				default:
					break;
			}
		}

		if ( self::FIELD_TYPE_WP_BIOGRAPHY === $field_type ) {
			$user_id = bp_current_user_id();
			if ( $this->can_translate_wordpress_fields( $user_id ) ) {
				$value = $this->sanitize_translated_value( $value, apply_filters( 'wpml_translate_single_string', $value, self::USER_FIELDS_CONTEXT, 'description_' . $user_id ), $field->id );
			}
		}

		if ( self::FIELD_TYPE_WP_TEXTBOX === $field_type ) {
			$user_id = bp_current_user_id();
			if ( $this->can_translate_wordpress_fields( $user_id ) && is_callable( [ 'BP_XProfile_Field_Type_WordPress_Textbox', 'get_field_settings' ] ) ) {
				$wp_user_key = \BP_XProfile_Field_Type_WordPress_Textbox::get_field_settings( $field->id );
				$value       = $this->sanitize_translated_value( $value, apply_filters( 'wpml_translate_single_string', $value, self::USER_FIELDS_CONTEXT, $wp_user_key . '_' . $user_id ), $field->id );
			}
		}

		$anyname_field_name = $this->get_xprofile_anyname_field_name( $field->id );
		if ( null !== $anyname_field_name ) {
			$user_id = bp_current_user_id();
			if ( $this->can_translate_wordpress_fields( $user_id ) ) {
				$value = $this->sanitize_translated_value( $value, apply_filters( 'wpml_translate_single_string', $value, self::USER_FIELDS_CONTEXT, $anyname_field_name . '_' . $user_id ), $field->id );
			}
		} else if ( in_array( $field_type, self::FIELD_TYPES_TEXT, true ) ) {
			$user_id = bp_current_user_id();
			$value   = $this->sanitize_translated_value( $value, $this->translate( $value, sprintf( self::MEMBER_FIELD_VALUE_NAME_FORMAT, $user_id, $field->id ) ), $field->id );
		}

		return $value;
	}

	private function sanitize_translated_value( $value, $translated, $field_id ) {
		if ( $translated === $value ) {
			return $value;
		}

		return \WPML\BuddyPress\Sanitizer::profileFieldValue( $translated, $field_id );
	}

	private function is_xprofile_anyname_field_id( $field_id ) {
		foreach ( self::XPROFILE_ANYNAME_FIELD_FUNCTIONS as $anyname_function ) {
			if ( function_exists( $anyname_function ) && $field_id === $anyname_function() ) {
				return true;
			}
		}

		return false;
	}

	private function get_xprofile_anyname_field_name( $field_id ) {
		foreach ( self::XPROFILE_ANYNAME_FIELD_FUNCTIONS as $anyname_field_name => $anyname_function ) {
			if ( function_exists( $anyname_function ) && $field_id === $anyname_function() ) {
				return $anyname_field_name;
			}
		}

		return null;
	}

	private function can_translate_wordpress_fields( $user_id ) {
		$translated_roles = apply_filters( 'wpml_sub_setting', [], 'st', 'translated-users', null );
		if ( empty( $translated_roles ) ) {
			return false;
		}
		$user = new \WP_User( $user_id );
		if ( is_array( $user->roles ) && array_intersect( $user->roles, $translated_roles ) ) {
			return true;
		}
		return false;
	}

	public function translate_group_name( $group_name ) {
		global $wpdb, $bp;

		$cache_key = 'bpml_xprofile_group_id_by_name_' . md5( $group_name );
		$group_id  = wp_cache_get( $cache_key );
		if ( false === $group_id ) {
			$group_id = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$bp->profile->table_name_groups} WHERE name=%s",
					$group_name
				)
			);
			wp_cache_set( $cache_key, $group_id );
		}

		return $group_id ? $this->translate_label( $group_name, $this->group_string_prefix . $group_id . ' name' ) : $group_name;
	}

	public function translate_data( $data, $args ) {
		$field_id = xprofile_get_field_id_from_name( $args['field'] );
		if ( $field_id ) {
			$field = xprofile_get_field( $field_id, null, false );
			if ( $field && in_array( $field->type_obj->field_obj->type, self::FIELD_TYPES_WITH_OPTIONS, true ) ) {
				$translated = $this->translate_option_name( (object) [ 'name' => $data ], $field_id );
				if ( $translated !== $data ) {
					$data = esc_html( $translated );
				}
			} elseif (
				$field
				&& in_array( $field->type_obj->field_obj->type, self::FIELD_TYPES_TEXT, true )
				&& ! empty( $args['user_id'] )
				&& ! $this->is_xprofile_anyname_field_id( $field_id )
			) {
				$name = sprintf( self::MEMBER_FIELD_VALUE_NAME_FORMAT, $args['user_id'], $field_id );
				$data = $this->sanitize_translated_value( $data, $this->translate( $data, $name ), $field_id );
			}
		}

		return $data;
	}

	public function translate_acceptance_page( $value, $field_id, $meta_key ) {
		if (
			self::META_ACCEPTANCE_PAGE !== $meta_key
			|| null !== $value
			|| $this->reading_acceptance_page
			|| ( is_admin() && ! wp_doing_ajax() )
		) {
			return $value;
		}

		$this->reading_acceptance_page = true;
		$page_id                       = (int) $this->get_field_meta( (int) $field_id, $meta_key );
		$this->reading_acceptance_page = false;

		if ( ! $page_id ) {
			return $value;
		}

		return [ (int) apply_filters( 'wpml_object_id', $page_id, 'page', true ) ];
	}

	protected function verify_nonce() {
		if ( ! wp_verify_nonce( $_POST['nonce'], 'bpml-xprofile' ) ) {
			die( '0' );
		}
		return true;
	}

	protected function is_scan_needed() {
		if ( function_exists( 'icl_st_is_registered_string' ) ) {
			$groups = bp_xprofile_get_groups( [ 'fetch_fields' => true ] );
			foreach ( $groups as $group ) {
				$is_registered = icl_st_is_registered_string( $this->context, "{$this->group_string_prefix}{$group->id} name" );
				if ( ! $is_registered ) {
					return true;
				}
				if ( ! empty( $group->fields ) && is_array( $group->fields ) ) {
					foreach ( $group->fields as $field ) {
						$is_registered = icl_st_is_registered_string( $this->context, "{$this->field_string_prefix}{$field->id} name" );
						if ( ! $is_registered ) {
							return true;
						}
						$meta = bp_xprofile_get_meta( $field->id, 'field', 'alternate_name', true );
						if ( $meta ) {
							$is_registered = icl_st_is_registered_string( $this->context, "{$this->field_string_prefix}{$field->id} alternate name" );
							if ( ! $is_registered ) {
								return true;
							}
						}
					}
				}
			}
		}
		return false;
	}

	public function scan_needed_warning() {
		echo '<div class="updated error"><p>'
		/* translators: Warning notice in the WordPress admin. "WPML Multilingual for BuddyPress and BuddyBoss" is the name of this plugin and stays in English; "profile fields" are the BuddyPress member profile fields. */
		. esc_html__( 'WPML Multilingual for BuddyPress and BuddyBoss: some profile fields are not registered for translation', 'bpml' )
		. '&nbsp;<a class="button edit js-bpml-register-fields" href="javascript:void(0)" data-bpml="nonce='
		. esc_html( wp_create_nonce( 'bpml-xprofile' ) )
		. '&action=bpml_register_fields">'
		/* translators: Button inside the "some profile fields are not registered for translation" notice; it registers those fields for translation. Verb, imperative. */
		. esc_html__( 'Register fields', 'bpml' ) . '</a>'
		. '</p></div>';
	}

	public function ajax_register() {
		$response = '0';
		if ( $this->verify_nonce() ) {
			$this->register_fields();
			/* translators: Confirmation shown in the WordPress admin after the "Register fields" button has run. A statement about what happened, not an instruction. */
			$response = __( 'Fields registered', 'bpml' );
		}
		die( esc_html( $response ) );
	}

	public function translate_advanced_profile_search_strings( $form ) {

		if ( isset( $form->id ) && isset( $form->title ) ) {
			$form->title = $this->translate_label(
				$form->title,
				self::SEARCH_FORM_STRING_PREFIX . $form->id . ' title'
			);
		}

		if ( isset( $form->fields ) && is_array( $form->fields ) ) {
			foreach ( $form->fields as $field ) {
				$this->translate_advanced_profile_search_field( $field );
			}
		}
	}

	public function translate_advanced_profile_search_field( $field ) {

		if ( isset( $field->id ) && ! empty( $field->id ) ) {

			if ( isset( $field->label ) ) {
				$original_label = $field->label;

				$field->label = $this->translate_label(
					$field->label,
					self::SEARCH_FORM_STRING_PREFIX . $field->id . ' label'
				);

				if ( $field->label === $original_label ) {
					$field->label = $this->translate_label(
						$field->label,
						$this->field_string_prefix . $field->id . ' name'
					);
				}
			}

			if ( isset( $field->description ) ) {
				$field->description = $this->translate_label(
					$field->description,
					self::SEARCH_FORM_STRING_PREFIX . $field->id . ' description'
				);
			}
		}

		if ( isset( $field->options ) && is_array( $field->options ) && ! empty( $field->options ) ) {
			$field->options = $this->translate_advanced_profile_search_field_options( $field );
		}

		return $field;
	}

	private function translate_advanced_profile_search_field_options( $field ) {
		$translated_options = [];

		foreach ( $field->options as $option ) {
			if ( is_string( $option ) ) {
				$translated_options[ $option ] = ! empty( $option )
				? \WPML\BuddyPress\Sanitizer::plainText( $this->translate_option_name( (object) [ 'name' => $option ], $field->id ) )
				: $option;
			}
		}

		return $translated_options;
	}

	public function register_advanced_profile_search_strings( $meta_id, $post_id, $meta_key, $meta_value ) {
		if ( $meta_key !== 'bp_ps_options' || get_post_type( $post_id ) !== 'bp_ps_form' ) {
			return;
		}

		if ( ! is_array( $meta_value ) || ! isset( $meta_value['field_code'] ) ) {
			return;
		}

		$post_title = get_the_title( $post_id );
		if ( ! empty( $post_title ) ) {
			$this->register_string( self::SEARCH_FORM_STRING_PREFIX . $post_id . ' title', $post_title );
		}

		if ( isset( $meta_value['field_desc'] ) ) {
			foreach ( $meta_value['field_code'] as $index => $field_code ) {
				if ( ! empty( $meta_value['field_desc'][ $index ] ) ) {
					$field_id = str_replace( 'field_', '', $field_code );
					$this->register_string( self::SEARCH_FORM_STRING_PREFIX . $field_id . ' description', $meta_value['field_desc'][ $index ] );
				}
			}
		}

		if ( isset( $meta_value['field_label'] ) ) {
			foreach ( $meta_value['field_code'] as $index => $field_code ) {
				if ( ! empty( $meta_value['field_label'][ $index ] ) ) {
					$field_id = str_replace( 'field_', '', $field_code );
					$this->register_string( self::SEARCH_FORM_STRING_PREFIX . $field_id . ' label', $meta_value['field_label'][ $index ] );
				}
			}
		}
	}

	private function can_register_user_profile_data( $data ) {
		$bp_field = xprofile_get_field( $data->field_id );
		if ( null === $bp_field ) {
			return false;
		}
		if ( ! in_array( $bp_field->type, self::FIELD_TYPES_TEXT, true ) ) {
			return false;
		}
		if ( $this->is_xprofile_anyname_field_id( $data->field_id ) ) {
			return false;
		}
		return true;
	}

	public function unregister_user_profile_data( $data ) {
		if ( function_exists( 'icl_unregister_string' ) ) {
			icl_unregister_string( $this->context, sprintf( self::MEMBER_FIELD_VALUE_NAME_FORMAT, $data->user_id, $data->field_id ) );
		}
	}

	public function register_user_profile_data( $data ) {
		if ( ! $this->can_register_user_profile_data( $data ) ) {
			return;
		}
		do_action(
			'wpml_register_single_string',
			$this->context,
			sprintf( self::MEMBER_FIELD_VALUE_NAME_FORMAT, $data->user_id, $data->field_id ),
			\WPML\BuddyPress\Sanitizer::profileFieldValue( $data->value, $data->field_id )
		);
	}

}
