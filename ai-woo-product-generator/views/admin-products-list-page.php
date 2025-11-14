<?php
/**
 * Products List Admin Page
 * Display products in card grid with search, autocomplete, and modals
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap aiwpg-wrap">
    <h1><?php _e('WooCommerce Products', 'ai-woo-product-generator'); ?></h1>
    
    <!-- Statistics Dashboard -->
    <div class="aiwpg-stats-dashboard" id="stats-dashboard">
        <div class="stat-card stat-total">
            <div class="stat-header">
                <div>
                    <div class="stat-label"><?php _e('Total Products', 'ai-woo-product-generator'); ?></div>
                    <div class="stat-value" id="stat-total-value">
                        <span class="spinner is-active" style="float: none; margin: 0;"></span>
                    </div>
                </div>
                <div class="stat-icon">
                    <span class="dashicons dashicons-products"></span>
                </div>
            </div>
        </div>
        
        <div class="stat-card stat-published">
            <div class="stat-header">
                <div>
                    <div class="stat-label"><?php _e('Published', 'ai-woo-product-generator'); ?></div>
                    <div class="stat-value" id="stat-published-value">
                        <span class="spinner is-active" style="float: none; margin: 0;"></span>
                    </div>
                </div>
                <div class="stat-icon">
                    <span class="dashicons dashicons-yes-alt"></span>
                </div>
            </div>
        </div>
        
        <div class="stat-card stat-draft">
            <div class="stat-header">
                <div>
                    <div class="stat-label"><?php _e('Drafts', 'ai-woo-product-generator'); ?></div>
                    <div class="stat-value" id="stat-draft-value">
                        <span class="spinner is-active" style="float: none; margin: 0;"></span>
                    </div>
                </div>
                <div class="stat-icon">
                    <span class="dashicons dashicons-edit"></span>
                </div>
            </div>
        </div>
        
        <div class="stat-card stat-value">
            <div class="stat-header">
                <div>
                    <div class="stat-label"><?php _e('Stock Value', 'ai-woo-product-generator'); ?></div>
                    <div class="stat-value" id="stat-value-value">
                        <span class="spinner is-active" style="float: none; margin: 0;"></span>
                    </div>
                </div>
                <div class="stat-icon">
                    <span class="dashicons dashicons-money-alt"></span>
                </div>
            </div>
        </div>
        
        <div class="stat-card stat-out-of-stock">
            <div class="stat-header">
                <div>
                    <div class="stat-label"><?php _e('Out of Stock', 'ai-woo-product-generator'); ?></div>
                    <div class="stat-value" id="stat-out-of-stock-value">
                        <span class="spinner is-active" style="float: none; margin: 0;"></span>
                    </div>
                </div>
                <div class="stat-icon">
                    <span class="dashicons dashicons-dismiss"></span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Search Bar -->
    <div class="aiwpg-search-bar">
        <div class="search-wrapper">
            <input 
                type="text" 
                id="product-search" 
                class="aiwpg-search-input" 
                placeholder="<?php _e('Search products...', 'ai-woo-product-generator'); ?>"
                autocomplete="off"
            >
            <span class="dashicons dashicons-search search-icon"></span>
            
            <!-- Autocomplete Results -->
            <div id="autocomplete-results" class="autocomplete-results"></div>
        </div>
        
        <button type="button" id="refresh-products" class="button">
            <span class="dashicons dashicons-update"></span>
            <?php _e('Refresh', 'ai-woo-product-generator'); ?>
        </button>
    </div>
    
    <!-- Products Grid -->
    <div id="products-container" class="aiwpg-products-grid">
        <!-- Products will be loaded here via AJAX -->
        <div class="aiwpg-loading">
            <span class="spinner is-active"></span>
            <p><?php _e('Loading products...', 'ai-woo-product-generator'); ?></p>
        </div>
    </div>
    
    <!-- Pagination -->
    <div id="products-pagination" class="aiwpg-pagination">
        <!-- Pagination will be loaded here -->
    </div>
</div>

<!-- View Product Modal -->
<div id="view-product-modal" class="aiwpg-modal">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="view-modal-title"><?php _e('Product Details', 'ai-woo-product-generator'); ?></h2>
            <button type="button" class="modal-close">
                <span class="dashicons dashicons-no"></span>
            </button>
        </div>
        <div class="modal-body" id="view-modal-body">
            <!-- Product details will be loaded here -->
        </div>
        <div class="modal-footer">
            <button type="button" class="button button-secondary close-modal">
                <?php _e('Close', 'ai-woo-product-generator'); ?>
            </button>
        </div>
    </div>
</div>

<!-- Edit Product Modal -->
<div id="edit-product-modal" class="aiwpg-modal">
    <div class="modal-overlay"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h2><?php _e('Edit Product', 'ai-woo-product-generator'); ?></h2>
            <button type="button" class="modal-close">
                <span class="dashicons dashicons-no"></span>
            </button>
        </div>
        <div class="modal-body">
            <form id="edit-product-form">
                <input type="hidden" id="edit-product-id" name="product_id">
                
                <div class="form-group">
                    <label for="edit-title"><?php _e('Product Title', 'ai-woo-product-generator'); ?></label>
                    <input type="text" id="edit-title" name="title" class="regular-text" required>
                </div>
                
                <div class="form-group">
                    <label for="edit-price"><?php _e('Price', 'ai-woo-product-generator'); ?></label>
                    <input type="number" id="edit-price" name="price" class="regular-text" step="0.01" min="0">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit-sku"><?php _e('SKU', 'ai-woo-product-generator'); ?></label>
                        <input type="text" id="edit-sku" name="sku" class="regular-text">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit-stock-quantity"><?php _e('Stock Quantity', 'ai-woo-product-generator'); ?></label>
                        <input type="number" id="edit-stock-quantity" name="stock_quantity" class="regular-text" min="0">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit-stock-status"><?php _e('Stock Status', 'ai-woo-product-generator'); ?></label>
                    <select id="edit-stock-status" name="stock_status" class="regular-text">
                        <option value="instock"><?php _e('In Stock', 'ai-woo-product-generator'); ?></option>
                        <option value="outofstock"><?php _e('Out of Stock', 'ai-woo-product-generator'); ?></option>
                        <option value="onbackorder"><?php _e('On Backorder', 'ai-woo-product-generator'); ?></option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit-short-description"><?php _e('Short Description', 'ai-woo-product-generator'); ?></label>
                    <textarea id="edit-short-description" name="short_description" rows="3" class="large-text"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit-categories"><?php _e('Categories (comma-separated)', 'ai-woo-product-generator'); ?></label>
                    <input type="text" id="edit-categories" name="categories" class="large-text" placeholder="Electronics, Accessories">
                </div>
                
                <div class="form-group">
                    <label for="edit-tags"><?php _e('Tags (comma-separated)', 'ai-woo-product-generator'); ?></label>
                    <input type="text" id="edit-tags" name="tags" class="large-text" placeholder="wireless, bluetooth, premium">
                </div>
            </form>
        </div>
        <div class="modal-footer">
            <button type="button" class="button button-primary" id="save-product-edit">
                <?php _e('Save Changes', 'ai-woo-product-generator'); ?>
            </button>
            <button type="button" class="button button-secondary close-modal">
                <?php _e('Cancel', 'ai-woo-product-generator'); ?>
            </button>
        </div>
    </div>
</div>
