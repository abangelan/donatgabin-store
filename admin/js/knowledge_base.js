// Knowledge Base Management JavaScript
class KnowledgeBaseManager {
    constructor() {
        this.modal = document.getElementById('kbModal');
        this.form = document.getElementById('kbForm');
        this.init();
    }

    init() {
        this.bindEvents();
        this.setupAutoSuggestions();
    }

    bindEvents() {
        // Add KB Button
        document.getElementById('addKBBtn').addEventListener('click', () => {
            this.openModal('add');
        });

        // Edit KB Buttons
        document.querySelectorAll('.edit-kb').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const kbData = JSON.parse(e.target.closest('.edit-kb').dataset.kb);
                this.openModal('edit', kbData);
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

        // Category change suggestions
        document.getElementById('kbCategory').addEventListener('change', (e) => {
            this.updateSuggestionsByCategory(e.target.value);
        });

        // Form validation
        this.form.addEventListener('submit', (e) => {
            if (!this.validateForm()) {
                e.preventDefault();
            }
        });
    }

    setupAutoSuggestions() {
        const suggestions = {
            'toko_info': {
                questions: [
                    'Jam buka toko berapa?',
                    'Alamat toko dimana?',
                    'Kontak toko apa?',
                    'Weekend buka tidak?'
                ],
                keywords: [
                    'jam buka, waktu operasional, buka tutup',
                    'alamat, lokasi, tempat, dimana',
                    'kontak, telepon, whatsapp, hubungi',
                    'weekend, sabtu, minggu, libur'
                ]
            },
            'produk_info': {
                questions: [
                    'Donat pakai bahan apa?',
                    'Gabin itu apa sih?',
                    'Produk halal tidak?',
                    'Berapa kalori donatnya?'
                ],
                keywords: [
                    'bahan, ingredients, terbuat dari',
                    'gabin, kue gabin, apa itu gabin',
                    'halal, haram, sertifikat',
                    'kalori, nutrisi, gizi'
                ]
            },
            'pesanan': {
                questions: [
                    'Bagaimana cara pesan?',
                    'Bisa pesan untuk besok?',
                    'Minimal order berapa?',
                    'Bisa custom pesanan?'
                ],
                keywords: [
                    'cara pesan, gimana order, how to',
                    'preorder, besok, jadwal',
                    'minimal order, minimum',
                    'custom, modifikasi, khusus'
                ]
            },
            'pembayaran': {
                questions: [
                    'Bisa bayar pakai apa?',
                    'Transfer ke rekening mana?',
                    'Ada QRIS tidak?',
                    'Bayar di tempat bisa?'
                ],
                keywords: [
                    'pembayaran, bayar, payment',
                    'transfer, rekening, bank',
                    'qris, scan, digital',
                    'cash, tunai, cod'
                ]
            },
            'delivery': {
                questions: [
                    'Area delivery kemana saja?',
                    'Ongkir berapa?',
                    'Bisa pickup sendiri?',
                    'Estimasi pengiriman berapa lama?'
                ],
                keywords: [
                    'area delivery, zona antar, wilayah',
                    'ongkir, biaya kirim, tarif',
                    'pickup, ambil sendiri, take away',
                    'estimasi, berapa lama, durasi'
                ]
            }
        };

        this.suggestions = suggestions;
    }

    updateSuggestionsByCategory(category) {
        if (!this.suggestions[category]) return;

        const suggestions = this.suggestions[category];
        const questionField = document.getElementById('kbQuestion');
        const keywordsField = document.getElementById('kbKeywords');

        // Show suggestions as placeholder
        const randomIndex = Math.floor(Math.random() * suggestions.questions.length);
        questionField.placeholder = suggestions.questions[randomIndex];
        keywordsField.placeholder = suggestions.keywords[randomIndex];
    }

    openModal(action, kbData = null) {
        const modalTitle = document.getElementById('modalTitle');
        const actionInput = document.getElementById('action');
        const kbIdInput = document.getElementById('kbId');

        if (action === 'add') {
            modalTitle.innerHTML = '<i class="fas fa-brain mr-2 text-purple-600"></i>Tambah Pengetahuan Inem';
            actionInput.value = 'add';
            this.form.reset();
            kbIdInput.value = '';
            
            // Set default values
            document.getElementById('kbActive').checked = true;
            document.getElementById('kbPriority').value = '2';
        } else {
            modalTitle.innerHTML = '<i class="fas fa-edit mr-2 text-purple-600"></i>Edit Pengetahuan Inem';
            actionInput.value = 'edit';
            kbIdInput.value = kbData.id;
            this.fillForm(kbData);
        }

        this.modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        
        // Focus on category
        setTimeout(() => {
            document.getElementById('kbCategory').focus();
        }, 100);
    }

    closeModal() {
        this.modal.classList.add('hidden');
        document.body.style.overflow = 'auto';
        this.form.reset();
    }

    fillForm(kbData) {
        document.getElementById('kbCategory').value = kbData.category || '';
        document.getElementById('kbQuestion').value = kbData.question || '';
        document.getElementById('kbAnswer').value = kbData.answer || '';
        document.getElementById('kbKeywords').value = kbData.keywords || '';
        document.getElementById('kbPriority').value = kbData.priority || '2';
        document.getElementById('kbActive').checked = kbData.is_active == 1;
    }

    validateForm() {
        const category = document.getElementById('kbCategory').value;
        const question = document.getElementById('kbQuestion').value.trim();
        const answer = document.getElementById('kbAnswer').value.trim();
        const keywords = document.getElementById('kbKeywords').value.trim();

        if (!category) {
            this.showError('Silakan pilih kategori');
            return false;
        }

        if (question.length < 5) {
            this.showError('Pertanyaan minimal 5 karakter');
            return false;
        }

        if (answer.length < 10) {
            this.showError('Jawaban minimal 10 karakter');
            return false;
        }

        if (keywords.length < 3) {
            this.showError('Keywords minimal 3 karakter');
            return false;
        }

        return true;
    }

    showError(message) {
        // Create error notification
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 bg-red-500 text-white p-4 rounded-lg shadow-lg z-50 transform translate-x-full transition-transform duration-300';
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <span>${message}</span>
            </div>
        `;

        document.body.appendChild(notification);

        // Animate in
        setTimeout(() => {
            notification.classList.remove('translate-x-full');
        }, 100);

        // Remove after 3 seconds
        setTimeout(() => {
            notification.classList.add('translate-x-full');
            setTimeout(() => {
                notification.remove();
            }, 300);
        }, 3000);
    }

    showSuccess(message) {
        const notification = document.createElement('div');
        notification.className = 'fixed top-4 right-4 bg-green-500 text-white p-4 rounded-lg shadow-lg z-50 transform translate-x-full transition-transform duration-300';
        notification.innerHTML = `
            <div class="flex items-center">
                <i class="fas fa-check-circle mr-2"></i>
                <span>${message}</span>
            </div>
        `;

        document.body.appendChild(notification);

        setTimeout(() => {
            notification.classList.remove('translate-x-full');
        }, 100);

        setTimeout(() => {
            notification.classList.add('translate-x-full');
            setTimeout(() => {
                notification.remove();
            }, 300);
        }, 3000);
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    new KnowledgeBaseManager();

    // Auto-suggest keywords based on question
    const questionField = document.getElementById('kbQuestion');
    const keywordsField = document.getElementById('kbKeywords');
    
    if (questionField && keywordsField) {
        questionField.addEventListener('input', function() {
            if (keywordsField.value.trim() === '') {
                const question = this.value.toLowerCase();
                const suggestedKeywords = extractKeywords(question);
                if (suggestedKeywords.length > 0) {
                    keywordsField.value = suggestedKeywords.join(', ');
                }
            }
        });
    }

    function extractKeywords(text) {
        // Remove common words
        const stopWords = ['apa', 'bagaimana', 'berapa', 'dimana', 'kapan', 'siapa', 'mengapa', 'yang', 'adalah', 'dan', 'atau', 'tapi', 'tidak', 'bisa', 'ada'];
        
        // Split into words and filter
        const words = text.toLowerCase()
            .replace(/[^\w\s]/gi, '')
            .split(/\s+/)
            .filter(word => word.length > 2 && !stopWords.includes(word))
            .slice(0, 5); // Max 5 keywords

        return [...new Set(words)]; // Remove duplicates
    }

    // Auto-capitalize first letter of question and answer
    ['kbQuestion', 'kbAnswer'].forEach(fieldId => {
        const field = document.getElementById(fieldId);
        if (field) {
            field.addEventListener('blur', function() {
                if (this.value) {
                    this.value = this.value.charAt(0).toUpperCase() + this.value.slice(1);
                }
            });
        }
    });
});