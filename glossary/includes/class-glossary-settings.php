<?php

class Glossary_Settings {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_notices', array($this, 'show_data_management_notice'));
    }
    
    public function add_settings_page() {
        add_options_page(
            'Настройки Glossary Tooltips',
            'Glossary Tooltips',
            'manage_options',
            'glossary-tooltips-settings',
            array($this, 'render_settings_page')
        );
    }
    
    public function register_settings() {
        register_setting('glossary_tooltips_settings', 'glossary_tooltips_settings', array($this, 'sanitize_settings'));
        
        add_settings_section(
            'glossary_display_settings',
            'Настройки отображения',
            array($this, 'render_display_section'),
            'glossary-tooltips-settings'
        );
        
        add_settings_section(
            'glossary_data_management',
            'Управление данными',
            array($this, 'render_data_management_section'),
            'glossary-tooltips-settings'
        );
        
        // Поля для отображения
        add_settings_field(
            'tooltips_enabled',
            'Включить тултипы',
            array($this, 'render_tooltips_enabled_field'),
            'glossary-tooltips-settings',
            'glossary_display_settings'
        );
        
        add_settings_field(
            'max_occurrences',
            'Макс. вхождений на страницу',
            array($this, 'render_max_occurrences_field'),
            'glossary-tooltips-settings',
            'glossary_display_settings'
        );
        
        add_settings_field(
            'enabled_post_types',
            'Где показывать тултипы',
            array($this, 'render_post_types_field'),
            'glossary-tooltips-settings',
            'glossary_display_settings'
        );
        
        add_settings_field(
            'acf_fields_to_process',
            'ACF поля для обработки',
            array($this, 'render_acf_fields_field'),
            'glossary-tooltips-settings',
            'glossary_display_settings'
        );
        
        // Поля для управления данными
        add_settings_field(
            'delete_all_data',
            'Удаление данных',
            array($this, 'render_data_cleanup_field'),
            'glossary-tooltips-settings',
            'glossary_data_management'
        );
    }
    
    /**
     * Санитизация настроек
     */
    public function sanitize_settings($input) {
        $output = array();
        
        // Чекбоксы - если не отмечены, устанавливаем false
        $output['tooltips_enabled'] = isset($input['tooltips_enabled']) && $input['tooltips_enabled'] == '1' ? true : false;
        $output['delete_all_data'] = isset($input['delete_all_data']) && $input['delete_all_data'] == 'yes' ? 'yes' : 'no';
        
        // Числовые поля
        $output['max_occurrences'] = isset($input['max_occurrences']) && !empty($input['max_occurrences']) 
            ? absint($input['max_occurrences']) 
            : '';
        
        // Текстовые поля
        $output['acf_fields_to_process'] = isset($input['acf_fields_to_process']) 
            ? sanitize_text_field($input['acf_fields_to_process']) 
            : 'main_text,description';
        
        // Массивы
        $output['enabled_post_types'] = isset($input['enabled_post_types']) && is_array($input['enabled_post_types'])
            ? array_map('sanitize_text_field', $input['enabled_post_types'])
            : array('post', 'page');
        
        return $output;
    }
    
    public function render_settings_page() {
        $data_availability = Glossary_Data::get_instance()->check_data_availability();
        $settings = $this->get_settings();
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <?php if (isset($_GET['settings-updated'])): ?>
                <div class="notice notice-success is-dismissible">
                    <p><strong>Настройки сохранены!</strong></p>
                </div>
            <?php endif; ?>
            
            <div class="glossary-settings-container">
                <div class="glossary-settings-main">
                    <form action="options.php" method="post">
                        <?php
                        settings_fields('glossary_tooltips_settings');
                        do_settings_sections('glossary-tooltips-settings');
                        submit_button('Сохранить настройки');
                        ?>
                    </form>
                </div>
                
                <div class="glossary-settings-sidebar">
                    <div class="glossary-info-box">
                        <h3>Статус данных</h3>
                        
                        <?php if (!$data_availability['post_type_exists']): ?>
                            <div class="notice notice-error">
                                <p><strong>Ошибка:</strong> Тип записи "glossary" не найден.</p>
                            </div>
                        <?php elseif (!$data_availability['has_terms']): ?>
                            <div class="notice notice-warning">
                                <p><strong>Внимание:</strong> В глоссарии нет терминов.</p>
                                <p><a href="<?php echo admin_url('post-new.php?post_type=glossary'); ?>">Добавить первый термин</a></p>
                            </div>
                        <?php else: ?>
                            <div class="notice notice-success">
                                <p><strong>✓ Данные доступны</strong></p>
                                <p>Терминов: <?php echo esc_html($data_availability['total_terms']); ?></p>
                                <p>С определениями: <?php echo esc_html($data_availability['terms_with_definitions']); ?></p>
                            </div>
                        <?php endif; ?>
                        
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ccd0d4;">
                            <p><strong>Инструменты:</strong></p>
                            <p><a href="<?php echo admin_url('tools.php?page=glossary-tools'); ?>" class="button">
                                📊 Инструменты глоссария
                            </a></p>
                        </div>
                    </div>
                    
                    <div class="glossary-help-box">
                        <h3>Как использовать</h3>
                        <ol>
                            <li>Добавьте термины в разделе "Глоссарий"</li>
                            <li>Заполните краткое определение и варианты написания</li>
                            <li>В нужных записях выберите термины в поле "Термины глоссария"</li>
                            <li>Настройте отображение тултипов</li>
                        </ol>
                        
                        <h4>Шорткоды:</h4>
                        <ul>
                            <li><code>[glossary_list]</code> - список всех терминов</li>
                            <li><code>[glossary_term term="название"]</code> - карточка термина</li>
                        </ul>
                        
                        <h4>Текущий статус тултипов:</h4>
                        <p>
                            <?php if ($settings['tooltips_enabled']): ?>
                                <span style="color: #46b450; font-weight: bold;">✅ Включены</span>
                            <?php else: ?>
                                <span style="color: #dc3232; font-weight: bold;">❌ Выключены</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <style>
        .glossary-settings-container {
            display: flex;
            gap: 20px;
            margin-top: 20px;
        }
        .glossary-settings-main {
            flex: 2;
        }
        .glossary-settings-sidebar {
            flex: 1;
        }
        .glossary-info-box,
        .glossary-help-box {
            background: #fff;
            padding: 20px;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .post-type-checklist {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #ccd0d4;
            padding: 10px;
            background: #f9f9f9;
        }
        .data-management-warning {
            background: #fff8e5;
            border-left: 4px solid #ffb900;
            padding: 12px;
            margin: 15px 0;
        }
        </style>
        <?php
    }
    
    public function render_display_section() {
        echo '<p>Настройте где и как показывать тултипы с терминами глоссария</p>';
    }
    
    public function render_data_management_section() {
        echo '<p>Управление данными глоссария и настройки удаления</p>';
    }
    
    public function render_tooltips_enabled_field() {
        $settings = $this->get_settings();
        $enabled = $settings['tooltips_enabled'];
        ?>
        <label>
            <input type="checkbox" name="glossary_tooltips_settings[tooltips_enabled]" value="1" <?php checked($enabled, true); ?> />
            Включить всплывающие подсказки
        </label>
        <p class="description">
            <?php if ($enabled): ?>
                <span style="color: #46b450;">Тултипы активны и показываются на страницах</span>
            <?php else: ?>
                <span style="color: #dc3232;">Тултипы отключены и не показываются</span>
            <?php endif; ?>
        </p>
        <?php
    }
    
    public function render_max_occurrences_field() {
        $settings = $this->get_settings();
        $current_value = $settings['max_occurrences'];
        ?>
        <input type="number" name="glossary_tooltips_settings[max_occurrences]" 
               value="<?php echo esc_attr($current_value); ?>" 
               class="small-text" min="1" />
        <p class="description">
            Максимальное количество вхождений каждого термина на страницу. Оставьте пустым для безграничного количества.
        </p>
        <?php
    }
    
    public function render_post_types_field() {
        $settings = $this->get_settings();
        $enabled_types = $settings['enabled_post_types'];
        
        $post_types = get_post_types(array('public' => true), 'objects');
        ?>
        <div class="post-type-checklist">
            <?php foreach ($post_types as $post_type): ?>
                <?php if ($post_type->name !== 'attachment' && $post_type->name !== 'glossary'): ?>
                <label style="display: block; margin-bottom: 8px;">
                    <input type="checkbox" name="glossary_tooltips_settings[enabled_post_types][]" 
                           value="<?php echo esc_attr($post_type->name); ?>" 
                           <?php checked(in_array($post_type->name, $enabled_types)); ?> />
                    <?php echo esc_html($post_type->labels->singular_name); ?> (<?php echo esc_html($post_type->name); ?>)
                </label>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <p class="description">Выберите типы записей, где должны отображаться тултипы.</p>
        <?php
    }
    
    public function render_acf_fields_field() {
        $settings = $this->get_settings();
        $fields = $settings['acf_fields_to_process'];
        ?>
        <input type="text" name="glossary_tooltips_settings[acf_fields_to_process]" 
               value="<?php echo esc_attr($fields); ?>" 
               class="regular-text" />
        <p class="description">
            Названия ACF полей через запятую, которые нужно обрабатывать на расстановку тултипов.<br>
            Пример: <code>main_text, description, blocks.wysiwyg_content</code>
        </p>
        <?php
    }
    
    public function render_data_cleanup_field() {
        $settings = $this->get_settings();
        $current_value = $settings['delete_all_data'];
        ?>
        <div class="data-management-warning">
            <label>
                <input type="checkbox" name="glossary_tooltips_settings[delete_all_data]" 
                       value="yes" <?php checked($current_value, 'yes'); ?> />
                <strong>Удалять все данные при удалении плагина</strong>
            </label>
            <p class="description" style="margin-top: 8px;">
                <strong>Внимание:</strong> При удалении плагина будут безвозвратно удалены:<br>
                • Все термины глоссария<br>
                • Категории глоссария<br>
                • ACF поля, созданные плагином<br>
                • Все настройки плагина<br>
                Эта операция необратима!
            </p>
        </div>
        <?php
    }
    
    public function show_data_management_notice() {
        $screen = get_current_screen();
        if ($screen && $screen->id === 'settings_page_glossary-tooltips-settings') {
            $settings = $this->get_settings();
            if ($settings['delete_all_data'] === 'yes') {
                echo '<div class="notice notice-warning">';
                echo '<p><strong>Внимание:</strong> Включено удаление всех данных при удалении плагина. ';
                echo 'Все данные глоссария будут безвозвратно удалены.</p>';
                echo '</div>';
            }
        }
    }
    
    public function get_settings() {
        $defaults = array(
            'max_occurrences' => '',
            'tooltips_enabled' => true,
            'enabled_post_types' => array('post', 'page'),
            'acf_fields_to_process' => 'main_text,description',
            'delete_all_data' => 'no'
        );
        
        $settings = get_option('glossary_tooltips_settings', array());
        
        return wp_parse_args($settings, $defaults);
    }
}