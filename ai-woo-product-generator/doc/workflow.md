# AI Woo Product Generator - Workflow Documentation

## Overview

This document describes the complete workflow and data flow for each major operation in the AI Woo Product Generator plugin.

## Table of Contents

1. [Single Product Generation Workflow](#single-product-generation-workflow)
2. [Multiple Products (Textarea) Workflow](#multiple-products-textarea-workflow)
3. [Multiple Products (Excel) Workflow](#multiple-products-excel-workflow)
4. [Product Listing & Search Workflow](#product-listing--search-workflow)
5. [Product Editing Workflow](#product-editing-workflow)
6. [Delete Operations Workflow](#delete-operations-workflow)

---

## Single Product Generation Workflow

### User Journey

1. User navigates to **AI Products → Generate Products**
2. User clicks on **Single Product** tab
3. User enters a product description in the textarea
4. User clicks **Generate Product** button
5. System generates product using AI
6. User reviews generated product in preview area
7. User clicks **Save Product** to create WooCommerce product

### Data Flow Diagram

```
┌─────────────┐
│   User UI   │
│ (Browser)   │
└──────┬──────┘
       │ 1. Submit form with prompt
       ↓
┌──────────────────────────────────┐
│   aiwpg-admin.js                 │
│   generateSingleProduct()        │
│   - Validate input               │
│   - Show loading state           │
└──────┬───────────────────────────┘
       │ 2. AJAX POST
       │    action: aiwpg_generate_single
       │    nonce: security token
       │    prompt: user description
       ↓
┌──────────────────────────────────┐
│   WordPress AJAX Handler         │
│   wp-admin/admin-ajax.php        │
└──────┬───────────────────────────┘
       │ 3. Route to action
       ↓
┌──────────────────────────────────┐
│   Products Controller            │
│   generate_single_product()      │
│   - Verify nonce                 │
│   - Check permissions            │
│   - Sanitize input               │
└──────┬───────────────────────────┘
       │ 4. Call Gemini client
       ↓
┌──────────────────────────────────┐
│   Gemini Client                  │
│   generate_single_product()      │
│   - Build single-product prompt  │
│   - Call API with failover       │
└──────┬───────────────────────────┘
       │ 5. HTTP POST to Gemini API
       │    Endpoint: /generateContent
       │    Headers: X-goog-api-key
       │    Body: { contents: [...] }
       ↓
┌──────────────────────────────────┐
│   Google Gemini 2.0 Flash API    │
│   - Process prompt               │
│   - Generate product content     │
│   - Return JSON                  │
└──────┬───────────────────────────┘
       │ 6. Return response
       ↓
┌──────────────────────────────────┐
│   Gemini Client                  │
│   - Parse JSON response          │
│   - Clean markdown/extra text    │
│   - Validate required fields     │
│   - Set defaults (SKU, qty)      │
└──────┬───────────────────────────┘
       │ 7. Return product data
       ↓
┌──────────────────────────────────┐
│   Products Controller            │
│   - Wrap in success response     │
└──────┬───────────────────────────┘
       │ 8. JSON response
       ↓
┌──────────────────────────────────┐
│   aiwpg-admin.js                 │
│   - Store product in memory      │
│   - Display preview HTML         │
│   - Show Toastr notification     │
└──────┬───────────────────────────┘
       │ 9. User reviews and clicks Save
       ↓
┌──────────────────────────────────┐
│   aiwpg-admin.js                 │
│   saveSingleProduct()            │
└──────┬───────────────────────────┘
       │ 10. AJAX POST
       │     action: aiwpg_save_product
       │     product: JSON data
       ↓
┌──────────────────────────────────┐
│   Products Controller            │
│   save_product()                 │
└──────┬───────────────────────────┘
       │ 11. Call product model
       ↓
┌──────────────────────────────────┐
│   Product Model                  │
│   create_product()               │
│   - Create WC_Product_Simple     │
│   - Set title, descriptions, SKU │
│   - Set stock quantity/status    │
│   - Save to database             │
│   - Create/assign categories     │
│   - Create/assign tags           │
│   - Add _aiwpg_generated meta    │
└──────┬───────────────────────────┘
       │ 12. Return product ID
       ↓
┌──────────────────────────────────┐
│   Products Controller            │
│   - Return success response      │
└──────┬───────────────────────────┘
       │ 13. JSON response
       ↓
┌──────────────────────────────────┐
│   aiwpg-admin.js                 │
│   - Show success notification    │
│   - Hide preview                 │
│   - Reset form                   │
└──────┬───────────────────────────┘
       │
       ↓
┌──────────────┐
│  User sees   │
│  success     │
│  message     │
└──────────────┘
```

### Key Points

- **Single API Call**: Only one request to Gemini per generation
- **Failover**: If one API key fails, automatically tries the next
- **Preview First**: User can review before saving to database
- **Draft Status**: Products are saved as drafts by default for review
- **Metadata**: AI-generated products are marked with `_aiwpg_generated` meta

---

## Multiple Products (Textarea) Workflow

### User Journey

1. User navigates to **Multiple Products (Textarea)** tab
2. User enters multiple product descriptions (one per line)
3. Optional: User adds quantity using pipe separator (e.g., `Product name | 25`)
4. User clicks **Generate Products**
5. System processes all lines in **ONE** Gemini API call
6. User reviews all products in a table with checkboxes
7. User selects which products to save
8. User clicks **Save Selected Products**

### Data Flow

```
User Input (Textarea):
  Wireless headphones | 30
  Gaming mouse | 50
  USB cable
       ↓
JavaScript parses into:
  [
    { description: "Wireless headphones", quantity: 30 },
    { description: "Gaming mouse", quantity: 50 },
    { description: "USB cable", quantity: 10 }
  ]
       ↓
AJAX to: aiwpg_generate_multiple
       ↓
Products Controller:
  - Parses textarea into lines
  - Splits by pipe separator
  - Calls Gemini Client
       ↓
Gemini Client:
  - Builds MULTI-product prompt:
    "Generate products for:
     1. Wireless headphones | 30
     2. Gaming mouse | 50
     3. USB cable
     Return JSON with products array"
       ↓
Single Gemini API Call
       ↓
Gemini Returns:
  {
    "products": [
      { title: "...", sku: "...", ... },
      { title: "...", sku: "...", ... },
      { title: "...", sku: "...", ... }
    ]
  }
       ↓
Parse & validate each product
       ↓
Return array to frontend
       ↓
Display in preview table
       ↓
User selects products (checkboxes)
       ↓
AJAX to: aiwpg_save_products
       ↓
Loop through selected products
Create each as WooCommerce product
       ↓
Return summary (created count, errors)
```

### Important Notes

- **Efficiency**: All products generated in ONE API request
- **Batch Processing**: Products are saved in a batch operation
- **Error Handling**: If one product fails, others still save
- **Selection**: User can exclude products from saving via checkboxes

---

## Multiple Products (Excel) Workflow

### User Journey

1. User downloads Excel template
2. User fills template with product data
3. User uploads Excel file
4. JavaScript (SheetJS) parses Excel in browser
5. Parsed data sent to backend
6. Backend generates products via Gemini
7. User reviews and saves

### Data Flow

```
User clicks "Download Template"
       ↓
JavaScript (SheetJS) creates Excel:
  | ProductPrompt              | Quantity |
  | Wireless headphones...     | 30       |
  | Gaming mouse...            | 50       |
       ↓
User fills and uploads file
       ↓
JavaScript FileReader reads file
       ↓
SheetJS (XLSX.read) parses Excel
       ↓
Convert to JSON:
  [
    { ProductPrompt: "...", Quantity: 30 },
    { ProductPrompt: "...", Quantity: 50 }
  ]
       ↓
AJAX to: aiwpg_generate_excel
  Data: products_data (JSON string)
       ↓
Products Controller:
  - Receives parsed Excel data
  - Calls Gemini Client
       ↓
Gemini Client:
  - Builds multi-product prompt
  - Single API call
       ↓
Returns products array
       ↓
Display in preview table
       ↓
User saves selected products
```

### Benefits

- **Bulk Import**: Handle hundreds of products
- **Client-Side Parsing**: Excel processed in browser (no server upload needed for parsing)
- **Template**: Pre-formatted template ensures correct structure

---

## Product Listing & Search Workflow

### Loading Products

```
User visits "Products List" page
       ↓
JavaScript: loadProducts(page=1)
       ↓
AJAX to: aiwpg_get_products
  page: 1
  per_page: 12
  search: ""
       ↓
Products Controller → Product Model
       ↓
WP_Query:
  post_type: product
  posts_per_page: 12
  paged: 1
       ↓
Loop through products:
  - Get WooCommerce product object
  - Extract: id, title, image, price, stock, categories
       ↓
Return:
  {
    products: [...],
    total: 150,
    pages: 13,
    current_page: 1
  }
       ↓
JavaScript displays:
  - 4-column grid of product cards
  - Pagination controls
```

### Autocomplete Search

```
User types in search box: "headphone"
       ↓
Debounce (500ms wait)
       ↓
If query >= 2 characters:
  AJAX to: aiwpg_search_products
    search: "headphone"
       ↓
  Product Model searches (limit: 4)
       ↓
  Returns top 4 matching products
       ↓
  Display autocomplete dropdown:
    - Product image
    - Product title
    - Short description
    - Price
       ↓
User clicks result:
  - Close dropdown
  - Scroll to product card
  - Highlight card (2s animation)
  OR
  - Open View modal
```

### Pagination

```
User clicks page number (e.g., page 3)
       ↓
JavaScript: loadProducts(page=3)
       ↓
Same flow as initial load
       ↓
Update grid and pagination controls
```

---

## Product Editing Workflow

### View Product (Modal)

```
User clicks "View" button on card
       ↓
AJAX to: aiwpg_get_product
  product_id: 123
       ↓
Product Model:
  - Get WC_Product
  - Extract all fields
  - Get categories/tags
       ↓
Return full product data
       ↓
Display in modal:
  - Large image
  - Title
  - Full description
  - Price, SKU, stock
  - Categories, tags
```

### Edit Product (Modal)

```
User clicks "Edit" button
       ↓
AJAX to: aiwpg_get_product
       ↓
Populate form fields:
  - Title, price, SKU
  - Stock quantity/status
  - Short description
  - Categories (comma-separated)
  - Tags (comma-separated)
       ↓
User modifies fields
       ↓
User clicks "Save Changes"
       ↓
AJAX to: aiwpg_update_product
  product_id: 123
  product: { updated fields }
       ↓
Product Model:
  - Get WC_Product
  - Update changed fields
  - Update categories/tags
  - Save to database
       ↓
Return success
       ↓
Close modal
Reload products grid
Show success notification
```

---

## Delete Operations Workflow

### Delete Single Product

```
User clicks delete (if implemented)
       ↓
SweetAlert confirmation
       ↓
If confirmed:
  AJAX to: aiwpg_delete_product
    product_id: 123
       ↓
  Product Model:
    - Get product
    - Call $product->delete(force=true)
       ↓
  Return success
       ↓
  Remove card from grid
  Show notification
```

### Delete AI Products

```
User goes to Settings
User clicks "Delete AI Products"
       ↓
SweetAlert prompt:
  "Type DELETE to confirm"
       ↓
User types: DELETE
       ↓
AJAX to: aiwpg_delete_ai_products
  confirmation: "DELETE"
       ↓
Settings Controller:
  - Verify confirmation text
       ↓
Product Model:
  - Query all products with meta_key="_aiwpg_generated"
  - Loop and delete each
  - Count deleted
       ↓
Return: { deleted: 47 }
       ↓
Show success notification
Reload products grid
```

### Delete All Products

```
User clicks "Delete ALL Products"
       ↓
SweetAlert WARNING:
  "This deletes ALL WooCommerce products!
   Type DELETE to confirm"
       ↓
User types: DELETE
       ↓
AJAX to: aiwpg_delete_all_products
       ↓
Product Model:
  - Query ALL products
  - Loop and delete each
       ↓
Return deleted count
       ↓
Show confirmation
Clear products grid
```

---

## Error Handling Flow

### API Failover Example

```
Try Key 1 → Quota exceeded
       ↓
Try Key 2 → Rate limited
       ↓
Try Key 3 → Success!
       ↓
Return product data
```

If all keys fail:
```
Try Key 5 → Invalid key
       ↓
Return WP_Error:
  "All Gemini API keys failed"
       ↓
Controller returns JSON error
       ↓
Frontend shows Toastr error
```

### Network Error

```
AJAX request fails (timeout/network)
       ↓
jQuery error handler
       ↓
Toastr.error("Network error")
       ↓
Re-enable button
Reset loading state
```

---

## Performance Optimizations

1. **Single API Call**: Multi-product generation uses ONE Gemini request
2. **Pagination**: Products loaded in chunks (12 per page)
3. **Debounce**: Search has 500ms delay to reduce API calls
4. **AJAX**: No page reloads, smooth UX
5. **Client-Side Excel Parsing**: SheetJS processes Excel in browser
6. **Lazy Loading**: Assets only load on plugin pages

---

## Security Flow

Every AJAX request follows this security flow:

```
JavaScript sends:
  action: "aiwpg_..."
  nonce: "abc123..."
       ↓
PHP Controller:
  check_ajax_referer('aiwpg_nonce', 'nonce')
       ↓
  If invalid: die() with -1
       ↓
  current_user_can('manage_woocommerce')
       ↓
  If no permission: return error JSON
       ↓
  sanitize_text_field() / sanitize_textarea_field()
       ↓
  Process request
       ↓
  Return JSON with wp_send_json_success/error()
```

This ensures:
- CSRF protection via nonces
- Capability checks
- Input sanitization
- Proper JSON responses
