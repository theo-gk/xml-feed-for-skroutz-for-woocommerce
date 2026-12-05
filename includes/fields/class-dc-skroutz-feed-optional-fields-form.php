<?php
/**
 * The settings form of the optional Skroutz fields (season, size_fit, author, country_of_origin).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the section "Optional product fields" of the settings page: a source select and its inputs per field.
 */
class Dicha_Skroutz_Feed_Optional_Fields_Form {

	/**
	 * The product attributes of the shop as slug => label, read once (WooCommerce caches the query).
	 *
	 * @var array<string, string>|null
	 */
	private $attributes = null;

	/**
	 * Prints the description of the section.
	 */
	public function print_section_info(): void {
		esc_html_e( 'A field is written in the feed only for the products that have a value for it. The value is read from the product (for a variable product from the parent product, never from its variations).', 'xml-feed-for-skroutz-for-woocommerce' );
		echo '<br>';
		esc_html_e( 'Use an attribute that no other field uses, and not one that is used for variations.', 'xml-feed-for-skroutz-for-woocommerce' );
	}

	/**
	 * Prints the inputs of one field.
	 *
	 * @param array<string, mixed> $args The arguments of add_settings_field(); `field` is the field (a key of Dicha_Skroutz_Feed_Optional_Fields::FIELDS).
	 */
	public function render_field( array $args ): void {

		$field = isset( $args['field'] ) && is_string( $args['field'] ) ? $args['field'] : '';

		if ( ! isset( Dicha_Skroutz_Feed_Optional_Fields::FIELDS[ $field ] ) ) {
			return;
		}

		$definition = Dicha_Skroutz_Feed_Optional_Fields::FIELDS[ $field ];
		$option     = $definition['option'];
		$config     = Dicha_Skroutz_Feed_Optional_Fields::sanitize( $field, get_option( $option, [] ) );
		$label      = Dicha_Skroutz_Feed_Optional_Fields::label( $field );
		/* translators: %s: the label of the field, e.g. Season. */
		$meta_aria  = sprintf( __( 'Meta key of the custom field for %s', 'xml-feed-for-skroutz-for-woocommerce' ), $label );
		/* translators: %s: the label of the field, e.g. Country of Origin. */
		$text_aria  = sprintf( __( 'Fixed text for %s', 'xml-feed-for-skroutz-for-woocommerce' ), $label );
		$has_text   = in_array( Dicha_Skroutz_Feed_Value_Source::TEXT, $definition['sources'], true );
		$attributes = $this->attributes();
		$selected   = Dicha_Skroutz_Feed_Value_Source::ATTRIBUTE === $config['source'] && '' !== $config['attribute']
			? Dicha_Skroutz_Feed_Value_Source::FORM_ATTRIBUTE_PREFIX . $config['attribute']
			: $config['source'];

		?>
		<div class="dicha-skroutz-optional-field">
			<!--suppress HtmlFormInputWithoutLabel -->
			<select id="<?php echo esc_attr( $option ); ?>" name="<?php echo esc_attr( $option ); ?>[source]" class="select-woo-input dicha-skroutz-optional-source">
				<option value=""<?php selected( '', $selected ); ?>><?php esc_html_e( 'Not used', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
				<optgroup label="<?php esc_attr_e( 'Product attributes', 'xml-feed-for-skroutz-for-woocommerce' ); ?>">
					<?php foreach ( $attributes as $slug => $label ) : ?>
						<option value="<?php echo esc_attr( Dicha_Skroutz_Feed_Value_Source::FORM_ATTRIBUTE_PREFIX . $slug ); ?>"<?php selected( Dicha_Skroutz_Feed_Value_Source::FORM_ATTRIBUTE_PREFIX . $slug, $selected ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
					<?php if ( Dicha_Skroutz_Feed_Value_Source::ATTRIBUTE === $config['source'] && '' !== $config['attribute'] && ! isset( $attributes[ $config['attribute'] ] ) ) : ?>
						<option value="<?php echo esc_attr( $selected ); ?>" selected="selected">
							<?php
							/* translators: %s: the slug of a product attribute that no longer exists. */
							echo esc_html( sprintf( __( '%s (not found)', 'xml-feed-for-skroutz-for-woocommerce' ), $config['attribute'] ) );
							?>
						</option>
					<?php endif; ?>
				</optgroup>
				<option value="<?php echo esc_attr( Dicha_Skroutz_Feed_Value_Source::META ); ?>"<?php selected( Dicha_Skroutz_Feed_Value_Source::META, $selected ); ?>><?php esc_html_e( 'Custom field', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
				<?php if ( $has_text ) : ?>
					<option value="<?php echo esc_attr( Dicha_Skroutz_Feed_Value_Source::TEXT ); ?>"<?php selected( Dicha_Skroutz_Feed_Value_Source::TEXT, $selected ); ?>><?php esc_html_e( 'Fixed text', 'xml-feed-for-skroutz-for-woocommerce' ); ?></option>
				<?php endif; ?>
			</select>
			<p class="dicha-skroutz-optional-meta">
				<input type="text" id="<?php echo esc_attr( $option ); ?>_meta_key" name="<?php echo esc_attr( $option ); ?>[meta_key]" value="<?php echo esc_attr( $config['meta_key'] ); ?>" maxlength="<?php echo esc_attr( (string) Dicha_Skroutz_Feed_Value_Source::MAX_KEY ); ?>" class="dicha-skroutz-optional-input" placeholder="<?php esc_attr_e( 'Enter meta key…', 'xml-feed-for-skroutz-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr( $meta_aria ); ?>" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore>
			</p>
			<?php if ( $has_text ) : ?>
				<p class="dicha-skroutz-optional-text">
					<input type="text" id="<?php echo esc_attr( $option ); ?>_text" name="<?php echo esc_attr( $option ); ?>[text]" value="<?php echo esc_attr( $config['text'] ); ?>" maxlength="<?php echo esc_attr( (string) $definition['max'] ); ?>" class="dicha-skroutz-optional-input" placeholder="<?php esc_attr_e( 'Fixed text, e.g. Greece', 'xml-feed-for-skroutz-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr( $text_aria ); ?>" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" data-1p-ignore>
					<span class="description"><?php esc_html_e( 'Written for every product when the source is Fixed text, and for the products that have no value from the attribute or the custom field otherwise.', 'xml-feed-for-skroutz-for-woocommerce' ); ?></span>
				</p>
			<?php endif; ?>
			<p class="desc">
				<?php
				printf(
					/* translators: 1: the maximum number of characters Skroutz accepts, 2: an example value. */
					esc_html__( 'Up to %1$s characters. Example: %2$s', 'xml-feed-for-skroutz-for-woocommerce' ),
					esc_html( (string) $definition['max'] ),
					esc_html( $this->example( $field ) )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * An example value of a field, from the Skroutz documentation.
	 *
	 * @param string $field The field.
	 */
	private function example( string $field ): string {

		$examples = [
			'season'            => 'SS26',
			'size_fit'          => 'regular',
			'author'            => 'J.K. Rowling',
			'country_of_origin' => 'Greece',
		];

		return $examples[ $field ] ?? '';
	}

	/**
	 * The product attributes of the shop, slug (without pa_) => label.
	 *
	 * @return array<string, string>
	 */
	private function attributes(): array {

		if ( null === $this->attributes ) {
			$this->attributes = [];
			foreach ( wc_get_attribute_taxonomies() as $taxonomy ) {
				$this->attributes[ (string) $taxonomy->attribute_name ] = (string) $taxonomy->attribute_label;
			}
		}

		return $this->attributes;
	}
}
