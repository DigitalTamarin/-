<?php

class Glossary_Tools {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_tools_page'));
        add_action('admin_post_glossary_tool_action', array($this, 'handle_tool_action'));
    }
    
    public function add_tools_page() {
        add_management_page(
            'Glossary Tools',
            'Glossary Tools',
            'manage_options',
            'glossary-tools',
            array($this, 'render_tools_page')
        );
    }
    
    public function render_tools_page() {
        $data_availability = Glossary_Data::get_instance()->check_data_availability();
        ?>
        <div class="wrap">
            <h1>Инструменты глоссария</h1>
            
            <?php if (isset($_GET['tool_message'])): ?>
                <div class="notice notice-<?php echo esc_attr($_GET['tool_status'] ?? 'info'); ?> is-dismissible">
                    <p><?php echo esc_html(urldecode($_GET['tool_message'])); ?></p>
                </div>
            <?php endif; ?>
            
            <div class="glossary-tools-container">
                <div class="glossary-tools-main">
                    <div class="glossary-tool-card">
                        <h3>Статистика данных</h3>
                        <div class="tool-stats">
                            <table class="widefat">
                                <thead>
                                    <tr>
                                        <th>Показатель</th>
                                        <th>Значение</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Тип записи "glossary" доступен</td>
                                        <td><?php echo $data_availability['post_type_exists'] ? '✅ Да' : '❌ Нет'; ?></td>
                                    </tr>
                                    <tr>
                                        <td>Всего терминов</td>
                                        <td><strong><?php echo esc_html($data_availability['total_terms']); ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td>Терминов с определениями</td>
                                        <td><strong><?php echo esc_html($data_availability['terms_with_definitions']); ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td>Категорий глоссария</td>
                                        <td><strong><?php echo wp_count_terms(['taxonomy' => 'glossary_category', 'hide_empty' => false]); ?></strong></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <div class="glossary-tool-card">
                        <h3>Опасные операции</h3>
                        <div class="tool-actions">
                            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>" 
                                  onsubmit="return confirm('Внимание! Это удалит ВСЕ термины глоссария. Действие необратимо. Продолжить?');">
                                <?php wp_nonce_field('glossary_tool_clear_data', 'glossary_tool_nonce'); ?>
                                <input type="hidden" name="action" value="glossary_tool_action">
                                <input type="hidden" name="tool" value="clear_glossary_data">
                                
                                <p><strong>Удалить все данные глоссария</strong></p>
                                <p class="description">Удалит все термины, категории и связи. Используйте с осторожностью!</p>
                                
                                <p>
                                    <label>
                                        <input type="checkbox" name="confirm_delete" value="1" required>
                                        Я понимаю, что это действие необратимо
                                    </label>
                                </p>
                                
                                <p>
                                    <button type="submit" class="button button-danger" 
                                            style="background: #dc3232; color: white; border-color: #dc3232;">
                                        🗑️ Удалить все данные глоссария
                                    </button>
                                </p>
                            </form>
                            
                            <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                                <?php wp_nonce_field('glossary_tool_reset_settings', 'glossary_tool_nonce'); ?>
                                <input type="hidden" name="action" value="glossary_tool_action">
                                <input type="hidden" name="tool" value="reset_settings">
                                
                                <p><strong>Сбросить настройки плагина</strong></p>
                                <p class="description">Вернет настройки к значениям по умолчанию. Не затрагивает термины и категории.</p>
                                
                                <p>
                                    <button type="submit" class="button button-secondary">
                                        🔄 Сбросить настройки
                                    </button>
                                </p>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="glossary-tools-sidebar">
                    <div class="glossary-info-box">
                        <h3>Быстрые ссылки</h3>
                        <ul>
                            <li><a href="<?php echo admin_url('edit.php?post_type=glossary'); ?>">📚 Управление терминами</a></li>
                            <li><a href="<?php echo admin_url('edit-tags.php?taxonomy=glossary_category&post_type=glossary'); ?>">📁 Категории глоссария</a></li>
                            <li><a href="<?php echo admin_url('options-general.php?page=glossary-tooltips-settings'); ?>">⚙️ Настройки плагина</a></li>
                            <li><a href="<?php echo home_url('/glossary/'); ?>" target="_blank">🌐 Страница глоссария</a></li>
                        </ul>
                    </div>
                    
                    <div class="glossary-help-box">
                        <h3>Справка</h3>
                        <p><strong>Резервное копирование:</strong> Перед удалением данных рекомендуется сделать резервную копию базы данных.</p>
                        <p><strong>Удаление плагина:</strong> Для полного удаления данных при удалении плагина включите соответствующую опцию в настройках.</p>
                    </div>
                </div>
            </div>
        </div>
        
        <style>
        .glossary-tools-container {
            display: flex;
            gap: 20px;
            margin-top: 20px;
        }
        .glossary-tools-main {
            flex: 2;
        }
        .glossary-tools-sidebar {
            flex: 1;
        }
        .glossary-tool-card {
            background: #fff;
            padding: 20px;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .glossary-info-box,
        .glossary-help-box {
            background: #fff;
            padding: 20px;
            border: 1px solid #ccd0d4;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .tool-actions form {
            padding: 15px;
            border: 1px solid #e5e5e5;
            border-radius: 4px;
            margin-bottom: 15px;
            background: #f9f9f9;
        }
        .button-danger:hover {
            background: #a00 !important;
            border-color: #a00 !important;
        }
        </style>
        <?php
    }
    
    public function handle_tool_action() {
        // Проверяем права и nonce
        if (!current_user_can('manage_options')) {
            wp_die('Недостаточно прав');
        }
        
        if (!wp_verify_nonce($_POST['glossary_tool_nonce'] ?? '', 'glossary_tool_' . ($_POST['tool'] ?? ''))) {
            wp_die('Ошибка безопасности');
        }
        
        $tool = $_POST['tool'] ?? '';
        $message = '';
        $status = 'info';
        
        switch ($tool) {
            case 'clear_glossary_data':
                if (isset($_POST['confirm_delete'])) {
                    $message = $this->delete_all_data();
                    $status = 'success';
                } else {
                    $message = 'Подтверждение не получено';
                    $status = 'error';
                }
                break;
                
            case 'reset_settings':
                $message = $this->reset_settings();
                $status = 'success';
                break;
                
            default:
                $message = 'Неизвестная операция';
                $status = 'error';
        }
        
        // Редирект с сообщением
        wp_redirect(add_query_arg([
            'page' => 'glossary-tools',
            'tool_message' => urlencode($message),
            'tool_status' => $status
        ], admin_url('tools.php')));
        exit;
    }
    
    private function delete_all_data() {
        global $wpdb;
        
        // Удаляем все записи глоссария
        $posts = get_posts([
            'post_type' => 'glossary',
            'numberposts' => -1,
            'post_status' => 'any'
        ]);
        
        $deleted_posts = 0;
        foreach ($posts as $post) {
            if (wp_delete_post($post->ID, true)) {
                $deleted_posts++;
            }
        }
        
        // Удаляем термины таксономии
        $terms = get_terms([
            'taxonomy' => 'glossary_category',
            'hide_empty' => false
        ]);
        
        $deleted_terms = 0;
        foreach ($terms as $term) {
            if (wp_delete_term($term->term_id, 'glossary_category')) {
                $deleted_terms++;
            }
        }
        
        // Удаляем ACF поля, созданные плагином
        $acf_groups = $wpdb->get_col("
            SELECT ID FROM {$wpdb->posts} 
            WHERE post_type = 'acf-field-group' 
            AND (post_title LIKE '%глоссар%' OR post_title LIKE '%glossary%')
        ");
        
        $deleted_groups = 0;
        foreach ($acf_groups as $group_id) {
            if (wp_delete_post($group_id, true)) {
                $deleted_groups++;
            }
        }
        
        return sprintf(
            'Удалено: %d терминов, %d категорий, %d групп ACF полей',
            $deleted_posts,
            $deleted_terms,
            $deleted_groups
        );
    }
    
    private function reset_settings() {
        $default_settings = array(
            'max_occurrences' => '',
            'tooltips_enabled' => true,
            'enabled_post_types' => array('post', 'page'),
            'acf_fields_to_process' => 'main_text,description',
            'delete_all_data' => 'no'
        );
        
        update_option('glossary_tooltips_settings', $default_settings);
        
        return 'Настройки плагина сброшены к значениям по умолчанию';
    }
}