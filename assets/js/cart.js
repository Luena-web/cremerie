const cart = {
    items: [],
    
    addItem(product, flavors = [], quantity = 1) {
        const item = {
            id: Date.now(),
            product,
            flavors,
            quantity,
            price: parseFloat(product.prix)
        };
        this.items.push(item);
        this.saveCart();
        this.updateUI();
    },
    
    removeItem(itemId) {
        this.items = this.items.filter(item => item.id !== itemId);
        this.saveCart();
        this.updateUI();
    },
    
    updateQuantity(itemId, quantity) {
        const item = this.items.find(item => item.id === itemId);
        if (item) {
            item.quantity = Math.max(1, quantity);
            this.saveCart();
            this.updateUI();
        }
    },
    
    getTotal() {
        return this.items.reduce((total, item) => total + (item.price * item.quantity), 0);
    },
    
    saveCart() {
        localStorage.setItem('movemento_cart', JSON.stringify(this.items));
    },
    
    loadCart() {
        const saved = localStorage.getItem('movemento_cart');
        this.items = saved ? JSON.parse(saved) : [];
        this.updateUI();
    },
    
    updateUI() {
        // Update cart counter
        const counter = document.getElementById('cart-counter');
        if (counter) {
            counter.textContent = this.items.length;
        }
        
        // Update cart items display
        const cartItems = document.getElementById('cart-items');
        if (cartItems) {
            cartItems.innerHTML = this.items.map(item => `
                <div class="cart-item" data-id="${item.id}">
                    <div class="cart-item-details">
                        <h4>${item.product.nom}</h4>
                        ${item.flavors.length ? `<p class="text-sm text-gray-600">${item.flavors.join(', ')}</p>` : ''}
                        <p class="font-semibold">${item.price * item.quantity} FCFA</p>
                    </div>
                    <div class="cart-item-actions">
                        <button class="quantity-btn decrease">-</button>
                        <span class="quantity-display">${item.quantity}</span>
                        <button class="quantity-btn increase">+</button>
                        <button class="remove-item text-red-500"><i class="fas fa-trash"></i></button>
                    </div>
                </div>
            `).join('');
        }
        
        // Update total
        const total = document.getElementById('cart-total');
        if (total) {
            total.textContent = `${this.getTotal()} FCFA`;
        }
    }
};