<?php

class Glossary_Frontend {
    
    private static $instance = null;
    private $settings;
    private $selected_terms = array();
    private $term_occurrences = array();
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->settings = Glossary_Settings::get_instance()->get_settings();
        
        add_action('wp', array($this, 'init_frontend'));
    }
    
    public function init_frontend() {
        if (!$this->should_load_tooltips()) {
            return;
        }
        
        $this->selected_terms = Glossary_Data::get_instance()->get_selected_glossary_terms();
        
        if (empty($this->selected_terms)) {
            return;
        }
        
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_filter('the_content', array($this, 'process_content'), 20);
        
        // Обработка ACF полей
        $acf_fields = $this->get_acf_fields_to_process();
        if (!empty($acf_fields)) {
            foreach ($acf_fields as $field_name) {
                add_filter('acf/format_value/name=' . $field_name, array($this, 'process_acf_content'), 20, 3);
            }
        }
    }
    
    private function should_load_tooltips() {
        $settings = $this->settings;
        
        // Проверяем включены ли тултипы
        if (!$settings['tooltips_enabled']) {
            return false;
        }
        
        // Проверяем тип записи
        $current_post_type = get_post_type();
        if (!$current_post_type || !in_array($current_post_type, $settings['enabled_post_types'])) {
            return false;
        }
        
        return true;
    }
    
    public function enqueue_scripts() {
        wp_enqueue_style(
            'glossary-tooltips-css',
            GLOSSARY_TOOLTIPS_PLUGIN_URL . 'assets/tooltips.css',
            array(),
            GLOSSARY_TOOLTIPS_VERSION
        );
        
        wp_enqueue_script(
            'glossary-tooltips-js',
            GLOSSARY_TOOLTIPS_PLUGIN_URL . 'assets/tooltips.js',
            array(),
            GLOSSARY_TOOLTIPS_VERSION,
            true
        );
    }
    
    public function process_content($content) {
        if (empty($content) || empty($this->selected_terms)) {
            return $content;
        }
        
        // Сбрасываем счетчик вхождений для нового контента
        $this->term_occurrences = array();
        
        $sorted_terms = $this->selected_terms;
        usort($sorted_terms, function($a, $b) {
            return strlen($b['title']) - strlen($a['title']);
        });
        
        foreach ($sorted_terms as $term) {
            $content = $this->replace_term_in_content($content, $term);
        }
        
        return $content;
    }
    
    public function process_acf_content($value, $post_id, $field) {
        if (is_string($value) && !empty($value) && !empty($this->selected_terms)) {
            return $this->process_content($value);
        }
        
        return $value;
    }
    
    private function replace_term_in_content($content, $term) {
        $search_terms = array_merge([$term['title']], $term['writing_variants']);
        
        foreach ($search_terms as $search_term) {
            if (empty($search_term)) continue;
            
            // Проверяем лимит вхождений
            if (!$this->can_add_more_occurrences($term['id'])) {
                continue;
            }
            
            $pattern = '/\b' . preg_quote($search_term, '/') . '\b/iu';
            $content = preg_replace_callback($pattern, function($matches) use ($term) {
                return $this->generate_tooltip_html($matches[0], $term);
            }, $content);
        }
        
        return $content;
    }
    
    private function can_add_more_occurrences($term_id) {
        $max_occurrences = $this->settings['max_occurrences'];
        
        if (empty($max_occurrences)) {
            return true;
        }
        
        if (!isset($this->term_occurrences[$term_id])) {
            $this->term_occurrences[$term_id] = 0;
        }
        
        if ($this->term_occurrences[$term_id] < $max_occurrences) {
            $this->term_occurrences[$term_id]++;
            return true;
        }
        
        return false;
    }
    
    private function generate_tooltip_html($text, $term) {
        $definition = esc_attr(wp_strip_all_tags($term['definition']));
        $permalink = esc_url($term['permalink']);
        
        return sprintf(
            '<span class="glossary-tooltip" data-term-id="%d">%s<span class="glossary-tooltip-content">%s%s</span></span>',
            $term['id'],
            $text,
            $definition,
            $permalink ? '<a href="' . $permalink . '" class="glossary-tooltip-link" target="_blank">Подробнее →</a>' : ''
        );
    }
    
    private function get_acf_fields_to_process() {
        $fields_string = $this->settings['acf_fields_to_process'];
        if (empty($fields_string)) {
            return array();
        }
        
        return array_map('trim', explode(',', $fields_string));
    }
}