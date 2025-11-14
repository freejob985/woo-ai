# Installation & Quick Start Guide

## 🚀 Quick Setup (5 Minutes)

### Prerequisites Checklist

- [ ] WordPress 5.8 or higher installed
- [ ] WooCommerce plugin installed and activated
- [ ] PHP 7.4 or higher on your server
- [ ] Google Gemini API key(s) - [Get them here](https://ai.google.dev/)
- [ ] FTP access or WordPress admin access

---

## Step 1: Install the Plugin

### Option A: Manual Upload (Recommended)

1. **Download/Copy** the `ai-woo-product-generator` folder
2. **Connect via FTP** to your WordPress site
3. **Navigate** to `/wp-content/plugins/`
4. **Upload** the entire `ai-woo-product-generator` folder
5. **Verify** the structure looks like:
   ```
   wp-content/
   └── plugins/
       └── ai-woo-product-generator/
           ├── ai-woo-product-generator.php
           ├── controllers/
           ├── models/
           ├── views/
           ├── assets/
           └── doc/
   ```

### Option B: ZIP Upload via WordPress Admin

1. **Compress** the `ai-woo-product-generator` folder as a `.zip` file
2. **Login** to WordPress admin
3. **Navigate** to **Plugins → Add New**
4. **Click** "Upload Plugin" button
5. **Choose** the ZIP file
6. **Click** "Install Now"

---

## Step 2: Configure Gemini API Keys

### Get Your API Keys

1. Visit [Google AI Studio](https://ai.google.dev/)
2. Sign in with your Google account
3. Click **"Get API Key"**
4. Create a new project (or select existing)
5. Click **"Create API Key"**
6. **Copy** the generated key
7. **(Optional)** Create up to 4 more keys for redundancy

### Add Keys to Plugin

1. **Open** `ai-woo-product-generator.php` in a text editor
2. **Find** lines 30-34 (around there):
   ```php
   define('AIWPG_GEMINI_API_KEY_1', 'GEMINI_API_KEY_1_PLACEHOLDER');
   define('AIWPG_GEMINI_API_KEY_2', 'GEMINI_API_KEY_2_PLACEHOLDER');
   define('AIWPG_GEMINI_API_KEY_3', 'GEMINI_API_KEY_3_PLACEHOLDER');
   define('AIWPG_GEMINI_API_KEY_4', 'GEMINI_API_KEY_4_PLACEHOLDER');
   define('AIWPG_GEMINI_API_KEY_5', 'GEMINI_API_KEY_5_PLACEHOLDER');
   ```

3. **Replace** placeholders with your actual keys:
   ```php
   define('AIWPG_GEMINI_API_KEY_1', 'AIzaSyD7jSzV7S-XwRa8L90KVBxM08g7LSMDeGk');
   define('AIWPG_GEMINI_API_KEY_2', 'AIzaSyCTYH7rvcxwjemRqYO1_zy6fftpXtJ7x7s');
   // ... add your keys
   ```

4. **Save** the file
5. **Re-upload** if you edited locally

**Note**: If you only have one key, that's fine! The plugin will use it. The failover only activates if you have multiple keys.

---

## Step 3: Activate the Plugin

1. **Login** to WordPress admin
2. **Navigate** to **Plugins → Installed Plugins**
3. **Find** "AI Woo Product Generator"
4. **Click** "Activate"

You should see a success message: "Plugin activated."

---

## Step 4: Verify Installation

### Check Menu

You should now see **"AI Products"** in the WordPress admin sidebar with a products icon.

### Check API Keys Status

1. **Navigate** to **AI Products → Settings**
2. **Scroll** to "Gemini API Keys" section
3. **Verify** your configured keys show as "Configured" (green checkmark)

If you see "Not Configured" (yellow warning), double-check your keys.

---

## Step 5: Generate Your First Product! 🎉

### Test with a Single Product

1. **Navigate** to **AI Products → Generate Products**
2. **Ensure** "Single Product" tab is active
3. **Enter** a product description:
   ```
   Premium wireless Bluetooth headphones with active noise cancellation,
   40-hour battery life, comfortable over-ear design, and premium sound
   quality. Perfect for travel, work, and daily use.
   ```
4. **Click** "Generate Product"
5. **Wait** 5-10 seconds for AI to generate content
6. **Review** the generated product:
   - Title
   - Short Description
   - Long Description
   - Categories
   - Tags
   - SKU
   - Stock Quantity
7. **Click** "Save Product"
8. **Success!** Check your WooCommerce products

### Verify in WooCommerce

1. **Navigate** to **Products → All Products** (WooCommerce)
2. **Find** your newly created product (will be a Draft by default)
3. **Click** to edit and verify all fields are populated
4. **Publish** when ready!

---

## Common Setup Issues & Solutions

### Issue 1: Plugin won't activate

**Error**: "The plugin does not have a valid header."

**Solution**: 
- Ensure the main file is named exactly `ai-woo-product-generator.php`
- Verify the file structure is correct (not nested in extra folders)

### Issue 2: "WooCommerce is required" message

**Solution**:
1. Install WooCommerce: **Plugins → Add New → Search "WooCommerce"**
2. Activate WooCommerce
3. Complete WooCommerce setup wizard
4. Return to activate this plugin

### Issue 3: "All Gemini API keys failed"

**Possible Causes**:
- Invalid API keys
- Copy/paste error (extra spaces)
- Keys not enabled for Gemini API
- Quota exceeded

**Solutions**:
1. **Verify** keys are copied exactly (no extra spaces)
2. **Check** [Google AI Studio](https://ai.google.dev/) for key status
3. **Ensure** Gemini 2.0 Flash API is enabled
4. **Test** keys using Google's API playground
5. **Generate** new keys if needed

### Issue 4: Menu doesn't appear

**Solution**:
- **Check** user role: Must be Administrator or have `manage_woocommerce` capability
- **Clear** browser cache
- **Try** a different browser
- **Check** for JavaScript errors in browser console (F12)

### Issue 5: JavaScript not loading

**Solution**:
1. **Navigate** to **AI Products → Generate Products**
2. **Open** browser console (F12 → Console tab)
3. **Check** for errors
4. **Common fix**: Clear WordPress cache (if using caching plugin)
5. **Try**: Disable other plugins temporarily to check for conflicts

---

## Next Steps

### Explore All Features

- **Multiple Products (Textarea)**: Generate 10-50 products from a list
- **Excel Import**: Bulk import hundreds of products
- **Products List**: View, search, edit products with beautiful UI
- **Settings**: Configure auto-publish, pagination, and more

### Recommended Workflow

1. **Test** with 1-2 products first
2. **Adjust** Gemini prompts if needed (see developer-notes.md)
3. **Generate** in batches (10-20 products at a time)
4. **Review** products before publishing
5. **Add** product images manually or via another plugin
6. **Publish** when satisfied

### Best Practices

- **Write detailed prompts** - More context = better AI output
- **Review before publishing** - AI is smart but not perfect
- **Use categories wisely** - AI suggests, but you can customize
- **Set proper pricing** - Add prices via bulk edit or individually
- **Add images** - Use WordPress media library or WooCommerce bulk tools

---

## Advanced Configuration (Optional)

### Increase PHP Memory Limit

If handling large batches, add to `wp-config.php`:

```php
define('WP_MEMORY_LIMIT', '512M');
```

### Enable Debug Mode (for troubleshooting)

Add to `wp-config.php`:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

Check `wp-content/debug.log` for errors.

### Customize Products Per Page

**Method 1**: Via Settings
- **AI Products → Settings → Products Per Page**

**Method 2**: Via Code
- Edit `ai-woo-product-generator.php`, line ~60:
  ```php
  'products_per_page' => 20, // Change from 12
  ```

---

## File Permissions (If FTP Upload)

Ensure correct permissions:

```bash
chmod 755 ai-woo-product-generator
chmod 644 ai-woo-product-generator.php
chmod -R 755 controllers models views
chmod -R 644 assets/css/* assets/js/*
```

Or simply:
```bash
find ai-woo-product-generator -type d -exec chmod 755 {} \;
find ai-woo-product-generator -type f -exec chmod 644 {} \;
```

---

## Uninstallation (If Needed)

### Deactivate & Delete

1. **AI Products → Settings → Delete AI Products** (optional: clean up first)
2. **Plugins → Installed Plugins**
3. **Deactivate** the plugin
4. **Delete** the plugin
5. **(Optional)** Manually delete via FTP if needed

### Data Cleanup

The plugin stores:
- **Products**: Standard WooCommerce products (will remain unless deleted)
- **Settings**: `aiwpg_settings` option (auto-deleted on uninstall)
- **Meta**: `_aiwpg_generated` meta on products (will remain)

To fully remove AI-generated products:
1. **Before uninstalling**: Use "Delete AI Products" in Settings
2. Or **manually**: Delete products with `_aiwpg_generated` meta key

---

## Support Resources

- **README**: [README.md](../README.md) - Overview and features
- **Architecture**: [doc/architecture.md](architecture.md) - Technical details
- **Workflow**: [doc/workflow.md](workflow.md) - Data flow diagrams
- **Developer Guide**: [doc/developer-notes.md](developer-notes.md) - Customization
- **Excel Template**: [doc/excel-template.md](excel-template.md) - Import details

---

## Video Walkthrough (Conceptual)

If creating a video tutorial, cover:

1. **0:00-1:00** - Introduction & Requirements
2. **1:00-2:00** - Installation (FTP method)
3. **2:00-3:30** - Getting Gemini API keys
4. **3:30-4:30** - Configuring keys in plugin
5. **4:30-5:00** - Activation & verification
6. **5:00-7:00** - Generating first product (single mode)
7. **7:00-9:00** - Bulk generation (textarea mode)
8. **9:00-11:00** - Excel import demo
9. **11:00-13:00** - Managing products (list, search, edit)
10. **13:00-15:00** - Settings & delete operations

---

## Troubleshooting Checklist

If something doesn't work:

- [ ] WordPress version is 5.8+
- [ ] PHP version is 7.4+
- [ ] WooCommerce is installed and active
- [ ] Plugin files uploaded to correct location
- [ ] API keys configured correctly (no typos)
- [ ] User has `manage_woocommerce` capability
- [ ] Browser JavaScript is enabled
- [ ] No JavaScript console errors
- [ ] WordPress debug log checked (if enabled)
- [ ] Other plugins temporarily disabled (test for conflicts)
- [ ] WordPress and WooCommerce updated to latest versions

---

## Success Indicators

You know everything is working when:

✅ **AI Products** menu appears in admin sidebar  
✅ API keys show as "Configured" in Settings  
✅ Test product generates in 5-10 seconds  
✅ Generated product appears in WooCommerce → Products  
✅ Products List page loads with search and cards  
✅ Edit modal opens and saves changes  

---

## Get Help

If you're stuck:

1. **Re-read this guide** carefully
2. **Check documentation** in `/doc` folder
3. **Enable debug mode** and check logs
4. **Test** with a different browser
5. **Verify** server requirements

---

**Congratulations! You're ready to generate products with AI! 🎉**

Start with a few test products, then scale up to bulk operations. Happy generating!
