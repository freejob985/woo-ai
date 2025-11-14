<?php
/**
 * Plugin Name: AI Woo Product Generator
 * Plugin URI: https://example.com/ai-woo-product-generator
 * Description: Generate WooCommerce products using Google Gemini 2.0 Flash AI with advanced MVC architecture, AJAX operations, and professional admin UI.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * Text Domain: ai-woo-product-generator
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AIWPG_VERSION', '1.0.0');
define('AIWPG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AIWPG_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AIWPG_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Gemini API Keys (PLACEHOLDERS - Replace with actual keys in production)
define('AIWPG_GEMINI_API_KEY_1', 'GEMINI_API_KEY_1_PLACEHOLDER');
define('AIWPG_GEMINI_API_KEY_2', 'GEMINI_API_KEY_2_PLACEHOLDER');
define('AIWPG_GEMINI_API_KEY_3', 'GEMINI_API_KEY_3_PLACEHOLDER');
define('AIWPG_GEMINI_API_KEY_4', 'GEMINI_API_KEY_4_PLACEHOLDER');
define('AIWPG_GEMINI_API_KEY_5', 'GEMINI_API_KEY_5_PLACEHOLDER');

/**
 * Main Plugin Class
 */
class AI_Woo_Product_Generator {
    
    /**
     * Single instance of the class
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
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    /**
     * Load required files
     */
    private function load_dependencies() {
        // Models
        require_once AIWPG_PLUGIN_DIR . 'models/class-aiwpg-gemini-client.php';
        require_once AIWPG_PLUGIN_DIR . 'models/class-aiwpg-product-model.php';
        
        // Controllers
        require_once AIWPG_PLUGIN_DIR . 'controllers/class-aiwpg-admin-controller.php';
        require_once AIWPG_PLUGIN_DIR . 'controllers/class-aiwpg-products-controller.php';
        require_once AIWPG_PLUGIN_DIR . 'controllers/class-aiwpg-settings-controller.php';
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Activation/Deactivation
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Check if WooCommerce is active
        add_action('plugins_loaded', array($this, 'check_woocommerce'));
        
        // Initialize controllers
        add_action('plugins_loaded', array($this, 'init_controllers'));
        
        // Load text domain
        add_action('plugins_loaded', array($this, 'load_textdomain'));
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Check WooCommerce
        if (!class_exists('WooCommerce')) {
            deactivate_plugins(AIWPG_PLUGIN_BASENAME);
            wp_die(
                __('AI Woo Product Generator requires WooCommerce to be installed and activated.', 'ai-woo-product-generator'),
                'Plugin Activation Error',
                array('back_link' => true)
            );
        }
        
        // Set default options
        if (!get_option('aiwpg_settings')) {
            update_option('aiwpg_settings', array(
                'products_per_page' => 12,
                'default_stock_status' => 'instock',
                'auto_publish' => false,
            ));
        }
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Check if WooCommerce is active
     */
    public function check_woocommerce() {
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
        }
    }
    
    /**
     * WooCommerce missing notice
     */
    public function woocommerce_missing_notice() {
        ?>
        <div class="notice notice-error">
            <p>
                <?php 
                echo sprintf(
                    /* translators: 1: Plugin name, 2: WooCommerce link */
                    __('%1$s requires %2$s to be installed and activated.', 'ai-woo-product-generator'),
                    '<strong>AI Woo Product Generator</strong>',
                    '<a href="https://wordpress.org/plugins/woocommerce/" target="_blank">WooCommerce</a>'
                );
                ?>
            </p>
        </div>
        <?php
    }
    
    /**
     * Initialize controllers
     */
    public function init_controllers() {
        if (class_exists('WooCommerce')) {
            AIWPG_Admin_Controller::get_instance();
            AIWPG_Products_Controller::get_instance();
            AIWPG_Settings_Controller::get_instance();
        }
    }
    
    /**
     * Load plugin text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'ai-woo-product-generator',
            false,
            dirname(AIWPG_PLUGIN_BASENAME) . '/languages'
        );
    }
}

/**
 * Initialize the plugin
 */
function aiwpg_init() {
    return AI_Woo_Product_Generator::get_instance();
}

// Start the plugin
aiwpg_init();
