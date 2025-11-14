# AI Woo Product Generator - Architecture Documentation

## Overview

The AI Woo Product Generator is a WordPress plugin that leverages Google Gemini 2.0 Flash AI to automatically generate complete WooCommerce product content. The plugin follows an MVC (Model-View-Controller) architecture pattern for clean separation of concerns and maintainability.

## Folder Structure

```
ai-woo-product-generator/
├── ai-woo-product-generator.php    # Main plugin file (bootstrap)
├── controllers/                     # Application logic layer
│   ├── class-aiwpg-admin-controller.php
│   ├── class-aiwpg-products-controller.php
│   └── class-aiwpg-settings-controller.php
├── models/                          # Data layer
│   ├── class-aiwpg-gemini-client.php
│   └── class-aiwpg-product-model.php
├── views/                           # Presentation layer
│   ├── admin-ai-generator-page.php
│   ├── admin-products-list-page.php
│   └── admin-settings-page.php
├── assets/                          # Static assets
│   ├── css/
│   │   └── aiwpg-admin.css
│   └── js/
│       └── aiwpg-admin.js
└── doc/                             # Documentation
    ├── architecture.md
    ├── workflow.md
    └── developer-notes.md
```

## Core Components

### 1. Main Plugin File (`ai-woo-product-generator.php`)

**Purpose**: Bootstrap the plugin and initialize all components.

**Key Responsibilities**:
- Define plugin constants (paths, URLs, version, API keys)
- Load dependencies (models, controllers)
- Register activation/deactivation hooks
- Check for WooCommerce dependency
- Initialize controllers on `plugins_loaded` hook

**Important Constants**:
```php
AIWPG_VERSION                 // Plugin version
AIWPG_PLUGIN_DIR             // Absolute path to plugin directory
AIWPG_PLUGIN_URL             // URL to plugin directory
AIWPG_GEMINI_API_KEY_1-5     // Gemini API keys (placeholders)
```

### 2. Models Layer

#### a) `AIWPG_Gemini_Client` (models/class-aiwpg-gemini-client.php)

**Purpose**: Handle all communication with Google Gemini 2.0 Flash API.

**Key Features**:
- **5-Key Failover System**: Automatically tries the next API key if one fails
- **Single Product Generation**: `generate_single_product($prompt)` - Returns one product
- **Multi-Product Generation**: `generate_multiple_products($prompts)` - Returns array of products
- **Smart Prompt Building**: Creates different prompts for single vs. multiple products
- **JSON Response Parsing**: Cleans and validates Gemini responses
- **Error Handling**: Returns `WP_Error` objects on failure

**API Endpoint**:
```
https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent
```

**Request Format**:
```php
array(
    'contents' => array(
        array(
            'parts' => array(
                array('text' => $prompt)
            )
        )
    )
)
```

**Expected Response Format (Single)**:
```json
{
  "title": "Product Name",
  "short_description": "Brief description",
  "long_description": "Detailed description",
  "categories": ["Category1", "Category2"],
  "tags": ["tag1", "tag2"],
  "sku": "UNIQUE-SKU",
  "stock_quantity": 10
}
```

**Expected Response Format (Multiple)**:
```json
{
  "products": [
    { /* product 1 */ },
    { /* product 2 */ }
  ]
}
```

#### b) `AIWPG_Product_Model` (models/class-aiwpg-product-model.php)

**Purpose**: Handle all WooCommerce product CRUD operations.

**Key Methods**:
- `create_product($product_data)` - Create WooCommerce product
- `update_product($product_id, $product_data)` - Update existing product
- `get_product($product_id)` - Retrieve product data
- `get_products($page, $per_page, $search)` - Get paginated products
- `search_products($search, $limit)` - Search for autocomplete
- `delete_product($product_id, $force)` - Delete single product
- `delete_all_ai_products()` - Delete all AI-generated products
- `delete_all_products()` - Delete all WooCommerce products

**Product Identification**:
All AI-generated products are marked with meta key `_aiwpg_generated` containing the timestamp of creation.

### 3. Controllers Layer

#### a) `AIWPG_Admin_Controller` (controllers/class-aiwpg-admin-controller.php)

**Purpose**: Manage admin menu, pages, and asset loading.

**Key Responsibilities**:
- Register admin menu and submenus
- Enqueue CSS and JavaScript files
- Load external libraries (SweetAlert, Toastr, SheetJS)
- Localize JavaScript with AJAX URL and nonces
- Render view templates

**Admin Menu Structure**:
```
AI Products (main menu)
├── Generate Products (generator page)
├── Products List (list page)
└── Settings (settings page)
```

#### b) `AIWPG_Products_Controller` (controllers/class-aiwpg-products-controller.php)

**Purpose**: Handle all AJAX requests for product operations.

**AJAX Actions**:
- `aiwpg_generate_single` - Generate single product
- `aiwpg_generate_multiple` - Generate multiple products from textarea
- `aiwpg_generate_excel` - Generate products from Excel file
- `aiwpg_save_product` - Save single product
- `aiwpg_save_products` - Save multiple products
- `aiwpg_get_products` - Get paginated products
- `aiwpg_search_products` - Search products (autocomplete)
- `aiwpg_get_product` - Get single product details
- `aiwpg_update_product` - Update product
- `aiwpg_delete_product` - Delete product

**Security**:
- All actions verify nonce: `check_ajax_referer('aiwpg_nonce', 'nonce')`
- All actions check capability: `current_user_can('manage_woocommerce')`

#### c) `AIWPG_Settings_Controller` (controllers/class-aiwpg-settings-controller.php)

**Purpose**: Handle settings and bulk delete operations.

**AJAX Actions**:
- `aiwpg_save_settings` - Save plugin settings
- `aiwpg_delete_all_products` - Delete all WooCommerce products
- `aiwpg_delete_ai_products` - Delete only AI-generated products

**Settings Stored**:
- `products_per_page` - Number of products per page
- `default_stock_status` - Default stock status for new products
- `auto_publish` - Whether to auto-publish products

### 4. Views Layer

#### a) `admin-ai-generator-page.php`

**Purpose**: Product generation interface with 3 input modes.

**Features**:
- **Tab 1: Single Product** - Textarea for one product description
- **Tab 2: Multiple (Textarea)** - One product per line with optional quantity
- **Tab 3: Multiple (Excel)** - Upload Excel file with product data
- Preview areas for generated products before saving
- Checkboxes to select which products to save

#### b) `admin-products-list-page.php`

**Purpose**: Display all products in a professional card grid.

**Features**:
- 4-column responsive card grid
- Search bar with autocomplete (shows 4 results)
- Product cards showing image, title, price, stock, categories
- View modal (display product details)
- Edit modal (modify product fields)
- Pagination controls

#### c) `admin-settings-page.php`

**Purpose**: Plugin configuration and management.

**Features**:
- General settings form
- API keys status display
- Danger zone with delete operations
- SweetAlert confirmation for destructive actions

### 5. Assets

#### a) JavaScript (`assets/js/aiwpg-admin.js`)

**Key Features**:
- All AJAX operations using jQuery
- SweetAlert2 for confirmations
- Toastr for notifications
- SheetJS for Excel file parsing
- Debounced search input
- Modal management
- Pagination handling

**Global Variables**:
- `aiwpgData.ajaxUrl` - WordPress AJAX URL
- `aiwpgData.nonce` - Security nonce
- `aiwpgData.strings` - Localized strings

#### b) CSS (`assets/css/aiwpg-admin.css`)

**Key Features**:
- Responsive 4-column grid (adapts to 3, 2, 1 columns)
- Professional card design with hover effects
- Modal styling
- Form layouts
- WordPress admin theme integration

## Configuration

### Gemini API Keys

Configure API keys in the main plugin file:

```php
define('AIWPG_GEMINI_API_KEY_1', 'your-key-here');
define('AIWPG_GEMINI_API_KEY_2', 'your-key-here');
define('AIWPG_GEMINI_API_KEY_3', 'your-key-here');
define('AIWPG_GEMINI_API_KEY_4', 'your-key-here');
define('AIWPG_GEMINI_API_KEY_5', 'your-key-here');
```

The plugin will automatically try each key in sequence if one fails (quota exceeded, rate limit, etc.).

## Security Features

1. **Nonce Verification**: All AJAX requests verify WordPress nonces
2. **Capability Checks**: Only users with `manage_woocommerce` capability can use the plugin
3. **Input Sanitization**: All user inputs are sanitized using WordPress functions
4. **Output Escaping**: All output is escaped to prevent XSS
5. **Confirmation Dialogs**: Destructive actions require typing "DELETE" to confirm

## Dependencies

### Required:
- WordPress 5.8+
- PHP 7.4+
- WooCommerce (active)

### External Libraries (CDN):
- SweetAlert2 v11 (confirmations)
- Toastr v2.1.4 (notifications)
- SheetJS v0.20.0 (Excel parsing)

## Database

The plugin uses standard WordPress/WooCommerce tables:
- `wp_posts` - Product posts
- `wp_postmeta` - Product metadata (including `_aiwpg_generated` marker)
- `wp_term_relationships` - Product categories and tags
- `wp_options` - Plugin settings (`aiwpg_settings`)

No custom tables are created.

## Performance Considerations

1. **Pagination**: Products are loaded in pages (default 12 per page)
2. **AJAX Loading**: All operations are asynchronous to prevent page reloads
3. **Debounced Search**: Search input has 500ms debounce to reduce API calls
4. **Lazy Asset Loading**: Scripts only load on plugin pages

## Error Handling

All errors are returned as `WP_Error` objects or JSON responses with:
```json
{
  "success": false,
  "data": {
    "message": "Error description"
  }
}
```

Errors are displayed to users via Toastr notifications.
