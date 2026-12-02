<?php

defined( 'ABSPATH' ) || exit;

/*
 * A settings save writes only what changed (since 2.5.0).
 *
 * Both settings saves of the shared admin use these functions:
 * Zamartz_Settings_Section::save_section_ajax() and
 * Zamartz_General::save_form_data_ajax(). Version 3 of the plugins saved this
 * way and version 4 lost it: a save wrote every posted field again, cleaned,
 * so an untouched save could change stored values (a trimmed or entity-encoded
 * message, a paid choice replaced by the first free one).
 *
 * The rule, field by field, compared with the value as stored, before any
 * cleaning:
 *
 * - A field posted as it is stored is not written.
 * - A field with nothing stored is written, as before, even when posted as
 *   its default (Comments and Ratings relies on the option existing after
 *   the first save).
 * - A one-choice select whose stored choice is not one of its choices is
 *   drawn with that choice added, chosen and disabled (since 2.5.2; see the
 *   'select' case of Zamartz_HTML_Template), so the browser posts nothing for
 *   it while it stays chosen and the stored value is kept; any other choice
 *   picked is saved. 2.5.0 and 2.5.1 left such a field out whatever was
 *   posted.
 * - A multi-select keeps its stored members that are not offered, in their
 *   places, before its own cleaning; its sanitize_callback's result is then
 *   saved whole (since 2.5.2), so a callback that removes such a member wins.
 * - In a rule set array (rule set number => value), an item posted as stored
 *   keeps its stored bytes; only edited items are cleaned. A list (a
 *   multi-select's value) is not a rule set array: see
 *   zamartz_is_list_setting_value().
 * - The reply names each field the person changed that the save left out
 *   (since 2.5.2; see get_zamartz_settings_saved_reply()).
 *
 * What "posted as stored" means is in zamartz_is_posted_value_same_as_stored().
 * Plugins' own sanitize callbacks still decide what an edited value becomes;
 * see get_zamartz_setting_value_to_write() for how their results are used.
 */

if ( ! function_exists( 'zamartz_is_posted_value_same_as_stored' ) ) {
	/**
	 * Whether a posted value says exactly what the stored value says, so a save leaves it alone.
	 *
	 * A form posts text and lists of text, so the stored value is compared as
	 * the form would post it:
	 *
	 * - Text: the same text, byte for byte (" a" is not "a", "A" is not "a").
	 * - A stored whole number or decimal: its text is the posted text (5 and
	 *   "5", 1.5 and "1.5"; not "05" or "5.0").
	 * - A stored true, false or null, or an object: never the same, so such a
	 *   value is written as before (no released plugin stores one in a field
	 *   the form posts, and a form cannot post one back).
	 * - Arrays: the same keys in the same order, each item the same by these
	 *   rules (rule sets keyed by number, nested lists, multi-select lists).
	 *   A list posted in another order is not the same.
	 *
	 * @since  2.5.0
	 * @param  mixed $posted_value  What the form posted (text or arrays of text).
	 * @param  mixed $stored_value  What is stored.
	 * @return bool
	 */
	function zamartz_is_posted_value_same_as_stored( $posted_value, $stored_value ) {
		if ( is_array( $posted_value ) || is_array( $stored_value ) ) {
			if ( ! is_array( $posted_value ) || ! is_array( $stored_value ) ) {
				return false;
			}
			if ( array_keys( $posted_value ) !== array_keys( $stored_value ) ) {
				return false;
			}
			foreach ( $posted_value as $item_key => $posted_item ) {
				if ( ! zamartz_is_posted_value_same_as_stored( $posted_item, $stored_value[ $item_key ] ) ) {
					return false;
				}
			}
			return true;
		}
		if ( ! is_string( $posted_value ) ) {
			return false;
		}
		if ( is_string( $stored_value ) ) {
			return $posted_value === $stored_value;
		}
		if ( is_int( $stored_value ) || is_float( $stored_value ) ) {
			return $posted_value === (string) $stored_value;
		}
		return false;
	}
}

if ( ! function_exists( 'get_zamartz_stored_setting' ) ) {
	/**
	 * Whether an option is stored, and its value.
	 *
	 * An option that does not exist is told apart from one stored as false or
	 * '' by asking get_option() for a default nothing else can be.
	 *
	 * @since  2.5.0
	 * @param  string $option_name
	 * @return array  'is_stored' (bool) and 'value' (false when not stored).
	 */
	function get_zamartz_stored_setting( $option_name ) {
		$not_stored   = new stdClass();
		$stored_value = get_option( $option_name, $not_stored );
		if ( $stored_value === $not_stored ) {
			return array(
				'is_stored' => false,
				'value'     => false,
			);
		}
		return array(
			'is_stored' => true,
			'value'     => $stored_value,
		);
	}
}

if ( ! function_exists( 'get_zamartz_field_offered_choices' ) ) {
	/**
	 * The choice keys a select offered on the screen, enabled or disabled, as text; null when the save does not know them.
	 *
	 * A select with no field_options (a name listed only in option_names, or
	 * added by the savable-fields filter with no definition) is not judged.
	 *
	 * @since  2.5.0
	 * @param  mixed $field  A field definition.
	 * @return array|null
	 */
	function get_zamartz_field_offered_choices( $field ) {
		if ( ! is_array( $field ) || ! isset( $field['type'] ) || $field['type'] !== 'select' || empty( $field['field_options'] ) || ! is_array( $field['field_options'] ) ) {
			return null;
		}
		return array_map( 'strval', array_keys( $field['field_options'] ) );
	}
}

if ( ! function_exists( 'zamartz_is_stored_choice_not_offered' ) ) {
	/**
	 * Whether a one-choice select holds a stored choice that is not one of its choices.
	 *
	 * True when the stored value is non-empty text (or a number) that is not
	 * one of the select's choice keys, enabled or disabled. It returns the
	 * same as in 2.5.0, but no save calls it any more (since 2.5.2): such a
	 * value is drawn as a chosen, disabled choice "(no longer available)", so
	 * the browser posts nothing for it while it stays chosen and any other
	 * choice picked is saved. In 2.5.0 and 2.5.1 the save left such a field
	 * out whatever was posted, so an owner could not replace a value that was
	 * no longer offered and was told it was saved. A plugin that wants such a
	 * value locked (a paid choice while its add-on is absent) says so: a
	 * disabled choice, disabled_choices, or the filter
	 * zamartz_admin_section_savable_fields_<section>.
	 *
	 * A multi-select, or a select whose posted or stored value is an array
	 * (one choice per rule set number), is never judged here.
	 *
	 * @since  2.5.0
	 * @param  array $field         The select's definition.
	 * @param  mixed $posted_value  What was posted.
	 * @param  mixed $stored_value  What is stored.
	 * @return bool
	 */
	function zamartz_is_stored_choice_not_offered( $field, $posted_value, $stored_value ) {
		$offered_choices = get_zamartz_field_offered_choices( $field );
		if ( $offered_choices === null || ! empty( $field['is_multi'] ) || is_array( $posted_value ) ) {
			return false;
		}
		if ( ! is_string( $stored_value ) && ! is_int( $stored_value ) && ! is_float( $stored_value ) ) {
			return false;
		}
		$stored_choice = (string) $stored_value;
		return $stored_choice !== '' && ! in_array( $stored_choice, $offered_choices, true );
	}
}

if ( ! function_exists( 'get_zamartz_multi_select_value_keeping_not_offered' ) ) {
	/**
	 * A multi-select's value to save, with the stored members the screen did not offer put back in their stored places.
	 *
	 * The screen cannot show a member that is not one of its choices, so the
	 * browser never posts it; it is kept, as a disabled choice already is.
	 *
	 * @since  2.5.0
	 * @param  array $field         The select's definition.
	 * @param  mixed $value         The value about to be saved (after the disabled-choices rule).
	 * @param  mixed $stored_value  What is stored.
	 * @return mixed
	 */
	function get_zamartz_multi_select_value_keeping_not_offered( $field, $value, $stored_value ) {
		$offered_choices = get_zamartz_field_offered_choices( $field );
		if ( $offered_choices === null || ! is_array( $stored_value ) ) {
			return $value;
		}
		//The empty item the shared script posts for a multi-select with nothing chosen is not a choice
		$chosen_values = is_array( $value ) ? array_values( array_filter( $value, static function ( $chosen ) {
			return ! is_string( $chosen ) || $chosen !== '';
		} ) ) : array();
		$kept_count    = 0;
		foreach ( array_values( $stored_value ) as $stored_position => $stored_member ) {
			if ( ! is_scalar( $stored_member ) || is_bool( $stored_member ) || (string) $stored_member === '' || in_array( (string) $stored_member, $offered_choices, true ) || in_array( $stored_member, $chosen_values, true ) ) {
				continue;
			}
			array_splice( $chosen_values, min( $stored_position, count( $chosen_values ) ), 0, array( $stored_member ) );
			++$kept_count;
		}
		if ( $kept_count === 0 ) {
			return $value;
		}
		return $chosen_values;
	}
}

if ( ! function_exists( 'zamartz_is_list_setting_value' ) ) {
	/**
	 * Whether a field's value is a list (a multi-select's chosen values), not a rule set array (rule set number => value).
	 *
	 * The two are saved differently by a field's own sanitize_callback (since
	 * 2.5.2): a list is saved whole, as the callback returns it; in a rule set
	 * array, an item posted as stored keeps its stored bytes. Keeping items by
	 * position in a list loses edits: when the callback removes or reorders a
	 * member, the positions no longer name the same members.
	 *
	 * - A select with is_multi: a list when its items are single values. A
	 *   multi-select drawn per rule set posts rule set number => list, which
	 *   is a rule set array of lists.
	 * - Any other select: never a list (an array posted to it is one choice
	 *   per rule set number).
	 * - A field whose definition does not say (a name listed only in
	 *   option_names, a field the savable-fields filter adds, the general
	 *   save of a plugin that declares no fields): a list when the posted and
	 *   the stored value are both numbered 0, 1, 2 ... in order, with single
	 *   values only. Rule sets are numbered from 1, so a rule set array is not
	 *   taken for a list; one numbered from 0 with single values would be,
	 *   and is then saved whole and cleaned again, as 2.4.4 saved it: never a
	 *   lost edit. The other mistake, taking a list for a rule set array, is
	 *   the one that lost a newly ticked value in 2.5.0 and 2.5.1.
	 *
	 * @since  2.5.2
	 * @param  array $field         The field's definition (array() when unknown).
	 * @param  mixed $posted_value  The value about to be cleaned.
	 * @param  mixed $stored_value  What is stored.
	 * @return bool
	 */
	function zamartz_is_list_setting_value( $field, $posted_value, $stored_value ) {
		if ( ! is_array( $posted_value ) || ! is_array( $stored_value ) ) {
			return false;
		}
		foreach ( array( $posted_value, $stored_value ) as $array_value ) {
			foreach ( $array_value as $item ) {
				if ( is_array( $item ) || is_object( $item ) ) {
					return false;
				}
			}
		}
		$field = is_array( $field ) ? $field : array();
		if ( isset( $field['type'] ) && $field['type'] === 'select' ) {
			return ! empty( $field['is_multi'] );
		}
		return array_values( $posted_value ) === $posted_value && array_values( $stored_value ) === $stored_value;
	}
}

if ( ! function_exists( 'get_zamartz_value_keeping_unedited_items' ) ) {
	/**
	 * A posted value cleaned item by item, where an item posted as stored keeps its stored bytes.
	 *
	 * For values the shared cleaning (sanitize_zamartz_setting_value())
	 * cleans: it works on each text alone, so an item that was not edited
	 * can be left exactly as stored. The keys and their order are the posted
	 * ones, as before 2.5.0.
	 *
	 * @since  2.5.0
	 * @param  mixed    $posted_value  What was posted.
	 * @param  mixed    $stored_value  What is stored (null when nothing is).
	 * @param  callable $clean         Cleans one posted value.
	 * @return mixed
	 */
	function get_zamartz_value_keeping_unedited_items( $posted_value, $stored_value, $clean ) {
		if ( $stored_value !== null && zamartz_is_posted_value_same_as_stored( $posted_value, $stored_value ) ) {
			return $stored_value;
		}
		if ( ! is_array( $posted_value ) || ! is_array( $stored_value ) ) {
			return call_user_func( $clean, $posted_value );
		}
		$value_to_save = array();
		foreach ( $posted_value as $item_key => $posted_item ) {
			$value_to_save[ $item_key ] = get_zamartz_value_keeping_unedited_items( $posted_item, array_key_exists( $item_key, $stored_value ) ? $stored_value[ $item_key ] : null, $clean );
		}
		return $value_to_save;
	}
}

if ( ! function_exists( 'get_zamartz_edited_item_keys' ) ) {
	/**
	 * The keys (rule set numbers) of an array whose items were edited: posted differently, added, or no longer posted.
	 *
	 * @since  2.5.0
	 * @param  mixed $posted_value
	 * @param  mixed $stored_value
	 * @return array  The keys, as text.
	 */
	function get_zamartz_edited_item_keys( $posted_value, $stored_value ) {
		if ( ! is_array( $posted_value ) ) {
			return array();
		}
		$stored_value = is_array( $stored_value ) ? $stored_value : array();
		$edited_keys  = array();
		foreach ( $posted_value as $item_key => $posted_item ) {
			if ( ! array_key_exists( $item_key, $stored_value ) || ! zamartz_is_posted_value_same_as_stored( $posted_item, $stored_value[ $item_key ] ) ) {
				$edited_keys[] = (string) $item_key;
			}
		}
		foreach ( array_keys( $stored_value ) as $item_key ) {
			if ( ! array_key_exists( $item_key, $posted_value ) ) {
				$edited_keys[] = (string) $item_key;
			}
		}
		return $edited_keys;
	}
}

if ( ! function_exists( 'get_zamartz_settings_save_plan' ) ) {
	/**
	 * What a save is about to do with each posted field, worked out before anything is written.
	 *
	 * Every stored value is read now, so the decisions do not depend on the
	 * order the fields are written in. For each field:
	 *
	 * - 'left_out': nothing is written whatever was posted: a disabled choice
	 *   posted to a one-choice select. (2.5.0 and 2.5.1 also left out a select
	 *   whose stored choice is not offered; since 2.5.2 that choice is drawn,
	 *   disabled, and another choice posted is saved.)
	 * - 'is_disabled_choice_left_out': left out because a disabled choice was
	 *   posted to a one-choice select, which the save did not accept before
	 *   2.5.0 either (such a field is not among the saved values).
	 * - 'posted_value': what was posted, before any rule (since 2.5.2).
	 * - 'is_list': whether the value is a list, not a rule set array (see
	 *   zamartz_is_list_setting_value(); since 2.5.2).
	 * - 'value': the posted value, after the select rules.
	 * - 'is_edited': whether that value differs from the stored one (a field
	 *   with nothing stored always counts as edited, so it is created).
	 * - 'is_other_field_edited': whether another field of this save is edited.
	 * - 'other_edited_keys': the rule set numbers edited in the save's other
	 *   array fields (a plugin's cleaning of one rule set option may depend on
	 *   the same rule set's other options, such as an operator on its condition).
	 *
	 * A field definition may say which options its sanitize_callback reads,
	 * with 'depends_on' => array( option names ) (since 2.5.0; array() for
	 * none). Only those then count as "other fields" for it. Without it every
	 * other posted field counts, which is the safe reading for callbacks
	 * written before 2.5.0.
	 *
	 * @since  2.5.0
	 * @param  array $entries  Each array( 'option_name' => ..., 'field' => definition, 'value' => posted value ), in save order.
	 * @return array  The same entries with 'stored' (see get_zamartz_stored_setting()) and the keys above.
	 */
	function get_zamartz_settings_save_plan( $entries ) {
		$plan = array();
		foreach ( (array) $entries as $entry ) {
			$field  = isset( $entry['field'] ) && is_array( $entry['field'] ) ? $entry['field'] : array();
			$value  = isset( $entry['value'] ) ? $entry['value'] : '';
			$stored = get_zamartz_stored_setting( $entry['option_name'] );

			$left_out                    = false;
			$is_disabled_choice_left_out = false;
			if ( isset( $field['type'] ) && $field['type'] === 'select' ) {
				$select_value                = get_zamartz_select_value_to_save( $field, $value, $stored['value'] );
				$left_out                    = ! $select_value['save'];
				$is_disabled_choice_left_out = $left_out;
				$value                       = $select_value['value'];
				//Only a multi-select keeps its stored members not offered; another array posted to a select (rule set number => choice) is saved as posted, as before 2.5.0
				if ( ! $left_out && ! empty( $field['is_multi'] ) ) {
					$value = get_zamartz_multi_select_value_keeping_not_offered( $field, $value, $stored['value'] );
				}
			}

			//An option not stored yet is written, even with its default: plugins rely on it existing after the first save
			$is_edited = ! $stored['is_stored'] || ! zamartz_is_posted_value_same_as_stored( $value, $stored['value'] );

			$plan[] = array_merge(
				$entry,
				array(
					'field'                       => $field,
					'posted_value'                => isset( $entry['value'] ) ? $entry['value'] : '',
					'is_list'                     => zamartz_is_list_setting_value( $field, $value, $stored['value'] ),
					'value'                       => $value,
					'stored'                      => $stored,
					'left_out'                    => $left_out,
					'is_disabled_choice_left_out' => $is_disabled_choice_left_out,
					'is_edited'                   => ! $left_out && $is_edited,
				)
			);
		}

		foreach ( $plan as $index => $planned ) {
			//A field may name the options its sanitize_callback reads (since 2.5.0); otherwise any other field may matter
			$depends_on            = isset( $planned['field']['depends_on'] ) && is_array( $planned['field']['depends_on'] ) ? array_map( 'strval', $planned['field']['depends_on'] ) : null;
			$is_other_field_edited = false;
			$other_edited_keys     = array();
			foreach ( $plan as $other_index => $other ) {
				if ( $other_index === $index || ! $other['is_edited'] || ( $depends_on !== null && ! in_array( (string) $other['option_name'], $depends_on, true ) ) ) {
					continue;
				}
				$is_other_field_edited = true;
				foreach ( get_zamartz_edited_item_keys( $other['value'], $other['stored']['value'] ) as $item_key ) {
					$other_edited_keys[ $item_key ] = true;
				}
			}
			$plan[ $index ]['is_other_field_edited'] = $is_other_field_edited;
			$plan[ $index ]['other_edited_keys']     = array_map( 'strval', array_keys( $other_edited_keys ) );
		}
		return $plan;
	}
}

if ( ! function_exists( 'get_zamartz_setting_value_to_write' ) ) {
	/**
	 * Whether a save writes one planned field, and what.
	 *
	 * - Left out, or not edited: nothing is written, and its cleaning is not
	 *   run. One exception: a rule set array field with its own
	 *   sanitize_callback, not edited, while another field of the same save
	 *   is: its callback runs, because a plugin's cleaning of a rule set
	 *   option may depend on the same rule set's other options (Checkout Field
	 *   Visibility empties an operator that does not fit a changed condition).
	 *   Its result goes through the item rule below, so only the rule sets
	 *   edited elsewhere can change. A list (a multi-select's value) is not
	 *   cleaned again when it was not edited.
	 * - Without its own sanitize_callback: cleaned by
	 *   sanitize_zamartz_setting_value(), item by item, an item posted as
	 *   stored keeping its stored bytes (the shared cleaning works on each
	 *   text alone, so this holds for lists too).
	 * - With its own sanitize_callback, a list (since 2.5.2; see
	 *   zamartz_is_list_setting_value()): the callback's result is saved whole.
	 * - With its own sanitize_callback, a rule set array: the callback cleans the
	 *   posted value. An item (rule set) posted as stored that the callback
	 *   changed keeps its stored bytes when the change is the cleaning's own
	 *   and not caused by an edit: when no other field of this save (or, with
	 *   'depends_on', none of the fields it names) edited that rule set, and the callback, given this field as it would be with
	 *   none of its items edited, changes that item the same way. Otherwise
	 *   (repeated priorities cleared because another rule set took the
	 *   number; an operator emptied because its condition changed) the
	 *   callback's result is kept. Items the callback removed stay removed.
	 * - The value is written only when it is not exactly the stored one.
	 *
	 * @since  2.5.0
	 * @param  array $planned                     One entry of get_zamartz_settings_save_plan().
	 * @param  bool  $use_field_sanitize_callback Whether the field's own sanitize_callback cleans it (the section save) or
	 *                                            always sanitize_zamartz_setting_value() (the general save, as before).
	 * @return array  'write' (bool) and 'value'.
	 */
	function get_zamartz_setting_value_to_write( $planned, $use_field_sanitize_callback = true ) {
		$no_write = array(
			'write' => false,
			'value' => $planned['stored']['value'],
		);
		if ( $planned['left_out'] ) {
			return $no_write;
		}
		$field           = $planned['field'];
		$posted_value    = $planned['value'];
		$is_stored       = $planned['stored']['is_stored'];
		$stored_value    = $planned['stored']['value'];
		$own_callback    = $use_field_sanitize_callback && isset( $field['sanitize_callback'] ) && is_callable( $field['sanitize_callback'] ) ? $field['sanitize_callback'] : null;
		$is_array_option = is_array( $posted_value ) && is_array( $stored_value );
		$is_list         = ! empty( $planned['is_list'] );
		$is_rule_sets    = $is_array_option && ! $is_list;

		if ( ! $planned['is_edited'] && ! ( $is_stored && $own_callback !== null && $is_rule_sets && $planned['is_other_field_edited'] ) ) {
			return $no_write;
		}

		if ( $own_callback === null ) {
			$value = get_zamartz_value_keeping_unedited_items( $posted_value, $is_stored ? $stored_value : null, 'sanitize_zamartz_setting_value' );
		} else {
			$value = call_user_func( $own_callback, $posted_value, $field );
			//A list is saved as the callback returns it: positions do not name the same members once it removes or reorders one
			if ( $is_stored && $is_rule_sets && is_array( $value ) ) {
				$value = get_zamartz_callback_value_keeping_unedited_items( $value, $posted_value, $stored_value, $own_callback, $field, $planned['other_edited_keys'] );
			}
		}

		if ( $is_stored && $value === $stored_value ) {
			return $no_write;
		}
		return array(
			'write' => true,
			'value' => $value,
		);
	}
}

if ( ! function_exists( 'get_zamartz_callback_value_keeping_unedited_items' ) ) {
	/**
	 * A sanitize callback's result for an array option, with the items its cleaning alone changed put back as stored.
	 *
	 * See get_zamartz_setting_value_to_write(). The callback is called a
	 * second time only when there is an item to decide.
	 *
	 * @since  2.5.0
	 * @param  array    $cleaned_value      The callback's result for the posted value.
	 * @param  array    $posted_value       The posted value.
	 * @param  array    $stored_value       The stored value.
	 * @param  callable $sanitize_callback  The field's callback.
	 * @param  array    $field              The field, passed to the callback.
	 * @param  array    $other_edited_keys  Rule set numbers (as text) edited in the save's other fields.
	 * @return array
	 */
	function get_zamartz_callback_value_keeping_unedited_items( $cleaned_value, $posted_value, $stored_value, $sanitize_callback, $field, $other_edited_keys ) {
		$baseline_value = null;
		foreach ( $cleaned_value as $item_key => $cleaned_item ) {
			if ( ! array_key_exists( $item_key, $posted_value ) || ! array_key_exists( $item_key, $stored_value ) ) {
				continue;
			}
			if ( $cleaned_item === $stored_value[ $item_key ] || in_array( (string) $item_key, $other_edited_keys, true ) || ! zamartz_is_posted_value_same_as_stored( $posted_value[ $item_key ], $stored_value[ $item_key ] ) ) {
				continue;
			}
			if ( $baseline_value === null ) {
				//The post as it would be had nothing in this field been edited
				$unedited_post = $posted_value;
				foreach ( $unedited_post as $posted_key => $posted_item ) {
					if ( array_key_exists( $posted_key, $stored_value ) ) {
						$unedited_post[ $posted_key ] = $stored_value[ $posted_key ];
					}
				}
				$baseline_value = call_user_func( $sanitize_callback, $unedited_post, $field );
				$baseline_value = is_array( $baseline_value ) ? $baseline_value : array();
			}
			if ( array_key_exists( $item_key, $baseline_value ) && $baseline_value[ $item_key ] === $cleaned_item ) {
				$cleaned_value[ $item_key ] = $stored_value[ $item_key ];
			}
		}
		return $cleaned_value;
	}
}

if ( ! function_exists( 'zamartz_save_changed_settings' ) ) {
	/**
	 * Write what changed, field by field in the given order, and say what each accepted field now holds and what was written.
	 *
	 * Each field is decided by get_zamartz_setting_value_to_write() just
	 * before it is written, so a sanitize callback sees the options written
	 * before it, as before 2.5.0.
	 *
	 * 'saved_values' is what the action zamartz_admin_section_saved_<section>
	 * gave before 2.5.0: every posted field the save accepted, with the value
	 * now stored for it (the value written; when nothing needed writing, the
	 * stored value). A field posted with a disabled choice of a one-choice
	 * select is not in it, as before. A select left out because its stored
	 * choice is not offered is in it, with its stored value (2.4.4 wrote it).
	 * Plugins read the names in it (Adyen GiveX Cards deletes a stored key
	 * when its switch's name is there), so it must not shrink to the writes.
	 *
	 * 'written_values' holds only the fields written (update_option() called).
	 *
	 * 'left_out_changed' (since 2.5.2) holds the fields posted with a value
	 * other than the stored one that the save did not take (a disabled choice
	 * posted to a one-choice select), option name => field definition, for
	 * the reply (get_zamartz_settings_saved_reply()).
	 *
	 * @since  2.5.0
	 * @param  array $entries                      Each array( 'option_name' => ..., 'field' => definition, 'value' => posted value ).
	 * @param  bool  $use_field_sanitize_callbacks See get_zamartz_setting_value_to_write().
	 * @return array  'saved_values' and 'written_values', each option name => value; 'left_out_changed'.
	 */
	function zamartz_save_changed_settings( $entries, $use_field_sanitize_callbacks = true ) {
		$saved_values     = array();
		$written_values   = array();
		$left_out_changed = array();
		foreach ( get_zamartz_settings_save_plan( $entries ) as $planned ) {
			if ( ! empty( $planned['is_disabled_choice_left_out'] ) ) {
				if ( zamartz_is_posted_value_changed( $planned['posted_value'], $planned['stored'] ) ) {
					$left_out_changed[ $planned['option_name'] ] = $planned['field'];
				}
				continue;
			}
			$to_write = get_zamartz_setting_value_to_write( $planned, $use_field_sanitize_callbacks );
			if ( $to_write['write'] ) {
				update_option( $planned['option_name'], $to_write['value'] );
				$written_values[ $planned['option_name'] ] = $to_write['value'];
			}
			//Not written: the value as stored, which is also what an edit cleaned back to the stored value came to
			$saved_values[ $planned['option_name'] ] = $to_write['value'];
		}
		return array(
			'saved_values'     => $saved_values,
			'written_values'   => $written_values,
			'left_out_changed' => $left_out_changed,
		);
	}
}

if ( ! function_exists( 'zamartz_is_posted_value_changed' ) ) {
	/**
	 * Whether a posted value changes a stored option: there is a stored value, and the post does not say the same.
	 *
	 * An option with nothing stored is never "changed" here: a save that
	 * leaves such a field out loses nothing the site had (Shop Page Manager
	 * leaves out, on purpose, a rule set option not stored yet that would be
	 * stored empty).
	 *
	 * @since  2.5.2
	 * @param  mixed $posted_value  What was posted.
	 * @param  array $stored        From get_zamartz_stored_setting().
	 * @return bool
	 */
	function zamartz_is_posted_value_changed( $posted_value, $stored ) {
		return ! empty( $stored['is_stored'] ) && ! zamartz_is_posted_value_same_as_stored( $posted_value, $stored['value'] );
	}
}

if ( ! function_exists( 'get_zamartz_field_title_for_reply' ) ) {
	/**
	 * A field's name as the save's reply says it: its title as plain text, or its option name when it has none.
	 *
	 * @since  2.5.2
	 * @param  mixed  $field        The field's definition.
	 * @param  string $option_name  The option it saves to.
	 * @return string  Plain text, not escaped.
	 */
	function get_zamartz_field_title_for_reply( $field, $option_name ) {
		$title = '';
		if ( is_array( $field ) && isset( $field['title'] ) ) {
			$title = zamartz_resolve_late_value( $field['title'] );
		}
		if ( ( ! is_scalar( $title ) || trim( wp_strip_all_tags( (string) $title ) ) === '' ) && is_array( $field ) && isset( $field['label'] ) ) {
			$title = zamartz_resolve_late_value( $field['label'] );
		}
		$title = is_scalar( $title ) ? trim( wp_strip_all_tags( (string) $title ) ) : '';
		return $title !== '' ? $title : (string) $option_name;
	}
}

if ( ! function_exists( 'get_zamartz_settings_saved_reply' ) ) {
	/**
	 * The reply of a settings save that worked: the JSON the shared script reads (status, message, class).
	 *
	 * With nothing left out it is the plain "Your settings have been saved."
	 * (class updated inline), as before. When the save left out fields the
	 * person changed (since 2.5.2), the message says the rest was saved and
	 * names each of them, and the class is WordPress's warning notice
	 * (notice notice-warning inline). status stays true: the rest was saved,
	 * and scripts that read status as "the save worked" keep working.
	 *
	 * @since  2.5.2
	 * @param  array $left_out_titles  The names of the fields left out (plain text; see get_zamartz_field_title_for_reply()).
	 * @return array  'status', 'message' (escaped HTML), 'class'.
	 */
	function get_zamartz_settings_saved_reply( $left_out_titles = array() ) {
		$left_out_titles = array_values( array_unique( array_filter( array_map( 'strval', (array) $left_out_titles ), 'strlen' ) ) );
		if ( empty( $left_out_titles ) ) {
			return array(
				'status'  => true,
				'message' => '<p><strong>' . esc_html__( 'Your settings have been saved.', 'woo-dis-comments-and-ratings' ) . '</strong></p>',
				'class'   => 'updated inline',
			);
		}
		/* translators: Separates the names of settings in a list, such as "Post type, Placement". */
		$title_list = implode( __( ', ', 'woo-dis-comments-and-ratings' ), $left_out_titles );
		/* translators: %s: the name of one setting ("Post type"), or the names of several ("Post type, Placement"). */
		$message = sprintf( _n( 'Your settings have been saved, except: %s. Its saved value was kept.', 'Your settings have been saved, except: %s. Their saved values were kept.', count( $left_out_titles ), 'woo-dis-comments-and-ratings' ), $title_list );
		return array(
			'status'  => true,
			'message' => '<p><strong>' . esc_html( $message ) . '</strong></p>',
			'class'   => 'notice notice-warning inline',
		);
	}
}
