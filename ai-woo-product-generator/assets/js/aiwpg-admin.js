/**
 * AI Woo Product Generator - Admin JavaScript
 * Handles all AJAX operations, SweetAlert confirmations, Toastr notifications,
 * search, autocomplete, modals, and pagination
 */

(function($) {
    'use strict';

    // Toastr Configuration
    if (typeof toastr !== 'undefined') {
        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-right',
            timeOut: 3000,
        };
    }

    // Global variables
    let generatedProducts = [];
    let currentPage = 1;
    let searchTimeout = null;

    /**
     * Initialize on document ready
     */
    $(document).ready(function() {
        initTabs();
        initSingleProductForm();
        initMultipleProductsForm();
        initExcelForm();
        initTemplateDownload();
        initProductsList();
        initSettings();
        initModals();
    });

    /**
     * Initialize tabs
     */
    function initTabs() {
        $('.nav-tab').on('click', function(e) {
            e.preventDefault();
            const tab = $(this).data('tab');
            
            $('.nav-tab').removeClass('nav-tab-active');
            $(this).addClass('nav-tab-active');
            
            $('.aiwpg-tab-content').removeClass('active');
            $('#tab-' + tab).addClass('active');
        });
    }

    /**
     * Initialize single product form
     */
    function initSingleProductForm() {
        $('#single-product-form').on('submit', function(e) {
            e.preventDefault();
            
            const prompt = $('#single-prompt').val().trim();
            if (!prompt) {
                toastr.error('Please enter a product description');
                return;
            }
            
            generateSingleProduct(prompt);
        });

        $('#save-single-product').on('click', function() {
            if (generatedProducts.length > 0) {
                saveSingleProduct(generatedProducts[0]);
            }
        });

        $('#cancel-single').on('click', function() {
            $('#single-preview').hide();
            $('#single-product-form')[0].reset();
            generatedProducts = [];
        });
    }

    /**
     * Generate single product
     */
    function generateSingleProduct(prompt) {
        const $button = $('#single-product-form button[type="submit"]');
        const originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="spinner is-active"></span> Generating...');
        
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_generate_single',
                nonce: aiwpgData.nonce,
                prompt: prompt
            },
            success: function(response) {
                if (response.success) {
                    generatedProducts = [response.data.product];
                    displaySingleProductPreview(response.data.product);
                    toastr.success(response.data.message || 'Product generated successfully');
                } else {
                    toastr.error(response.data.message || 'Failed to generate product');
                }
            },
            error: function(xhr) {
                toastr.error('Network error: ' + xhr.statusText);
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    }

    /**
     * Display single product preview
     */
    function displaySingleProductPreview(product) {
        const html = `
            <div class="product-preview-card">
                <div class="preview-field">
                    <strong>Title:</strong>
                    <p>${escapeHtml(product.title)}</p>
                </div>
                <div class="preview-field">
                    <strong>Short Description:</strong>
                    <p>${escapeHtml(product.short_description)}</p>
                </div>
                <div class="preview-field">
                    <strong>Long Description:</strong>
                    <p>${escapeHtml(product.long_description)}</p>
                </div>
                <div class="preview-row">
                    <div class="preview-field">
                        <strong>SKU:</strong>
                        <p>${escapeHtml(product.sku)}</p>
                    </div>
                    <div class="preview-field">
                        <strong>Stock Quantity:</strong>
                        <p>${product.stock_quantity}</p>
                    </div>
                </div>
                <div class="preview-field">
                    <strong>Categories:</strong>
                    <p>${(product.categories || []).join(', ')}</p>
                </div>
                <div class="preview-field">
                    <strong>Tags:</strong>
                    <p>${(product.tags || []).join(', ')}</p>
                </div>
            </div>
        `;
        
        $('#single-preview-content').html(html);
        $('#single-preview').slideDown();
    }

    /**
     * Save single product
     */
    function saveSingleProduct(product) {
        const $button = $('#save-single-product');
        const originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="spinner is-active"></span> Saving...');
        
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_save_product',
                nonce: aiwpgData.nonce,
                product: JSON.stringify(product)
            },
            success: function(response) {
                if (response.success) {
                    toastr.success(response.data.message || 'Product saved successfully');
                    $('#single-preview').slideUp();
                    $('#single-product-form')[0].reset();
                    generatedProducts = [];
                } else {
                    toastr.error(response.data.message || 'Failed to save product');
                }
            },
            error: function(xhr) {
                toastr.error('Network error: ' + xhr.statusText);
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    }

    /**
     * Initialize multiple products form
     */
    function initMultipleProductsForm() {
        $('#multiple-products-form').on('submit', function(e) {
            e.preventDefault();
            
            const prompts = $('#multiple-prompts').val().trim();
            if (!prompts) {
                toastr.error('Please enter product descriptions');
                return;
            }
            
            generateMultipleProducts(prompts);
        });

        $('#select-all-multiple').on('change', function() {
            $('#multiple-preview-body').find('input[type="checkbox"]').prop('checked', this.checked);
        });

        $('#save-multiple-products').on('click', function() {
            saveMultipleProducts();
        });

        $('#cancel-multiple').on('click', function() {
            $('#multiple-preview').hide();
            $('#multiple-products-form')[0].reset();
            generatedProducts = [];
        });
    }

    /**
     * Generate multiple products
     */
    function generateMultipleProducts(prompts) {
        const $button = $('#multiple-products-form button[type="submit"]');
        const originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="spinner is-active"></span> Generating...');
        
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_generate_multiple',
                nonce: aiwpgData.nonce,
                prompts: prompts
            },
            success: function(response) {
                if (response.success) {
                    generatedProducts = response.data.products;
                    displayMultipleProductsPreview(response.data.products);
                    toastr.success(response.data.message || 'Products generated successfully');
                } else {
                    toastr.error(response.data.message || 'Failed to generate products');
                }
            },
            error: function(xhr) {
                toastr.error('Network error: ' + xhr.statusText);
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    }

    /**
     * Display multiple products preview
     */
    function displayMultipleProductsPreview(products) {
        let html = '';
        
        products.forEach((product, index) => {
            html += `
                <tr>
                    <th class="check-column">
                        <input type="checkbox" value="${index}" checked>
                    </th>
                    <td>${escapeHtml(product.title)}</td>
                    <td>${escapeHtml(product.short_description.substring(0, 100))}...</td>
                    <td>${escapeHtml(product.sku)}</td>
                    <td>${product.stock_quantity}</td>
                    <td>${(product.categories || []).join(', ')}</td>
                </tr>
            `;
        });
        
        $('#multiple-preview-body').html(html);
        $('#multiple-preview').slideDown();
    }

    /**
     * Save multiple products
     */
    function saveMultipleProducts() {
        const selectedProducts = [];
        
        $('#multiple-preview-body input[type="checkbox"]:checked').each(function() {
            const index = parseInt($(this).val());
            selectedProducts.push(generatedProducts[index]);
        });
        
        if (selectedProducts.length === 0) {
            toastr.warning('Please select at least one product to save');
            return;
        }
        
        const $button = $('#save-multiple-products');
        const originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="spinner is-active"></span> Saving...');
        
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_save_products',
                nonce: aiwpgData.nonce,
                products: JSON.stringify(selectedProducts)
            },
            success: function(response) {
                if (response.success) {
                    toastr.success(response.data.message || 'Products saved successfully');
                    if (response.data.errors && response.data.errors.length > 0) {
                        response.data.errors.forEach(err => toastr.warning(err));
                    }
                    $('#multiple-preview').slideUp();
                    $('#multiple-products-form')[0].reset();
                    generatedProducts = [];
                } else {
                    toastr.error(response.data.message || 'Failed to save products');
                }
            },
            error: function(xhr) {
                toastr.error('Network error: ' + xhr.statusText);
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    }

    /**
     * Initialize Excel form
     */
    function initExcelForm() {
        $('#excel-products-form').on('submit', function(e) {
            e.preventDefault();
            
            const fileInput = $('#excel-file')[0];
            if (!fileInput.files || fileInput.files.length === 0) {
                toastr.error('Please select an Excel file');
                return;
            }
            
            processExcelFile(fileInput.files[0]);
        });

        $('#select-all-excel').on('change', function() {
            $('#excel-preview-body').find('input[type="checkbox"]').prop('checked', this.checked);
        });

        $('#save-excel-products').on('click', function() {
            saveExcelProducts();
        });

        $('#cancel-excel').on('click', function() {
            $('#excel-preview').hide();
            $('#excel-products-form')[0].reset();
            generatedProducts = [];
        });
    }

    /**
     * Process Excel file
     */
    function processExcelFile(file) {
        const $button = $('#excel-products-form button[type="submit"]');
        const originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="spinner is-active"></span> Processing...');
        
        const reader = new FileReader();
        
        reader.onload = function(e) {
            try {
                const data = new Uint8Array(e.target.result);
                const workbook = XLSX.read(data, {type: 'array'});
                const firstSheet = workbook.Sheets[workbook.SheetNames[0]];
                const jsonData = XLSX.utils.sheet_to_json(firstSheet);
                
                if (jsonData.length === 0) {
                    toastr.error('Excel file is empty');
                    $button.prop('disabled', false).html(originalText);
                    return;
                }
                
                // Parse Excel data
                const productsData = jsonData.map(row => ({
                    description: row.ProductPrompt || row.Description || '',
                    quantity: parseInt(row.Quantity) || 10
                }));
                
                generateFromExcel(productsData, $button, originalText);
                
            } catch (error) {
                toastr.error('Error reading Excel file: ' + error.message);
                $button.prop('disabled', false).html(originalText);
            }
        };
        
        reader.onerror = function() {
            toastr.error('Failed to read file');
            $button.prop('disabled', false).html(originalText);
        };
        
        reader.readAsArrayBuffer(file);
    }

    /**
     * Generate products from Excel data
     */
    function generateFromExcel(productsData, $button, originalText) {
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_generate_excel',
                nonce: aiwpgData.nonce,
                products_data: JSON.stringify(productsData)
            },
            success: function(response) {
                if (response.success) {
                    generatedProducts = response.data.products;
                    displayExcelProductsPreview(response.data.products);
                    toastr.success(response.data.message || 'Products generated from Excel');
                } else {
                    toastr.error(response.data.message || 'Failed to generate products');
                }
            },
            error: function(xhr) {
                toastr.error('Network error: ' + xhr.statusText);
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    }

    /**
     * Display Excel products preview
     */
    function displayExcelProductsPreview(products) {
        let html = '';
        
        products.forEach((product, index) => {
            html += `
                <tr>
                    <th class="check-column">
                        <input type="checkbox" value="${index}" checked>
                    </th>
                    <td>${escapeHtml(product.title)}</td>
                    <td>${escapeHtml(product.short_description.substring(0, 100))}...</td>
                    <td>${escapeHtml(product.sku)}</td>
                    <td>${product.stock_quantity}</td>
                    <td>${(product.categories || []).join(', ')}</td>
                </tr>
            `;
        });
        
        $('#excel-preview-body').html(html);
        $('#excel-preview').slideDown();
    }

    /**
     * Save Excel products
     */
    function saveExcelProducts() {
        const selectedProducts = [];
        
        $('#excel-preview-body input[type="checkbox"]:checked').each(function() {
            const index = parseInt($(this).val());
            selectedProducts.push(generatedProducts[index]);
        });
        
        if (selectedProducts.length === 0) {
            toastr.warning('Please select at least one product to save');
            return;
        }
        
        const $button = $('#save-excel-products');
        const originalText = $button.html();
        
        $button.prop('disabled', true).html('<span class="spinner is-active"></span> Saving...');
        
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_save_products',
                nonce: aiwpgData.nonce,
                products: JSON.stringify(selectedProducts)
            },
            success: function(response) {
                if (response.success) {
                    toastr.success(response.data.message || 'Products saved successfully');
                    if (response.data.errors && response.data.errors.length > 0) {
                        response.data.errors.forEach(err => toastr.warning(err));
                    }
                    $('#excel-preview').slideUp();
                    $('#excel-products-form')[0].reset();
                    generatedProducts = [];
                } else {
                    toastr.error(response.data.message || 'Failed to save products');
                }
            },
            error: function(xhr) {
                toastr.error('Network error: ' + xhr.statusText);
            },
            complete: function() {
                $button.prop('disabled', false).html(originalText);
            }
        });
    }

    /**
     * Initialize template download
     */
    function initTemplateDownload() {
        $('#download-template').on('click', function(e) {
            e.preventDefault();
            
            // Create a simple Excel template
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

    /**
     * Initialize products list page
     */
    function initProductsList() {
        if ($('#products-container').length === 0) {
            return; // Not on products list page
        }
        
        loadStatistics();
        loadProducts();
        
        // Refresh button
        $('#refresh-products').on('click', function() {
            currentPage = 1;
            loadStatistics();
            loadProducts();
        });
        
        // Search with debounce
        $('#product-search').on('keyup', function() {
            clearTimeout(searchTimeout);
            const query = $(this).val().trim();
            
            if (query.length === 0) {
                $('#autocomplete-results').hide();
                currentPage = 1;
                loadProducts();
                return;
            }
            
            if (query.length < 2) {
                return;
            }
            
            searchTimeout = setTimeout(function() {
                searchProducts(query);
            }, 500);
        });
        
        // Click outside to close autocomplete
        $(document).on('click', function(e) {
            if (!$(e.target).closest('.search-wrapper').length) {
                $('#autocomplete-results').hide();
            }
        });
    }
    
    /**
     * Load statistics for dashboard
     */
    function loadStatistics() {
        // Show loading spinners
        $('#stat-total-value, #stat-published-value, #stat-draft-value, #stat-value-value').html(
            '<span class="spinner is-active" style="float: none; margin: 0;"></span>'
        );
        
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_get_statistics',
                nonce: aiwpgData.nonce
            },
            success: function(response) {
                if (response.success) {
                    const stats = response.data;
                    
                    // Update values with animation
                    animateValue('stat-total-value', 0, stats.total, 800);
                    animateValue('stat-published-value', 0, stats.published, 900);
                    animateValue('stat-draft-value', 0, stats.drafts, 1000);
                    
                    // Stock value (formatted)
                    setTimeout(function() {
                        $('#stat-value-value').html(stats.stock_value_formatted);
                        $('#stat-out-of-stock-value').html(stats.out_of_stock);
                    }, 1100);
                } else {
                    $('#stat-total-value, #stat-published-value, #stat-draft-value, #stat-value-value').html('--');
                }
            },
            error: function() {
                $('#stat-total-value, #stat-published-value, #stat-draft-value, #stat-value-value').html('--');
            }
        });
    }
    
    /**
     * Animate number counting
     */
    function animateValue(elementId, start, end, duration) {
        const element = $('#' + elementId);
        const range = end - start;
        const increment = end > start ? 1 : -1;
        const stepTime = Math.abs(Math.floor(duration / range));
        let current = start;
        
        const timer = setInterval(function() {
            current += increment;
            element.html(current.toLocaleString());
            
            if (current === end) {
                clearInterval(timer);
            }
        }, stepTime);
    }

    /**
     * Load products
     */
    function loadProducts(page = 1, search = '') {
        $('#products-container').html('<div class="aiwpg-loading"><span class="spinner is-active"></span><p>Loading products...</p></div>');
        
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_get_products',
                nonce: aiwpgData.nonce,
                page: page,
                per_page: 12,
                search: search
            },
            success: function(response) {
                if (response.success) {
                    displayProducts(response.data.products);
                    displayPagination(response.data.pages, response.data.current_page);
                } else {
                    $('#products-container').html('<p>Error loading products</p>');
                }
            },
            error: function() {
                $('#products-container').html('<p>Network error</p>');
            }
        });
    }

    /**
     * Display products in grid
     */
    function displayProducts(products) {
        if (products.length === 0) {
            $('#products-container').html('<div class="aiwpg-no-products"><p>No products found</p></div>');
            return;
        }
        
        let html = '';
        
        products.forEach(product => {
            const imageUrl = product.image_url || '';
            const price = product.price ? '$' + parseFloat(product.price).toFixed(2) : 'N/A';
            const stockStatus = product.stock_status === 'instock' ? 'In Stock' : 'Out of Stock';
            const stockClass = product.stock_status === 'instock' ? 'in-stock' : 'out-of-stock';
            
            // Image or placeholder
            let imageHtml = '';
            if (imageUrl) {
                imageHtml = `<img src="${imageUrl}" alt="${escapeHtml(product.title)}">`;
            } else {
                imageHtml = `<img src="https://placehold.co/300x300/333/FFFFFF?text=No+Image" alt="${escapeHtml(product.title)}">`;
            }
            
            html += `
                <div class="product-card" data-product-id="${product.id}">
                    <div class="card-header">
                        ${imageHtml}
                        <div class="card-title-wrapper">
                            <h3>${escapeHtml(product.title)}</h3>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="product-price">${price}</div>
                        <div class="product-stock ${stockClass}">${stockStatus}</div>
                        <div class="product-quantity">Stock: ${product.stock_quantity || 0}</div>
                        ${product.categories && product.categories.length > 0 ? `<div class="product-category">${product.categories.join(', ')}</div>` : ''}
                        ${product.short_description ? `<div class="product-description">${escapeHtml(product.short_description.substring(0, 100))}...</div>` : ''}
                    </div>
                    <div class="card-footer">
                        <button class="button button-secondary view-product" data-id="${product.id}">
                            <span class="dashicons dashicons-visibility"></span> View
                        </button>
                        <button class="button button-primary edit-product" data-id="${product.id}">
                            <span class="dashicons dashicons-edit"></span> Edit
                        </button>
                    </div>
                </div>
            `;
        });
        
        $('#products-container').html(html);
        
        // Attach event handlers
        $('.view-product').on('click', function() {
            viewProduct($(this).data('id'));
        });
        
        $('.edit-product').on('click', function() {
            editProduct($(this).data('id'));
        });
    }

    /**
     * Display pagination
     */
    function displayPagination(totalPages, currentPageNum) {
        let html = '<div class="pagination-info">Page ' + currentPageNum + ' of ' + totalPages + '</div>';
        html += '<div class="pagination-wrapper">';
        
        // Previous button
        if (currentPageNum > 1) {
            html += `<button class="button page-btn" data-page="${currentPageNum - 1}">« Previous</button>`;
        }
        
        // Page numbers
        for (let i = 1; i <= totalPages; i++) {
            if (i === currentPageNum) {
                html += `<button class="button page-btn active" data-page="${i}">${i}</button>`;
            } else if (i === 1 || i === totalPages || (i >= currentPageNum - 2 && i <= currentPageNum + 2)) {
                html += `<button class="button page-btn" data-page="${i}">${i}</button>`;
            } else if (i === currentPageNum - 3 || i === currentPageNum + 3) {
                html += '<span class="pagination-dots">...</span>';
            }
        }
        
        // Next button
        if (currentPageNum < totalPages) {
            html += `<button class="button page-btn" data-page="${currentPageNum + 1}">Next »</button>`;
        }
        
        html += '</div>';
        
        $('#products-pagination').html(html);
        
        // Attach event handlers
        $('.page-btn').on('click', function() {
            const page = $(this).data('page');
            currentPage = page;
            loadProducts(page);
        });
    }

    /**
     * Search products (autocomplete)
     */
    function searchProducts(query) {
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_search_products',
                nonce: aiwpgData.nonce,
                search: query
            },
            success: function(response) {
                if (response.success) {
                    displayAutocomplete(response.data.products);
                }
            }
        });
    }

    /**
     * Display autocomplete results
     */
    function displayAutocomplete(products) {
        if (products.length === 0) {
            $('#autocomplete-results').hide();
            return;
        }
        
        let html = '';
        
        products.forEach(product => {
            const imageUrl = product.image_url || 'https://placehold.co/300x300/333/FFFFFF?text=No+Image';
            const price = product.price ? '$' + parseFloat(product.price).toFixed(2) : 'N/A';
            
            html += `
                <div class="autocomplete-item" data-id="${product.id}">
                    <img src="${imageUrl}" alt="${escapeHtml(product.title)}">
                    <div class="item-info">
                        <div class="item-title">${escapeHtml(product.title)}</div>
                        <div class="item-meta">${escapeHtml(product.short_description)}</div>
                        <div class="item-price">${price}</div>
                    </div>
                </div>
            `;
        });
        
        $('#autocomplete-results').html(html).show();
        
        // Attach click handler
        $('.autocomplete-item').on('click', function() {
            const productId = $(this).data('id');
            $('#autocomplete-results').hide();
            $('#product-search').val('');
            
            // Scroll to product card or open view modal
            const $card = $(`.product-card[data-product-id="${productId}"]`);
            if ($card.length) {
                $('html, body').animate({
                    scrollTop: $card.offset().top - 100
                }, 500);
                $card.addClass('highlight');
                setTimeout(() => $card.removeClass('highlight'), 2000);
            } else {
                viewProduct(productId);
            }
        });
    }

    /**
     * View product (modal)
     */
    function viewProduct(productId) {
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_get_product',
                nonce: aiwpgData.nonce,
                product_id: productId
            },
            success: function(response) {
                if (response.success) {
                    const product = response.data.product;
                    const imageUrl = product.image_url || 'https://placehold.co/300x300/333/FFFFFF?text=No+Image';
                    const price = product.price ? '$' + parseFloat(product.price).toFixed(2) : 'N/A';
                    
                    const html = `
                        <div class="product-view">
                            <img src="${imageUrl}" alt="${escapeHtml(product.title)}" class="product-image">
                            <h3>${escapeHtml(product.title)}</h3>
                            <div class="product-meta">
                                <span><strong>Price:</strong> ${price}</span>
                                <span><strong>SKU:</strong> ${escapeHtml(product.sku)}</span>
                                <span><strong>Stock:</strong> ${product.stock_quantity}</span>
                            </div>
                            <div class="product-content">
                                <h4>Description</h4>
                                <p>${escapeHtml(product.long_description)}</p>
                            </div>
                            <div class="product-taxonomy">
                                <div><strong>Categories:</strong> ${(product.categories || []).join(', ')}</div>
                                <div><strong>Tags:</strong> ${(product.tags || []).join(', ')}</div>
                            </div>
                        </div>
                    `;
                    
                    $('#view-modal-body').html(html);
                    $('#view-product-modal').addClass('active');
                } else {
                    toastr.error('Failed to load product');
                }
            }
        });
    }

    /**
     * Edit product (modal)
     */
    function editProduct(productId) {
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_get_product',
                nonce: aiwpgData.nonce,
                product_id: productId
            },
            success: function(response) {
                if (response.success) {
                    const product = response.data.product;
                    
                    $('#edit-product-id').val(product.id);
                    $('#edit-title').val(product.title);
                    $('#edit-price').val(product.price);
                    $('#edit-sku').val(product.sku);
                    $('#edit-stock-quantity').val(product.stock_quantity);
                    $('#edit-stock-status').val(product.stock_status);
                    $('#edit-short-description').val(product.short_description);
                    $('#edit-categories').val((product.categories || []).join(', '));
                    $('#edit-tags').val((product.tags || []).join(', '));
                    
                    $('#edit-product-modal').addClass('active');
                } else {
                    toastr.error('Failed to load product');
                }
            }
        });
    }

    /**
     * Initialize modals
     */
    function initModals() {
        // Close modal buttons
        $('.modal-close, .close-modal').on('click', function() {
            $(this).closest('.aiwpg-modal').removeClass('active');
        });
        
        // Close on overlay click
        $('.modal-overlay').on('click', function() {
            $(this).closest('.aiwpg-modal').removeClass('active');
        });
        
        // Save product edit
        $('#save-product-edit').on('click', function() {
            saveProductEdit();
        });
    }

    /**
     * Save product edit
     */
    function saveProductEdit() {
        const productData = {
            title: $('#edit-title').val(),
            price: $('#edit-price').val(),
            sku: $('#edit-sku').val(),
            stock_quantity: $('#edit-stock-quantity').val(),
            stock_status: $('#edit-stock-status').val(),
            short_description: $('#edit-short-description').val(),
            categories: $('#edit-categories').val().split(',').map(s => s.trim()).filter(s => s),
            tags: $('#edit-tags').val().split(',').map(s => s.trim()).filter(s => s)
        };
        
        const productId = $('#edit-product-id').val();
        
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_update_product',
                nonce: aiwpgData.nonce,
                product_id: productId,
                product: JSON.stringify(productData)
            },
            success: function(response) {
                if (response.success) {
                    toastr.success(response.data.message || 'Product updated successfully');
                    $('#edit-product-modal').removeClass('active');
                    loadProducts(currentPage);
                } else {
                    toastr.error(response.data.message || 'Failed to update product');
                }
            },
            error: function() {
                toastr.error('Network error');
            }
        });
    }

    /**
     * Initialize settings
     */
    function initSettings() {
        // Settings form
        $('#settings-form').on('submit', function(e) {
            e.preventDefault();
            saveSettings();
        });
        
        // Delete AI products
        $('#delete-ai-products').on('click', function() {
            confirmDelete('ai');
        });
        
        // Delete all products
        $('#delete-all-products').on('click', function() {
            confirmDelete('all');
        });
    }

    /**
     * Save settings
     */
    function saveSettings() {
        const settings = {
            products_per_page: $('#products_per_page').val(),
            default_stock_status: $('#default_stock_status').val(),
            auto_publish: $('#auto_publish').is(':checked')
        };
        
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: 'aiwpg_save_settings',
                nonce: aiwpgData.nonce,
                ...settings
            },
            success: function(response) {
                if (response.success) {
                    toastr.success(response.data.message || 'Settings saved');
                } else {
                    toastr.error(response.data.message || 'Failed to save settings');
                }
            }
        });
    }

    /**
     * Confirm delete with SweetAlert
     */
    function confirmDelete(type) {
        const isAll = type === 'all';
        
        Swal.fire({
            title: isAll ? 'Delete ALL Products?' : 'Delete AI Products?',
            html: isAll ? 
                'This will delete <strong>ALL WooCommerce products</strong> in your store!<br>Type <strong>DELETE</strong> to confirm:' :
                'This will delete all AI-generated products.<br>Type <strong>DELETE</strong> to confirm:',
            icon: 'warning',
            input: 'text',
            inputPlaceholder: 'Type DELETE',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete them!',
            preConfirm: (value) => {
                if (value !== 'DELETE') {
                    Swal.showValidationMessage('You must type DELETE to confirm');
                    return false;
                }
                return value;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                executeDelete(type);
            }
        });
    }

    /**
     * Execute delete operation
     */
    function executeDelete(type) {
        const action = type === 'all' ? 'aiwpg_delete_all_products' : 'aiwpg_delete_ai_products';
        
        Swal.fire({
            title: 'Deleting...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        $.ajax({
            url: aiwpgData.ajaxUrl,
            type: 'POST',
            data: {
                action: action,
                nonce: aiwpgData.nonce,
                confirmation: 'DELETE'
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: response.data.message,
                        timer: 3000
                    });
                    
                    // Reload products list if on that page
                    if ($('#products-container').length) {
                        loadProducts(1);
                    }
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.data.message
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Network error occurred'
                });
            }
        });
    }

    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return String(text).replace(/[&<>"']/g, m => map[m]);
    }

})(jQuery);
