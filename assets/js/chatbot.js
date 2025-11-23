// AI Chatbot untuk Donat Gabin Smart Store
class DonatChatbot {
    constructor() {
        this.isOpen = false;
        this.products = [];
        this.categories = [];
        this.settings = {};
        this.conversationHistory = [];
        this.hasGreeted = false;
        this.init();
    }

    init() {
        this.loadData();
        this.createChatWidget();
        this.bindEvents();

        // Auto greeting setelah 3 detik
        setTimeout(() => {
            this.showGreeting();
        }, 3000);
    }

    async loadData() {
        try {
            // Load products and settings
            const response = await fetch('api/chatbot_data.php');
            const data = await response.json();
            this.products = data.products || [];
            this.categories = data.categories || [];
            this.settings = data.settings || {};

            // Update avatar URLs when data is loaded
            this.updateAvatarImages();
        } catch (error) {
            console.error('Error loading chatbot data:', error);
        }
    }

    getAvatarUrl() {
        const avatarUrl = this.settings.chatbot_avatar || 'chatbot-avatar.jpg';
        // If it's a full URL, use it directly
        if (avatarUrl.startsWith('http://') || avatarUrl.startsWith('https://')) {
            return avatarUrl;
        }
        // Otherwise, prepend uploads/ if not already there
        if (avatarUrl.startsWith('uploads/')) {
            return avatarUrl;
        }
        return 'uploads/' + avatarUrl;
    }

    updateAvatarImages() {
        const finalUrl = this.getAvatarUrl();

        // Update chat button avatar
        const buttonAvatar = document.getElementById('chat-button-avatar');
        if (buttonAvatar) {
            buttonAvatar.src = finalUrl;
        }

        // Update all avatar images
        const headerAvatar = document.getElementById('chatbot-avatar-header');
        if (headerAvatar) {
            headerAvatar.src = finalUrl;
        }

        // Update existing message avatars
        document.querySelectorAll('.chatbot-avatar-msg').forEach(img => {
            img.src = finalUrl;
        });
    }

    createChatWidget() {
        const chatWidget = document.createElement('div');
        chatWidget.id = 'chatbot-widget';
        chatWidget.innerHTML = `
            <!-- Chat Button -->
            <div id="chat-button" class="fixed bottom-6 right-6 w-16 h-16 rounded-full shadow-lg cursor-pointer flex items-center justify-center z-50 hover:scale-110 transition-all duration-300 overflow-hidden border-3 border-white">
                <img id="chat-button-avatar" src="uploads/chatbot-avatar.jpg" alt="Inem" class="w-full h-full object-cover" 
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div class="w-full h-full bg-gradient-to-r from-donat-orange to-donat-pink flex items-center justify-center" style="display:none;">
                    <i class="fas fa-female text-white text-2xl"></i>
                </div>
                <div id="chat-notification" class="absolute -top-2 -right-2 w-6 h-6 bg-red-500 text-white text-xs rounded-full flex items-center justify-center animate-pulse">
                    1
                </div>
            </div>

            <!-- Chat Window -->
            <div id="chat-window" class="fixed bottom-24 right-6 w-80 h-96 bg-white rounded-lg shadow-2xl border-2 border-donat-orange z-50 hidden transform scale-95 transition-all duration-300">
                <!-- Header -->
                <div class="bg-white border-b-2 border-gray-200 p-4 rounded-t-lg">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-8 h-8 bg-white rounded-full overflow-hidden mr-2 border-2 border-donat-orange shadow-sm">
                                <img id="chatbot-avatar-header" src="uploads/chatbot-avatar.jpg" alt="Inem" class="w-full h-full object-cover" 
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="w-full h-full bg-donat-orange flex items-center justify-center text-white text-xs" style="display:none;">
                                    <i class="fas fa-female"></i>
                                </div>
                            </div>
                            <div>
                                <h4 class="font-bold text-sm text-gray-800">Inem - Pelayan Toko</h4>
                                <p class="text-xs text-green-600">● Online • Siap melayani</p>
                            </div>
                        </div>
                        <div class="flex items-center space-x-3">
                            <button id="minimize-chat" class="text-gray-600 hover:bg-gray-100 transition-all p-1.5 rounded" title="Minimize">
                                <i class="fas fa-minus text-lg"></i>
                            </button>
                            <button id="close-chat" class="text-gray-600 hover:bg-gray-100 transition-all p-1.5 rounded" title="Close">
                                <i class="fas fa-times text-lg"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Messages Container -->
                <div id="chat-messages" class="h-64 overflow-y-auto p-4 space-y-3 bg-gray-50">
                    <!-- Messages will be added here -->
                </div>

                <!-- Input Area -->
                <div class="border-t p-3">
                    <div class="flex space-x-2">
                        <input type="text" id="chat-input" placeholder="Ketik pesan Anda..." 
                               class="flex-1 border border-gray-300 rounded-full px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-donat-orange">
                        <button id="voice-btn" class="bg-purple-500 hover:bg-purple-600 text-white rounded-full p-2 transition-colors" title="Voice Message">
                            <i class="fas fa-microphone"></i>
                        </button>
                        <button id="send-message" class="bg-donat-orange hover:bg-orange-600 text-white rounded-full p-2 transition-colors">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(chatWidget);

        // Add custom styles
        const style = document.createElement('style');
        style.textContent = `
            #chatbot-widget .bg-donat-orange { background-color: #FF8C00; }
            #chatbot-widget .bg-donat-pink { background-color: #FF69B4; }
            #chatbot-widget .text-donat-orange { color: #FF8C00; }
            #chatbot-widget .ring-donat-orange { --tw-ring-color: #FF8C00; }
            #chatbot-widget .border-donat-orange { border-color: #FF8C00; }
            
            @keyframes bounce-in {
                0% { transform: scale(0.3) rotate(-45deg); opacity: 0; }
                50% { transform: scale(1.05); }
                70% { transform: scale(0.9); }
                100% { transform: scale(1) rotate(0deg); opacity: 1; }
            }
            
            .message-animate {
                animation: bounce-in 0.5s ease-out;
            }
            
            .typing-indicator {
                display: inline-block;
                width: 8px;
                height: 8px;
                border-radius: 50%;
                background-color: #999;
                animation: typing 1.4s infinite ease-in-out both;
                margin: 0 2px;
            }
            
            .typing-indicator:nth-child(1) { animation-delay: -0.32s; }
            .typing-indicator:nth-child(2) { animation-delay: -0.16s; }
            
            @keyframes typing {
                0%, 80%, 100% { transform: scale(0.8); opacity: 0.5; }
                40% { transform: scale(1.2); opacity: 1; }
            }
        `;
        document.head.appendChild(style);
    }

    bindEvents() {
        // Chat button click
        document.getElementById('chat-button').addEventListener('click', () => {
            this.toggleChat();
        });

        // Close chat
        document.getElementById('close-chat').addEventListener('click', () => {
            this.closeChat();
        });

        // Minimize chat
        document.getElementById('minimize-chat').addEventListener('click', () => {
            this.closeChat();
        });

        // Send message
        document.getElementById('send-message').addEventListener('click', () => {
            this.sendMessage();
        });

        // Enter key to send
        document.getElementById('chat-input').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                this.sendMessage();
            }
        });

        // Quick action buttons
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('quick-btn')) {
                const message = e.target.dataset.message;
                this.sendUserMessage(message);
                this.processMessage(message);
            }
        });

        // Voice button
        document.getElementById('voice-btn').addEventListener('click', () => {
            this.toggleVoiceRecording();
        });

        // Add to cart from chat
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('chat-add-cart')) {
                e.preventDefault();
                const productId = e.target.dataset.productId;
                const productName = e.target.dataset.productName;
                const productPrice = e.target.dataset.productPrice;

                // Use existing cart from main app
                if (window.cart) {
                    window.cart.addItem(productId, productName, parseFloat(productPrice));
                    this.addBotMessage(`✅ ${productName} berhasil ditambahkan ke keranjang! Mau pesan yang lain juga?`);
                } else {
                    this.addBotMessage('Maaf, ada masalah dengan keranjang. Coba refresh halaman ya! 😅');
                }
            }
        });
    }

    showGreeting() {
        if (!this.isOpen) {
            // Show notification badge
            const notification = document.getElementById('chat-notification');
            notification.style.display = 'flex';

            // Animate chat button
            const chatButton = document.getElementById('chat-button');
            chatButton.classList.add('animate-pulse');

            // Auto open after 2 seconds if user doesn't click
            setTimeout(() => {
                if (!this.isOpen && !this.hasGreeted) {
                    this.openChat();
                    this.addBotMessage(this.getGreetingMessage());
                    this.hasGreeted = true;
                }
            }, 2000);
        }
    }

    toggleChat() {
        if (this.isOpen) {
            this.closeChat();
        } else {
            this.openChat();
        }
    }

    openChat() {
        const chatWindow = document.getElementById('chat-window');
        const notification = document.getElementById('chat-notification');
        const chatButton = document.getElementById('chat-button');

        chatWindow.classList.remove('hidden', 'scale-95');
        chatWindow.classList.add('scale-100');
        notification.style.display = 'none';
        chatButton.classList.remove('animate-pulse');

        this.isOpen = true;

        // Skip auto greeting here since it's handled in showGreeting()
        // Just focus the input

        // Focus input
        document.getElementById('chat-input').focus();
    }

    closeChat() {
        const chatWindow = document.getElementById('chat-window');
        chatWindow.classList.add('scale-95');
        setTimeout(() => {
            chatWindow.classList.add('hidden');
        }, 200);
        this.isOpen = false;
    }

    sendMessage() {
        const input = document.getElementById('chat-input');
        const message = input.value.trim();

        if (message) {
            this.sendUserMessage(message);
            this.processMessage(message);
            input.value = '';
        }
    }

    sendUserMessage(message) {
        this.addUserMessage(message);
        this.conversationHistory.push({ type: 'user', message });
    }

    addUserMessage(message) {
        const messagesContainer = document.getElementById('chat-messages');
        const messageDiv = document.createElement('div');
        messageDiv.className = 'flex justify-end message-animate';
        messageDiv.innerHTML = `
            <div class="bg-donat-orange text-white rounded-lg px-3 py-2 max-w-xs text-sm">
                ${this.escapeHtml(message)}
            </div>
        `;
        messagesContainer.appendChild(messageDiv);
        this.scrollToBottom();
    }

    addBotMessage(message, isHtml = false) {
        const messagesContainer = document.getElementById('chat-messages');

        // Show typing indicator
        this.showTypingIndicator();

        setTimeout(() => {
            this.hideTypingIndicator();

            const messageDiv = document.createElement('div');
            messageDiv.className = 'flex justify-start message-animate';
            messageDiv.innerHTML = `
                <div class="flex items-start space-x-2">
                    <div class="w-6 h-6 bg-donat-orange rounded-full overflow-hidden flex-shrink-0 mt-1 border border-donat-orange">
                        <img src="${this.getAvatarUrl()}" alt="Inem" class="w-full h-full object-cover chatbot-avatar-msg" 
                             onerror="this.style.display='none'; this.parentElement.style.justifyContent='center'; this.parentElement.style.alignItems='center'; this.parentElement.innerHTML='<i class=\\'fas fa-female text-white text-xs\\'></i>';">
                    </div>
                    <div class="bg-white border rounded-lg px-3 py-2 max-w-xs text-sm shadow-sm">
                        ${isHtml ? message : this.escapeHtml(message)}
                    </div>
                </div>
            `;
            messagesContainer.appendChild(messageDiv);
            this.scrollToBottom();
        }, Math.random() * 1000 + 800); // Random typing delay
    }

    showTypingIndicator() {
        const messagesContainer = document.getElementById('chat-messages');
        const typingDiv = document.createElement('div');
        typingDiv.id = 'typing-indicator';
        typingDiv.className = 'flex justify-start';
        typingDiv.innerHTML = `
            <div class="flex items-start space-x-2">
                <div class="w-6 h-6 bg-donat-orange rounded-full overflow-hidden flex-shrink-0 mt-1 border border-donat-orange">
                    <img src="${this.getAvatarUrl()}" alt="Inem" class="w-full h-full object-cover" 
                         onerror="this.style.display='none'; this.parentElement.style.justifyContent='center'; this.parentElement.style.alignItems='center'; this.parentElement.innerHTML='<i class=\\'fas fa-female text-white text-xs\\'></i>';">
                </div>
                <div class="bg-white border rounded-lg px-3 py-2 shadow-sm">
                    <span class="typing-indicator"></span>
                    <span class="typing-indicator"></span>
                    <span class="typing-indicator"></span>
                </div>
            </div>
        `;
        messagesContainer.appendChild(typingDiv);
        this.scrollToBottom();
    }

    hideTypingIndicator() {
        const typingIndicator = document.getElementById('typing-indicator');
        if (typingIndicator) {
            typingIndicator.remove();
        }
    }

    scrollToBottom() {
        const messagesContainer = document.getElementById('chat-messages');
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    async processMessage(message) {
        console.log('🔄 Processing message:', message);

        try {
            // Try Smart API first (with Knowledge Base)
            const smartResponse = await this.getSmartResponse(message);
            console.log('🧠 Smart API Response:', smartResponse);
            if (smartResponse && smartResponse.success) {
                console.log('✅ Smart API Success:', smartResponse);
                this.conversationHistory.push({ type: 'bot', message: smartResponse.message });
                this.addBotMessage(smartResponse.message, true);

                if (smartResponse.suggestions) {
                    this.updateQuickActions(smartResponse.suggestions);
                }
                return;
            }
        } catch (error) {
            console.error('❌ Smart API Error:', error);
        }

        // Try the Smart Chatbot Engine as secondary option
        try {
            const engineResponse = await this.getSmartEngineResponse(message);
            console.log('🤖 Smart Engine Response:', engineResponse);
            if (engineResponse && engineResponse.success) {
                console.log('✅ Smart Engine Success:', engineResponse);
                this.conversationHistory.push({ type: 'bot', message: engineResponse.message });
                this.addBotMessage(engineResponse.message, true);

                if (engineResponse.suggestions) {
                    this.updateQuickActions(engineResponse.suggestions);
                }
                return;
            }
        } catch (error) {
            console.error('❌ Smart Engine Error:', error);
        }

        // Fallback to simpler rule-based responses
        console.log('🔄 Using fallback rule-based response for:', message);
        const response = this.getSimpleSmartResponse(message);

        this.conversationHistory.push({ type: 'bot', message: response });
        this.addBotMessage(response, true);
    }

    // Function to try the smart chatbot engine
    async getSmartEngineResponse(message) {
        try {
            console.log('🧠 Trying Smart Engine API for message:', message);

            const response = await fetch('api/smart_chatbot_engine.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    message: message,
                    history: this.conversationHistory
                })
            });

            if (response.ok) {
                const data = await response.json();
                console.log('✅ Smart Engine Response:', data);
                return data;
            } else {
                console.error('❌ Smart Engine HTTP Error:', response.status);
            }
        } catch (error) {
            console.error('❌ Smart Engine Error:', error);
        }

        console.log('⚠️ Smart Engine failed, using fallback');
        return null;
    }

    async getSmartResponse(message) {
        // Use the same logic as our successful test but through simple POST
        try {
            console.log('🧠 Trying Smart API for message:', message);

            const formData = new FormData();
            formData.append('message', message);
            formData.append('action', 'smart_response');

            const response = await fetch('api/simple_smart_api.php', {
                method: 'POST',
                body: formData
            });

            if (response.ok) {
                const data = await response.json();
                console.log('✅ Smart API Response:', data);
                return data;
            } else {
                console.error('❌ Smart API HTTP Error:', response.status);
            }
        } catch (error) {
            console.error('❌ Smart API Error:', error);
        }

        console.log('⚠️ Smart API failed, using fallback');
        return null;
    }

    updateQuickActions(suggestions) {
        const quickActionsDiv = document.getElementById('quick-actions');
        if (!quickActionsDiv || !suggestions || !suggestions.length) return;

        quickActionsDiv.innerHTML = '';

        suggestions.forEach(suggestion => {
            const button = document.createElement('button');
            button.className = 'quick-btn bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full hover:bg-blue-200 transition-colors';
            button.setAttribute('data-message', suggestion);
            button.textContent = suggestion;
            quickActionsDiv.appendChild(button);
        });

        // Add default actions
        const defaultActions = [
            { text: '📱 Cara Pesan', message: 'Gimana cara pesannya?' },
            { text: '📍 Lokasi', message: 'Alamat tokonya dimana?' }
        ];

        defaultActions.forEach(action => {
            const button = document.createElement('button');
            button.className = 'quick-btn bg-green-100 text-green-800 text-xs px-2 py-1 rounded-full hover:bg-green-200 transition-colors';
            button.setAttribute('data-message', action.message);
            button.textContent = action.text;
            quickActionsDiv.appendChild(button);
        });
    }

    // Intent detection methods
    isGreeting(message) {
        const greetings = ['hai', 'halo', 'hi', 'selamat', 'pagi', 'siang', 'sore', 'malam'];
        return greetings.some(greeting => message.includes(greeting));
    }

    isAskingMenu(message) {
        const menuKeywords = ['menu', 'produk', 'jual', 'ada apa', 'list', 'katalog', 'donat', 'gabin'];
        return menuKeywords.some(keyword => message.includes(keyword));
    }

    isAskingPrice(message) {
        const priceKeywords = ['harga', 'berapa', 'mahal', 'murah', 'biaya', 'bayar'];
        return priceKeywords.some(keyword => message.includes(keyword));
    }

    isAskingAvailability(message) {
        const availKeywords = ['ready', 'ada', 'tersedia', 'habis', 'stok', 'kosong'];
        return availKeywords.some(keyword => message.includes(keyword));
    }

    isAskingRecommendation(message) {
        const recomKeywords = ['recommend', 'rekomendasi', 'enak', 'laris', 'favorit', 'best', 'terbaik', 'populer', 'saran'];
        return recomKeywords.some(keyword => message.includes(keyword));
    }

    isAskingOrder(message) {
        const orderKeywords = ['pesan', 'order', 'beli', 'gimana', 'cara', 'checkout'];
        return orderKeywords.some(keyword => message.includes(keyword));
    }

    isAskingLocation(message) {
        const locationKeywords = ['alamat', 'lokasi', 'dimana', 'tempat', 'kirim', 'antar'];
        return locationKeywords.some(keyword => message.includes(keyword));
    }

    // Response generators
    getGreetingMessage() {
        const now = new Date();
        const hour = now.getHours();

        let timeGreeting;
        if (hour >= 5 && hour < 12) {
            timeGreeting = "Selamat pagi";
        } else if (hour >= 12 && hour < 15) {
            timeGreeting = "Selamat siang";
        } else if (hour >= 15 && hour < 18) {
            timeGreeting = "Selamat sore";
        } else {
            timeGreeting = "Selamat malam";
        }

        return `${timeGreeting} kakak! 😊 Perkenalkan, nama saya Inem sebagai pelayan toko Donat Gabin Smart. Ada yang bisa kami bantu untuk kakak hari ini? 🙏✨`;
    }

    getGreetingResponse() {
        return "Halo juga kakak! 😄 Senang bisa melayani kakak hari ini! Ada yang ingin ditanyakan tentang menu kami?";
    }

    getMenuResponse() {
        return this.getMenuResponseWithCart();
    }

    getPriceResponse(message) {
        // Try to find specific product in message
        const foundProduct = this.products.find(product =>
            message.includes(product.name.toLowerCase()) ||
            product.name.toLowerCase().includes(message.replace(/harga|berapa/, '').trim())
        );

        if (foundProduct) {
            const status = foundProduct.is_available ? 'Ready stock' : 'Sedang habis';
            const preorder = foundProduct.is_preorder ? ' (bisa pre-order)' : '';
            return `${foundProduct.name} harganya Rp ${this.formatPrice(foundProduct.price)} 💰<br>${status}${preorder}<br><br>Mau pesan? Tinggal klik tombol "+" di produknya! 😊`;
        }

        return "Untuk harga detail, bisa lihat langsung di katalog produk ya! Atau sebutkan produk mana yang ingin ditanyakan harganya? 😊";
    }

    getAvailabilityResponse(message) {
        const availableProducts = this.products.filter(p => p.is_available);
        const unavailableProducts = this.products.filter(p => !p.is_available);

        let response = "Status stok terkini:<br><br>";

        if (availableProducts.length > 0) {
            response += "<strong>✅ Ready Stock:</strong><br>";
            availableProducts.forEach(product => {
                response += `• ${product.name}<br>`;
            });
            response += '<br>';
        }

        if (unavailableProducts.length > 0) {
            response += "<strong>❌ Sedang Habis:</strong><br>";
            unavailableProducts.forEach(product => {
                const preorder = product.is_preorder ? ' (bisa PO)' : '';
                response += `• ${product.name}${preorder}<br>`;
            });
        }

        response += "<br>Mau pesan yang ready stock? 😊";
        return response;
    }

    getRecommendationResponse() {
        const recommendations = [
            {
                products: ['Donat Coklat', 'Gabin Fla Vanilla'],
                reason: 'Favorit pelanggan! Rasa classic yang selalu enak 😋'
            },
            {
                products: ['Paket Keluarga'],
                reason: 'Hemat banget! Cocok untuk sharing atau acara keluarga 👨‍👩‍👧‍👦'
            },
            {
                products: ['Donat Keju', 'Gabin Coklat Keju'],
                reason: 'Untuk pecinta keju! Gurihnya pas banget 🧀'
            }
        ];

        const randomRec = recommendations[Math.floor(Math.random() * recommendations.length)];

        let response = "Rekomendasi spesial dari saya nih! ⭐<br><br>";
        response += `<strong>${randomRec.products.join(' & ')}</strong><br>`;
        response += `${randomRec.reason}<br><br>`;
        response += "Atau mau lihat semua menu untuk pilihan lebih banyak? 😊";

        return response;
    }

    getOrderInstructions() {
        return `Cara pesan super mudah kok! 📱<br><br>
                <strong>Langkah-langkahnya:</strong><br>
                1. Pilih produk yang diinginkan<br>
                2. Klik tombol "+" untuk add to cart<br>
                3. Klik icon keranjang di atas<br>
                4. Klik "Pesan via WhatsApp"<br>
                5. Otomatis ke WhatsApp dengan format pesanan! ✨<br><br>
                Gampang kan? Mau coba pesan sekarang? 😊`;
    }

    getLocationInfo() {
        const address = this.settings.store_address || 'Lokasi belum diatur';
        const phone = this.settings.whatsapp_number || '';

        return `📍 <strong>Lokasi kami:</strong><br>
                ${address}<br><br>
                📱 <strong>WhatsApp:</strong> ${phone}<br><br>
                Untuk pengiriman atau pickup, langsung chat aja ya setelah pesan! 😊`;
    }

    getSmartResponse(message) {
        // Smart fallback responses
        const smartResponses = [
            "Hmm, bisa dijelaskan lebih detail? Atau mau saya bantu dengan hal lain? 😊",
            "Maaf, saya kurang paham. Coba tanya tentang menu, harga, atau cara pesan ya! 🤔",
            "Saya masih belajar nih! Bisa pakai tombol quick action di bawah untuk pertanyaan umum? 😅",
            "Wah, pertanyaan menarik! Tapi saya lebih jago soal donat dan gabin sih. Ada yang mau ditanyakan tentang produk kami? 🍩"
        ];

        return smartResponses[Math.floor(Math.random() * smartResponses.length)];
    }

    formatPrice(price) {
        return new Intl.NumberFormat('id-ID').format(price);
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Voice recording functionality
    toggleVoiceRecording() {
        if (!this.isRecording) {
            this.startVoiceRecording();
        } else {
            this.stopVoiceRecording();
        }
    }

    startVoiceRecording() {
        if (!('webkitSpeechRecognition' in window) && !('SpeechRecognition' in window)) {
            this.addBotMessage('Maaf, browser Anda tidak mendukung voice recognition. Coba ketik aja ya! 😅');
            return;
        }

        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        this.recognition = new SpeechRecognition();

        this.recognition.lang = 'id-ID';
        this.recognition.interimResults = false;
        this.recognition.maxAlternatives = 1;

        const voiceBtn = document.getElementById('voice-btn');
        voiceBtn.innerHTML = '<i class="fas fa-stop"></i>';
        voiceBtn.classList.add('animate-pulse', 'bg-red-500');
        voiceBtn.classList.remove('bg-purple-500');

        this.isRecording = true;

        this.recognition.onresult = (event) => {
            const transcript = event.results[0][0].transcript;
            this.sendUserMessage(transcript);
            this.processMessage(transcript);
        };

        this.recognition.onerror = (event) => {
            console.error('Speech recognition error', event);
            this.addBotMessage('Maaf, tidak bisa mendengar dengan jelas. Coba lagi ya! 🎤');
            this.stopVoiceRecording();
        };

        this.recognition.onend = () => {
            this.stopVoiceRecording();
        };

        this.recognition.start();
        this.addBotMessage('🎤 Silakan bicara...');
    }

    stopVoiceRecording() {
        if (this.recognition) {
            this.recognition.stop();
        }

        const voiceBtn = document.getElementById('voice-btn');
        voiceBtn.innerHTML = '<i class="fas fa-microphone"></i>';
        voiceBtn.classList.remove('animate-pulse', 'bg-red-500');
        voiceBtn.classList.add('bg-purple-500');

        this.isRecording = false;
    }

    // Enhanced menu response with add to cart buttons
    getMenuResponseWithCart() {
        if (this.products.length === 0) {
            return "Maaf, sedang loading data produk. Coba refresh halaman ya! 😅";
        }

        let response = "Ini dia menu favorit kami hari ini! 🍩✨<br><br>";

        // Show available products with cart buttons
        const availableProducts = this.products.filter(p => p.is_available).slice(0, 4);

        availableProducts.forEach(product => {
            response += `<div class="bg-gray-50 rounded-lg p-3 my-2 border">`;
            response += `<strong>${product.name}</strong><br>`;
            response += `<small class="text-gray-600">${product.description ? product.description.substring(0, 60) + '...' : ''}</small><br>`;
            response += `<div class="flex items-center justify-between mt-2">`;
            response += `<span class="text-orange-600 font-bold">Rp ${this.formatPrice(product.price)}</span>`;
            response += `<button class="chat-add-cart bg-orange-500 hover:bg-orange-600 text-white px-3 py-1 rounded-full text-xs transition-all" 
                         data-product-id="${product.id}" 
                         data-product-name="${product.name}" 
                         data-product-price="${product.price}">
                         <i class="fas fa-cart-plus mr-1"></i> Pesan
                     </button>`;
            response += `</div></div>`;
        });

        response += "<br>Atau mau lihat semua menu di halaman utama? 😊";
        return response;
    }

    // Enhanced recommendation with interactive elements
    getInteractiveRecommendation() {
        const available = this.products.filter(p => p.is_available);

        if (available.length === 0) {
            return "Maaf, stok sedang habis semua. Tapi bisa pre-order kok! Mau info lebih lanjut? 😊";
        }

        const featured = available.slice(0, 2);
        let response = "Rekomendasi spesial dari Sinta! ⭐<br><br>";

        featured.forEach(product => {
            response += `<div class="bg-gradient-to-r from-orange-50 to-pink-50 rounded-lg p-3 my-2 border border-orange-200">`;
            response += `<div class="flex items-center justify-between">`;
            response += `<div>`;
            response += `<strong class="text-orange-800">🍩 ${product.name}</strong><br>`;
            response += `<span class="text-orange-600 font-bold">Rp ${this.formatPrice(product.price)}</span><br>`;
            response += `<small class="text-gray-600">Best seller banget! 🔥</small>`;
            response += `</div>`;
            response += `<button class="chat-add-cart bg-orange-500 hover:bg-orange-600 text-white px-3 py-2 rounded-full text-sm transition-all transform hover:scale-105" 
                         data-product-id="${product.id}" 
                         data-product-name="${product.name}" 
                         data-product-price="${product.price}">
                         <i class="fas fa-heart mr-1"></i> Pesan Sekarang
                     </button>`;
            response += `</div></div>`;
        });

        response += "<br>Gimana? Ada yang menarik? 😋";
        return response;
    }

    // Enhanced responses to use interactive elements
    getMenuResponse() {
        return this.getMenuResponseWithCart();
    }

    getRecommendationResponse() {
        return this.getInteractiveRecommendation();
    }

    getSimpleSmartResponse(message) {
        const lowerMessage = message.toLowerCase();

        // Simple intent detection for fallback
        if (lowerMessage.includes('gabin') && lowerMessage.includes('apa')) {
            return "🧁 Gabin itu kue tradisional Indonesia yang super lembut kakak! Bentuknya seperti cupcake tapi isiannya ada fla vanilla atau coklat yang creamy banget. Teksturnya empuk, manis pas di lidah, dan nggak bikin eneg. Beda sama donat yang pakai kentang, gabin ini pakai adonan khusus dengan teknik traditional. Must try banget! ✨";
        }

        if (lowerMessage.includes('bahan') || lowerMessage.includes('ingredients')) {
            return "🍩 Donat kami menggunakan bahan-bahan premium kakak: kentang segar (bukan instan!), tepung terigu berkualitas tinggi, telur kampung, ragi aktif, gula pasir, dan minyak sayur. Semua bahan halal, higienis, dan fresh made daily! No pengawet artificial ya 👨‍🍳✨";
        }

        if (lowerMessage.includes('alergi') || lowerMessage.includes('aman')) {
            return "⚠️ Untuk keamanan kakak, produk kami mengandung: Telur, Susu, dan Gluten. Kalau ada alergi khusus seperti kacang, seafood, dll, mohon inform sebelum pesan ya! Kami bisa carikan alternatif atau modify resep yang aman untuk kakak 🙏";
        }

        if (lowerMessage.includes('jam') && lowerMessage.includes('buka')) {
            return "🕐 Toko kami buka setiap hari: Senin-Jumat: 07:00-21:00 WIB, Weekend: 07:00-22:00 WIB. Kalau weekend biasanya lebih ramai, jadi mungkin perlu antri dikit ya kakak! Atau bisa pre-order untuk avoid antrian 😊";
        }

        if (lowerMessage.includes('recommend') || lowerMessage.includes('enak')) {
            return "⭐ Rekomendasi Inem hari ini: Donat Coklat Kentang (best seller!), Gabin Fla Vanilla (premium choice), atau Paket Hemat (value for money). Semuanya fresh made dan enak banget! Mau yang mana kakak? 😋";
        }

        if (lowerMessage.includes('pesan') || lowerMessage.includes('order')) {
            return "📱 Cara pesan super mudah kakak! Pilih produk di website → klik '+' → masuk keranjang → checkout via WhatsApp. Otomatis ke nomor kami dengan format pesanan yang rapi! Atau mau Inem bantu pilihkan menu? 😊";
        }

        if (lowerMessage.includes('hai') || lowerMessage.includes('halo')) {
            const hour = new Date().getHours();
            const timeGreeting = hour < 12 ? 'pagi' : (hour < 15 ? 'siang' : (hour < 18 ? 'sore' : 'malam'));
            return `Selamat ${timeGreeting} kakak! 😊 Saya Inem, pelayan virtual Donat Gabin Smart. Senang bisa bantu kakak hari ini! Ada yang bisa Inem bantu? Mau lihat menu atau ada pertanyaan lain? 🍩✨`;
        }

        // Default fallback
        return "Hmm, Inem masih belajar untuk pertanyaan ini nih kakak 🤔 Bisa dijelaskan lebih detail? Atau mau tanya tentang menu, cara pesan, atau info toko kami? Inem siap bantu! 😊";
    }
}

// Initialize chatbot when page loads
document.addEventListener('DOMContentLoaded', function () {
    // Wait a bit for page to fully load
    setTimeout(() => {
        window.chatbot = new DonatChatbot();

        // Integrate with main cart
        if (window.cart) {
            // Listen to cart updates
            const originalAddItem = window.cart.addItem;
            window.cart.addItem = function (id, name, price) {
                const result = originalAddItem.call(this, id, name, price);

                // Notify chatbot about cart addition
                if (window.chatbot && window.chatbot.isOpen) {
                    setTimeout(() => {
                        window.chatbot.addBotMessage(`Yeay! ${name} sudah masuk keranjang! 🛒 Mau tambah yang lain atau langsung checkout? 😊`);
                    }, 500);
                }

                return result;
            };
        }
    }, 1000);
});