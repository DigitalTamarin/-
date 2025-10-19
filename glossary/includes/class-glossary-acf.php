<?php

class Glossary_ACF {
    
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
        
        add_action('acf/init', array($this, 'register_acf_fields'));
    }
    
    public function register_acf_fields() {
        if (!function_exists('acf_add_local_field_group')) {
            return;
        }

        // Поля для терминов глоссария
        acf_add_local_field_group(array(
            'key' => 'group_glossary_fields',
            'title' => 'Дополнительные поля для термина',
            'fields' => array(
                array(
                    'key' => 'field_short_definition',
                    'label' => 'Краткое определение',
                    'name' => 'short_definition',
                    'type' => 'text',
                    'instructions' => 'Краткое определение для всплывающих подсказок (максимум 100 символов)',
                    'required' => 1,
                    'maxlength' => 100,
                ),
                array(
                    'key' => 'field_writing_variants',
                    'label' => 'Варианты написания',
                    'name' => 'writing_variants',
                    'type' => 'textarea',
                    'instructions' => 'Варианты написания термина через запятую. Будут использоваться для поиска в контенте.',
                    'required' => 0,
                    'rows' => 3,
                ),
                array(
                    'key' => 'field_pronunciation',
                    'label' => 'Произношение',
                    'name' => 'pronunciation',
                    'type' => 'text',
                    'instructions' => 'Как произносится термин (например: [чэр-эн-ко-ва́-ни-е])',
                    'required' => 0,
                ),
                array(
                    'key' => 'field_related_terms',
                    'label' => 'Связанные термины',
                    'name' => 'related_terms',
                    'type' => 'relationship',
                    'instructions' => 'Выберите термины, связанные с текущим',
                    'required' => 0,
                    'post_type' => array('glossary'),
                    'return_format' => 'object',
                    'multiple' => 1,
                ),
            ),
            'location' => array(
                array(
                    array(
                        'param' => 'post_type',
                        'operator' => '==',
                        'value' => 'glossary',
                    ),
                ),
            ),
        ));

        // Поле для выбора терминов в других типах записей
        $enabled_post_types = $this->settings['enabled_post_types'];
        if (!empty($enabled_post_types)) {
            $locations = array();
            foreach ($enabled_post_types as $post_type) {
                $locations[] = array(
                    array(
                        'param' => 'post_type',
                        'operator' => '==',
                        'value' => $post_type,
                    ),
                );
            }

            acf_add_local_field_group(array(
                'key' => 'group_selected_glossary_terms',
                'title' => 'Термины глоссария',
                'fields' => array(
                    array(
                        'key' => 'field_selected_glossary_terms',
                        'label' => 'Выберите термины глоссария',
                        'name' => 'selected_glossary_terms',
                        'type' => 'relationship',
                        'instructions' => 'Выберите термины глоссария, которые должны подсвечиваться в контенте',
                        'required' => 0,
                        'post_type' => array('glossary'),
                        'return_format' => 'id',
                        'multiple' => 1,
                    ),
                ),
                'location' => $locations,
            ));
        }
    }
}