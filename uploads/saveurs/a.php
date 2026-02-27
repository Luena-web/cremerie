<!-- Section Saveurs -->
<div id="tab-saveurs" class="tab-content active p-6">
    <div class="form-header">
        <h2 class="form-title">Gestion des Saveurs</h2>
        <button type="button" id="nouvelle-saveur-btn" class="btn-secondary">
            <i class="fas fa-plus mr-2"></i> Nouvelle Saveur
        </button>
    </div>
    
    <!-- Formulaire Ajout/Modification Saveur -->
    <form id="saveur-form" method="POST" enctype="multipart/form-data" class="mb-8 p-6 bg-gray-50 rounded-xl">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="id" id="saveur-id">
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <label class="block text-gray-700 font-medium mb-2">Nom de la saveur</label>
                <input type="text" name="nom" id="saveur-nom" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required maxlength="100">
            </div>
            
            <div>
                <label class="block text-gray-700 font-medium mb-2">Type</label>
                <select name="type" id="saveur-type" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required>
                    <option value="cream">Crème glacée</option>
                    <option value="sorbet">Sorbet</option>
                    <option value="nouveau">Nouvelle saveur</option>
                </select>
            </div>
        </div>
        
        <div class="mb-6">
            <label class="block text-gray-700 font-medium mb-2">Description</label>
            <textarea name="description" id="saveur-description" rows="3" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary focus:border-transparent" required maxlength="500"></textarea>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="flex items-center">
                <input type="checkbox" name="popular" id="saveur-popular" class="w-5 h-5 text-primary rounded focus:ring-primary">
                <label for="saveur-popular" class="ml-2 text-gray-700">Marquer comme populaire</label>
            </div>
            
            <div>
                <label class="block text-gray-700 font-medium mb-2">Image (max 5MB)</label>
                <input type="file" name="image" id="saveur-image" class="w-full" accept="image/jpeg,image/png,image/webp">
                <div id="saveur-image-preview" class="mt-2 w-32 h-32 bg-gray-200 border border-dashed rounded-lg flex items-center justify-center hidden">
                    <img src="" alt="Preview" class="max-w-full max-h-full rounded">
                </div>
            </div>
        </div>
        
        <div class="action-buttons">
            <button type="submit" name="ajouter_saveur" id="saveur-ajouter-btn" class="btn-primary">
                <i class="fas fa-plus mr-2"></i> Ajouter la saveur
            </button>
            <button type="submit" name="modifier_saveur" id="saveur-modifier-btn" class="btn-secondary hidden">
                <i class="fas fa-save mr-2"></i> Enregistrer les modifications
            </button>
            <button type="button" id="saveur-annuler-btn" class="btn-outline hidden">
                Annuler
            </button>
        </div>
    </form>
    
    <!-- Liste des saveurs -->
    <h3 class="text-xl font-bold text-dark mb-4">Liste des saveurs disponibles</h3>
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white">
            <thead>
                <tr class="bg-gray-200 text-gray-700">
                    <th class="py-3 px-4 text-left">Image</th>
                    <th class="py-3 px-4 text-left">Nom</th>
                    <th class="py-3 px-4 text-left">Type</th>
                    <th class="py-3 px-4 text-left">Populaire</th>
                    <th class="py-3 px-4 text-left">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($saveurs as $saveur): ?>
                    <tr class="border-b hover:bg-gray-50">
                        <td class="py-3 px-4">
                            <?php if ($saveur['image_url']): ?>
                                <!-- Correction importante: utilisation du chemin absolu -->
                                <img src="/<?= htmlspecialchars($saveur['image_url']) ?>" alt="<?= htmlspecialchars($saveur['nom']) ?>" class="w-16 h-16 object-cover rounded">
                            <?php else: ?>
                                <div class="w-16 h-16 bg-gray-200 rounded flex items-center justify-center">
                                    <i class="fas fa-ice-cream text-gray-400"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-4 font-medium"><?= htmlspecialchars($saveur['nom']) ?></td>
                        <td class="py-3 px-4">
                            <span class="savour-tag <?= htmlspecialchars($saveur['type']) ?>">
                                <?= 
                                    $saveur['type'] === 'cream' ? 'Crème glacée' : 
                                    ($saveur['type'] === 'sorbet' ? 'Sorbet' : 'Nouveau')
                                ?>
                            </span>
                        </td>
                        <td class="py-3 px-4">
                            <?= isset($saveur['popular']) && $saveur['popular'] ? '<span class="text-green-600"><i class="fas fa-check"></i></span>' : '<span class="text-gray-400"><i class="fas fa-times"></i></span>' ?>
                        </td>
                        <td class="py-3 px-4">
                            <button class="text-primary hover:text-primaryDark mr-3 modifier-saveur" 
                                    data-id="<?= $saveur['id_saveur'] ?>"
                                    data-nom="<?= htmlspecialchars($saveur['nom']) ?>"
                                    data-description="<?= htmlspecialchars($saveur['description']) ?>"
                                    data-type="<?= htmlspecialchars($saveur['type']) ?>"
                                    data-popular="<?= isset($saveur['popular']) ? $saveur['popular'] : 0 ?>"
                                    data-image="<?= htmlspecialchars($saveur['image_url']) ?>">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                            <a href="supprimer_saveur.php?id=<?= $saveur['id_saveur'] ?>&csrf=<?= $_SESSION['csrf_token'] ?>" class="text-red-600 hover:text-red-800" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette saveur ?')">
                                <i class="fas fa-trash"></i> Supprimer
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>