<?php
/**
 * Plugin Name: Глоссарий
 * Description: Плагин для создания глоссария терминов с всплывающими подсказками
 * Version: 2.0.1
 * Author: DenisTamarin
 */

if (!defined('ABSPATH')) {
    exit;
}

// Константы плагина
define('GLOSSARY_TOOLTIPS_VERSION', '2.0.0');
define('GLOSSARY_TOOLTIPS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('GLOSSARY_TOOLTIPS_PLUGIN_PATH', plugin_dir_path(__FILE__));

class Glossary_Tooltips_Plugin {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->check_plugin_structure();
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    private function check_plugin_structure() {
        $required_folders = array(
            GLOSSARY_TOOLTIPS_PLUGIN_PATH . 'includes',
            GLOSSARY_TOOLTIPS_PLUGIN_PATH . 'assets'
        );
        
        foreach ($required_folders as $folder) {
            if (!file_exists($folder)) {
                wp_mkdir_p($folder);
            }
        }
        
        // Создаем файлы CSS и JS если их нет
        $css_file = GLOSSARY_TOOLTIPS_PLUGIN_PATH . 'assets/tooltips.css';
        if (!file_exists($css_file)) {
            file_put_contents($css_file, $this->get_default_css());
        }
        
        $js_file = GLOSSARY_TOOLTIPS_PLUGIN_PATH . 'assets/tooltips.js';
        if (!file_exists($js_file)) {
            file_put_contents($js_file, $this->get_default_js());
        }
    }
    
    private function get_default_css() {
        return '.glossary-tooltip {
    border-bottom: 1px dashed #3b82f6;
    cursor: help;
    position: relative;
    transition: all 0.2s ease;
}

.glossary-tooltip:hover {
    background-color: #f0f9ff;
    border-bottom-color: #1d4ed8;
}

.glossary-tooltip-content {
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    background: #1f2937;
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 14px;
    line-height: 1.4;
    white-space: nowrap;
    z-index: 10000;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.glossary-tooltip-content::after {
    content: "";
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    border: 5px solid transparent;
    border-top-color: #1f2937;
}

.glossary-tooltip.active .glossary-tooltip-content {
    opacity: 1;
    visibility: visible;
    bottom: calc(100% + 10px);
}

.glossary-tooltip-link {
    color: #60a5fa;
    text-decoration: underline;
    margin-top: 4px;
    display: block;
    font-size: 12px;
}

.glossary-tooltip-link:hover {
    color: #93c5fd;
}

/* Стили для списка терминов */
.glossary-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
    margin: 30px 0;
}

.glossary-term-card {
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 20px;
    background: white;
    transition: all 0.3s ease;
}

.glossary-term-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

.glossary-term-title {
    margin: 0 0 10px 0;
    color: #1f2937;
}

.glossary-term-title a {
    text-decoration: none;
    color: inherit;
}

.glossary-term-pronunciation {
    font-style: italic;
    color: #6b7280;
    margin-bottom: 10px;
}

.glossary-term-meta {
    display: flex;
    gap: 8px;
    margin-top: 15px;
    flex-wrap: wrap;
}

.glossary-category {
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: bold;
    background: #dbeafe;
    color: #1e40af;
}

.glossary-alphabet-nav {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin: 20px 0;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
}

.glossary-letter-link {
    display: block;
    padding: 5px 10px;
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 4px;
    text-decoration: none;
    color: #374151;
    font-weight: bold;
}';
    }
    
    private function get_default_js() {
        return 'class GlossaryTooltips {
    constructor() {
        this.init();
    }

    init() {
        this.attachTooltipEvents();
    }

    attachTooltipEvents() {
        const tooltips = document.querySelectorAll(".glossary-tooltip");
        
        tooltips.forEach(tooltip => {
            tooltip.addEventListener("mouseenter", this.showTooltip.bind(this));
            tooltip.addEventListener("mouseleave", this.hideTooltip.bind(this));
            tooltip.addEventListener("touchstart", this.toggleTooltipMobile.bind(this));
        });

        document.addEventListener("click", (e) => {
            if (!e.target.closest(".glossary-tooltip")) {
                this.hideAllTooltips();
            }
        });
    }

    showTooltip(e) {
        this.hideAllTooltips();
        e.currentTarget.classList.add("active");
    }

    hideTooltip(e) {
        e.currentTarget.classList.remove("active");
    }

    toggleTooltipMobile(e) {
        e.preventDefault();
        const tooltip = e.currentTarget;
        
        if (tooltip.classList.contains("active")) {
            tooltip.classList.remove("active");
        } else {
            this.hideAllTooltips();
            tooltip.classList.add("active");
        }
    }

    hideAllTooltips() {
        const activeTooltips = document.querySelectorAll(".glossary-tooltip.active");
        activeTooltips.forEach(tooltip => {
            tooltip.classList.remove("active");
        });
    }
}

document.addEventListener("DOMContentLoaded", () => {
    new GlossaryTooltips();
});';
    }
    
    private function load_dependencies() {
        require_once GLOSSARY_TOOLTIPS_PLUGIN_PATH . 'includes/class-glossary-cpt.php';
        require_once GLOSSARY_TOOLTIPS_PLUGIN_PATH . 'includes/class-glossary-settings.php';
        require_once GLOSSARY_TOOLTIPS_PLUGIN_PATH . 'includes/class-glossary-data.php';
        require_once GLOSSARY_TOOLTIPS_PLUGIN_PATH . 'includes/class-glossary-frontend.php';
        require_once GLOSSARY_TOOLTIPS_PLUGIN_PATH . 'includes/class-glossary-acf.php';
        require_once GLOSSARY_TOOLTIPS_PLUGIN_PATH . 'includes/class-glossary-tools.php';
    }
    
    private function init_hooks() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('plugins_loaded', array($this, 'init_plugin'));
    }
    
    public function init_plugin() {
        Glossary_CPT::get_instance();
        Glossary_Settings::get_instance();
        Glossary_Data::get_instance();
        Glossary_Frontend::get_instance();
        Glossary_ACF::get_instance();
        Glossary_Tools::get_instance();
    }
    
    public function activate() {
        $default_settings = array(
            'max_occurrences' => '',
            'enabled_post_types' => array('post', 'page'),
            'acf_fields_to_process' => 'main_text,description',
            'tooltips_enabled' => true, // По умолчанию включено
            'delete_all_data' => 'no' // По умолчанию НЕ удаляем данные
        );
        
        // Получаем текущие настройки
        $current_settings = get_option('glossary_tooltips_settings', array());
        
        // Объединяем с дефолтными, но сохраняем существующие значения
        $new_settings = wp_parse_args($current_settings, $default_settings);
        
        // Обновляем настройки
        update_option('glossary_tooltips_settings', $new_settings);
        
        flush_rewrite_rules();
        
        // Показываем уведомление при первом включении
        set_transient('glossary_tooltips_activated', true, 30);
    }
    
    public function deactivate() {
        // Показываем уведомление о сохраненных данных
        if (!get_option('glossary_tooltips_settings') || 
            get_option('glossary_tooltips_settings')['delete_all_data'] !== 'yes') {
            
            set_transient('glossary_tooltips_deactivated', true, 30);
        }
        
        flush_rewrite_rules();
    }
}

// Инициализация плагина
Glossary_Tooltips_Plugin::get_instance();

// Показываем уведомления
add_action('admin_notices', function() {
    // При активации
    if (get_transient('glossary_tooltips_activated')) {
        echo '<div class="notice notice-success is-dismissible">';
        echo '<p><strong>Glossary Tooltips активирован!</strong> Настройте плагин в <a href="' . admin_url('options-general.php?page=glossary-tooltips-settings') . '">настройках</a>.</p>';
        echo '</div>';
        delete_transient('glossary_tooltips_activated');
    }
    
    // При деактивации
    if (get_transient('glossary_tooltips_deactivated')) {
        echo '<div class="notice notice-warning is-dismissible">';
        echo '<p><strong>Glossary Tooltips:</strong> Все данные глоссария сохранены. ';
        echo 'Для полного удаления включите опцию в <a href="' . admin_url('options-general.php?page=glossary-tooltips-settings') . '">настройках плагина</a>.</p>';
        echo '</div>';
        delete_transient('glossary_tooltips_deactivated');
    }
});