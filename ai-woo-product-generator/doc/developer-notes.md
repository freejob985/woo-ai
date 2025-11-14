# AI Woo Product Generator - Developer Notes

## For Developers: Customization & Extension Guide

This document provides practical guidance for developers who want to customize, extend, or maintain the AI Woo Product Generator plugin.

---

## Table of Contents

1. [Getting Started](#getting-started)
2. [Adding New Product Fields](#adding-new-product-fields)
3. [Customizing Card Design](#customizing-card-design)
4. [Modifying Gemini Prompts](#modifying-gemini-prompts)
5. [Changing Pagination Settings](#changing-pagination-settings)
6. [Adding New Input Methods](#adding-new-input-methods)
7. [Customizing Delete Logic](#customizing-delete-logic)
8. [Debugging Tips](#debugging-tips)
9. [Common Customizations](#common-customizations)

---

## Getting Started

### Installation

1. Copy the `ai-woo-product-generator` folder to `wp-content/plugins/`
2. Activate the plugin in WordPress admin
3. Configure Gemini API keys in `ai-woo-product-generator.php`:

```php
// Line ~30
define('AIWPG_GEMINI_API_KEY_1', 'your-actual-key-here');
define('AIWPG_GEMINI_API_KEY_2', 'your-actual-key-here');
// ... and so on
```

4. Ensure WooCommerce is active
5. Navigate to **AI Products → Generate Products**

### File Locations Quick Reference

- **Main plugin file**: `ai-woo-product-generator.php`
- **Gemini prompts**: `models/class-aiwpg-gemini-client.php` (lines ~60-140)
- **Product creation**: `models/class-aiwpg-product-model.php` (lines ~20-70)
- **AJAX handlers**: `controllers/class-aiwpg-products-controller.php`
- **Card HTML**: `assets/js/aiwpg-admin.js` (function `displayProducts()`)
- **Card CSS**: `assets/css/aiwpg-admin.css` (section "Product Cards")
- **Forms**: `views/admin-ai-generator-page.php`

---

## Adding New Product Fields

### Example: Add "Brand" Field

**Step 1: Update Gemini Prompt**

File: `models/class-aiwpg-gemini-client.php`

Find method `build_single_product_prompt()` (around line 60):

```php
// ADD "brand" to the JSON structure instruction
return "You are a professional e-commerce product content generator...

Use this exact structure:
{
  \"title\": \"...\",
  \"short_description\": \"...\",
  \"long_description\": \"...\",
  \"categories\": [...],
  \"tags\": [...],
  \"sku\": \"...\",
  \"stock_quantity\": 10,
  \"brand\": \"Infer the brand or use 'Generic'\"  // ADD THIS LINE
}
...
";
```

Do the same in `build_multi_product_prompt()`.

**Step 2: Update Product Model**

File: `models/class-aiwpg-product-model.php`

In method `create_product()` (around line 25):

```php
public function create_product($product_data) {
    // ... existing code ...
    
    // ADD: Save brand as product meta
    if (!empty($product_data['brand'])) {
        update_post_meta($product_id, '_aiwpg_brand', sanitize_text_field($product_data['brand']));
    }
    
    // ... rest of code ...
}
```

**Step 3: Display in Preview**

File: `assets/js/aiwpg-admin.js`

In function `displaySingleProductPreview()` (around line 120):

```javascript
const html = `
    // ... existing fields ...
    <div class="preview-field">
        <strong>Brand:</strong>
        <p>${escapeHtml(product.brand || 'N/A')}</p>
    </div>
    // ... rest of HTML ...
`;
```

**Step 4: Add to Edit Form**

File: `views/admin-products-list-page.php`

Add in the edit modal form (around line 100):

```php
<div class="form-group">
    <label for="edit-brand"><?php _e('Brand', 'ai-woo-product-generator'); ?></label>
    <input type="text" id="edit-brand" name="brand" class="regular-text">
</div>
```

Then in `assets/js/aiwpg-admin.js`, function `editProduct()`:

```javascript
// Populate form
$('#edit-brand').val(product.brand || '');

// In saveProductEdit():
const productData = {
    // ... existing fields ...
    brand: $('#edit-brand').val()
};
```

---

## Customizing Card Design

### Change Number of Columns

**Default**: 4 columns

File: `assets/css/aiwpg-admin.css` (around line 380)

```css
.aiwpg-products-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);  /* Change 4 to your number */
    gap: 20px;
}
```

For 3 columns:
```css
grid-template-columns: repeat(3, 1fr);
```

For 5 columns:
```css
grid-template-columns: repeat(5, 1fr);
```

### Add Ribbon/Badge to Cards

File: `assets/js/aiwpg-admin.js`, function `displayProducts()`:

```javascript
html += `
    <div class="product-card" data-product-id="${product.id}">
        ${product.featured ? '<div class="card-ribbon">Featured</div>' : ''}
        <div class="card-header">
            // ... rest
        </div>
    </div>
`;
```

Then add CSS in `aiwpg-admin.css`:

```css
.card-ribbon {
    position: absolute;
    top: 10px;
    right: -30px;
    background: #d63638;
    color: #fff;
    padding: 5px 40px;
    transform: rotate(45deg);
    font-size: 12px;
    font-weight: 600;
    z-index: 10;
}
```

### Change Card Colors

File: `assets/css/aiwpg-admin.css`

```css
/* Card background */
.product-card {
    background: #fff;  /* Change to any color */
}

/* Card hover effect */
.product-card:hover {
    background: #f9f9f9;  /* Slight gray on hover */
}

/* Price color */
.product-price {
    color: #2271b1;  /* Change to your brand color */
}
```

---

## Modifying Gemini Prompts

### Make Prompts More Specific

File: `models/class-aiwpg-gemini-client.php`

**Example: Focus on Tech Products**

```php
private function build_single_product_prompt($user_prompt) {
    return "You are a professional e-commerce content generator specializing in TECHNOLOGY products.

Product Description:
{$user_prompt}

Generate detailed technical specifications, highlight innovation, use tech-savvy language.

IMPORTANT INSTRUCTIONS:
// ... rest of prompt
";
}
```

**Example: Add SEO Requirements**

```php
\"title\": \"SEO-optimized title with primary keyword (50-60 characters)\",
\"short_description\": \"Meta description style, include CTA (150-160 characters)\",
\"long_description\": \"Use H2 headings, bullet points, include keywords naturally\",
```

### Change Response Language

To get responses in Arabic:

```php
private function build_single_product_prompt($user_prompt) {
    return "أنت مولد محتوى احترافي للمنتجات. 

وصف المنتج:
{$user_prompt}

يجب عليك إنشاء محتوى باللغة العربية فقط.

// ... rest in Arabic
";
}
```

### Adjust Creativity Level

Gemini doesn't expose temperature in this API version, but you can guide it:

```php
"Be creative but factual. Avoid exaggeration."
// OR
"Use persuasive, marketing-oriented language with emotional appeal."
```

---

## Changing Pagination Settings

### Change Products Per Page

**Method 1: Settings Page**

Users can change it in **AI Products → Settings → Products Per Page**

**Method 2: Default Value**

File: `ai-woo-product-generator.php`, method `activate()`:

```php
update_option('aiwpg_settings', array(
    'products_per_page' => 16,  // Changed from 12
    // ...
));
```

**Method 3: Hardcode in Controller**

File: `controllers/class-aiwpg-products-controller.php`, method `get_products()`:

```php
$per_page = isset($_POST['per_page']) ? intval($_POST['per_page']) : 16; // Changed from 12
```

### Change Autocomplete Results Limit

File: `controllers/class-aiwpg-products-controller.php`, method `search_products()`:

```php
$products = $this->product_model->search_products($search, 6); // Changed from 4
```

---

## Adding New Input Methods

### Example: Add "Import from URL" Tab

**Step 1: Add Tab to View**

File: `views/admin-ai-generator-page.php`

```php
<!-- Add to nav-tab-wrapper -->
<a href="#tab-url" class="nav-tab" data-tab="url">
    <?php _e('Import from URL', 'ai-woo-product-generator'); ?>
</a>

<!-- Add tab content after #tab-excel -->
<div id="tab-url" class="aiwpg-tab-content">
    <div class="aiwpg-card">
        <h2>Import Product from URL</h2>
        <form id="url-import-form">
            <div class="form-group">
                <label>Product URL</label>
                <input type="url" id="product-url" class="large-text" required>
            </div>
            <button type="submit" class="button button-primary">
                Import & Generate
            </button>
        </form>
    </div>
</div>
```

**Step 2: Add JavaScript Handler**

File: `assets/js/aiwpg-admin.js`

```javascript
function initUrlImport() {
    $('#url-import-form').on('submit', function(e) {
        e.preventDefault();
        const url = $('#product-url').val();
        
        // Scrape URL (you'd need a backend endpoint)
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_scrape_url',
                nonce: aiwpgData.nonce,
                url: url
            },
            success: function(response) {
                // Use scraped data as prompt
                generateSingleProduct(response.data.content);
            }
        });
    });
}

// Call in $(document).ready()
initUrlImport();
```

**Step 3: Add AJAX Handler**

File: `controllers/class-aiwpg-products-controller.php`

```php
public function __construct() {
    // ... existing actions ...
    add_action('wp_ajax_aiwpg_scrape_url', array($this, 'scrape_url'));
}

public function scrape_url() {
    check_ajax_referer('aiwpg_nonce', 'nonce');
    
    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error(array('message' => 'Permission denied'));
    }
    
    $url = esc_url_raw($_POST['url']);
    
    // Use wp_remote_get() to fetch page
    $response = wp_remote_get($url);
    $body = wp_remote_retrieve_body($response);
    
    // Extract product info (simple example)
    preg_match('/<title>(.*?)<\/title>/i', $body, $matches);
    $title = $matches[1] ?? '';
    
    wp_send_json_success(array(
        'content' => "Product: {$title}\nScrape more details as needed"
    ));
}
```

---

## Customizing Delete Logic

### Delete Only AI Products (Current Behavior)

Already implemented in `delete_all_ai_products()`.

### Delete Products by Date Range

File: `models/class-aiwpg-product-model.php`

Add new method:

```php
public function delete_products_by_date($start_date, $end_date) {
    $args = array(
        'post_type' => 'product',
        'posts_per_page' => -1,
        'date_query' => array(
            array(
                'after' => $start_date,
                'before' => $end_date,
                'inclusive' => true,
            ),
        ),
        'fields' => 'ids',
    );
    
    $product_ids = get_posts($args);
    $deleted = 0;
    
    foreach ($product_ids as $id) {
        if (!is_wp_error($this->delete_product($id, true))) {
            $deleted++;
        }
    }
    
    return $deleted;
}
```

### Add Confirmation Step to Delete

File: `assets/js/aiwpg-admin.js`, function `confirmDelete()`:

Change confirmation text requirement:

```javascript
Swal.fire({
    title: 'Delete Products?',
    html: 'Type <strong>CONFIRM DELETE</strong>:',  // More specific
    // ...
    preConfirm: (value) => {
        if (value !== 'CONFIRM DELETE') {  // Changed
            Swal.showValidationMessage('Incorrect confirmation');
            return false;
        }
        return value;
    }
});
```

---

## Debugging Tips

### Enable WordPress Debug Mode

File: `wp-config.php`

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

Errors will be logged to `wp-content/debug.log`.

### Debug AJAX Requests

File: `controllers/class-aiwpg-products-controller.php`

Add logging:

```php
public function generate_single_product() {
    error_log('AIWPG: Starting single product generation');
    error_log('AIWPG: Prompt - ' . print_r($_POST['prompt'], true));
    
    // ... existing code ...
    
    if (is_wp_error($result)) {
        error_log('AIWPG: Gemini Error - ' . $result->get_error_message());
    }
    
    // ... rest
}
```

Check `debug.log` for output.

### Debug Gemini API Calls

File: `models/class-aiwpg-gemini-client.php`

In `make_request()` method:

```php
error_log('AIWPG: Calling Gemini with key index: ' . $this->current_key_index);
error_log('AIWPG: Request body: ' . wp_json_encode($body));

// After response
error_log('AIWPG: Response code: ' . $response_code);
error_log('AIWPG: Response body: ' . substr($response_body, 0, 500));
```

### Test with Console

Browser console (F12):

```javascript
// Test AJAX manually
jQuery.post(aiwpgData.ajaxUrl, {
    action: 'aiwpg_generate_single',
    nonce: aiwpgData.nonce,
    prompt: 'Test product'
}, function(response) {
    console.log(response);
});
```

---

## Common Customizations

### 1. Auto-Publish Products

File: `models/class-aiwpg-product-model.php`, method `create_product()`:

```php
// Change from:
$product->set_status('draft');

// To:
$product->set_status('publish');
```

Or make it a setting (already implemented in settings page).

### 2. Add Default Price

File: `models/class-aiwpg-product-model.php`

```php
// In create_product()
if (!isset($product_data['price']) || empty($product_data['price'])) {
    $product->set_regular_price('9.99'); // Default price
}
```

### 3. Assign to Specific Category

File: `models/class-aiwpg-product-model.php`

```php
private function set_categories($product_id, $categories) {
    // Always add "AI Generated" category
    $ai_cat = get_term_by('name', 'AI Generated', 'product_cat');
    if (!$ai_cat) {
        $result = wp_insert_term('AI Generated', 'product_cat');
        $term_ids[] = $result['term_id'];
    } else {
        $term_ids[] = $ai_cat->term_id;
    }
    
    // ... existing code for other categories ...
}
```

### 4. Change Card Image Size

File: `assets/css/aiwpg-admin.css`

```css
.card-header img {
    height: 250px; /* Changed from 200px */
}
```

### 5. Add Product Type Support

Currently creates simple products. To support variable products:

File: `models/class-aiwpg-product-model.php`

```php
public function create_product($product_data) {
    // Detect product type
    $product_type = $product_data['type'] ?? 'simple';
    
    if ($product_type === 'variable') {
        $product = new WC_Product_Variable();
    } else {
        $product = new WC_Product_Simple();
    }
    
    // ... rest
}
```

### 6. Limit to Admin Only

File: `controllers/class-aiwpg-admin-controller.php`

```php
public function add_admin_menu() {
    add_menu_page(
        // ...
        'manage_options',  // Changed from 'manage_woocommerce'
        // ...
    );
}
```

And update all capability checks in controllers.

---

## Performance Tips

1. **Increase PHP Memory**: In `wp-config.php`:
   ```php
   define('WP_MEMORY_LIMIT', '512M');
   ```

2. **Optimize Images**: Use a plugin like Smush for product images

3. **Cache Products List**: Implement transient caching for product queries

4. **Limit Gemini Requests**: Add rate limiting if needed

5. **Database Indexing**: WooCommerce already indexes products, but monitor performance

---

## Support & Resources

- **WordPress Codex**: https://codex.wordpress.org/
- **WooCommerce Docs**: https://woocommerce.com/documentation/
- **Gemini API Docs**: https://ai.google.dev/docs
- **SweetAlert2 Docs**: https://sweetalert2.github.io/
- **Toastr Docs**: https://github.com/CodeSeven/toastr

---

## Contributing

If you make improvements:

1. Test thoroughly on a staging site
2. Document your changes
3. Keep coding standards (WordPress Coding Standards)
4. Add comments to complex logic
5. Update this developer-notes.md file

---

## License

This plugin is released under GPL v2 or later.

---

**Happy Coding! 🚀**
