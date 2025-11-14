<?php
/**
 * Admin Controller
 * Handles admin menu, pages, and asset loading
 */

if (!defined('ABSPATH')) {
    exit;
}

class AIWPG_Admin_Controller {
    
    /**
     * Single instance
     */
    private static $instance = null;
    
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
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Main menu
        add_menu_page(
            __('AI Product Generator', 'ai-woo-product-generator'),
            __('AI Products', 'ai-woo-product-generator'),
            'manage_woocommerce',
            'aiwpg-generator',
            array($this, 'render_generator_page'),
            'dashicons-products',
            56
        );
        
        // Generator submenu (same as main)
        add_submenu_page(
            'aiwpg-generator',
            __('Generate Products', 'ai-woo-product-generator'),
            __('Generate Products', 'ai-woo-product-generator'),
            'manage_woocommerce',
            'aiwpg-generator',
            array($this, 'render_generator_page')
        );
        
        // Products list
        add_submenu_page(
            'aiwpg-generator',
            __('Products List', 'ai-woo-product-generator'),
            __('Products List', 'ai-woo-product-generator'),
            'manage_woocommerce',
            'aiwpg-products',
            array($this, 'render_products_page')
        );
        
        // Settings
        add_submenu_page(
            'aiwpg-generator',
            __('Settings', 'ai-woo-product-generator'),
            __('Settings', 'ai-woo-product-generator'),
            'manage_woocommerce',
            'aiwpg-settings',
            array($this, 'render_settings_page')
        );
    }
    
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_assets($hook) {
        // Only load on our plugin pages
        if (strpos($hook, 'aiwpg-') === false) {
            return;
        }
        
        // CSS
        wp_enqueue_style(
            'aiwpg-admin',
            AIWPG_PLUGIN_URL . 'assets/css/aiwpg-admin.css',
            array(),
            AIWPG_VERSION
        );
        
        // External CSS - Toastr
        wp_enqueue_style(
            'toastr',
            'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
            array(),
            '2.1.4'
        );
        
        // JavaScript
        wp_enqueue_script('jquery');
        
        // External JS - SweetAlert
        wp_enqueue_script(
            'sweetalert',
            'https://cdn.jsdelivr.net/npm/sweetalert2@11',
            array(),
            '11.0.0',
            true
        );
        
        // External JS - Toastr
        wp_enqueue_script(
            'toastr',
            'https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
            array('jquery'),
            '2.1.4',
            true
        );
        
        // SheetJS for Excel handling
        wp_enqueue_script(
            'xlsx',
            'https://cdn.sheetjs.com/xlsx-0.20.0/package/dist/xlsx.full.min.js',
            array(),
            '0.20.0',
            true
        );
        
        // Our admin JS
        wp_enqueue_script(
            'aiwpg-admin',
            AIWPG_PLUGIN_URL . 'assets/js/aiwpg-admin.js',
            array('jquery', 'sweetalert', 'toastr', 'xlsx'),
            AIWPG_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script('aiwpg-admin', 'aiwpgData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('aiwpg_nonce'),
            'templateUrl' => AIWPG_PLUGIN_URL . 'assets/template/products-template.xlsx',
            'strings' => array(
                'confirmDelete' => __('Are you sure?', 'ai-woo-product-generator'),
                'confirmDeleteAll' => __('This will delete ALL products. Type DELETE to confirm:', 'ai-woo-product-generator'),
                'generating' => __('Generating...', 'ai-woo-product-generator'),
                'success' => __('Success!', 'ai-woo-product-generator'),
                'error' => __('Error!', 'ai-woo-product-generator'),
                'saved' => __('Product saved successfully', 'ai-woo-product-generator'),
                'deleted' => __('Product deleted successfully', 'ai-woo-product-generator'),
            ),
        ));
    }
    
    /**
     * Render generator page
     */
    public function render_generator_page() {
        include AIWPG_PLUGIN_DIR . 'views/admin-ai-generator-page.php';
    }
    
    /**
     * Render products list page
     */
    public function render_products_page() {
        include AIWPG_PLUGIN_DIR . 'views/admin-products-list-page.php';
    }
    
    /**
     * Render settings page
     */
    public function render_settings_page() {
        include AIWPG_PLUGIN_DIR . 'views/admin-settings-page.php';
    }
}
