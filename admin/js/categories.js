// Categories Management JavaScript
class CategoryManager {
    constructor() {
        this.modal = document.getElementById('categoryModal');
        this.form = document.getElementById('categoryForm');
        this.init();
    }

    init() {
        this.bindEvents();
    }

    bindEvents() {
        // Add Category Button
        document.getElementById('addCategoryBtn').addEventListener('click', () => {
            this.openModal('add');
        });

        // Edit Category Buttons
        document.querySelectorAll('.edit-category').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const id = e.target.dataset.id;
                const name = e.target.dataset.name;
                const description = e.target.dataset.description;
                this.openModal('edit', { id, name, description });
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

        // Form validation
        this.form.addEventListener('submit', (e) => {
            const name = document.getElementById('categoryName').value.trim();
            
            if (!name) {
                e.preventDefault();
                alert('Nama kategori harus diisi');
                return false;
            }

            if (name.length < 3) {
                e.preventDefault();
                alert('Nama kategori minimal 3 karakter');
                return false;
            }
        });
    }

    openModal(action, categoryData = null) {
        const modalTitle = document.getElementById('modalTitle');
        const actionInput = document.getElementById('action');
        const categoryIdInput = document.getElementById('categoryId');

        if (action === 'add') {
            modalTitle.textContent = 'Tambah Kategori';
            actionInput.value = 'add';
            this.form.reset();
            categoryIdInput.value = '';
        } else {
            modalTitle.textContent = 'Edit Kategori';
            actionInput.value = 'edit';
            categoryIdInput.value = categoryData.id;
            this.fillForm(categoryData);
        }

        this.modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        
        // Focus on name input
        setTimeout(() => {
            document.getElementById('categoryName').focus();
        }, 100);
    }

    closeModal() {
        this.modal.classList.add('hidden');
        document.body.style.overflow = 'auto';
        this.form.reset();
    }

    fillForm(categoryData) {
        document.getElementById('categoryName').value = categoryData.name || '';
        document.getElementById('categoryDescription').value = categoryData.description || '';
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
document.addEventListener('DOMContentLoaded', function() {
    new CategoryManager();

    // Add category name auto-formatting
    const categoryNameInput = document.getElementById('categoryName');
    if (categoryNameInput) {
        categoryNameInput.addEventListener('input', function(e) {
            // Auto capitalize first letter of each word
            let value = e.target.value;
            value = value.replace(/\b\w/g, l => l.toUpperCase());
            e.target.value = value;
        });
    }
});