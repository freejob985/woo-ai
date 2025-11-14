<?php
/**
 * Gemini Client Model
 * Handles communication with Google Gemini 2.0 Flash API
 * Implements 5-key failover system and single/multi-product prompt patterns
 */

if (!defined('ABSPATH')) {
    exit;
}

class AIWPG_Gemini_Client {
    
    /**
     * Gemini API endpoint
     */
    private const API_ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent';
    
    /**
     * API keys array
     */
    private $api_keys = array();
    
    /**
     * Current key index
     */
    private $current_key_index = 0;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->api_keys = array(
            AIWPG_GEMINI_API_KEY_1,
            AIWPG_GEMINI_API_KEY_2,
            AIWPG_GEMINI_API_KEY_3,
            AIWPG_GEMINI_API_KEY_4,
            AIWPG_GEMINI_API_KEY_5,
        );
    }
    
    /**
     * Generate single product
     * 
     * @param string $prompt User's product description
     * @return array|WP_Error Product data or error
     */
    public function generate_single_product($prompt) {
        $system_prompt = $this->build_single_product_prompt($prompt);
        $response = $this->call_api($system_prompt);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        return $this->parse_single_product_response($response);
    }
    
    /**
     * Generate multiple products
     * 
     * @param array $prompts Array of product descriptions
     * @return array|WP_Error Array of products or error
     */
    public function generate_multiple_products($prompts) {
        $system_prompt = $this->build_multi_product_prompt($prompts);
        $response = $this->call_api($system_prompt);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        return $this->parse_multi_product_response($response);
    }
    
    /**
     * Build single product prompt
     * 
     * @param string $user_prompt User's product description
     * @return string Complete prompt for Gemini
     */
    private function build_single_product_prompt($user_prompt) {
        return "You are a professional e-commerce product content generator. Based on the following product description, generate complete product information.

Product Description:
{$user_prompt}

IMPORTANT INSTRUCTIONS:
1. Generate ONLY valid JSON with NO explanations, NO comments, NO markdown formatting.
2. Use this exact structure:
{
  \"title\": \"Product title (clear, SEO-friendly, under 100 characters)\",
  \"short_description\": \"Brief product summary (2-3 sentences, under 200 characters)\",
  \"long_description\": \"Detailed product description (multiple paragraphs, features, benefits, use cases)\",
  \"categories\": [\"Category1\", \"Category2\"],
  \"tags\": [\"tag1\", \"tag2\", \"tag3\"],
  \"sku\": \"Unique SKU code (alphanumeric, 6-12 characters)\",
  \"stock_quantity\": 10
}

3. Make the content professional, engaging, and suitable for an online store.
4. Infer appropriate categories and tags based on the product.
5. Set a reasonable stock_quantity (default: 10).
6. Output ONLY the JSON object, nothing else.";
    }
    
    /**
     * Build multi-product prompt
     * 
     * @param array $user_prompts Array of product descriptions
     * @return string Complete prompt for Gemini
     */
    private function build_multi_product_prompt($user_prompts) {
        $products_list = '';
        foreach ($user_prompts as $index => $prompt_data) {
            $num = $index + 1;
            if (is_array($prompt_data)) {
                $desc = $prompt_data['description'] ?? $prompt_data['prompt'] ?? '';
                $qty = $prompt_data['quantity'] ?? 10;
                $products_list .= "{$num}. Description: {$desc} | Quantity: {$qty}\n";
            } else {
                $products_list .= "{$num}. Description: {$prompt_data}\n";
            }
        }
        
        return "You are a professional e-commerce product content generator. Based on the following list of product descriptions, generate complete product information for EACH product.

Product List:
{$products_list}

IMPORTANT INSTRUCTIONS:
1. Generate ONLY valid JSON with NO explanations, NO comments, NO markdown formatting.
2. Use this exact structure:
{
  \"products\": [
    {
      \"title\": \"Product title (clear, SEO-friendly, under 100 characters)\",
      \"short_description\": \"Brief product summary (2-3 sentences, under 200 characters)\",
      \"long_description\": \"Detailed product description (multiple paragraphs, features, benefits, use cases)\",
      \"categories\": [\"Category1\", \"Category2\"],
      \"tags\": [\"tag1\", \"tag2\", \"tag3\"],
      \"sku\": \"Unique SKU code (alphanumeric, 6-12 characters)\",
      \"stock_quantity\": 10
    }
  ]
}

3. Create one product object for EACH item in the list above.
4. Make each product's content unique, professional, engaging, and suitable for an online store.
5. Infer appropriate categories and tags based on each product.
6. Use the specified quantity if provided, otherwise default to 10.
7. Ensure each SKU is unique.
8. Output ONLY the JSON object with the products array, nothing else.";
    }
    
    /**
     * Call Gemini API with failover
     * 
     * @param string $prompt The prompt to send
     * @return string|WP_Error Response text or error
     */
    private function call_api($prompt) {
        $errors = array();
        
        // Try each API key
        for ($i = 0; $i < count($this->api_keys); $i++) {
            $key = $this->api_keys[$i];
            
            // Skip placeholder keys
            if (strpos($key, 'PLACEHOLDER') !== false) {
                $errors[] = "Key " . ($i + 1) . ": Placeholder key (not configured)";
                continue;
            }
            
            $response = $this->make_request($key, $prompt);
            
            if (!is_wp_error($response)) {
                return $response;
            }
            
            $errors[] = "Key " . ($i + 1) . ": " . $response->get_error_message();
        }
        
        // All keys failed
        return new WP_Error(
            'all_keys_failed',
            'All Gemini API keys failed. Errors: ' . implode(' | ', $errors)
        );
    }
    
    /**
     * Make HTTP request to Gemini API
     * 
     * @param string $api_key API key to use
     * @param string $prompt The prompt
     * @return string|WP_Error Response or error
     */
    private function make_request($api_key, $prompt) {
        $url = self::API_ENDPOINT;
        
        $body = array(
            'contents' => array(
                array(
                    'parts' => array(
                        array(
                            'text' => $prompt
                        )
                    )
                )
            )
        );
        
        $args = array(
            'headers' => array(
                'Content-Type' => 'application/json',
                'X-goog-api-key' => $api_key,
            ),
            'body' => wp_json_encode($body),
            'method' => 'POST',
            'timeout' => 60,
            'data_format' => 'body',
        );
        
        $response = wp_remote_post($url, $args);
        
        if (is_wp_error($response)) {
            return $response;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if ($response_code !== 200) {
            return new WP_Error(
                'api_error',
                "API returned status {$response_code}: {$response_body}"
            );
        }
        
        $data = json_decode($response_body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('json_error', 'Failed to parse API response');
        }
        
        if (!isset($data['candidates'][0]['content']['parts'][0]['text'])) {
            return new WP_Error('invalid_response', 'Invalid API response structure');
        }
        
        return $data['candidates'][0]['content']['parts'][0]['text'];
    }
    
    /**
     * Parse single product response
     * 
     * @param string $response JSON response from Gemini
     * @return array|WP_Error Product data or error
     */
    private function parse_single_product_response($response) {
        // Clean the response (remove markdown code blocks if present)
        $response = $this->clean_json_response($response);
        
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error(
                'parse_error',
                'Failed to parse product JSON: ' . json_last_error_msg() . '. Response: ' . substr($response, 0, 500)
            );
        }
        
        // Validate required fields
        $required = array('title', 'short_description', 'long_description');
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return new WP_Error('missing_field', "Missing required field: {$field}");
            }
        }
        
        // Set defaults
        $data['categories'] = $data['categories'] ?? array();
        $data['tags'] = $data['tags'] ?? array();
        $data['sku'] = $data['sku'] ?? $this->generate_sku();
        $data['stock_quantity'] = $data['stock_quantity'] ?? 10;
        
        return $data;
    }
    
    /**
     * Parse multi-product response
     * 
     * @param string $response JSON response from Gemini
     * @return array|WP_Error Array of products or error
     */
    private function parse_multi_product_response($response) {
        // Clean the response
        $response = $this->clean_json_response($response);
        
        $data = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error(
                'parse_error',
                'Failed to parse products JSON: ' . json_last_error_msg()
            );
        }
        
        if (!isset($data['products']) || !is_array($data['products'])) {
            return new WP_Error('invalid_format', 'Response must contain "products" array');
        }
        
        $products = array();
        foreach ($data['products'] as $index => $product) {
            // Validate required fields
            $required = array('title', 'short_description', 'long_description');
            foreach ($required as $field) {
                if (empty($product[$field])) {
                    return new WP_Error(
                        'missing_field',
                        "Product #{$index}: Missing required field: {$field}"
                    );
                }
            }
            
            // Set defaults
            $product['categories'] = $product['categories'] ?? array();
            $product['tags'] = $product['tags'] ?? array();
            $product['sku'] = $product['sku'] ?? $this->generate_sku();
            $product['stock_quantity'] = $product['stock_quantity'] ?? 10;
            
            $products[] = $product;
        }
        
        return $products;
    }
    
    /**
     * Clean JSON response (remove markdown code blocks, extra text)
     * 
     * @param string $response Raw response
     * @return string Cleaned JSON
     */
    private function clean_json_response($response) {
        // Remove markdown code blocks
        $response = preg_replace('/^```json\s*/i', '', $response);
        $response = preg_replace('/\s*```$/', '', $response);
        $response = trim($response);
        
        // Try to extract JSON if there's extra text
        if (preg_match('/\{.*\}/s', $response, $matches)) {
            $response = $matches[0];
        }
        
        return $response;
    }
    
    /**
     * Generate unique SKU
     * 
     * @return string Generated SKU
     */
    private function generate_sku() {
        return 'AIWPG-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
    }
}
