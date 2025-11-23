// Shopping Cart Management
class ShoppingCart {
    constructor() {
        this.cart = JSON.parse(localStorage.getItem('donat_cart')) || [];
        this.whatsappNumber = '';
        this.init();
    }

    init() {
        this.updateCartDisplay();
        this.bindEvents();
        this.loadWhatsAppNumber();
        this.initScrollEffects();
    }

    loadWhatsAppNumber() {
        // Load WhatsApp number from backend
        fetch('api/get_settings.php')
            .then(response => response.json())
            .then(data => {
                this.whatsappNumber = data.whatsapp_number || '6281234567890';
            })
            .catch(error => {
                console.error('Error loading settings:', error);
                this.whatsappNumber = '6281234567890'; // Default number
            });
    }

    initScrollEffects() {
        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const nav = document.querySelector('nav');
            if (window.scrollY > 50) {
                nav.classList.add('shadow-md', 'bg-white/95');
                nav.classList.remove('bg-white/90');
            } else {
                nav.classList.remove('shadow-md', 'bg-white/95');
                nav.classList.add('bg-white/90');
            }
        });
    }

    bindEvents() {
        // Add to cart buttons
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.add-to-cart');
            if (btn) {
                const id = btn.dataset.id;
                const name = btn.dataset.name;
                const price = parseFloat(btn.dataset.price);

                this.addItem(id, name, price);
                this.showAddedToCartAnimation(btn);
            }
        });

        // Product detail buttons
        document.addEventListener('click', (e) => {
            const btn = e.target.closest('.view-detail') || e.target.closest('.product-title');
            if (btn) {
                const productData = JSON.parse(btn.dataset.product || btn.closest('[data-product]').dataset.product);
                this.showProductDetail(productData);
            }
        });

        // Product detail modal events
        const closeDetailBtn = document.getElementById('closeProductDetail');
        if (closeDetailBtn) {
            closeDetailBtn.addEventListener('click', () => this.hideProductDetail());
        }

        // Click outside modal to close
        const detailModal = document.getElementById('productDetailModal');
        if (detailModal) {
            detailModal.addEventListener('click', (e) => {
                if (e.target === detailModal || e.target.id === 'detailBackdrop') {
                    this.hideProductDetail();
                }
            });
        }

        // Cart button
        const cartBtn = document.getElementById('cartBtn');
        if (cartBtn) {
            cartBtn.addEventListener('click', () => this.showCartModal());
        }

        // Close cart modal
        const closeCartBtn = document.getElementById('closeCartModal');
        if (closeCartBtn) {
            closeCartBtn.addEventListener('click', () => this.hideCartModal());
        }

        // Click outside cart modal to close
        const cartModal = document.getElementById('cartModal');
        if (cartModal) {
            cartModal.addEventListener('click', (e) => {
                if (e.target === cartModal || e.target.id === 'cartBackdrop') {
                    this.hideCartModal();
                }
            });
        }

        // Checkout button
        const checkoutBtn = document.getElementById('checkoutBtn');
        if (checkoutBtn) {
            checkoutBtn.addEventListener('click', () => this.checkout());
        }

        // Category filter
        document.querySelectorAll('.category-filter').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const target = e.target.closest('.category-filter');
                this.filterByCategory(target.dataset.category);
                this.updateCategoryButtons(target);
            });
        });
    }

    addItem(id, name, price) {
        const existingItem = this.cart.find(item => item.id === id);

        if (existingItem) {
            existingItem.quantity++;
        } else {
            this.cart.push({
                id: id,
                name: name,
                price: price,
                quantity: 1
            });
        }

        this.saveCart();
        this.updateCartDisplay();

        // If cart modal is open, update it
        if (!document.getElementById('cartModal').classList.contains('hidden')) {
            this.updateCartModal();
        }
    }

    removeItem(id) {
        const item = this.cart.find(item => item.id === id);
        if (!item) return;

        // Show confirmation dialog
        this.showDeleteConfirmation(item, () => {
            this.cart = this.cart.filter(item => item.id !== id);
            this.saveCart();
            this.updateCartDisplay();
            this.updateCartModal();
        });
    }

    updateQuantity(id, quantity) {
        const item = this.cart.find(item => item.id === id);
        if (item) {
            if (quantity <= 0) {
                this.removeItem(id);
            } else {
                item.quantity = quantity;
                this.saveCart();
                this.updateCartDisplay();
                this.updateCartModal();
            }
        }
    }

    saveCart() {
        localStorage.setItem('donat_cart', JSON.stringify(this.cart));
    }

    updateCartDisplay() {
        const cartCount = this.cart.reduce((total, item) => total + item.quantity, 0);
        const badge = document.getElementById('cartCount');

        badge.textContent = cartCount;

        if (cartCount > 0) {
            badge.classList.remove('scale-0');
        } else {
            badge.classList.add('scale-0');
        }
    }

    showCartModal() {
        this.updateCartModal();
        const modal = document.getElementById('cartModal');
        const backdrop = document.getElementById('cartBackdrop');
        const panel = document.getElementById('cartPanel');

        modal.classList.remove('hidden');
        // Trigger reflow
        void modal.offsetWidth;

        backdrop.classList.remove('opacity-0');
        panel.classList.remove('translate-x-full');

        document.body.style.overflow = 'hidden';
    }

    hideCartModal() {
        const modal = document.getElementById('cartModal');
        const backdrop = document.getElementById('cartBackdrop');
        const panel = document.getElementById('cartPanel');

        backdrop.classList.add('opacity-0');
        panel.classList.add('translate-x-full');

        setTimeout(() => {
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }, 500);
    }

    updateCartModal() {
        const cartItems = document.getElementById('cartItems');
        const cartTotal = document.getElementById('cartTotal');

        if (this.cart.length === 0) {
            cartItems.innerHTML = `
                <div class="text-center py-12 text-gray-500 flex flex-col items-center">
                    <div class="w-20 h-20 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-shopping-basket text-3xl text-gray-400"></i>
                    </div>
                    <p class="font-medium text-lg">Keranjang Kosong</p>
                    <p class="text-sm mt-1">Yuk pilih donat favoritmu!</p>
                    <button onclick="document.getElementById('closeCartModal').click()" class="mt-6 px-6 py-2 bg-brand-primary text-white rounded-full text-sm font-medium hover:bg-brand-dark transition-colors">
                        Lihat Menu
                    </button>
                </div>
            `;
            cartTotal.textContent = 'Rp 0';
            return;
        }

        let total = 0;
        cartItems.innerHTML = this.cart.map(item => {
            const subtotal = item.price * item.quantity;
            total += subtotal;

            return `
                <li class="flex py-6">
                    <div class="h-24 w-24 flex-shrink-0 overflow-hidden rounded-md border border-gray-200 bg-gray-50 flex items-center justify-center">
                        <i class="fas fa-cookie-bite text-3xl text-brand-primary/30"></i>
                    </div>

                    <div class="ml-4 flex flex-1 flex-col">
                        <div>
                            <div class="flex justify-between text-base font-medium text-gray-900">
                                <h3>${item.name}</h3>
                                <p class="ml-4">Rp ${this.formatPrice(subtotal)}</p>
                            </div>
                            <p class="mt-1 text-sm text-gray-500">Rp ${this.formatPrice(item.price)} / pcs</p>
                        </div>
                        <div class="flex flex-1 items-end justify-between text-sm">
                            <div class="flex items-center border border-gray-300 rounded-lg">
                                <button class="px-3 py-1 hover:bg-gray-100 transition-colors" onclick="cart.updateQuantity('${item.id}', ${item.quantity - 1})">-</button>
                                <span class="px-2 font-medium text-gray-900">${item.quantity}</span>
                                <button class="px-3 py-1 hover:bg-gray-100 transition-colors" onclick="cart.updateQuantity('${item.id}', ${item.quantity + 1})">+</button>
                            </div>

                            <button type="button" class="font-medium text-red-500 hover:text-red-700 flex items-center gap-1" onclick="cart.removeItem('${item.id}')">
                                <i class="fas fa-trash-alt"></i> Hapus
                            </button>
                        </div>
                    </div>
                </li>
            `;
        }).join('');

        cartTotal.textContent = 'Rp ' + this.formatPrice(total);
    }

    checkout() {
        if (this.cart.length === 0) {
            alert('Keranjang masih kosong!');
            return;
        }

        // Create order summary
        let orderText = `Halo kak! Saya mau pesan:\n\n`;
        let total = 0;

        this.cart.forEach(item => {
            const subtotal = item.price * item.quantity;
            total += subtotal;
            orderText += `• ${item.name} x${item.quantity} = Rp ${this.formatPrice(subtotal)}\n`;
        });

        orderText += `\n*Total: Rp ${this.formatPrice(total)}*\n\n`;
        orderText += `Mohon konfirmasi pesanan ini ya kak. Terima kasih! 🙏`;

        // Format nomor WhatsApp dengan benar
        let formattedNumber = this.whatsappNumber.toString().trim();

        // Remove any non-digit characters
        formattedNumber = formattedNumber.replace(/\D/g, '');

        // Handle various formats
        if (formattedNumber.startsWith('0')) {
            formattedNumber = '62' + formattedNumber.substring(1);
        } else if (!formattedNumber.startsWith('62')) {
            formattedNumber = '62' + formattedNumber;
        }

        // Open WhatsApp
        const whatsappUrl = `https://wa.me/${formattedNumber}?text=${encodeURIComponent(orderText)}`;
        window.open(whatsappUrl, '_blank');

        // Clear cart after successful order
        this.cart = [];
        this.saveCart();
        this.updateCartDisplay();
        this.hideCartModal();

        // Show success message
        this.showSuccessMessage();
    }

    showSuccessMessage() {
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 bg-green-500 text-white p-4 rounded-xl shadow-lg z-[70] transform translate-x-full transition-all duration-500 flex items-center gap-3';
        notification.innerHTML = `
            <div class="w-8 h-8 bg-white/20 rounded-full flex items-center justify-center">
                <i class="fas fa-check"></i>
            </div>
            <div>
                <h4 class="font-bold text-sm">Berhasil!</h4>
                <p class="text-xs text-green-100">Dialihkan ke WhatsApp...</p>
            </div>
        `;
        document.body.appendChild(notification);

        // Animate in
        requestAnimationFrame(() => {
            notification.classList.remove('translate-x-full');
        });

        // Remove after 3 seconds
        setTimeout(() => {
            notification.classList.add('translate-x-full', 'opacity-0');
            setTimeout(() => {
                notification.remove();
            }, 500);
        }, 3000);
    }

    showAddedToCartAnimation(button) {
        const icon = button.querySelector('i');
        if (!icon) return;

        const originalClass = icon.className;

        // Change icon
        icon.className = 'fas fa-check';
        button.classList.add('bg-green-500', 'text-white');
        button.classList.remove('bg-brand-primary/10', 'text-brand-primary');

        setTimeout(() => {
            icon.className = originalClass;
            button.classList.remove('bg-green-500', 'text-white');
            button.classList.add('bg-brand-primary/10', 'text-brand-primary');
        }, 1000);

        // Create flying donut animation
        this.createFlyingDonutAnimation(button);
    }

    createFlyingDonutAnimation(sourceElement) {
        const cartBtn = document.getElementById('cartBtn');
        if (!cartBtn) return;

        // Create flying donut element
        const flyingDonut = document.createElement('div');
        flyingDonut.innerHTML = '🍩';
        flyingDonut.style.cssText = `
            position: fixed;
            font-size: 40px;
            z-index: 9999;
            pointer-events: none;
            transition: all 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        `;

        // Get positions
        const sourceRect = sourceElement.getBoundingClientRect();
        const cartRect = cartBtn.getBoundingClientRect();

        // Set initial position
        flyingDonut.style.left = sourceRect.left + sourceRect.width / 2 + 'px';
        flyingDonut.style.top = sourceRect.top + sourceRect.height / 2 + 'px';
        flyingDonut.style.transform = 'translate(-50%, -50%) scale(1) rotate(0deg)';
        flyingDonut.style.opacity = '1';

        document.body.appendChild(flyingDonut);

        // Animate to cart
        requestAnimationFrame(() => {
            flyingDonut.style.left = cartRect.left + cartRect.width / 2 + 'px';
            flyingDonut.style.top = cartRect.top + cartRect.height / 2 + 'px';
            flyingDonut.style.transform = 'translate(-50%, -50%) scale(0.3) rotate(360deg)';
            flyingDonut.style.opacity = '0';
        });

        // Animate cart button
        const cartIcon = cartBtn.querySelector('i');
        if (cartIcon) {
            cartIcon.classList.add('animate-bounce-cart');
            setTimeout(() => {
                cartIcon.classList.remove('animate-bounce-cart');
            }, 500);
        }

        // Remove element after animation
        setTimeout(() => {
            flyingDonut.remove();
        }, 800);
    }

    showDeleteConfirmation(item, onConfirm) {
        // Create confirmation modal
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 z-[70] flex items-center justify-center p-4';
        modal.innerHTML = `
            <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" id="deleteBackdrop"></div>
            <div class="relative bg-white rounded-2xl shadow-xl max-w-md w-full p-6 transform transition-all scale-95 opacity-0" id="deletePanel">
                <div class="text-center">
                    <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 mb-4">
                        <i class="fas fa-exclamation-triangle text-3xl text-red-600"></i>
                    </div>
                    <h3 class="text-xl font-heading font-bold text-gray-900 mb-2">Hapus Produk?</h3>
                    <p class="text-gray-600 mb-1">Apakah Anda yakin ingin menghapus</p>
                    <p class="text-brand-primary font-bold mb-4">${item.name}</p>
                    <p class="text-sm text-gray-500">dari keranjang belanja Anda?</p>
                </div>
                <div class="mt-6 flex gap-3">
                    <button id="cancelDelete" class="flex-1 px-4 py-3 bg-gray-100 text-gray-700 rounded-xl font-semibold hover:bg-gray-200 transition-colors">
                        <i class="fas fa-times mr-2"></i>Batal
                    </button>
                    <button id="confirmDelete" class="flex-1 px-4 py-3 bg-red-500 text-white rounded-xl font-semibold hover:bg-red-600 transition-colors">
                        <i class="fas fa-trash-alt mr-2"></i>Hapus
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        document.body.style.overflow = 'hidden';

        // Animate in
        requestAnimationFrame(() => {
            const backdrop = modal.querySelector('#deleteBackdrop');
            const panel = modal.querySelector('#deletePanel');
            backdrop.classList.add('opacity-100');
            panel.classList.remove('scale-95', 'opacity-0');
            panel.classList.add('scale-100', 'opacity-100');
        });

        // Handle buttons
        const closeModal = () => {
            const backdrop = modal.querySelector('#deleteBackdrop');
            const panel = modal.querySelector('#deletePanel');
            backdrop.classList.remove('opacity-100');
            panel.classList.add('scale-95', 'opacity-0');

            setTimeout(() => {
                modal.remove();
                document.body.style.overflow = 'auto';
            }, 300);
        };

        modal.querySelector('#cancelDelete').addEventListener('click', closeModal);
        modal.querySelector('#deleteBackdrop').addEventListener('click', closeModal);

        modal.querySelector('#confirmDelete').addEventListener('click', () => {
            onConfirm();
            closeModal();
            this.showDeleteSuccessMessage(item.name);
        });
    }

    showDeleteSuccessMessage(itemName) {
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 bg-red-500 text-white p-4 rounded-xl shadow-lg z-[70] transform translate-x-full transition-all duration-500 flex items-center gap-3';
        notification.innerHTML = `
            <div class="w-8 h-8 bg-white/20 rounded-full flex items-center justify-center">
                <i class="fas fa-check"></i>
            </div>
            <div>
                <h4 class="font-bold text-sm">Produk Dihapus</h4>
                <p class="text-xs text-red-100">${itemName} telah dihapus</p>
            </div>
        `;
        document.body.appendChild(notification);

        // Animate in
        requestAnimationFrame(() => {
            notification.classList.remove('translate-x-full');
        });

        // Remove after 3 seconds
        setTimeout(() => {
            notification.classList.add('translate-x-full', 'opacity-0');
            setTimeout(() => {
                notification.remove();
            }, 500);
        }, 3000);
    }

    filterByCategory(categoryId) {
        const products = document.querySelectorAll('.product-card');

        products.forEach(product => {
            if (categoryId === 'all' || product.dataset.category === categoryId) {
                product.style.display = 'block';
                // Add fade in animation
                product.classList.add('animate-fade-in');
            } else {
                product.style.display = 'none';
                product.classList.remove('animate-fade-in');
            }
        });
    }

    updateCategoryButtons(activeBtn) {
        document.querySelectorAll('.category-filter').forEach(btn => {
            btn.classList.remove('bg-brand-primary', 'text-white', 'shadow-md');
            btn.classList.add('bg-white', 'text-gray-600', 'hover:bg-gray-100');
        });

        activeBtn.classList.remove('bg-white', 'text-gray-600', 'hover:bg-gray-100');
        activeBtn.classList.add('bg-brand-primary', 'text-white', 'shadow-md');
    }

    showProductDetail(product) {
        const modal = document.getElementById('productDetailModal');
        const backdrop = document.getElementById('detailBackdrop');
        const panel = document.getElementById('detailPanel');
        const content = document.getElementById('productDetailContent');

        // Build product detail content
        content.innerHTML = `
            <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start gap-6">
                    <div class="mx-auto flex flex-col h-full w-full sm:w-1/2 flex-shrink-0 sm:mx-0">
                        <!-- Main Image -->
                        <div class="relative aspect-square w-full overflow-hidden rounded-xl bg-gray-100 mb-3 group">
                            ${product.image_url ?
                `<img id="mainDetailImage" 
                                      src="${product.image_url.startsWith('http') ? product.image_url : 'uploads/' + product.image_url}" 
                                      alt="${product.name}" 
                                      class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                      onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                 <div class="w-full h-full flex items-center justify-center bg-brand-light" style="display:none;">
                                    <i class="fas fa-cookie-bite text-6xl text-brand-secondary/30"></i>
                                 </div>` :
                `<div class="w-full h-full flex items-center justify-center bg-brand-light">
                                    <i class="fas fa-cookie-bite text-6xl text-brand-secondary/30"></i>
                                </div>`
            }
                        </div>
                        
                        <!-- Thumbnails -->
                        ${product.gallery_urls ? (() => {
                const images = [product.image_url, ...product.gallery_urls.split(',')].filter(Boolean);
                if (images.length <= 1) return '';

                return `
                                <div class="flex gap-2 overflow-x-auto pb-2 scrollbar-hide">
                                    ${images.map((img, index) => `
                                        <button onclick="document.getElementById('mainDetailImage').src = '${img.startsWith('http') ? img : 'uploads/' + img}'" 
                                                class="flex-shrink-0 w-16 h-16 rounded-lg overflow-hidden border-2 border-transparent hover:border-brand-primary focus:border-brand-primary transition-all">
                                            <img src="${img.startsWith('http') ? img : 'uploads/' + img}" 
                                                 class="w-full h-full object-cover"
                                                 alt="View ${index + 1}">
                                        </button>
                                    `).join('')}
                                </div>
                            `;
            })() : ''}
                    </div>
                    <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left flex-1">
                        <div class="flex justify-between items-start">
                            <h3 class="text-2xl font-heading font-bold leading-6 text-gray-900" id="modal-title">${product.name}</h3>
                            <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ${product.is_available ? 'bg-green-50 text-green-700 ring-1 ring-inset ring-green-600/20' : 'bg-red-50 text-red-700 ring-1 ring-inset ring-red-600/20'}">
                                ${product.is_available ? 'Tersedia' : 'Habis'}
                            </span>
                        </div>
                        
                        <div class="mt-2">
                            <p class="text-3xl font-bold text-brand-primary my-3">Rp ${this.formatPrice(product.price)}</p>
                            <p class="text-sm text-gray-500 leading-relaxed">
                                ${product.description || 'Nikmati kelezatan produk kami yang dibuat dengan bahan-bahan pilihan.'}
                            </p>
                        </div>

                        ${product.ai_tags ? `
                        <div class="mt-4 flex flex-wrap gap-2">
                            ${product.ai_tags.split(',').map(tag =>
                `<span class="inline-flex items-center rounded-full bg-brand-light px-2 py-1 text-xs font-medium text-brand-secondary ring-1 ring-inset ring-brand-secondary/10">#${tag.trim()}</span>`
            ).join('')}
                        </div>
                        ` : ''}
                    </div>
                </div>
            </div>
            <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 gap-3">
                <button type="button" 
                        class="inline-flex w-full justify-center rounded-lg bg-brand-primary px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-dark sm:ml-3 sm:w-auto transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                        ${!product.is_available ? 'disabled' : ''}
                        onclick="cart.addItem('${product.id}', '${product.name}', ${product.price}); cart.hideProductDetail(); cart.showCartModal();">
                    <i class="fas fa-cart-plus mr-2 mt-0.5"></i> Tambah ke Keranjang
                </button>
                <button type="button" 
                        class="mt-3 inline-flex w-full justify-center rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto transition-colors"
                        onclick="cart.hideProductDetail()">
                    Tutup
                </button>
            </div>
        `;

        // Show modal
        modal.classList.remove('hidden');
        // Trigger reflow
        void modal.offsetWidth;

        backdrop.classList.remove('opacity-0');
        panel.classList.remove('opacity-0', 'scale-95');
        panel.classList.add('opacity-100', 'scale-100');

        document.body.style.overflow = 'hidden';
    }

    hideProductDetail() {
        const modal = document.getElementById('productDetailModal');
        const backdrop = document.getElementById('detailBackdrop');
        const panel = document.getElementById('detailPanel');

        backdrop.classList.add('opacity-0');
        panel.classList.remove('opacity-100', 'scale-100');
        panel.classList.add('opacity-0', 'scale-95');

        setTimeout(() => {
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }, 300);
    }

    formatPrice(price) {
        return new Intl.NumberFormat('id-ID').format(price);
    }
}

// Initialize cart when page loads
let cart;
document.addEventListener('DOMContentLoaded', function () {
    cart = new ShoppingCart();

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Mobile Menu Logic
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const mobileMenu = document.getElementById('mobile-menu');

    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', () => {
            mobileMenu.classList.toggle('hidden');
            const icon = mobileMenuBtn.querySelector('i');
            if (mobileMenu.classList.contains('hidden')) {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            } else {
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-times');
            }
        });

        // Close menu when clicking a link
        mobileMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                mobileMenu.classList.add('hidden');
                const icon = mobileMenuBtn.querySelector('i');
                icon.classList.remove('fa-times');
                icon.classList.add('fa-bars');
            });
        });
    }
});