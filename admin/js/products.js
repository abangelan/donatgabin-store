// Product Management JavaScript
class ProductManager {
    constructor() {
        this.modal = document.getElementById('productModal');
        this.form = document.getElementById('productForm');
        this.init();
    }

    init() {
        this.bindEvents();
    }

    bindEvents() {
        // Add Product Button
        document.getElementById('addProductBtn').addEventListener('click', () => {
            this.openModal('add');
        });

        // Edit Product Buttons
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const productData = JSON.parse(e.target.closest('.edit-btn').dataset.product);
                this.openModal('edit', productData);
            });
        });

        // Close Modal
        document.getElementById('closeModal').addEventListener('click', () => {
            this.closeModal();
        });

        document.getElementById('cancelBtn').addEventListener('click', () => {
            this.closeModal();
        });

        // Click outside modal to close
        this.modal.addEventListener('click', (e) => {
            if (e.target === this.modal) {
                this.closeModal();
            }
        });

        // AI Generate Description
        document.getElementById('generateDescBtn').addEventListener('click', () => {
            this.generateDescription();
        });

        // Product name change for auto-generation
        document.getElementById('productName').addEventListener('input', (e) => {
            // Auto-generate tags based on product name
            this.autoGenerateTags(e.target.value);
        });
    }

    openModal(action, productData = null) {
        const modalTitle = document.getElementById('modalTitle');
        const actionInput = document.getElementById('action');
        const productIdInput = document.getElementById('productId');

        if (action === 'add') {
            modalTitle.textContent = 'Tambah Produk';
            actionInput.value = 'add';
            this.form.reset();
            productIdInput.value = '';
            // Set default values
            document.getElementById('productAvailable').checked = true;
        } else {
            modalTitle.textContent = 'Edit Produk';
            actionInput.value = 'edit';
            productIdInput.value = productData.id;
            this.fillForm(productData);
        }

        this.modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }

    closeModal() {
        this.modal.classList.add('hidden');
        document.body.style.overflow = 'auto';
        this.form.reset();
    }

    fillForm(productData) {
        document.getElementById('productName').value = productData.name || '';
        document.getElementById('productCategory').value = productData.category_id || '';
        document.getElementById('productPrice').value = productData.price || '';
        document.getElementById('productDescription').value = productData.description || '';
        document.getElementById('productTags').value = productData.ai_tags || '';
        document.getElementById('productAvailable').checked = productData.is_available == 1;
        document.getElementById('productPreorder').checked = productData.is_preorder == 1;

        // Handle Gallery Images
        const galleryPreview = document.getElementById('galleryPreview');
        galleryPreview.innerHTML = ''; // Clear previous

        if (productData.gallery_urls && productData.gallery_ids) {
            const urls = productData.gallery_urls.split(',');
            const ids = productData.gallery_ids.split(',');

            urls.forEach((url, index) => {
                const id = ids[index];
                const div = document.createElement('div');
                div.className = 'relative group';
                div.innerHTML = `
                    <img src="../uploads/${url}" class="h-20 w-20 object-cover rounded-lg border">
                    <button type="button" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full w-6 h-6 flex items-center justify-center text-xs shadow-md opacity-0 group-hover:opacity-100 transition-opacity"
                            onclick="new ProductManager().deleteImage('${id}', this)">
                        <i class="fas fa-times"></i>
                    </button>
                `;
                galleryPreview.appendChild(div);
            });
        }
    }

    async deleteImage(imageId, btnElement) {
        if (!confirm('Hapus foto ini?')) return;

        try {
            const formData = new FormData();
            formData.append('action', 'delete_image');
            formData.append('image_id', imageId);

            const response = await fetch('products.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                btnElement.closest('div').remove();
                this.showNotification('Foto berhasil dihapus', 'success');
            } else {
                throw new Error(data.error || 'Gagal menghapus foto');
            }
        } catch (error) {
            console.error('Error:', error);
            this.showNotification('Gagal menghapus foto', 'error');
        }
    }

    async generateDescription() {
        const productName = document.getElementById('productName').value;
        const generateBtn = document.getElementById('generateDescBtn');
        const descriptionField = document.getElementById('productDescription');

        if (!productName) {
            alert('Silakan masukkan nama produk terlebih dahulu');
            return;
        }

        // Show loading state
        const originalText = generateBtn.innerHTML;
        generateBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Generating...';
        generateBtn.disabled = true;

        try {
            const response = await fetch('ai_generator.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=generate_description&product_name=${encodeURIComponent(productName)}`
            });

            const data = await response.json();

            if (data.success) {
                descriptionField.value = data.description;
                this.showNotification('Deskripsi berhasil digenerate!', 'success');
            } else {
                throw new Error(data.error || 'Failed to generate description');
            }
        } catch (error) {
            console.error('Error generating description:', error);
            this.showNotification('Gagal generate deskripsi. Menggunakan template default.', 'warning');

            // Fallback: Use template description
            descriptionField.value = this.getTemplateDescription(productName);
        }

        // Reset button
        generateBtn.innerHTML = originalText;
        generateBtn.disabled = false;
    }

    getTemplateDescription(productName) {
        // Simple template-based description as fallback
        const templates = [
            `${productName} yang lezat dan berkualitas tinggi, dibuat dengan bahan-bahan pilihan untuk memberikan cita rasa yang tak terlupakan.`,
            `Nikmati kelezatan ${productName} yang dibuat secara tradisional dengan sentuhan modern, cocok untuk segala suasana.`,
            `${productName} premium dengan tekstur yang lembut dan rasa yang memanjakan lidah, perfect untuk cemilan atau teman ngopi.`
        ];

        return templates[Math.floor(Math.random() * templates.length)];
    }

    autoGenerateTags(productName) {
        const tagsField = document.getElementById('productTags');

        if (!productName || tagsField.value) return; // Don't override existing tags

        const keywords = {
            'coklat': ['coklat', 'manis', 'anak-anak'],
            'keju': ['keju', 'gurih', 'favorit'],
            'strawberry': ['strawberry', 'segar', 'manis', 'warna-pink'],
            'vanilla': ['vanilla', 'creamy', 'lembut'],
            'donat': ['kentang', 'empuk', 'tradisional'],
            'gabin': ['premium', 'lembut', 'isian'],
            'paket': ['hemat', 'ekonomis', 'lengkap']
        };

        let suggestedTags = [];
        const lowerName = productName.toLowerCase();

        Object.keys(keywords).forEach(keyword => {
            if (lowerName.includes(keyword)) {
                suggestedTags = suggestedTags.concat(keywords[keyword]);
            }
        });

        // Remove duplicates and limit to 4 tags
        suggestedTags = [...new Set(suggestedTags)].slice(0, 4);

        if (suggestedTags.length > 0) {
            tagsField.value = suggestedTags.join(', ');
        }
    }

    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 transform translate-x-full transition-transform duration-300`;

        const bgColor = {
            'success': 'bg-green-500',
            'warning': 'bg-yellow-500',
            'error': 'bg-red-500',
            'info': 'bg-blue-500'
        };

        notification.classList.add(bgColor[type] || bgColor.info);
        notification.classList.add('text-white');

        const icon = {
            'success': 'fa-check-circle',
            'warning': 'fa-exclamation-triangle',
            'error': 'fa-times-circle',
            'info': 'fa-info-circle'
        };

        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas ${icon[type] || icon.info} mr-2"></i>
                <span>${message}</span>
            </div>
        `;

        document.body.appendChild(notification);

        // Animate in
        setTimeout(() => {
            notification.classList.remove('translate-x-full');
        }, 100);

        // Remove after 4 seconds
        setTimeout(() => {
            notification.classList.add('translate-x-full');
            setTimeout(() => {
                notification.remove();
            }, 300);
        }, 4000);
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function () {
    // Make ProductManager globally available for inline onclick handlers
    window.ProductManager = ProductManager;
    new ProductManager();

    // Add price formatting
    const priceInput = document.getElementById('productPrice');
    if (priceInput) {
        priceInput.addEventListener('input', function (e) {
            // Remove any non-digit characters
            let value = e.target.value.replace(/\D/g, '');
            e.target.value = value;
        });
    }

    // Add image preview for main image
    const imageInput = document.getElementById('productImage');
    if (imageInput) {
        imageInput.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    // Create or update image preview
                    let preview = document.getElementById('imagePreview');
                    if (!preview) {
                        preview = document.createElement('img');
                        preview.id = 'imagePreview';
                        preview.className = 'mt-2 h-24 w-24 object-cover rounded-lg border';
                        imageInput.parentNode.appendChild(preview);
                    }
                    preview.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Add gallery preview
    const galleryInput = document.getElementById('productGallery');
    if (galleryInput) {
        galleryInput.addEventListener('change', function (e) {
            const files = e.target.files;
            const galleryPreview = document.getElementById('galleryPreview');

            // Don't clear existing images (from DB), just append new ones? 
            // Or maybe clear only the new previews?
            // For simplicity, let's keep DB images and append new previews.
            // But we need to distinguish them.

            // Actually, let's just show previews of selected files.
            // We can add a class to distinguish if needed, but for now just appending is fine.

            Array.from(files).forEach(file => {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const div = document.createElement('div');
                    div.className = 'relative group';
                    div.innerHTML = `
                        <img src="${e.target.result}" class="h-20 w-20 object-cover rounded-lg border opacity-70">
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="bg-green-500 text-white text-xs px-2 py-1 rounded-full">New</span>
                        </div>
                    `;
                    galleryPreview.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        });
    }

    // Add form validation
    const form = document.getElementById('productForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            const name = document.getElementById('productName').value.trim();
            const price = document.getElementById('productPrice').value;
            const category = document.getElementById('productCategory').value;

            if (!name || !price || !category) {
                e.preventDefault();
                alert('Harap lengkapi semua field yang wajib diisi');
                return false;
            }

            if (parseInt(price) <= 0) {
                e.preventDefault();
                alert('Harga harus lebih dari 0');
                return false;
            }
        });
    }
});