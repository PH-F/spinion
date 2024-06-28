<?php

namespace Spinion;

use Timber\Timber;

abstract class Controller {
	public $context;
	public $params;

	public function __construct( $params = [] ) {
		// Initialize Context
		$this->context = Timber::context();

		if ( ! empty( $params ) ) {
			$this->params = $params;
		}
	}

	public function addContext( $key, $value ) {
		$this->context[ $key ] = $value;
	}

	public function render( $templateName ) {
		$template = 'views/' . $templateName . '.twig';

		Timber::render( $template, $this->context );
	}

	public function getPost( $arg = null ) {
		if ( is_null( $arg ) ) {
			return Timber::get_post();
		}

		if ( is_array( $arg ) ) {
			return Timber::get_post( $arg );
		}

		return Timber::get_post( $arg );
	}

	public function getPosts( $args ) {
		return Timber::get_posts( $args );
	}

	public function getMenu( $id ) {
		return Timber::get_menu( $id );
	}
}
