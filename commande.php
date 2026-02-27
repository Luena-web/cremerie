 <!-- Accompagnements Section -->
    <section id="accompagnements" class="section-padding py-12 md:py-20 bg-cream">
        <div class="container mx-auto px-4">
            <div class="text-center mb-10 md:mb-16">
                <h2 class="section-title text-2xl md:text-3xl lg:text-4xl font-bold text-dark title-underline mb-4 font-playfair">
                    Accompagnements Gourmands
                </h2>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Complétez votre glace avec nos accompagnements délicieux
                </p>
            </div>
            
            <div id="accompagnements-grid" class="card-grid grid gap-6 md:gap-8">
                <?php foreach ($accompagnements as $accompagnement): ?>
                <div class="card overflow-hidden cursor-pointer"
                     data-accompagnement='<?= htmlspecialchars(json_encode([
                         'id' => $accompagnement['id'],
                         'nom' => $accompagnement['nom'],
                         'description' => $accompagnement['description'],
                         'image' => $accompagnement['image_url'],
                         'prix' => $accompagnement['prix'],
                         'type' => 'accompagnement',
                         'disponible' => true
                     ]), ENT_QUOTES, 'UTF-8') ?>'>
                    <div class="image-container">
                        <?php if ($accompagnement['image_url']): ?>
                        <img src="<?= htmlspecialchars($accompagnement['image_url']) ?>" 
                             alt="<?= htmlspecialchars($accompagnement['nom']) ?>" 
                             loading="lazy"
                             onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'w-full h-full bg-gray-200 flex items-center justify-center\'><i class=\'fas fa-cookie text-4xl text-gray-400\'></i></div>'">
                        <?php else: ?>
                        <div class="w-full h-full bg-gray-200 flex items-center justify-center">
                            <i class="fas fa-cookie text-4xl text-gray-400"></i>
                        </div>
                        <?php endif; ?>
                        
                        <div class="absolute top-2 right-2 sm:top-4 sm:right-4">
                            <span class="tag accompagnement text-xs sm:text-sm">
                                Accompagnement
                            </span>
                        </div>
                    </div>
                    <div class="content-container">
                        <h3 class="text-lg sm:text-xl font-bold text-dark mb-2">
                            <?= htmlspecialchars($accompagnement['nom']) ?>
                        </h3>
                        <p class="text-gray-600 mb-4 text-sm sm:text-base flex-grow">
                            <?= htmlspecialchars($accompagnement['description']) ?>
                        </p>
                        <div class="flex items-center justify-between mt-auto">
                            <span class="text-primary font-bold text-base sm:text-lg">
                                <?= number_format($accompagnement['prix'], 0, ',', ' ') ?> CFA
                            </span>
                            <button class="btn btn-primary btn-sm px-3 py-1 text-sm sm:text-base sm:px-4 sm:py-2 add-accompagnement">
                                Ajouter
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

     <!-- Commander Section -->
    <section id="commander" class="section-padding py-12 md:py-20 bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-10 md:mb-16">
                <h2 class="section-title text-2xl md:text-3xl lg:text-4xl font-bold text-dark title-underline mb-4 font-playfair">
                    Passer Votre Commande
                </h2>
                <p class="text-gray-600 max-w-2xl mx-auto">
                    Complétez votre sélection et passez commande
                </p>
            </div>
            
            <div class="max-w-4xl mx-auto card p-4 sm:p-6 md:p-8">
                <div class="step-indicator">
                    <div class="step active" id="step-1">
                        <div class="step-number">1</div>
                        <div class="step-text">Récapitulatif</div>
                    </div>
                    <div class="step" id="step-2">
                        <div class="step-number">2</div>
                        <div class="step-text">Livraison</div>
                    </div>
                    <div class="step" id="step-3">
                        <div class="step-number">3</div>
                        <div class="step-text">Paiement</div>
                    </div>
                    <div class="step" id="step-4">
                        <div class="step-number">4</div>
                        <div class="step-text">Confirmation</div>
                    </div>
                </div>
                
                <div class="step-content active" id="content-step-1">
                    <h3 class="text-lg sm:text-xl font-bold text-dark mb-4 sm:mb-6">Votre Commande</h3>
                    <div id="order-summary" class="space-y-3 sm:space-y-4">
                        <!-- Le récapitulatif sera généré dynamiquement -->
                    </div>
                    <div class="mt-6">
                        <button class="btn btn-primary next-step" data-next="step-2">
                            <i class="fas fa-arrow-right"></i>
                            Passer à la livraison
                        </button>
                    </div>
                </div>
                
                <div class="step-content" id="content-step-2">
                    <h3 class="text-lg sm:text-xl font-bold text-dark mb-4 sm:mb-6">Informations de livraison</h3>
                    <form id="delivery-form">
                        <div class="space-y-3 sm:space-y-4">
                            <div class="form-group">
                                <label class="block text-dark font-medium mb-2">Nom complet *</label>
                                <input type="text" name="nom" class="form-control" placeholder="Votre nom complet" required>
                                <div class="error-message hidden">Ce champ est obligatoire</div>
                            </div>
                            
                            <div class="form-group">
                                <label class="block text-dark font-medium mb-2">Téléphone *</label>
                                <input type="tel" name="telephone" class="form-control" placeholder="+228 XX XX XX XX" required>
                                <div class="error-message hidden">Ce champ est obligatoire</div>
                            </div>
                            
                            <div class="form-group">
                                <label class="block text-dark font-medium mb-2">Email</label>
                                <input type="email" name="email" class="form-control" placeholder="votre@email.com">
                                <div class="error-message hidden"></div>
                            </div>
                            
                            <div class="form-group">
                                <label class="block text-dark font-medium mb-2">Adresse de livraison *</label>
                                <div class="flex gap-2">
                                    <textarea name="adresse" class="form-control flex-1" rows="3" placeholder="Adresse complète avec indications" required></textarea>
                                    <button type="button" id="btn-geolocation" class="btn btn-secondary self-start" title="Utiliser ma position actuelle">
                                        <i class="fas fa-location-dot"></i>
                                    </button>
                                </div>
                                <div class="error-message hidden">Ce champ est obligatoire</div>
                            </div>
                            
                            <div id="map-container" class="map-container hidden">
                                <!-- La carte sera générée ici -->
                            </div>
                            
                            <div class="form-group">
                                <label class="block text-dark font-medium mb-2">Notes supplémentaires</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Instructions spéciales, allergies..."></textarea>
                            </div>
                        </div>
                    </form>
                    <div class="mt-6 flex justify-between">
                        <button class="btn btn-secondary prev-step" data-prev="step-1">
                            <i class="fas fa-arrow-left"></i>
                            Retour
                        </button>
                        <button class="btn btn-primary next-step" data-next="step-3">
                            <i class="fas fa-arrow-right"></i>
                            Passer au paiement
                        </button>
                    </div>
                </div>
                
                <div class="step-content" id="content-step-3">
                    <h3 class="text-lg sm:text-xl font-bold text-dark mb-4 sm:mb-6">Méthode de Paiement</h3>
                    
                    <div class="payment-method">
                        <div class="payment-option selected" data-method="mobile_money">
                            <i class="fas fa-mobile-alt"></i>
                            <h4>Mobile Money</h4>
                            <p class="text-sm text-gray-600">Togocel, Moov</p>
                        </div>
                        <div class="payment-option" data-method="card">
                            <i class="fas fa-credit-card"></i>
                            <h4>Carte Bancaire</h4>
                            <p class="text-sm text-gray-600">Visa, Mastercard</p>
                        </div>
                    </div>
                    
                    <div id="mobile_money_fields">
                        <div class="form-group">
                            <label class="block text-dark font-medium mb-2">Opérateur *</label>
                            <select name="operator" class="form-control" required>
                                <option value="">Choisissez votre opérateur</option>
                                <option value="togocel">Togocel</option>
                                <option value="moov">Moov Africa Togo</option>
                            </select>
                            <div class="error-message hidden">Ce champ est obligatoire</div>
                        </div>
                        <div class="form-group">
                            <label class="block text-dark font-medium mb-2">Numéro de téléphone *</label>
                            <input type="tel" name="mobile_number" class="form-control" placeholder="Ex: +228 90 12 34 56" required>
                            <div class="error-message hidden">Ce champ est obligatoire</div>
                        </div>
                    </div>
                    
                    <div id="card_fields" class="hidden">
                        <div class="form-group">
                            <label class="block text-dark font-medium mb-2">Numéro de carte *</label>
                            <input type="text" name="card_number" class="form-control" placeholder="1234 5678 9012 3456" required>
                            <div class="error-message hidden">Ce champ est obligatoire</div>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="form-group">
                                <label class="block text-dark font-medium mb-2">Date d'expiration *</label>
                                <input type="text" name="expiry" class="form-control" placeholder="MM/AA" required>
                                <div class="error-message hidden">Ce champ est obligatoire</div>
                            </div>
                            <div class="form-group">
                                <label class="block text-dark font-medium mb-2">CVV *</label>
                                <input type="text" name="cvv" class="form-control" placeholder="123" required>
                                <div class="error-message hidden">Ce champ est obligatoire</div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="block text-dark font-medium mb-2">Nom sur la carte *</label>
                            <input type="text" name="card_name" class="form-control" placeholder="Ex: JOHN DOE" required>
                            <div class="error-message hidden">Ce champ est obligatoire</div>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-between">
                        <button class="btn btn-secondary prev-step" data-prev="step-2">
                            <i class="fas fa-arrow-left"></i>
                            Retour
                        </button>
                        <button class="btn btn-primary" id="btn-confirm-order">
                            <i class="fas fa-check"></i>
                            Confirmer la commande
                        </button>
                    </div>
                </div>
                
                <div class="step-content" id="content-step-4">
                    <div class="text-center py-8">
                        <div class="w-16 h-16 mx-auto bg-green-100 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-check text-green-600 text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-dark mb-2">Commande confirmée!</h3>
                        <p class="text-gray-600 mb-6">Votre commande a été enregistrée avec succès.</p>
                        <p class="mb-4">Numéro de commande: <span class="font-bold">CMD-<?= rand(1000, 9999) ?></span></p>
                        <p class="text-gray-600 mb-6">Vous recevrez une notification lorsque votre commande sera en préparation.</p>
                        <div class="flex justify-center gap-4">
                            <button class="btn btn-primary" id="btn-notify">
                                <i class="fas fa-bell"></i>
                                Activer les notifications
                            </button>
                            <button class="btn btn-secondary" id="btn-new-order">
                                <i class="fas fa-plus"></i>
                                Nouvelle commande
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
