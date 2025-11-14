<?php
/**
 * Settings Controller
 * Handles settings page and delete operations
 */

if (!defined('ABSPATH')) {
    exit;
}

class AIWPG_Settings_Controller {
    
    /**
     * Single instance
     */
    private static $instance = null;
    
    /**
     * Product model
     */
    private $product_model;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->product_model = new AIWPG_Product_Model();
        
        // AJAX actions
        add_action('wp_ajax_aiwpg_save_settings', array($this, 'save_settings'));
        add_action('wp_ajax_aiwpg_delete_all_products', array($this, 'delete_all_products'));
        add_action('wp_ajax_aiwpg_delete_ai_products', array($this, 'delete_ai_products'));
    }
    
    /**
     * Save settings
     */
    public function save_settings() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $products_per_page = isset($_POST['products_per_page']) ? intval($_POST['products_per_page']) : 12;
        $default_stock_status = isset($_POST['default_stock_status']) ? sanitize_text_field($_POST['default_stock_status']) : 'instock';
        $auto_publish = isset($_POST['auto_publish']) ? (bool)$_POST['auto_publish'] : false;
        
        $settings = array(
            'products_per_page' => $products_per_page,
            'default_stock_status' => $default_stock_status,
            'auto_publish' => $auto_publish,
        );
        
        update_option('aiwpg_settings', $settings);
        
        wp_send_json_success(array('message' => __('Settings saved successfully', 'ai-woo-product-generator')));
    }
    
    /**
     * Delete all products
     */
    public function delete_all_products() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $confirmation = isset($_POST['confirmation']) ? sanitize_text_field($_POST['confirmation']) : '';
        
        if ($confirmation !== 'DELETE') {
            wp_send_json_error(array('message' => __('Confirmation text is incorrect', 'ai-woo-product-generator')));
        }
        
        $deleted = $this->product_model->delete_all_products();
        
        if (is_wp_error($deleted)) {
            wp_send_json_error(array('message' => $deleted->get_error_message()));
        }
        
        wp_send_json_success(array(
            'message' => sprintf(__('%d products deleted successfully', 'ai-woo-product-generator'), $deleted),
            'deleted' => $deleted,
        ));
    }
    
    /**
     * Delete AI-generated products only
     */
    public function delete_ai_products() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $confirmation = isset($_POST['confirmation']) ? sanitize_text_field($_POST['confirmation']) : '';
        
        if ($confirmation !== 'DELETE') {
            wp_send_json_error(array('message' => __('Confirmation text is incorrect', 'ai-woo-product-generator')));
        }
        
        $deleted = $this->product_model->delete_all_ai_products();
        
        if (is_wp_error($deleted)) {
            wp_send_json_error(array('message' => $deleted->get_error_message()));
        }
        
        wp_send_json_success(array(
            'message' => sprintf(__('%d AI products deleted successfully', 'ai-woo-product-generator'), $deleted),
            'deleted' => $deleted,
        ));
    }
}
