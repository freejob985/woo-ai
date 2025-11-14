# AI Woo Product Generator

> **Professional WordPress plugin for generating WooCommerce products using Google Gemini 2.0 Flash AI**

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-green.svg)
![WooCommerce](https://img.shields.io/badge/WooCommerce-Required-purple.svg)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-blue.svg)

---

## 📋 Table of Contents

- [Features](#-features)
- [Requirements](#-requirements)
- [Installation](#-installation)
- [Configuration](#-configuration)
- [Usage](#-usage)
- [Architecture](#-architecture)
- [Documentation](#-documentation)
- [Screenshots](#-screenshots)
- [FAQ](#-faq)
- [License](#-license)

---

## ✨ Features

### 🤖 AI-Powered Product Generation
- **Google Gemini 2.0 Flash Integration** - Leverages cutting-edge AI for natural product content
- **Single Product Mode** - Generate one product from a simple description
- **Bulk Textarea Mode** - Create multiple products from a list (one per line)
- **Excel Import Mode** - Upload spreadsheet for mass product generation
- **Smart Content Creation** - AI generates titles, descriptions, categories, tags, and SKUs

### 🎨 Professional UI
- **4-Column Card Grid** - Beautiful, responsive product display
- **Real-time Search** - Instant autocomplete with product images
- **View/Edit Modals** - Quick product preview and editing
- **AJAX Operations** - Smooth, no-reload user experience
- **SweetAlert Confirmations** - Beautiful, user-friendly dialogs
- **Toastr Notifications** - Clean success/error messages

### ⚡ Advanced Features
- **5-Key Failover System** - Automatic API key rotation for reliability
- **Preview Before Save** - Review AI-generated content before creating products
- **Selective Saving** - Choose which products to save via checkboxes
- **Pagination** - Efficient handling of large product catalogs
- **Bulk Operations** - Delete all products or only AI-generated ones
- **MVC Architecture** - Clean, maintainable code structure

### 🔒 Security
- WordPress nonce verification on all AJAX requests
- Capability checks (requires `manage_woocommerce`)
- Input sanitization and output escaping
- Destructive actions require typed confirmation

---

## 📦 Requirements

- **WordPress** 5.8 or higher
- **PHP** 7.4 or higher
- **WooCommerce** plugin (active)
- **Google Gemini API Key** ([Get one here](https://ai.google.dev/))

---

## 🚀 Installation

### Method 1: Manual Installation

1. Download the plugin folder `ai-woo-product-generator`
2. Upload to `wp-content/plugins/`
3. Activate through WordPress admin: **Plugins → Installed Plugins**
4. Configure API keys (see Configuration section)

### Method 2: ZIP Upload

1. Compress the `ai-woo-product-generator` folder as a `.zip` file
2. In WordPress admin: **Plugins → Add New → Upload Plugin**
3. Select the ZIP file and click **Install Now**
4. Click **Activate Plugin**

---

## ⚙️ Configuration

### Step 1: Get Gemini API Keys

1. Visit [Google AI Studio](https://ai.google.dev/)
2. Create a new project
3. Generate API keys (you can create up to 5 for redundancy)

### Step 2: Configure Keys

Edit `ai-woo-product-generator.php` (around line 30):

```php
define('AIWPG_GEMINI_API_KEY_1', 'AIzaSyD7jSzV7S-XwRa8L90KVBxM08g7LSMDeGk');
define('AIWPG_GEMINI_API_KEY_2', 'AIzaSyCTYH7rvcxwjemRqYO1_zy6fftpXtJ7x7s');
define('AIWPG_GEMINI_API_KEY_3', 'AIzaSyCwYAwZIqKE_727iTqIbYWLBvrt8ebW-0k');
define('AIWPG_GEMINI_API_KEY_4', 'AIzaSyC2uWuYocXExJfqQxeBaV90ZIvdx1EibCc');
define('AIWPG_GEMINI_API_KEY_5', 'AIzaSyDa-Ad3iE6JwBMy5mg9me2vfXbrdI3bLQo');
```

**Note**: The plugin automatically switches to the next key if one fails (quota exceeded, rate limit, etc.)

### Step 3: Plugin Settings

Navigate to **AI Products → Settings** to configure:

- **Products Per Page** - Number of products displayed in list view (default: 12)
- **Default Stock Status** - Stock status for new products (default: In Stock)
- **Auto-Publish** - Publish products automatically or save as drafts

---

## 📖 Usage

### Generate Single Product

1. Go to **AI Products → Generate Products**
2. Select **Single Product** tab
3. Enter product description, e.g.:
   ```
   Premium wireless Bluetooth headphones with active noise cancellation,
   40-hour battery life, and premium sound quality. Perfect for travel
   and daily commuting.
   ```
4. Click **Generate Product**
5. Review the AI-generated content:
   - Title
   - Short Description
   - Full Description
   - Categories
   - Tags
   - SKU
   - Stock Quantity
6. Click **Save Product** to create in WooCommerce

### Generate Multiple Products (Textarea)

1. Select **Multiple Products (Textarea)** tab
2. Enter one product per line:
   ```
   Wireless gaming mouse with RGB lighting | 50
   USB-C charging cable 2 meters | 100
   Smartphone protective case
   ```
   
   **Format**: `Product description | Quantity (optional)`

3. Click **Generate Products**
4. All products are generated in **ONE** API request
5. Review in table, select which to save
6. Click **Save Selected Products**

### Generate Multiple Products (Excel)

1. Select **Multiple Products (Excel)** tab
2. Click **Download Excel Template**
3. Fill the template:
   
   | ProductPrompt                          | Quantity |
   |----------------------------------------|----------|
   | Wireless Bluetooth speaker waterproof  | 30       |
   | Laptop stand adjustable aluminum       | 45       |
   | Screen protector tempered glass        | 200      |

4. Upload the completed Excel file
5. Products are generated and displayed in a table
6. Select which products to save
7. Click **Save Selected Products**

### View & Manage Products

1. Go to **AI Products → Products List**
2. Use the **search bar** for instant autocomplete search
3. Products display in a **4-column responsive grid**
4. Click **View** to see full product details in a modal
5. Click **Edit** to modify product directly
6. Use **pagination** to navigate through products

### Delete Products

Navigate to **AI Products → Settings**:

- **Delete AI Products** - Removes only products created by this plugin
- **Delete ALL Products** - Removes ALL WooCommerce products (⚠️ Use with caution!)

Both require typing "DELETE" to confirm.

---

## 🏗️ Architecture

### MVC Structure

```
ai-woo-product-generator/
├── controllers/          # Application logic & AJAX handlers
├── models/              # Data layer (Gemini API, WooCommerce)
├── views/               # Admin page templates
├── assets/
│   ├── css/            # Styling
│   └── js/             # Frontend logic
└── doc/                # Complete documentation
```

### Key Components

- **Gemini Client** - Handles AI API calls with 5-key failover
- **Product Model** - WooCommerce CRUD operations
- **Controllers** - Process AJAX requests, security checks
- **Views** - Admin UI with tabs, modals, forms
- **JavaScript** - AJAX, SweetAlert, Toastr, autocomplete
- **CSS** - Responsive grid, cards, modals

### Data Flow

```
User Input → AJAX → Controller → Gemini Client → Gemini API
                                       ↓
                                 Parse Response
                                       ↓
                              Product Model → WooCommerce
                                       ↓
                                 Return Success
                                       ↓
                              Update UI (Toastr)
```

---

## 📚 Documentation

Complete documentation is available in the `/doc` folder:

- **[architecture.md](doc/architecture.md)** - Detailed system architecture, components, and configuration
- **[workflow.md](doc/workflow.md)** - Step-by-step data flow diagrams for all operations
- **[developer-notes.md](doc/developer-notes.md)** - Customization guide, common tasks, debugging tips

### Quick Links

- **Add New Fields**: See [developer-notes.md#adding-new-product-fields](doc/developer-notes.md#adding-new-product-fields)
- **Customize Card Design**: See [developer-notes.md#customizing-card-design](doc/developer-notes.md#customizing-card-design)
- **Modify AI Prompts**: See [developer-notes.md#modifying-gemini-prompts](doc/developer-notes.md#modifying-gemini-prompts)

---

## 🖼️ Screenshots

### Generate Single Product
Professional interface for creating one product with AI assistance.

### Multiple Products (Textarea)
Bulk product generation from simple text list.

### Multiple Products (Excel)
Enterprise-grade Excel import for mass product creation.

### Products List
Beautiful 4-column grid with search and quick actions.

### Edit Product Modal
Quick inline editing without leaving the page.

### Settings Page
Comprehensive configuration and management options.

---

## ❓ FAQ

### How many products can I generate at once?

There's no hard limit, but we recommend:
- **Textarea mode**: Up to 50 products per batch
- **Excel mode**: Up to 200 products per batch

Larger batches depend on your Gemini API quota.

### What happens if an API key fails?

The plugin automatically tries the next key. With 5 keys configured, you have excellent redundancy. If all keys fail, you'll see a clear error message.

### Can I edit AI-generated products?

Yes! Use the **Edit** button on any product card to modify:
- Title, price, SKU
- Stock quantity and status
- Descriptions
- Categories and tags

### Are products published immediately?

By default, products are saved as **drafts** for review. Enable **Auto-Publish** in settings to publish automatically.

### Can I use this for other languages?

Yes! Modify the Gemini prompts in `models/class-aiwpg-gemini-client.php` to request content in your language.

### How do I delete only AI-generated products?

Go to **AI Products → Settings → Delete AI Products**. This only removes products created by this plugin (marked with `_aiwpg_generated` meta key).

### What if I don't have 5 API keys?

You can use just one key. Configure `AIWPG_GEMINI_API_KEY_1` and leave the others as placeholders.

### Can I customize the card design?

Absolutely! See [developer-notes.md](doc/developer-notes.md) for detailed customization instructions.

---

## 🔧 Troubleshooting

### "All Gemini API keys failed"

**Causes**:
- Invalid API keys
- Quota exceeded
- Network issues

**Solutions**:
1. Verify keys are correct in `ai-woo-product-generator.php`
2. Check your Gemini API quota at [Google AI Studio](https://ai.google.dev/)
3. Try generating a single product to test

### Products not appearing in WooCommerce

**Check**:
1. Products are saved as drafts by default - check **Products → All Products** in WooCommerce
2. Enable **Auto-Publish** in plugin settings
3. Verify WooCommerce is active

### Search/Autocomplete not working

**Check**:
1. JavaScript console for errors (F12 in browser)
2. Ensure jQuery is loaded
3. Check nonce is valid

Enable debug mode in `wp-config.php`:
```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

Check `wp-content/debug.log` for errors.

---

## 🤝 Contributing

Contributions are welcome! Please:

1. Test changes thoroughly on a staging site
2. Follow WordPress Coding Standards
3. Document new features
4. Update relevant documentation files

---

## 📄 License

This plugin is released under the **GPL v2 or later** license.

```
This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
```

---

## 🙏 Credits

### External Libraries

- **[SweetAlert2](https://sweetalert2.github.io/)** - Beautiful confirmations
- **[Toastr](https://github.com/CodeSeven/toastr)** - Elegant notifications  
- **[SheetJS](https://sheetjs.com/)** - Excel file processing

### Powered By

- **[Google Gemini 2.0 Flash](https://ai.google.dev/)** - Advanced AI model
- **[WooCommerce](https://woocommerce.com/)** - E-commerce platform
- **[WordPress](https://wordpress.org/)** - Content management system

---

## 📞 Support

For questions, issues, or feature requests:

1. Check the [Documentation](doc/)
2. Review [FAQ](#-faq)
3. Check [Troubleshooting](#-troubleshooting)

---

## 🎯 Roadmap

### ✨ Version 1.1.0 - NEW! (November 14, 2025)

**Enhanced Products List Page:**
- [x] **Statistics Dashboard** - 4 beautiful cards with animated metrics
- [x] **Modern Product Cards** - Enhanced design with gradients and animations
- [x] **Improved Pagination** - Circular buttons with active state effects
- [x] **Stock Value Tracking** - Real-time inventory value calculation

See [UPDATES.md](UPDATES.md) for full changelog and [COMPARISON.md](COMPARISON.md) for before/after details.

### Future Enhancements

- [ ] Support for variable products
- [ ] Image generation integration
- [ ] Bulk product updates
- [ ] CSV import/export
- [ ] Product templates
- [ ] Multi-language interface
- [ ] Product duplication
- [ ] Advanced filtering
- [ ] Chart visualization for statistics
- [ ] Export statistics to PDF

---

**Made with ❤️ for the WordPress & WooCommerce community**

---

## ⭐ Quick Start

```bash
# 1. Install
cd wp-content/plugins/
# Place the ai-woo-product-generator folder here

# 2. Configure
nano ai-woo-product-generator/ai-woo-product-generator.php
# Add your Gemini API keys

# 3. Activate
# WordPress Admin → Plugins → Activate "AI Woo Product Generator"

# 4. Start Generating!
# AI Products → Generate Products
```

**Enjoy automated product creation! 🚀**
