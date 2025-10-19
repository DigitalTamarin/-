<?php

class Glossary_CPT {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('init', array($this, 'register_post_type'));
        add_action('init', array($this, 'register_taxonomies'));
        add_filter('manage_glossary_posts_columns', array($this, 'add_admin_columns'));
        add_action('manage_glossary_posts_custom_column', array($this, 'manage_admin_columns'), 10, 2);
        add_shortcode('glossary_list', array($this, 'glossary_list_shortcode'));
        add_shortcode('glossary_term', array($this, 'glossary_term_shortcode'));
    }
    
    public function register_post_type() {
        if (post_type_exists('glossary')) {
            return;
        }

        $labels = array(
            'name' => 'Глоссарий',
            'singular_name' => 'Термин глоссария',
            'menu_name' => 'Глоссарий',
            'name_admin_bar' => 'Термин глоссария',
            'add_new' => 'Добавить новый',
            'add_new_item' => 'Добавить новый термин',
            'new_item' => 'Новый термин',
            'edit_item' => 'Редактировать термин',
            'view_item' => 'Просмотреть термин',
            'all_items' => 'Все термины',
            'search_items' => 'Искать термины',
            'not_found' => 'Термины не найдены.',
            'not_found_in_trash' => 'Термины в корзине не найдены.'
        );

        $args = array(
            'labels' => $labels,
            'public' => true,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'query_var' => true,
            'rewrite' => array('slug' => 'glossary', 'with_front' => false),
            'capability_type' => 'post',
            'has_archive' => true,
            'hierarchical' => false,
            'menu_position' => 25,
            'menu_icon' => 'dashicons-book-alt',
            'supports' => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest' => true,
            'taxonomies' => array('glossary_category'),
        );

        register_post_type('glossary', $args);
    }
    
    public function register_taxonomies() {
        $this->register_glossary_category_taxonomy();
    }
    
    private function register_glossary_category_taxonomy() {
        if (taxonomy_exists('glossary_category')) {
            return;
        }

        $labels = array(
            'name' => 'Категории глоссария',
            'singular_name' => 'Категория глоссария',
            'search_items' => 'Поиск категорий',
            'all_items' => 'Все категории',
            'parent_item' => 'Родительская категория',
            'parent_item_colon' => 'Родительская категория:',
            'edit_item' => 'Редактировать категорию',
            'update_item' => 'Обновить категорию',
            'add_new_item' => 'Добавить новую категорию',
            'new_item_name' => 'Новое название категории',
            'menu_name' => 'Категории',
        );

        $args = array(
            'hierarchical' => true,
            'labels' => $labels,
            'show_ui' => true,
            'show_admin_column' => true,
            'query_var' => true,
            'rewrite' => array('slug' => 'glossary-category'),
            'show_in_rest' => true,
            'public' => true,
        );

        register_taxonomy('glossary_category', array('glossary'), $args);
    }
    
    public function add_admin_columns($columns) {
        $new_columns = array();
        
        foreach ($columns as $key => $value) {
            $new_columns[$key] = $value;
            
            if ('title' === $key) {
                $new_columns['featured_image'] = 'Изображение';
                $new_columns['writing_variants'] = 'Варианты написания';
                $new_columns['glossary_categories'] = 'Категории';
            }
        }
        
        return $new_columns;
    }
    
    public function manage_admin_columns($column, $post_id) {
        switch ($column) {
            case 'featured_image':
                if (has_post_thumbnail($post_id)) {
                    echo get_the_post_thumbnail($post_id, 'thumbnail', array('style' => 'width: 50px; height: 50px; object-fit: cover; border-radius: 4px;'));
                } else {
                    echo '<span class="dashicons dashicons-format-image" style="color: #ccc; font-size: 32px;"></span>';
                }
                break;
                
            case 'writing_variants':
                $variants = get_field('writing_variants', $post_id);
                if ($variants) {
                    echo '<span title="' . esc_attr($variants) . '">' . esc_html(wp_trim_words($variants, 5)) . '</span>';
                } else {
                    echo '—';
                }
                break;
                
            case 'glossary_categories':
                $terms = get_the_terms($post_id, 'glossary_category');
                if ($terms && !is_wp_error($terms)) {
                    $term_links = array();
                    foreach ($terms as $term) {
                        $term_links[] = sprintf(
                            '<a href="%s">%s</a>',
                            esc_url(get_term_link($term)),
                            esc_html($term->name)
                        );
                    }
                    echo implode(', ', $term_links);
                } else {
                    echo '—';
                }
                break;
        }
    }
    
    public function glossary_list_shortcode($atts) {
        $atts = shortcode_atts(array(
            'category' => '',
            'show_search' => 'true',
            'layout' => 'grid',
            'limit' => -1
        ), $atts);
        
        ob_start();
        
        if ($atts['show_search'] === 'true') {
            echo '<div class="glossary-search" style="margin-bottom: 30px;">';
            echo '<input type="text" id="glossary-search-input" placeholder="Поиск терминов..." style="padding: 10px; width: 100%; max-width: 400px; border: 2px solid #e5e7eb; border-radius: 8px;">';
            echo '</div>';
        }
        
        echo $this->get_alphabet_navigation();
        
        $args = array(
            'post_type' => 'glossary',
            'posts_per_page' => $atts['limit'],
            'orderby' => 'title',
            'order' => 'ASC'
        );
        
        if (!empty($atts['category'])) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'glossary_category',
                    'field' => 'slug',
                    'terms' => explode(',', $atts['category'])
                )
            );
        }
        
        $terms = get_posts($args);
        
        if ($terms) {
            echo '<div class="glossary-list glossary-layout-' . esc_attr($atts['layout']) . '">';
            
            foreach ($terms as $term) {
                $this->render_glossary_term_card($term);
            }
            
            echo '</div>';
        } else {
            echo '<p>Термины не найдены.</p>';
        }
        
        return ob_get_clean();
    }
    
    public function glossary_term_shortcode($atts) {
        $atts = shortcode_atts(array(
            'term' => '',
            'show_illustration' => 'true'
        ), $atts);
        
        if (empty($atts['term'])) {
            return '';
        }
        
        $term_post = get_page_by_title($atts['term'], OBJECT, 'glossary');
        
        if (!$term_post) {
            return '<p>Термин "' . esc_html($atts['term']) . '" не найден в глоссарии.</p>';
        }
        
        ob_start();
        $this->render_glossary_term_card($term_post, true);
        return ob_get_clean();
    }
    
    private function render_glossary_term_card($term, $is_single = false) {
        $short_def = get_field('short_definition', $term->ID);
        $pronunciation = get_field('pronunciation', $term->ID);
        ?>
        <div class="glossary-term-card" data-term-title="<?php echo esc_attr(strtolower($term->post_title)); ?>">
            <div class="glossary-term-header">
                <h3 class="glossary-term-title">
                    <a href="<?php echo get_permalink($term->ID); ?>">
                        <?php echo esc_html($term->post_title); ?>
                    </a>
                </h3>
                <?php if ($pronunciation): ?>
                    <div class="glossary-term-pronunciation">
                        <?php echo esc_html($pronunciation); ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (has_post_thumbnail($term->ID) && $is_single): ?>
                <div class="glossary-term-illustration">
                    <?php echo get_the_post_thumbnail($term->ID, 'medium', array('style' => 'max-width: 300px; border-radius: 8px;')); ?>
                </div>
            <?php endif; ?>
            
            <div class="glossary-term-definition">
                <?php if ($short_def && !$is_single): ?>
                    <p><?php echo esc_html($short_def); ?></p>
                <?php else: ?>
                    <?php echo apply_filters('the_content', $term->post_content); ?>
                <?php endif; ?>
            </div>
            
            <div class="glossary-term-meta">
                <?php
                $categories = get_the_terms($term->ID, 'glossary_category');
                
                if ($categories && !is_wp_error($categories)):
                    echo '<span class="glossary-categories">';
                    foreach ($categories as $cat) {
                        echo '<span class="glossary-category">' . esc_html($cat->name) . '</span>';
                    }
                    echo '</span>';
                endif;
                ?>
            </div>
        </div>
        <?php
    }
    
    private function get_alphabet_navigation() {
        $letters = range('А', 'Я');
        array_unshift($letters, 'A', 'B', 'C');
        
        ob_start();
        ?>
        <div class="glossary-alphabet-nav">
            <?php foreach ($letters as $letter): ?>
                <a href="#letter-<?php echo esc_attr($letter); ?>" 
                   class="glossary-letter-link">
                    <?php echo esc_html($letter); ?>
                </a>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}