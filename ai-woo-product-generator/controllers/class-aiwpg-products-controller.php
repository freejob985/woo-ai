<?php
/**
 * Products Controller
 * Handles AJAX requests for product operations
 */

if (!defined('ABSPATH')) {
    exit;
}



class AIWPG_Products_Controller {
    
    /**
     * Single instance
     */
    private static $instance = null;
    
    /**
     * Gemini client
     */
    private $gemini_client;
    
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
        $this->gemini_client = new AIWPG_Gemini_Client();
        $this->product_model = new AIWPG_Product_Model();
        
        // AJAX actions
        add_action('wp_ajax_aiwpg_generate_single', array($this, 'generate_single_product'));
        add_action('wp_ajax_aiwpg_generate_multiple', array($this, 'generate_multiple_products'));
        add_action('wp_ajax_aiwpg_generate_excel', array($this, 'generate_from_excel'));
        add_action('wp_ajax_aiwpg_save_product', array($this, 'save_product'));
        add_action('wp_ajax_aiwpg_save_products', array($this, 'save_products'));
        add_action('wp_ajax_aiwpg_get_products', array($this, 'get_products'));
        add_action('wp_ajax_aiwpg_search_products', array($this, 'search_products'));
        add_action('wp_ajax_aiwpg_get_product', array($this, 'get_product'));
        add_action('wp_ajax_aiwpg_update_product', array($this, 'update_product'));
        add_action('wp_ajax_aiwpg_delete_product', array($this, 'delete_product'));
        add_action('wp_ajax_aiwpg_get_statistics', array($this, 'get_statistics'));
    }
    
    /**
     * Generate single product
     */
    public function generate_single_product() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $prompt = isset($_POST['prompt']) ? sanitize_textarea_field($_POST['prompt']) : '';
        
        if (empty($prompt)) {
            wp_send_json_error(array('message' => __('Prompt is required', 'ai-woo-product-generator')));
        }
        
        $result = $this->gemini_client->generate_single_product($prompt);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array(
            'message' => __('Product generated successfully', 'ai-woo-product-generator'),
            'product' => $result,
        ));
    }
    
    /**
     * Generate multiple products from textarea
     */
    public function generate_multiple_products() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $prompts_text = isset($_POST['prompts']) ? sanitize_textarea_field($_POST['prompts']) : '';
        
        if (empty($prompts_text)) {
            wp_send_json_error(array('message' => __('Product descriptions are required', 'ai-woo-product-generator')));
        }
        
        // Split by lines
        $lines = array_filter(array_map('trim', explode("\n", $prompts_text)));
        
        if (empty($lines)) {
            wp_send_json_error(array('message' => __('No valid product descriptions found', 'ai-woo-product-generator')));
        }
        
        // Parse each line
        $prompts = array();
        foreach ($lines as $line) {
            // Check if line contains pipe separator
            if (strpos($line, '|') !== false) {
                $parts = array_map('trim', explode('|', $line, 2));
                $prompts[] = array(
                    'description' => $parts[0],
                    'quantity' => isset($parts[1]) && is_numeric($parts[1]) ? intval($parts[1]) : 10,
                );
            } else {
                $prompts[] = array(
                    'description' => $line,
                    'quantity' => 10,
                );
            }
        }
        
        $result = $this->gemini_client->generate_multiple_products($prompts);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array(
            'message' => sprintf(__('%d products generated successfully', 'ai-woo-product-generator'), count($result)),
            'products' => $result,
        ));
    }
    
    /**
     * Generate products from Excel file
     */
    public function generate_from_excel() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        if (!isset($_FILES['excel_file'])) {
            wp_send_json_error(array('message' => __('No file uploaded', 'ai-woo-product-generator')));
        }
        
        // This is handled on the client side with SheetJS
        // The client will parse the Excel and send the data as JSON
        $products_data = isset($_POST['products_data']) ? json_decode(stripslashes($_POST['products_data']), true) : array();
        
        if (empty($products_data)) {
            wp_send_json_error(array('message' => __('No valid product data found in file', 'ai-woo-product-generator')));
        }
        
        $result = $this->gemini_client->generate_multiple_products($products_data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array(
            'message' => sprintf(__('%d products generated from Excel', 'ai-woo-product-generator'), count($result)),
            'products' => $result,
        ));
    }
    
    /**
     * Save single product
     */
    public function save_product() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $product_data = isset($_POST['product']) ? json_decode(stripslashes($_POST['product']), true) : array();
        
        if (empty($product_data)) {
            wp_send_json_error(array('message' => __('Product data is required', 'ai-woo-product-generator')));
        }
        
        $product_id = $this->product_model->create_product($product_data);
        
        if (is_wp_error($product_id)) {
            wp_send_json_error(array('message' => $product_id->get_error_message()));
        }
        
        wp_send_json_success(array(
            'message' => __('Product saved successfully', 'ai-woo-product-generator'),
            'product_id' => $product_id,
        ));
    }
    
    /**
     * Save multiple products
     */
    public function save_products() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $products_data = isset($_POST['products']) ? json_decode(stripslashes($_POST['products']), true) : array();
        
        if (empty($products_data)) {
            wp_send_json_error(array('message' => __('Products data is required', 'ai-woo-product-generator')));
        }
        
        $created = array();
        $errors = array();
        
        foreach ($products_data as $index => $product_data) {
            $product_id = $this->product_model->create_product($product_data);
            
            if (is_wp_error($product_id)) {
                $errors[] = sprintf(__('Product #%d: %s', 'ai-woo-product-generator'), $index + 1, $product_id->get_error_message());
            } else {
                $created[] = $product_id;
            }
        }
        
        wp_send_json_success(array(
            'message' => sprintf(__('%d products saved successfully', 'ai-woo-product-generator'), count($created)),
            'created' => count($created),
            'errors' => $errors,
        ));
    }
    
    /**
     * Get products with pagination
     */
    public function get_products() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $per_page = isset($_POST['per_page']) ? intval($_POST['per_page']) : 12;
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        
        $result = $this->product_model->get_products($page, $per_page, $search);
        
        wp_send_json_success($result);
    }
    
    /**
     * Search products (autocomplete)
     */
    public function search_products() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $search = isset($_POST['search']) ? sanitize_text_field($_POST['search']) : '';
        
        if (empty($search)) {
            wp_send_json_success(array('products' => array()));
        }
        
        $products = $this->product_model->search_products($search, 4);
        
        wp_send_json_success(array('products' => $products));
    }
    
    /**
     * Get single product
     */
    public function get_product() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        
        if (!$product_id) {
            wp_send_json_error(array('message' => __('Product ID is required', 'ai-woo-product-generator')));
        }
        
        $product = $this->product_model->get_product($product_id);
        
        if (is_wp_error($product)) {
            wp_send_json_error(array('message' => $product->get_error_message()));
        }
        
        wp_send_json_success(array('product' => $product));
    }
    
    /**
     * Update product
     */
    public function update_product() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $product_data = isset($_POST['product']) ? json_decode(stripslashes($_POST['product']), true) : array();
        
        if (!$product_id) {
            wp_send_json_error(array('message' => __('Product ID is required', 'ai-woo-product-generator')));
        }
        
        $result = $this->product_model->update_product($product_id, $product_data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array('message' => __('Product updated successfully', 'ai-woo-product-generator')));
    }
    
    /**
     * Delete product
     */
    public function delete_product() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        
        if (!$product_id) {
            wp_send_json_error(array('message' => __('Product ID is required', 'ai-woo-product-generator')));
        }
        
        $result = $this->product_model->delete_product($product_id, true);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array('message' => __('Product deleted successfully', 'ai-woo-product-generator')));
    }
    
    /**
     * Get statistics for dashboard
     */
    public function get_statistics() {
        check_ajax_referer('aiwpg_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(array('message' => __('Permission denied', 'ai-woo-product-generator')));
        }
        
        global $wpdb;
        
        // Total products count
        $total_products = wp_count_posts('product');
        $total = $total_products->publish + $total_products->draft + $total_products->pending + $total_products->private;
        
        // Published products
        $published = $total_products->publish;
        
        // Draft products
        $drafts = $total_products->draft + $total_products->pending;
        
        // Calculate stock value
        $stock_value = 0;
        $products_query = new WP_Query(array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
        ));
        
        if ($products_query->have_posts()) {
            foreach ($products_query->posts as $product_id) {
                $product = wc_get_product($product_id);
                if ($product) {
                    $price = $product->get_price();
                    $stock = $product->get_stock_quantity();
                    if ($price && $stock) {
                        $stock_value += floatval($price) * intval($stock);
                    }
                }
            }
        }
        
        // Calculate out of stock products
        $out_of_stock_query = new WP_Query(array(
            'post_type' => 'product',
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_stock_status',
                    'value' => 'outofstock',
                    'compare' => '=',
                ),
            ),
            'fields' => 'ids',
        ));
        
        $out_of_stock = $out_of_stock_query->found_posts;
        
        wp_reset_postdata();
        
        // Format stock value
        $formatted_stock_value = wc_price($stock_value);
        
        wp_send_json_success(array(
            'total' => $total,
            'published' => $published,
            'drafts' => $drafts,
            'stock_value' => $stock_value,
            'stock_value_formatted' => $formatted_stock_value,
            'out_of_stock' => $out_of_stock,
        ));
    }
}
