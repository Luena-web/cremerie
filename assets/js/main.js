// Gestion du panier avec localStorage
let cart = {
    savours: [],
    pot: null,
    extras: [],
    
    init: function() {
        const savedCart = localStorage.getItem('cremerie_cart');
        if (savedCart) {
            const parsedCart = JSON.parse(savedCart);
            this.savours = parsedCart.savours || [];
            this.pot = parsedCart.pot || null;
            this.extras = parsedCart.extras || [];
        }
        this.updateUI();
    },
    
    save: function() {
        localStorage.setItem('cremerie_cart', JSON.stringify({
            savours: this.savours,
            pot: this.pot,
            extras: this.extras
        }));
    },
    
    addSavour: function(id, name) {
        const maxSavours = 3; // Maximum de saveurs par pot
        if (this.savours.length >= maxSavours) {
            showAlert('Maximum ' + maxSavours + ' saveurs par pot', 'warning');
            return false;
        }
        if (!this.savours.some(s => s.id === id)) {
            this.savours.push({ id, name });
            this.save();
            this.updateUI();
            return true;
        }
        return false;
    },
    
    removeSavour: function(id) {
        this.savours = this.savours.filter(s => s.id !== id);
        this.save();
        this.updateUI();
    },
    
    setPot: function(id, name, price) {
        this.pot = { id, name, price };
        this.save();
        this.updateUI();
    },
    
    addExtra: function(id, name, price) {
        this.extras.push({ id, name, price });
        this.save();
        this.updateUI();
        return true;
    },
    
    removeExtra: function(id) {
        this.extras = this.extras.filter(e => e.id !== id);
        this.save();
        this.updateUI();
    },
    
    getTotal: function() {
        let total = this.pot ? this.pot.price : 0;
        this.extras.forEach(extra => total += extra.price);
        return total;
    },
    
    clear: function() {
        this.savours = [];
        this.pot = null;
        this.extras = [];
        this.save();
        this.updateUI();
    },
    
    updateUI: function() {
        // Mise à jour de l'interface utilisateur
        this.updateSavoursList();
        this.updateCartBadge();
        this.updateCartItems();
        this.updateCartTotal();
    },
    
    updateSavoursList: function() {
        const container = document.getElementById('savours-list');
        container.innerHTML = '';
        
        if (this.savours.length === 0) {
            container.innerHTML = '<p class="text-gray-500 italic">Aucune saveur sélectionnée</p>';
            return;
        }
        
        this.savours.forEach(savour => {
            const badge = document.createElement('div');
            badge.className = 'bg-secondary bg-opacity-20 text-secondary px-4 py-2 rounded-full flex items-center';
            badge.innerHTML = `
                ${savour.name}
                <button class="ml-2 text-secondary hover:text-secondaryDark" 
                        onclick="cart.removeSavour(${savour.id})">
                    <i class="fas fa-times"></i>
                </button>
            `;
            container.appendChild(badge);
        });
    },
    
    updateCartBadge: function() {
        const cartBadge = document.getElementById('cart-badge');
        const itemCount = this.savours.length + (this.pot ? 1 : 0) + this.extras.length;
        cartBadge.textContent = itemCount;
        
        if (itemCount > 0) {
            cartBadge.classList.add('pulse');
            setTimeout(() => cartBadge.classList.remove('pulse'), 500);
        }
    },
    
    updateCartItems: function() {
        const cartItems = document.getElementById('cart-items');
        const itemCount = this.savours.length + (this.pot ? 1 : 0) + this.extras.length;
        
        if (itemCount === 0) {
            cartItems.innerHTML = `
                <div class="text-center py-10 text-gray-500">
                    <i class="fas fa-shopping-cart text-4xl mb-4"></i>
                    <p>Votre panier est vide</p>
                    <p class="text-sm mt-2">Ajoutez des saveurs, pots et accompagnements</p>
                </div>
            `;
            return;
        }
        
        let itemsHTML = '';
        
        // Ajouter les saveurs
        this.savours.forEach(savour => {
            itemsHTML += `
                <div class="flex justify-between items-start py-4 border-b">
                    <div class="flex-1">
                        <h4 class="font-medium text-dark">${savour.name}</h4>
                        <p class="text-sm text-gray-500">Saveur de glace</p>
                    </div>
                    <div class="ml-4 text-right">
                        <span class="font-medium text-dark">Inclus</span>
                        <button class="mt-1 text-red-500 hover:text-red-700 text-sm"
                                onclick="cart.removeSavour(${savour.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        });
        
        // Ajouter le pot
        if (this.pot) {
            itemsHTML += `
                <div class="flex justify-between items-start py-4 border-b">
                    <div class="flex-1">
                        <h4 class="font-medium text-dark">${this.pot.name}</h4>
                        <p class="text-sm text-gray-500">Conteneur principal</p>
                    </div>
                    <div class="ml-4 text-right">
                        <span class="font-medium text-dark">${formatPrice(this.pot.price)} CFA</span>
                        <button class="mt-1 text-red-500 hover:text-red-700 text-sm"
                                onclick="cart.setPot(null, '', 0)">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        }
        
        // Ajouter les accompagnements
        this.extras.forEach(extra => {
            itemsHTML += `
                <div class="flex justify-between items-start py-4 border-b">
                    <div class="flex-1">
                        <h4 class="font-medium text-dark">${extra.name}</h4>
                    </div>
                    <div class="ml-4 text-right">
                        <span class="font-medium text-dark">${formatPrice(extra.price)} CFA</span>
                        <button class="mt-1 text-red-500 hover:text-red-700 text-sm"
                                onclick="cart.removeExtra(${extra.id})">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
        });
        
        cartItems.innerHTML = itemsHTML;
    },
    
    updateCartTotal: function() {
        const cartTotal = document.getElementById('cart-total');
        cartTotal.textContent = `${formatPrice(this.getTotal())} CFA`;
    }
};

// Fonction utilitaire pour formater les prix
function formatPrice(price) {
    return new Intl.NumberFormat('fr-FR').format(price);
}

// Initialisation du panier au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    cart.init();
    
    // Menu mobile toggle
    const hamburger = document.getElementById('hamburger');
    const mobileMenu = document.getElementById('mobile-menu');
    
    hamburger.addEventListener('click', function() {
        mobileMenu.classList.toggle('translate-x-full');
        hamburger.classList.toggle('open');
    });
    
    // Cart functionality
    const cartIcon = document.getElementById('cart-icon');
    const closeCart = document.getElementById('close-cart');
    const cartSidebar = document.getElementById('cart-sidebar');
    
    cartIcon.addEventListener('click', function() {
        cartSidebar.classList.remove('translate-x-full');
    });
    
    closeCart.addEventListener('click', function() {
        cartSidebar.classList.add('translate-x-full');
    });
    
    // Checkout functionality
    const checkoutBtn = document.getElementById('checkout-btn');
    const closeModal = document.getElementById('close-modal');
    const checkoutModal = document.getElementById('checkout-modal');
    
    checkoutBtn.addEventListener('click', function() {
        if (cart.savours.length === 0 || !cart.pot) {
            showAlert('Veuillez sélectionner au moins une saveur et un pot avant de commander.', 'error');
            return;
        }
        
        checkoutModal.classList.remove('hidden');
    });
    
    closeModal.addEventListener('click', function() {
        checkoutModal.classList.add('hidden');
    });
    
    // Form submission
    const checkoutForm = document.getElementById('checkout-form');
    const contactForm = document.getElementById('contact-form');
    
    checkoutForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Récupération des données du formulaire
        const formData = {
            name: document.querySelector('#checkout-form input[name="name"]').value,
            phone: document.querySelector('#checkout-form input[name="phone"]').value,
            address: document.querySelector('#checkout-form textarea[name="address"]').value,
            notes: document.querySelector('#checkout-form textarea[name="notes"]').value,
            cart: {
                savours: cart.savours,
                pot: cart.pot,
                extras: cart.extras,
                total: cart.getTotal()
            }
        };
        
        // Envoi des données au serveur
        async function submitOrder(formData) {
            try {
                const response = await fetch('process_order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(formData)
                });
        
                if (!response.ok) {
                    throw new Error('Erreur serveur: ' + response.status);
                }
        
                const data = await response.json();
                if (data.success) {
                    showAlert('Commande confirmée !', 'success');
                    cart.clear();
                    return true;
                } else {
                    throw new Error(data.message || 'Erreur lors de la commande');
                }
            } catch (error) {
                showAlert(error.message, 'error');
                return false;
            }
        }
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Votre commande a été passée avec succès !', 'success');
                cart.clear();
                checkoutModal.classList.add('hidden');
                cartSidebar.classList.add('translate-x-full');
            } else {
                showAlert('Une erreur est survenue lors de la commande: ' + data.message, 'error');
            }
        })
        .catch(error => {
            showAlert('Erreur réseau: ' + error.message, 'error');
        });
    });
    
    contactForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        fetch('process_contact.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Votre message a été envoyé avec succès !', 'success');
                this.reset();
            } else {
                showAlert('Erreur lors de l\'envoi du message: ' + data.message, 'error');
            }
        })
        .catch(error => {
            showAlert('Erreur réseau: ' + error.message, 'error');
        });
    });
    
    // Animation des éléments
    const animateElements = document.querySelectorAll('.animate-fadeIn');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-fadeIn');
            }
        });
    }, {
        threshold: 0.1
    });
    
    animateElements.forEach(el => {
        observer.observe(el);
    });
});

// Fonctions globales
function selectSavour(id, name, button) {
    const card = button.closest('.savour-card');
    
    if (cart.addSavour(id, name)) {
        card.classList.add('selected');
        button.textContent = 'Sélectionné ✓';
        button.classList.remove('bg-gray-100', 'text-dark');
        button.classList.add('bg-primary', 'text-white');
    } else {
        cart.removeSavour(id);
        card.classList.remove('selected');
        button.textContent = 'Sélectionner';
        button.classList.remove('bg-primary', 'text-white');
        button.classList.add('bg-gray-100', 'text-dark');
    }
}

function selectPot(id, name, price, button) {
    document.querySelectorAll('.pot-card').forEach(card => {
        card.classList.remove('selected');
        const btn = card.querySelector('button');
        btn.textContent = 'Sélectionner';
        btn.classList.remove('bg-primary', 'text-white');
        btn.classList.add('bg-gray-100', 'text-dark');
    });
    
    const card = button.closest('.pot-card');
    card.classList.add('selected');
    button.textContent = 'Sélectionné ✓';
    button.classList.remove('bg-gray-100', 'text-dark');
    button.classList.add('bg-primary', 'text-white');
    
    cart.setPot(id, name, price);
}

function addExtraToCart(id, name, price) {
    if (cart.addExtra(id, name, price)) {
        showAlert(`"${name}" ajouté à votre commande`, 'success');
    }
}

function showAlert(message, type = 'success') {
    const alertContainer = document.getElementById('alert-container') || createAlertContainer();
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} fade-in`;
    alert.innerHTML = `
        <div class="alert-content">
            <i class="fas ${getAlertIcon(type)}"></i>
            <span>${message}</span>
        </div>
        <button class="alert-close">
            <i class="fas fa-times"></i>
        </button>
    `;

    alertContainer.appendChild(alert);

    // Auto-fermeture après 5 secondes
    setTimeout(() => {
        alert.classList.add('fade-out');
        setTimeout(() => alert.remove(), 300);
    }, 5000);

    // Fermeture manuelle
    alert.querySelector('.alert-close').addEventListener('click', () => {
        alert.classList.add('fade-out');
        setTimeout(() => alert.remove(), 300);
    });
}

function getAlertIcon(type) {
    switch(type) {
        case 'success': return 'fa-check-circle';
        case 'error': return 'fa-exclamation-circle';
        case 'warning': return 'fa-exclamation-triangle';
        default: return 'fa-info-circle';
    }
}

function createAlertContainer() {
    const container = document.createElement('div');
    container.id = 'alert-container';
    container.className = 'fixed top-4 right-4 z-50 flex flex-col gap-2';
    document.body.appendChild(container);
    return container;
}

document.addEventListener('DOMContentLoaded', function() {
    // Gestion du menu mobile
    const mobileMenu = document.getElementById('mobile-menu');
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    const mobileMenuOverlay = document.getElementById('mobile-menu-overlay');
    const closeMobileMenu = document.getElementById('close-mobile-menu');

    function toggleMobileMenu() {
        mobileMenu.classList.toggle('active');
        mobileMenuOverlay.classList.toggle('active');
        document.body.classList.toggle('overflow-hidden');
    }

    mobileMenuToggle.addEventListener('click', toggleMobileMenu);
    closeMobileMenu.addEventListener('click', toggleMobileMenu);
    mobileMenuOverlay.addEventListener('click', toggleMobileMenu);

    // Gestion de la modal des saveurs
    const savourModal = document.getElementById('savour-modal');
    const closeSavourModal = document.getElementById('close-savour-modal');
    
    window.openSavourModal = function(potId, maxSavours) {
        savourModal.classList.add('active');
        document.getElementById('max-savours').textContent = maxSavours;
        document.getElementById('max-count').textContent = maxSavours;
        savourModal.dataset.potId = potId;
    }

    closeSavourModal.addEventListener('click', () => {
        savourModal.classList.remove('active');
    });
});