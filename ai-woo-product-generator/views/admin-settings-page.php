<?php
/**
 * Settings Admin Page
 * Plugin settings and delete operations
 */

if (!defined('ABSPATH')) {
    exit;
}

$settings = get_option('aiwpg_settings', array(
    'products_per_page' => 12,
    'default_stock_status' => 'instock',
    'auto_publish' => false,
));
?>

<div class="wrap aiwpg-wrap">
    <h1><?php _e('AI Product Generator Settings', 'ai-woo-product-generator'); ?></h1>
    
    <div class="aiwpg-settings-container">
        <!-- Settings Form -->
        <div class="aiwpg-card">
            <h2><?php _e('General Settings', 'ai-woo-product-generator'); ?></h2>
            
            <form id="settings-form" class="aiwpg-form">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="products_per_page"><?php _e('Products Per Page', 'ai-woo-product-generator'); ?></label>
                        </th>
                        <td>
                            <input 
                                type="number" 
                                id="products_per_page" 
                                name="products_per_page" 
                                value="<?php echo esc_attr($settings['products_per_page']); ?>" 
                                min="1" 
                                max="100"
                                class="small-text"
                            >
                            <p class="description">
                                <?php _e('Number of products to display per page in the products list.', 'ai-woo-product-generator'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="default_stock_status"><?php _e('Default Stock Status', 'ai-woo-product-generator'); ?></label>
                        </th>
                        <td>
                            <select id="default_stock_status" name="default_stock_status">
                                <option value="instock" <?php selected($settings['default_stock_status'], 'instock'); ?>>
                                    <?php _e('In Stock', 'ai-woo-product-generator'); ?>
                                </option>
                                <option value="outofstock" <?php selected($settings['default_stock_status'], 'outofstock'); ?>>
                                    <?php _e('Out of Stock', 'ai-woo-product-generator'); ?>
                                </option>
                            </select>
                            <p class="description">
                                <?php _e('Default stock status for new AI-generated products.', 'ai-woo-product-generator'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <?php _e('Auto-Publish Products', 'ai-woo-product-generator'); ?>
                        </th>
                        <td>
                            <label>
                                <input 
                                    type="checkbox" 
                                    id="auto_publish" 
                                    name="auto_publish" 
                                    value="1" 
                                    <?php checked($settings['auto_publish'], true); ?>
                                >
                                <?php _e('Automatically publish AI-generated products (otherwise saved as drafts)', 'ai-woo-product-generator'); ?>
                            </label>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <button type="submit" class="button button-primary">
                        <?php _e('Save Settings', 'ai-woo-product-generator'); ?>
                    </button>
                </p>
            </form>
        </div>
        
        <!-- API Keys Info -->
        <div class="aiwpg-card">
            <h2><?php _e('Gemini API Keys', 'ai-woo-product-generator'); ?></h2>
            <p>
                <?php _e('This plugin uses 5 Google Gemini API keys with automatic failover. Configure the keys in the plugin file:', 'ai-woo-product-generator'); ?>
                <code>ai-woo-product-generator.php</code>
            </p>
            
            <div class="aiwpg-api-status">
                <h3><?php _e('API Keys Status', 'ai-woo-product-generator'); ?></h3>
                <ul>
                    <?php for ($i = 1; $i <= 5; $i++): 
                        $key_constant = 'AIWPG_GEMINI_API_KEY_' . $i;
                        $key_value = defined($key_constant) ? constant($key_constant) : '';
                        $is_placeholder = strpos($key_value, 'PLACEHOLDER') !== false;
                    ?>
                    <li>
                        <span class="dashicons dashicons-<?php echo $is_placeholder ? 'warning' : 'yes'; ?>" 
                              style="color: <?php echo $is_placeholder ? '#f0ad4e' : '#5cb85c'; ?>"></span>
                        <?php printf(__('API Key %d:', 'ai-woo-product-generator'), $i); ?>
                        <strong><?php echo $is_placeholder ? __('Not Configured', 'ai-woo-product-generator') : __('Configured', 'ai-woo-product-generator'); ?></strong>
                    </li>
                    <?php endfor; ?>
                </ul>
            </div>
        </div>
        
        <!-- Danger Zone -->
        <div class="aiwpg-card aiwpg-danger-zone">
            <h2><?php _e('Danger Zone', 'ai-woo-product-generator'); ?></h2>
            
            <div class="danger-action">
                <div>
                    <h3><?php _e('Delete AI-Generated Products', 'ai-woo-product-generator'); ?></h3>
                    <p><?php _e('Delete all products that were generated by this plugin. This action cannot be undone.', 'ai-woo-product-generator'); ?></p>
                </div>
                <button type="button" id="delete-ai-products" class="button button-secondary">
                    <span class="dashicons dashicons-trash"></span>
                    <?php _e('Delete AI Products', 'ai-woo-product-generator'); ?>
                </button>
            </div>
            
            <hr>
            
            <div class="danger-action">
                <div>
                    <h3><?php _e('Delete ALL WooCommerce Products', 'ai-woo-product-generator'); ?></h3>
                    <p><?php _e('Delete ALL products in your WooCommerce store. This includes products not created by this plugin. This action cannot be undone!', 'ai-woo-product-generator'); ?></p>
                </div>
                <button type="button" id="delete-all-products" class="button button-danger">
                    <span class="dashicons dashicons-warning"></span>
                    <?php _e('Delete ALL Products', 'ai-woo-product-generator'); ?>
                </button>
            </div>
        </div>
    </div>
</div>
