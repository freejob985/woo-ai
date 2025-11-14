<?php
/**
 * Product Model
 * Handles WooCommerce product CRUD operations
 */

if (!defined('ABSPATH')) {
    exit;
}

class AIWPG_Product_Model {
    
    /**
     * Meta key to identify AI-generated products
     */
    private const META_KEY = '_aiwpg_generated';
    
    /**
     * Create WooCommerce product
     * 
     * @param array $product_data Product data from Gemini
     * @return int|WP_Error Product ID or error
     */
    public function create_product($product_data) {
        try {
            $product = new WC_Product_Simple();
            
            // Set basic data
            $product->set_name($product_data['title']);
            $product->set_description($product_data['long_description']);
            $product->set_short_description($product_data['short_description']);
            $product->set_sku($product_data['sku']);
            
            // Set stock
            $product->set_manage_stock(true);
            $product->set_stock_quantity($product_data['stock_quantity']);
            $product->set_stock_status('instock');
            
            // Set default price if not provided
            if (isset($product_data['price'])) {
                $product->set_regular_price($product_data['price']);
            }
            
            // Set status
            $product->set_status('draft'); // Default to draft for review
            
            // Save product
            $product_id = $product->save();
            
            if (!$product_id) {
                return new WP_Error('create_failed', 'Failed to create product');
            }
            
            // Set categories
            if (!empty($product_data['categories'])) {
                $this->set_categories($product_id, $product_data['categories']);
            }
            
            // Set tags
            if (!empty($product_data['tags'])) {
                $this->set_tags($product_id, $product_data['tags']);
            }
            
            // Mark as AI-generated
            update_post_meta($product_id, self::META_KEY, time());
            
            return $product_id;
            
        } catch (Exception $e) {
            return new WP_Error('exception', $e->getMessage());
        }
    }
    
    /**
     * Update WooCommerce product
     * 
     * @param int $product_id Product ID
     * @param array $product_data Updated product data
     * @return bool|WP_Error True on success or error
     */
    public function update_product($product_id, $product_data) {
        try {
            $product = wc_get_product($product_id);
            
            if (!$product) {
                return new WP_Error('not_found', 'Product not found');
            }
            
            // Update fields if provided
            if (isset($product_data['title'])) {
                $product->set_name($product_data['title']);
            }
            
            if (isset($product_data['short_description'])) {
                $product->set_short_description($product_data['short_description']);
            }
            
            if (isset($product_data['long_description'])) {
                $product->set_description($product_data['long_description']);
            }
            
            if (isset($product_data['sku'])) {
                $product->set_sku($product_data['sku']);
            }
            
            if (isset($product_data['price'])) {
                $product->set_regular_price($product_data['price']);
            }
            
            if (isset($product_data['stock_quantity'])) {
                $product->set_stock_quantity($product_data['stock_quantity']);
            }
            
            if (isset($product_data['stock_status'])) {
                $product->set_stock_status($product_data['stock_status']);
            }
            
            // Save product
            $product->save();
            
            // Update categories
            if (isset($product_data['categories'])) {
                $this->set_categories($product_id, $product_data['categories']);
            }
            
            // Update tags
            if (isset($product_data['tags'])) {
                $this->set_tags($product_id, $product_data['tags']);
            }
            
            return true;
            
        } catch (Exception $e) {
            return new WP_Error('exception', $e->getMessage());
        }
    }
    
    /**
     * Get product data
     * 
     * @param int $product_id Product ID
     * @return array|WP_Error Product data or error
     */
    public function get_product($product_id) {
        $product = wc_get_product($product_id);
        
        if (!$product) {
            return new WP_Error('not_found', 'Product not found');
        }
        
        return array(
            'id' => $product->get_id(),
            'title' => $product->get_name(),
            'short_description' => $product->get_short_description(),
            'long_description' => $product->get_description(),
            'sku' => $product->get_sku(),
            'price' => $product->get_regular_price(),
            'stock_quantity' => $product->get_stock_quantity(),
            'stock_status' => $product->get_stock_status(),
            'image_url' => wp_get_attachment_url($product->get_image_id()),
            'categories' => $this->get_product_categories($product_id),
            'tags' => $this->get_product_tags($product_id),
        );
    }
    
    /**
     * Get products with pagination
     * 
     * @param int $page Page number
     * @param int $per_page Products per page
     * @param string $search Search term
     * @return array Products data
     */
    public function get_products($page = 1, $per_page = 12, $search = '') {
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => $per_page,
            'paged' => $page,
            'post_status' => array('publish', 'draft', 'pending'),
        );
        
        if (!empty($search)) {
            $args['s'] = $search;
        }
        
        $query = new WP_Query($args);
        $products = array();
        
        foreach ($query->posts as $post) {
            $product = wc_get_product($post->ID);
            if ($product) {
                $products[] = array(
                    'id' => $product->get_id(),
                    'title' => $product->get_name(),
                    'short_description' => $product->get_short_description(),
                    'price' => $product->get_regular_price(),
                    'stock_quantity' => $product->get_stock_quantity(),
                    'stock_status' => $product->get_stock_status(),
                    'image_url' => wp_get_attachment_url($product->get_image_id()),
                    'categories' => $this->get_product_categories($product->get_id()),
                );
            }
        }
        
        return array(
            'products' => $products,
            'total' => $query->found_posts,
            'pages' => $query->max_num_pages,
            'current_page' => $page,
        );
    }
    
    /**
     * Search products for autocomplete
     * 
     * @param string $search Search term
     * @param int $limit Results limit
     * @return array Products
     */
    public function search_products($search, $limit = 4) {
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => $limit,
            's' => $search,
            'post_status' => array('publish', 'draft', 'pending'),
        );
        
        $query = new WP_Query($args);
        $products = array();
        
        foreach ($query->posts as $post) {
            $product = wc_get_product($post->ID);
            if ($product) {
                $products[] = array(
                    'id' => $product->get_id(),
                    'title' => $product->get_name(),
                    'short_description' => wp_trim_words($product->get_short_description(), 10),
                    'image_url' => wp_get_attachment_url($product->get_image_id()),
                    'price' => $product->get_regular_price(),
                );
            }
        }
        
        return $products;
    }
    
    /**
     * Delete product
     * 
     * @param int $product_id Product ID
     * @param bool $force Force delete
     * @return bool|WP_Error True on success or error
     */
    public function delete_product($product_id, $force = false) {
        $product = wc_get_product($product_id);
        
        if (!$product) {
            return new WP_Error('not_found', 'Product not found');
        }
        
        $result = $product->delete($force);
        
        return $result ? true : new WP_Error('delete_failed', 'Failed to delete product');
    }
    
    /**
     * Delete all AI-generated products
     * 
     * @return int|WP_Error Number of deleted products or error
     */
    public function delete_all_ai_products() {
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => -1,
            'meta_key' => self::META_KEY,
            'fields' => 'ids',
        );
        
        $product_ids = get_posts($args);
        $deleted = 0;
        
        foreach ($product_ids as $product_id) {
            $result = $this->delete_product($product_id, true);
            if (!is_wp_error($result)) {
                $deleted++;
            }
        }
        
        return $deleted;
    }
    
    /**
     * Delete all WooCommerce products
     * 
     * @return int|WP_Error Number of deleted products or error
     */
    public function delete_all_products() {
        $args = array(
            'post_type' => 'product',
            'posts_per_page' => -1,
            'fields' => 'ids',
        );
        
        $product_ids = get_posts($args);
        $deleted = 0;
        
        foreach ($product_ids as $product_id) {
            $result = $this->delete_product($product_id, true);
            if (!is_wp_error($result)) {
                $deleted++;
            }
        }
        
        return $deleted;
    }
    
    /**
     * Set product categories
     * 
     * @param int $product_id Product ID
     * @param array $categories Category names
     */
    private function set_categories($product_id, $categories) {
        $term_ids = array();
        
        foreach ($categories as $category_name) {
            $term = get_term_by('name', $category_name, 'product_cat');
            
            if (!$term) {
                $result = wp_insert_term($category_name, 'product_cat');
                if (!is_wp_error($result)) {
                    $term_ids[] = $result['term_id'];
                }
            } else {
                $term_ids[] = $term->term_id;
            }
        }
        
        if (!empty($term_ids)) {
            wp_set_object_terms($product_id, $term_ids, 'product_cat');
        }
    }
    
    /**
     * Set product tags
     * 
     * @param int $product_id Product ID
     * @param array $tags Tag names
     */
    private function set_tags($product_id, $tags) {
        $term_ids = array();
        
        foreach ($tags as $tag_name) {
            $term = get_term_by('name', $tag_name, 'product_tag');
            
            if (!$term) {
                $result = wp_insert_term($tag_name, 'product_tag');
                if (!is_wp_error($result)) {
                    $term_ids[] = $result['term_id'];
                }
            } else {
                $term_ids[] = $term->term_id;
            }
        }
        
        if (!empty($term_ids)) {
            wp_set_object_terms($product_id, $term_ids, 'product_tag');
        }
    }
    
    /**
     * Get product categories
     * 
     * @param int $product_id Product ID
     * @return array Category names
     */
    private function get_product_categories($product_id) {
        $terms = get_the_terms($product_id, 'product_cat');
        
        if (!$terms || is_wp_error($terms)) {
            return array();
        }
        
        return array_map(function($term) {
            return $term->name;
        }, $terms);
    }
    
    /**
     * Get product tags
     * 
     * @param int $product_id Product ID
     * @return array Tag names
     */
    private function get_product_tags($product_id) {
        $terms = get_the_terms($product_id, 'product_tag');
        
        if (!$terms || is_wp_error($terms)) {
            return array();
        }
        
        return array_map(function($term) {
            return $term->name;
        }, $terms);
    }
}
