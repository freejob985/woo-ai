# Excel Template Documentation

## Purpose

This file documents the Excel template format used for bulk product import in the AI Woo Product Generator plugin.

## Template Structure

The Excel template consists of a simple spreadsheet with two columns:

| Column Name    | Description                                      | Required | Example                                    |
|---------------|--------------------------------------------------|----------|--------------------------------------------|
| ProductPrompt | Product description or name                      | Yes      | "Wireless Bluetooth headphones with ANC"   |
| Quantity      | Stock quantity for the product                   | No       | 30                                         |

## Sample Template

```
ProductPrompt                                           | Quantity
-------------------------------------------------------|----------
Wireless Bluetooth headphones with noise cancellation  | 25
Gaming mouse with RGB lighting and programmable buttons| 50
USB-C fast charging cable 2 meters                     | 100
Smartphone protective case with drop protection        | 150
Laptop stand adjustable aluminum                       | 35
Screen protector tempered glass                        | 200
```

## How It Works

1. **User downloads the template** via the "Download Excel Template" button
2. **JavaScript (SheetJS) generates** the template with sample data
3. **User fills the template** with their product data
4. **User uploads the file** via the Excel upload form
5. **JavaScript reads the file** using SheetJS in the browser
6. **Parsed data is sent** to the backend as JSON
7. **Backend processes** all rows in a single Gemini API request

## JavaScript Template Generation

The template is generated using SheetJS in `assets/js/aiwpg-admin.js`:

```javascript
function initTemplateDownload() {
    $('#download-template').on('click', function(e) {
        e.preventDefault();
        
        const wb = XLSX.utils.book_new();
        const wsData = [
            ['ProductPrompt', 'Quantity'],
            ['Wireless Bluetooth headphones with noise cancellation', '25'],
            ['Gaming mouse with RGB lighting and programmable buttons', '50'],
            ['USB-C fast charging cable 2 meters', '100']
        ];
        
        const ws = XLSX.utils.aoa_to_sheet(wsData);
        XLSX.utils.book_append_sheet(wb, ws, 'Products');
        
        XLSX.writeFile(wb, 'product-template.xlsx');
        toastr.success('Template downloaded successfully');
    });
}
```

## Excel File Parsing

When a user uploads an Excel file:

```javascript
function processExcelFile(file) {
    const reader = new FileReader();
    
    reader.onload = function(e) {
        const data = new Uint8Array(e.target.result);
        const workbook = XLSX.read(data, {type: 'array'});
        const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
        const jsonData = XLSX.utils.sheet_to_json(firstSheet);
        
        // jsonData now contains:
        // [
        //   { ProductPrompt: "...", Quantity: 25 },
        //   { ProductPrompt: "...", Quantity: 50 }
        // ]
        
        const productsData = jsonData.map(row => ({
            description: row.ProductPrompt || row.Description || '',
            quantity: parseInt(row.Quantity) || 10
        }));
        
        generateFromExcel(productsData);
    };
    
    reader.readAsArrayBuffer(file);
}
```

## Backend Processing

The parsed data is sent to the backend where it's converted into a multi-product prompt:

```php
// In Gemini Client (models/class-aiwpg-gemini-client.php)
private function build_multi_product_prompt($user_prompts) {
    $products_list = '';
    foreach ($user_prompts as $index => $prompt_data) {
        $num = $index + 1;
        $desc = $prompt_data['description'] ?? '';
        $qty = $prompt_data['quantity'] ?? 10;
        $products_list .= "{$num}. Description: {$desc} | Quantity: {$qty}\n";
    }
    
    return "You are a professional e-commerce product content generator...
    
    Product List:
    {$products_list}
    
    Generate complete product information for EACH product...";
}
```

## Customizing the Template

### Add More Columns

To add additional columns (e.g., "Brand", "Price"):

1. **Update template generation** in `assets/js/aiwpg-admin.js`:

```javascript
const wsData = [
    ['ProductPrompt', 'Quantity', 'Brand', 'Price'],
    ['Wireless headphones...', '25', 'Sony', '99.99'],
    ['Gaming mouse...', '50', 'Logitech', '79.99']
];
```

2. **Update parsing logic**:

```javascript
const productsData = jsonData.map(row => ({
    description: row.ProductPrompt || '',
    quantity: parseInt(row.Quantity) || 10,
    brand: row.Brand || '',
    price: parseFloat(row.Price) || 0
}));
```

3. **Update backend to use the data**:

```php
foreach ($user_prompts as $index => $prompt_data) {
    $desc = $prompt_data['description'] ?? '';
    $qty = $prompt_data['quantity'] ?? 10;
    $brand = $prompt_data['brand'] ?? '';
    $price = $prompt_data['price'] ?? 0;
    $products_list .= "{$num}. {$desc} | Qty: {$qty} | Brand: {$brand} | Price: {$price}\n";
}
```

## Accepted File Formats

- `.xlsx` (Excel 2007+)
- `.xls` (Excel 97-2003)

## File Size Limits

- Recommended: Up to 200 rows
- Maximum: Limited by browser memory and PHP settings

For very large imports (1000+ products), consider breaking into multiple files.

## Error Handling

Common errors and solutions:

| Error                          | Cause                    | Solution                              |
|--------------------------------|--------------------------|---------------------------------------|
| "Excel file is empty"          | No data rows             | Add product data to the spreadsheet   |
| "No valid product data found"  | Missing required columns | Ensure "ProductPrompt" column exists  |
| "Error reading Excel file"     | Corrupt file             | Re-download template and try again    |
| "Failed to read file"          | Browser compatibility    | Use modern browser (Chrome, Firefox)  |

## Best Practices

1. **Use descriptive prompts** - More detail = better AI output
2. **Keep quantities realistic** - AI may adjust based on product type
3. **One product per row** - Don't merge cells
4. **Avoid special characters** in column names
5. **Test with small file first** - Try 5-10 products before bulk import

## Alternative: CSV Support

To add CSV support, modify `views/admin-ai-generator-page.php`:

```php
<input 
    type="file" 
    id="excel-file" 
    name="excel_file" 
    accept=".xlsx,.xls,.csv"  // Add .csv
    class="aiwpg-file-input"
    required
>
```

Then update JavaScript to handle CSV:

```javascript
// For CSV files, use PapaParse library instead of SheetJS
if (file.name.endsWith('.csv')) {
    Papa.parse(file, {
        header: true,
        complete: function(results) {
            const productsData = results.data.map(row => ({
                description: row.ProductPrompt || '',
                quantity: parseInt(row.Quantity) || 10
            }));
            generateFromExcel(productsData);
        }
    });
}
```

## Related Files

- Template generation: `assets/js/aiwpg-admin.js` (line ~430)
- File parsing: `assets/js/aiwpg-admin.js` (line ~480)
- Backend processing: `controllers/class-aiwpg-products-controller.php` (line ~150)
- Prompt building: `models/class-aiwpg-gemini-client.php` (line ~100)

---

**Note**: The actual Excel template is generated dynamically in JavaScript, so there's no physical template file in the plugin folder. This ensures users always get the latest template format.
