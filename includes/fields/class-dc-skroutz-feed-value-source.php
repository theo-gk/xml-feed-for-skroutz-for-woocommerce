<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where one optional feed field gets its value from: nothing, a product attribute, a custom field or a fixed text.
 *
 * A config is { source, attribute, meta_key, text }, strings only, in that order. The value is read from the
 * product it is given (for a variable product the parent), never from its variations.
 */
class Dicha_Skroutz_Feed_Value_Source {

	const NONE                  = '';
	const ATTRIBUTE             = 'attribute';
	const META                  = 'meta';
	const TEXT                  = 'text';
	const FORM_ATTRIBUTE_PREFIX = 'attribute:';
	const MAX_KEY               = 255;
	const MAX_VALUE             = 1024;

	/**
	 * The sanitized config.
	 *
	 * @var array{source: string, attribute: string, meta_key: string, text: string}
	 */
	private $config;

	/**
	 * The attribute taxonomy ('' when the source is not an attribute).
	 *
	 * @var string
	 */
	private $taxonomy = '';

	/**
	 * The key of the taxonomy in WC_Product::get_attributes().
	 *
	 * @var string
	 */
	private $attribute_key = '';

	/**
	 * Whether the taxonomy exists.
	 *
	 * @var bool
	 */
	private $taxonomy_exists = false;

	/**
	 * Sanitizes an input (the form's shape or the stored object) into a config.
	 *
	 * @param mixed    $input    The input.
	 * @param string[] $sources  The sources the field allows ('' always).
	 * @param int      $max_text Maximum characters of the text.
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string}
	 */
	public static function sanitize( $input, array $sources, int $max_text ): array {
		$config = [
			'source'    => '',
			'attribute' => '',
			'meta_key'  => '',
			'text'      => '',
		];

		if ( ! is_array( $input ) ) {
			return $config;
		}

		$values = [];
		foreach ( array_keys( $config ) as $key ) {
			$values[ $key ] = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? (string) $input[ $key ] : '';
		}

		$source = $values['source'];
		if ( 0 === strpos( $source, self::FORM_ATTRIBUTE_PREFIX ) ) {
			$values['attribute'] = substr( $source, strlen( self::FORM_ATTRIBUTE_PREFIX ) );
			$source              = self::ATTRIBUTE;
		}

		$config['source']    = in_array( $source, $sources, true ) ? $source : self::NONE;
		$config['attribute'] = mb_substr( (string) wc_clean( $values['attribute'] ), 0, self::MAX_KEY );
		$config['meta_key']  = mb_substr( (string) wc_clean( $values['meta_key'] ), 0, self::MAX_KEY );
		$config['text']      = in_array( self::TEXT, $sources, true ) ? mb_substr( sanitize_text_field( $values['text'] ), 0, $max_text ) : '';

		return $config;
	}

	/**
	 * @param array{source: string, attribute: string, meta_key: string, text: string} $config A sanitized config.
	 */
	public function __construct( array $config ) {
		$this->config = $config;

		if ( self::ATTRIBUTE === $config['source'] && '' !== $config['attribute'] ) {
			$this->taxonomy        = 0 === strpos( $config['attribute'], 'pa_' ) ? $config['attribute'] : 'pa_' . $config['attribute'];
			$this->attribute_key   = sanitize_title( $this->taxonomy );
			$this->taxonomy_exists = taxonomy_exists( $this->taxonomy );
		}
	}

	/**
	 * The source: '', 'attribute', 'meta' or 'text'.
	 */
	public function source(): string {
		return $this->config['source'];
	}

	/**
	 * The fixed text, '' when no source is chosen.
	 */
	public function text(): string {
		return self::NONE === $this->config['source'] ? '' : $this->config['text'];
	}

	/**
	 * The sanitized config.
	 *
	 * @return array{source: string, attribute: string, meta_key: string, text: string}
	 */
	public function config(): array {
		return $this->config;
	}

	/**
	 * Reads the value of the product itself (never the fixed text).
	 *
	 * @param WC_Product $product A simple product or the parent of a variable one.
	 */
	public function read( WC_Product $product ): string {
		switch ( $this->config['source'] ) {
			case self::ATTRIBUTE:
				$value = $this->read_attribute( $product );
				break;
			case self::META:
				$value = $this->read_meta( $product );
				break;
			default:
				return '';
		}

		return mb_substr( trim( $value ), 0, self::MAX_VALUE );
	}

	/**
	 * The term names of the attribute, joined with a comma.
	 *
	 * @param WC_Product $product The product.
	 */
	private function read_attribute( WC_Product $product ): string {
		if ( ! $this->taxonomy_exists ) {
			return '';
		}

		$attribute = $product->get_attributes()[ $this->attribute_key ] ?? null;
		if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->is_taxonomy() ) {
			return '';
		}

		if ( $attribute->get_variation() && $product->is_type( 'variable' ) ) {
			return '';
		}

		$names = wc_get_object_terms( $product->get_id(), $this->taxonomy, 'name' );
		if ( ! is_array( $names ) ) {
			return '';
		}

		$decoded = [];
		foreach ( $names as $name ) {
			$decoded[] = wp_specialchars_decode( (string) $name, ENT_QUOTES );
		}

		return implode( ', ', $decoded );
	}

	/**
	 * The custom field, with get_post_meta() (cached with the product, and fine for internal keys).
	 *
	 * @param WC_Product $product The product.
	 */
	private function read_meta( WC_Product $product ): string {
		if ( '' === $this->config['meta_key'] ) {
			return '';
		}

		$value = get_post_meta( $product->get_id(), $this->config['meta_key'], true );

		if ( is_scalar( $value ) ) {
			return (string) $value;
		}

		if ( ! is_array( $value ) ) {
			return '';
		}

		$items = [];
		foreach ( $value as $item ) {
			if ( null === $item ) {
				continue;
			}
			if ( ! is_scalar( $item ) ) {
				return '';
			}
			if ( '' !== (string) $item ) {
				$items[] = (string) $item;
			}
		}

		return implode( ', ', $items );
	}
}
