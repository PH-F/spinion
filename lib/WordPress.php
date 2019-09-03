<?php

namespace Spinion;

use Controllers\Home;
use Controllers\Single;
use Controllers\Archive;
use Controllers\Page;
use Controllers\NotFound;
use Controllers\Post;
use Controllers\Search;

class WordPress {
	public $controller_templates = [
		'404'     => true,
		'page'    => true,
		'single'  => true,
		'archive' => true,
		'home'    => true,
		'posts'   => true,
		'search'  => true,
	];

	public function fallbackTemplates() {
		add_action( 'wp', [ $this, 'customTemplates' ], 99 );
		add_action( 'template_redirect', [ $this, 'customRedirects' ] );
	}

	public function customTemplates() {
		if ( $this->controller_templates['single'] ) {
			add_filter( 'single_template', [ $this, 'overridePostTemplates' ] );
		}
		if ( $this->controller_templates['archive'] ) {
			add_filter( 'archive_template', [ $this, 'overrideArchiveTemplates' ] );
		}
		if ( $this->controller_templates['page'] ) {
			add_filter( 'page_template', [ $this, 'overridePageTemplates' ] );
		}
		if ( $this->controller_templates['search'] && is_search() ) {
			add_filter( 'template_include', [ $this, 'overrideSearchTemplates' ] );
		}
		if ( $this->controller_templates['posts'] && is_home() ) {
			add_filter( 'template_include', [ $this, 'overridePostsTemplates' ] );
		}
	}

	public function overridePostsTemplates() {
		( new Post() )->index();
		exit;
	}

	public function overrideSearchTemplates() {
		( new Search() )->index();
		exit;
	}

	public function overridePostTemplates( $template ) {
		if ( $template === '' || basename( $template ) == 'single.php' ) {
			( new Post() )->single();
			exit;
		}

		return $template;
	}

	public function overrideArchiveTemplates( $template ) {
		if ( $template === '' || basename( $template ) == 'archive.php' ) {
			( new Post() )->archive();
			exit;
		}

		return $template;
	}

	public function overridePageTemplates( $template ) {
        try {
            if ( $template === '' || basename( $template ) == 'page.php' ) {
                (new Page())->view();

                exit;
            }

            if ( strpos( $template, '/controllers/' ) !== false ) {
                $classname = basename( $template, '.php' );
                $class     = 'Controllers\\' . $classname;

                $page = new $class();
                $page->view();
                exit;
            }
        } catch (\Exception $exception) {

            /**
             * @todo what kind of error reporting?
             */
        }

		return $template;
	}

	private function _current_url() {
		if ( isset( $_SERVER['REQUEST_URI'] ) ) {
			$protocol = ( ( ! empty( $_SERVER['HTTPS'] ) && $_SERVER['HTTPS'] != 'off' ) || $_SERVER['SERVER_PORT'] == 443 ) ? "https://" : "http://";

			return rtrim( $protocol . $_SERVER['HTTP_HOST'] . strtok( $_SERVER['REQUEST_URI'], '?' ), '/' );
		}
	}

	private function _home_url() {
		if ( home_url() != $this->_current_url() ) {
			if ( class_exists( 'Polylang' ) ) {
				return rtrim( pll_home_url(), '/' );
			} else {
				return rtrim( home_url(), '/' );
			}
		} else {
			return rtrim( home_url(), '/' );
		}
	}

	public function customRedirects() {
		if ( $this->controller_templates['404'] && is_404() ) {
			( new NotFound() )->view();
			exit;
		}

		if ( $this->controller_templates['home'] && is_front_page() && $this->_home_url() == $this->_current_url() ) {
			( new Home() )->view();
			exit;
		} else if ( is_front_page() ) {
			global $wp_query;
			$wp_query->set_404();

			( new NotFound() )->view();
			exit;
		}
	}

	public function removeJunk() {
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rel_canonical' );
		remove_action( 'wp_head', 'feed_links_extra', 3 );
		remove_action( 'wp_head', 'feed_links', 2 );
		remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );
		remove_action( 'wp_head', 'index_rel_link' );
		remove_action( 'wp_head', 'rest_output_link_wp_head' );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );

		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );

		// emojis
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );

		add_filter( 'emoji_svg_url', '__return_false' );

		remove_action( 'template_redirect', 'redirect_canonical' );

		//Remove Admin Bar Offset
		show_admin_bar( false );
	}
}