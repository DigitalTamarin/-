<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Проверяем, нужно ли удалять данные
$settings = get_option('glossary_tooltips_settings');
$delete_data = isset($settings['delete_all_data']) && $settings['delete_all_data'] === 'yes';

if ($delete_data) {
    global $wpdb;
    
    // 1. Удаляем все записи глоссария
    $posts = $wpdb->get_col("
        SELECT ID FROM {$wpdb->posts} 
        WHERE post_type = 'glossary'
    ");
    
    foreach ($posts as $post_id) {
        wp_delete_post($post_id, true);
    }
    
    // 2. Удаляем термины таксономии
    $terms = $wpdb->get_col("
        SELECT t.term_id FROM {$wpdb->terms} t
        INNER JOIN {$wpdb->term_taxonomy} tt ON t.term_id = tt.term_id
        WHERE tt.taxonomy = 'glossary_category'
    ");
    
    foreach ($terms as $term_id) {
        wp_delete_term($term_id, 'glossary_category');
    }
    
    // 3. Удаляем ACF поля, созданные плагином
    $acf_groups = $wpdb->get_col("
        SELECT ID FROM {$wpdb->posts} 
        WHERE post_type = 'acf-field-group' 
        AND (post_title LIKE '%глоссар%' OR post_title LIKE '%glossary%' 
             OR post_content LIKE '%glossary%' OR post_excerpt LIKE '%glossary%')
    ");
    
    foreach ($acf_groups as $group_id) {
        wp_delete_post($group_id, true);
    }
    
    // 4. Удаляем пользовательские мета-поля
    $wpdb->query("
        DELETE FROM {$wpdb->postmeta} 
        WHERE meta_key LIKE '%glossary%' 
        OR meta_key LIKE '%_glossary%'
    ");
}

// 5. Всегда удаляем настройки плагина
delete_option('glossary_tooltips_settings');

// 6. Удаляем временные данные
delete_transient('glossary_tooltips_activated');
delete_transient('glossary_tooltips_deactivated');

// 7. Сбрасываем rewrite rules
flush_rewrite_rules();

// Логируем удаление (для отладки)
if (defined('WP_DEBUG') && WP_DEBUG) {
    error_log('Glossary Tooltips plugin uninstalled. Data deleted: ' . ($delete_data ? 'yes' : 'no'));
}