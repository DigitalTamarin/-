<?php

class Glossary_Data {
    
    private static $instance = null;
    private $settings;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->settings = Glossary_Settings::get_instance()->get_settings();
    }
    
    public function get_all_glossary_terms() {
        $terms = get_posts(array(
            'post_type' => 'glossary',
            'posts_per_page' => -1,
            'post_status' => 'publish',
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        $result = array();
        foreach ($terms as $term) {
            $definition = $this->get_term_definition($term->ID);
            $writing_variants = $this->get_writing_variants($term->ID);
            
            if ($definition) {
                $result[] = array(
                    'id' => $term->ID,
                    'title' => $term->post_title,
                    'definition' => $definition,
                    'writing_variants' => $writing_variants,
                    'permalink' => get_permalink($term->ID)
                );
            }
        }
        
        return $result;
    }
    
    public function get_selected_glossary_terms($post_id = null) {
        if (!$post_id) {
            $post_id = get_the_ID();
        }
        
        $selected_term_ids = get_field('selected_glossary_terms', $post_id);
        
        if (empty($selected_term_ids)) {
            return array();
        }
        
        if (is_array($selected_term_ids)) {
            $terms = array();
            foreach ($selected_term_ids as $term_id) {
                $term_data = $this->get_term_data($term_id);
                if ($term_data) {
                    $terms[] = $term_data;
                }
            }
            return $terms;
        }
        
        return array();
    }
    
    private function get_term_data($term_id) {
        $term = get_post($term_id);
        
        if (!$term || $term->post_status !== 'publish') {
            return null;
        }
        
        $definition = $this->get_term_definition($term_id);
        $writing_variants = $this->get_writing_variants($term_id);
        
        if ($definition) {
            return array(
                'id' => $term_id,
                'title' => $term->post_title,
                'definition' => $definition,
                'writing_variants' => $writing_variants,
                'permalink' => get_permalink($term_id)
            );
        }
        
        return null;
    }
    
    private function get_term_definition($term_id) {
        if (function_exists('get_field')) {
            $definition = get_field('short_definition', $term_id);
            if ($definition) {
                return wp_strip_all_tags($definition);
            }
        }
        
        $post = get_post($term_id);
        if ($post && !empty($post->post_excerpt)) {
            return wp_strip_all_tags($post->post_excerpt);
        }
        
        if ($post && !empty($post->post_content)) {
            return wp_trim_words(wp_strip_all_tags($post->post_content), 20, '...');
        }
        
        return '';
    }
    
    private function get_writing_variants($term_id) {
        if (function_exists('get_field')) {
            $variants = get_field('writing_variants', $term_id);
            if ($variants) {
                return array_map('trim', explode(',', $variants));
            }
        }
        
        return array();
    }
    
    public function check_data_availability() {
        $result = array(
            'post_type_exists' => post_type_exists('glossary'),
            'has_terms' => false,
            'terms_with_definitions' => 0,
            'total_terms' => 0
        );
        
        if ($result['post_type_exists']) {
            $terms = $this->get_all_glossary_terms();
            $result['total_terms'] = count($terms);
            $result['terms_with_definitions'] = count(array_filter($terms, function($term) {
                return !empty($term['definition']);
            }));
            $result['has_terms'] = $result['total_terms'] > 0;
        }
        
        return $result;
    }
}