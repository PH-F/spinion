<?php

namespace Spinion;

use Exceptions\SpinionTaxonomyException;

abstract class Taxonomy
{
    public $id;
    public $name;
    public $plural;
    public $public;
    public $connection;

    public $capabilities;
    public $controller;
    public $slug;
    public $show_ui;
    public $hierarchical;
    public $show_in_menu;
    public $show_in_nav_menus;
    public $show_admin_column;
    public $publicly_queryable;

    final public function __construct()
    {
        if (!isset($this->id)) {
            throw new \Exception(get_class($this) . ' must have a $id');
        }

        if (!isset($this->name)) {
            throw new \Exception(get_class($this) . ' must have a $name');
        }

        if (!isset($this->plural)) {
            throw new \Exception(get_class($this) . ' must have a $plural');
        }

        if (!isset($this->public)) {
            throw new \Exception(get_class($this) . ' must have a $public');
        }

        if (!isset($this->connection)) {
            throw new \Exception(get_class($this) . ' must have a $connection');
        }

        if (method_exists($this, 'childConstruct')) {
            $this->childConstruct();
        }

        if (!taxonomy_exists($this->id)) {
            add_action('init', [$this, 'init']);
            if (isset($this->controller)) {
                add_action('template_redirect', [$this, 'controllers'], 1);
            } else {
                add_action('wp', [$this, 'fallbackTemplates']);
            }
        }
    }

    public function init()
    {
        register_taxonomy($this->id, $this->connection, $this->args());

    }

    public function controllers()
    {
        $object = get_queried_object();

        if (!$object || (isset($object->taxonomy) && $object->taxonomy != $this->id) || is_admin()) {
            return false;
        }

        if ($this->public && (isset($object->term_id) && term_exists($object->term_id)) && !is_admin()) {
            $this->taxonomyController();
        }
    }

    public function fallbackTemplates()
    {
        $object = get_queried_object();

        if (!$object || (isset($object->taxonomy) && $object->taxonomy != $this->id) || is_admin()) {
            return false;
        }

        if ($this->public && (isset($object->term_id) && term_exists($object->term_id)) && !is_admin()) {
            try {
                $path = str_replace([' ', '_', '-'], '', ucwords(str_replace(['_', '-'], ' ', $this->id)));

                $class = 'Controllers\\' . $path;

                $single = new $class();
                $single->view();
            } catch (SpinionTaxonomyException $e) {
                echo $e->getMessage();
            }

            exit;
        }
    }

    public function taxonomyController()
    {
        if (isset($this->controller)) {
            try {
                $class  = 'Controllers\\' . $this->controller;
                $single = new $class();
                $single->view();
            } catch (SpinionTaxonomyException $e) {
                echo $e->getMessage();
            }

            exit;
        }
    }

    protected function labels()
    {
        return [
            'name'              => _x($this->plural, 'taxonomy general name'),
            'singular_name'     => _x($this->name, 'taxonomy singular name'),
            'search_items'      => __('Search ' . $this->plural),
            'all_items'         => __('All ' . $this->plural),
            'parent_item'       => __('Parent ' . $this->name),
            'parent_item_colon' => __('Parent ' . $this->name),
            'edit_item'         => __('Edit ' . $this->name),
            'update_item'       => __('Update ' . $this->name),
            'add_new_item'      => __('Add New ' . $this->name),
            'new_item_name'     => __('New ' . $this->name),
            'menu_name'         => __($this->plural),
        ];
    }

    protected function args()
    {
        $args = [
            'labels' => $this->labels(),
            'public' => $this->public,
        ];

        if (isset($this->capabilities)) {
            $args['capabilities'] = $this->capabilities;
        }

        if (isset($this->show_ui)) {
            $args['show_ui'] = $this->show_ui;
        }

        if (isset($this->slug) || isset($this->with_front)) {
            $rewrite = [];

            if (isset($this->slug)) {
                $rewrite['slug'] = $this->slug;
            }

            if (isset($this->with_front)) {
                $rewrite['with_front'] = $this->with_front;
            }

            if (isset($this->hierarchical)) {
                $rewrite['hierarchical'] = $this->hierarchical;
            }

            $args['rewrite'] = $rewrite;
        }

        if (isset($this->hierarchical)) {
            $args['hierarchical'] = $this->hierarchical;
        }

        if (isset($this->show_in_menu)) {
            $args['show_in_menu'] = $this->show_in_menu;
        }

        if (isset($this->show_in_nav_menus)) {
            $args['show_in_nav_menus'] = $this->show_in_nav_menus;
        }

        if (isset($this->publicly_queryable)) {
            $args['publicly_queryable'] = $this->publicly_queryable;
        }

        if (isset($this->show_admin_column)) {
            $args['show_admin_column'] = $this->show_admin_column;
        }

        return $args;
    }
}
