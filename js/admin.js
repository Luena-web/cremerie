const admin = {
    async updateStock(type, id, quantity) {
        try {
            const response = await fetch('api/stock.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ type, id, quantity })
            });
            
            const result = await response.json();
            if (result.success) {
                location.reload();
            } else {
                alert('Erreur : ' + result.message);
            }
        } catch (error) {
            console.error(error);
            alert('Erreur lors de la mise à jour du stock');
        }
    },

    showAddFlavorModal() {
        const modal = document.createElement('div');
        modal.innerHTML = `
            <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
                <div class="bg-white rounded-xl p-6 w-96">
                    <h3 class="text-xl font-bold mb-4">Ajouter une saveur</h3>
                    <form id="addFlavorForm" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium mb-1">Nom</label>
                            <input type="text" name="nom" required class="w-full border rounded p-2">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Quantité</label>
                            <input type="number" name="quantite" required class="w-full border rounded p-2">
                        </div>
                        <div>
                            <label class="block text-sm font-medium mb-1">Prix spécial</label>
                            <input type="number" name="prix" class="w-full border rounded p-2">
                        </div>
                        <div class="flex justify-end gap-4">
                            <button type="button" onclick="admin.closeModal()" 
                                    class="px-4 py-2 text-gray-600 hover:text-gray-800">
                                Annuler
                            </button>
                            <button type="submit" 
                                    class="px-4 py-2 bg-primary text-white rounded hover:bg-primaryDark">
                                Ajouter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        document.getElementById('addFlavorForm').addEventListener('submit', this.handleAddFlavor);
    },

    async handleAddFlavor(event) {
        event.preventDefault();
        const formData = new FormData(event.target);
        
        try {
            const response = await fetch('api/saveurs.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(Object.fromEntries(formData))
            });
            
            const result = await response.json();
            if (result.success) {
                location.reload();
            } else {
                alert('Erreur : ' + result.message);
            }
        } catch (error) {
            console.error(error);
            alert('Erreur lors de l\'ajout de la saveur');
        }
    },

    closeModal() {
        document.querySelector('.fixed').remove();
    }
};

// Initialisation des gestionnaires d'événements
window.updateStock = admin.updateStock;
window.showAddFlavorModal = admin.showAddFlavorModal;