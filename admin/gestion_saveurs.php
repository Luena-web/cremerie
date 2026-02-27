<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
$uploadResult = null;



if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

// Pagination
$limit = 10;
$page = filter_input(INPUT_GET, 'page_num', FILTER_VALIDATE_INT);
if ($page === false || $page === null || $page < 1) $page = 1;
$offset = ($page - 1) * $limit;

try {
    // Compter le nombre total de saveurs
    $countStmt = $pdo->query("SELECT COUNT(*) FROM saveurs");
    $totalSaveurs = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalSaveurs / $limit));

    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $limit;
    }

    // Récupérer les saveurs pour la page actuelle
    $stmt = $pdo->prepare("SELECT * FROM saveurs ORDER BY nom LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $saveurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur de base de données: " . $e->getMessage());
    $saveurs = [];
    $totalSaveurs = 0;
    $totalPages = 1;
}

// Messages
$errors = [];
$success = null;

// --- Traitement POST (ajout, modification, suppression)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérifier CSRF
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($csrf, $posted_csrf)) {
        $errors[] = 'Jeton CSRF invalide.';
    } else {
        $action = $_POST['action'] ?? '';

        // SUPPRESSION (action = delete)
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                $errors[] = 'ID invalide pour la suppression.';
            } else {
                try {
                    // Vérifier si la saveur est utilisée dans des commandes
                    $chk = $pdo->prepare("SELECT COUNT(*) FROM detailscreme WHERE id_saveur = ?");
                    $chk->execute([$id]);
                    $count = (int)$chk->fetchColumn();

                    if ($count > 0) {
                        $errors[] = "Impossible de supprimer cette saveur car elle est utilisée dans des commandes.";
                    } else {
                        // Récupérer l'image existante pour la supprimer du disque
                        $q = $pdo->prepare("SELECT image_url FROM saveurs WHERE id_saveur = ?");
                        $q->execute([$id]);
                        $row = $q->fetch(PDO::FETCH_ASSOC);
                        if ($row && !empty($row['image_url'])) {
                            @unlink(__DIR__ . '/../' . $row['image_url']); // silence errors
                        }

                        $del = $pdo->prepare("DELETE FROM saveurs WHERE id_saveur = ?");
                        $del->execute([$id]);
                        $success = 'Saveur supprimée avec succès !';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Erreur lors de la suppression: ' . $e->getMessage();
                }
            }
        }

        // AJOUT ou MODIFICATION
        if ($action === 'ajouter' || $action === 'modifier') {
            $id = (int)($_POST['id'] ?? 0);
            $nom = trim((string)($_POST['nom'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $type = $_POST['type'] ?? '';
            $popular = isset($_POST['popular']) && ($_POST['popular'] == '1' || $_POST['popular'] == 'on') ? 1 : 0;

            // Validation
            if ($nom === '') $errors[] = 'Le nom de la saveur est obligatoire.';
            if ($type === '') $errors[] = 'Le type de saveur est obligatoire.';

        


            if (empty($errors)) {
                try {
                    if ($action === 'ajouter') {
                        $ins = $pdo->prepare("INSERT INTO saveurs (nom, description, type,  popular, date_jour) VALUES (?, ?, ?, ?, CURDATE())");
                        $ins->execute([$nom, $description, $type,  $popular]);
                        $success = 'Saveur ajoutée avec succès !';
                    } elseif ($action === 'modifier' && $id > 0) {
                        // Si nouvelle image, supprimer l'ancienne
                        if ($image_url) {
                            // Récupérer l'ancienne image
                            $q = $pdo->prepare("SELECT image_url FROM saveurs WHERE id_saveur = ?");
                            $q->execute([$id]);
                            $old = $q->fetch(PDO::FETCH_ASSOC);
                            if ($old && !empty($old['image_url'])) {
                                @unlink(__DIR__ . '/../' . $old['image_url']);
                            }

                            $upd = $pdo->prepare("UPDATE saveurs SET nom = ?, description = ?, type = ?, image_url = ?, popular = ? WHERE id_saveur = ?");
                            $upd->execute([$nom, $description, $type, $image_url, $popular, $id]);
                        } else {
                            $upd = $pdo->prepare("UPDATE saveurs SET nom = ?, description = ?, type = ?, popular = ? WHERE id_saveur = ?");
                            $upd->execute([$nom, $description, $type, $popular, $id]);
                        }
                        $success = 'Saveur modifiée avec succès !';
                    }
                } catch (PDOException $e) {
                    $errors[] = 'Erreur lors de l\'enregistrement: ' . $e->getMessage();
                }
            }
        }
    }
}

// Récupérer une saveur pour modification (via GET mais vérifier existance)
$saveur_edit = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    if ($id > 0) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM saveurs WHERE id_saveur = ?");
            $stmt->execute([$id]);
            $saveur_edit = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            $errors[] = "Erreur lors du chargement de la saveur: " . $e->getMessage();
        }
    }
}

// Labels
$typeLabels = [
    'cream' => 'Crème',
    'sorbet' => 'Sorbet',
    'nouveau' => 'Nouveauté'
];

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Saveurs - MOVEMENTO Crèmerie</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .saveur-card { transition: all 0.3s ease; border-left: 4px solid; }
        .saveur-card.cream { border-left-color: #4ECDC4; }
        .saveur-card.sorbet { border-left-color: #FF6B6B; }
        .saveur-card.nouveau { border-left-color: #FFD93D; }
        .saveur-card:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .pagination-link { transition: all 0.2s ease; }
        .pagination-link:hover { background-color: #4ECDC4; color: white; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen">
    <?php include '../includes/header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Gestion des Saveurs</h1>
                <p class="text-gray-600">Gérez les saveurs de glaces disponibles dans votre crèmerie</p>
            </div>
            <button id="add-saveur-btn" class="mt-4 md:mt-0 bg-[#4ECDC4] hover:bg-[#3bb5ad] text-white font-medium py-2 px-4 rounded-lg flex items-center gap-2 transition-colors">
                <i class="fas fa-plus"></i> Ajouter une saveur
            </button>
        </div>

        <!-- Messages -->
        <?php if (!empty($errors)): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded" role="alert">
            <p class="font-bold">Erreurs:</p>
            <?php foreach ($errors as $error): ?>
                <p><?= htmlspecialchars($error) ?></p>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded" role="alert">
            <p><?= htmlspecialchars($success) ?></p>
        </div>
        <?php endif; ?>

        <!-- Formulaire d'ajout/modification -->
        <div class="bg-white p-6 rounded-xl shadow-lg mb-8 <?php echo $saveur_edit ? '' : 'hidden'; ?>" id="saveur-form">
            <h2 class="text-xl font-bold text-gray-800 mb-4"><?= $saveur_edit ? 'Modifier la saveur' : 'Ajouter une nouvelle saveur' ?></h2>
            <form action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>?page=saveurs" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="action" value="<?= $saveur_edit ? 'modifier' : 'ajouter' ?>">
                <?php if ($saveur_edit): ?>
                    <input type="hidden" name="id" value="<?= (int)$saveur_edit['id_saveur'] ?>">
                <?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label for="nom" class="block text-sm font-medium text-gray-700 mb-2">Nom de la saveur *</label>
                        <input type="text" id="nom" name="nom" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#4ECDC4]" value="<?= $saveur_edit ? htmlspecialchars($saveur_edit['nom']) : '' ?>" required>
                    </div>

                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 mb-2">Type *</label>
                        <select id="type" name="type" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#4ECDC4]" required>
                            <option value="">Sélectionnez un type</option>
                            <option value="cream" <?= ($saveur_edit && $saveur_edit['type'] == 'cream') ? 'selected' : '' ?>>Crème</option>
                            <option value="sorbet" <?= ($saveur_edit && $saveur_edit['type'] == 'sorbet') ? 'selected' : '' ?>>Sorbet</option>
                            <option value="nouveau" <?= ($saveur_edit && $saveur_edit['type'] == 'nouveau') ? 'selected' : '' ?>>Nouveauté</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                        <textarea id="description" name="description" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#4ECDC4]"><?= $saveur_edit ? htmlspecialchars($saveur_edit['description']) : '' ?></textarea>
                    </div>

                    <div>
                        <label for="image" class="block text-sm font-medium text-gray-700 mb-2">Image</label>
                        <input type="file" id="image" name="image" accept="image/*" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#4ECDC4]">
                        <?php if ($saveur_edit && !empty($saveur_edit['image_url'])): ?>
                        <div class="mt-2">
                            <p class="text-sm text-gray-500 mb-1">Image actuelle:</p>
                            <img src="../<?= htmlspecialchars($saveur_edit['image_url']) ?>" alt="<?= htmlspecialchars($saveur_edit['nom']) ?>" class="h-20 object-cover rounded-md">
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="flex items-center">
                        <input type="checkbox" id="popular" name="popular" class="h-5 w-5 text-[#4ECDC4] focus:ring-[#4ECDC4] border-gray-300 rounded" <?= ($saveur_edit && $saveur_edit['popular'] == 1) ? 'checked' : '' ?>>
                        <label for="popular" class="ml-2 block text-sm text-gray-700">Marquer comme populaire</label>
                    </div>
                </div>

                <div class="flex justify-end gap-4">
                    <button type="button" onclick="window.location.href='<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>?page=saveurs'" class="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50 transition-colors">Annuler</button>
                    <button type="submit" class="bg-[#4ECDC4] hover:bg-[#3bb5ad] text-white font-medium py-2 px-4 rounded-md transition-colors"><?= $saveur_edit ? 'Modifier' : 'Ajouter' ?></button>
                </div>
            </form>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-4 rounded-lg shadow">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-blue-100 text-blue-600"><i class="fas fa-ice-cream text-xl"></i></div>
                    <div class="ml-4">
                        <h3 class="text-sm font-medium text-gray-600">Total des saveurs</h3>
                        <p class="text-2xl font-bold text-gray-900"><?= $totalSaveurs ?></p>
                    </div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg shadow">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-green-100 text-green-600"><i class="fas fa-star text-xl"></i></div>
                    <div class="ml-4">
                        <h3 class="text-sm font-medium text-gray-600">Saveurs populaires</h3>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php
                            try {
                                $stmt = $pdo->query("SELECT COUNT(*) FROM saveurs WHERE popular = 1");
                                echo (int)$stmt->fetchColumn();
                            } catch (PDOException $e) {
                                echo "0";
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>

            <div class="bg-white p-4 rounded-lg shadow">
                <div class="flex items-center">
                    <div class="p-3 rounded-full bg-purple-100 text-purple-600"><i class="fas fa-calendar-day text-xl"></i></div>
                    <div class="ml-4">
                        <h3 class="text-sm font-medium text-gray-600">Nouvelles aujourd'hui</h3>
                        <p class="text-2xl font-bold text-gray-900">
                            <?php
                            try {
                                $stmt = $pdo->query("SELECT COUNT(*) FROM saveurs WHERE date_jour = CURDATE()");
                                echo (int)$stmt->fetchColumn();
                            } catch (PDOException $e) {
                                echo "0";
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filtres et recherche -->
        <div class="bg-white p-4 rounded-xl shadow-lg mb-6">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div class="w-full md:w-1/2">
                    <input type="text" placeholder="Rechercher une saveur..." class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#4ECDC4]" id="search-input">
                </div>

                <div class="flex gap-2 w-full md:w-auto">
                    <select id="filter-type" class="px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#4ECDC4]">
                        <option value="">Tous les types</option>
                        <option value="cream">Crème</option>
                        <option value="sorbet">Sorbet</option>
                        <option value="nouveau">Nouveauté</option>
                    </select>

                    <select id="filter-popular" class="px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-[#4ECDC4]">
                        <option value="">Toutes</option>
                        <option value="1">Populaires</option>
                        <option value="0">Non populaires</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Tableau des saveurs -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Liste des saveurs</h2>

                <?php if (!empty($saveurs)): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200" id="saveurs-table">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nom</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="py-3 px-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($saveurs as $saveur): ?>
                            <tr class="saveur-row hover:bg-gray-50 transition-colors">
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <?php if (!empty($saveur['image_url'])): ?>
                                        <div class="flex-shrink-0 h-10 w-10">
                                            <img class="h-10 w-10 rounded-full object-cover" src="../<?= htmlspecialchars($saveur['image_url']) ?>" alt="<?= htmlspecialchars($saveur['nom']) ?>">
                                        </div>
                                        <?php endif; ?>
                                        <div class="ml-4">
                                            <div class="saveur-nom text-sm font-medium text-gray-900"><?= htmlspecialchars($saveur['nom']) ?></div>
                                            <div class="saveur-desc text-sm text-gray-500 truncate max-w-xs"><?= htmlspecialchars($saveur['description']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $saveur['type'] == 'cream' ? 'bg-blue-100 text-blue-800' : '' ?><?= $saveur['type'] == 'sorbet' ? 'bg-green-100 text-green-800' : '' ?><?= $saveur['type'] == 'nouveau' ? 'bg-yellow-100 text-yellow-800' : '' ?>">
                                        <?= $typeLabels[$saveur['type']] ?? htmlspecialchars($saveur['type']) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $saveur['popular'] ? 'bg-purple-100 text-purple-800' : 'bg-gray-100 text-gray-800' ?>">
                                        <?= $saveur['popular'] ? 'Populaire' : 'Standard' ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm text-gray-500"><?= date('d/m/Y', strtotime($saveur['date_jour'])) ?></td>
                                <td class="py-4 px-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex gap-2 items-center">
                                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>?page=saveurs&edit=<?= (int)$saveur['id_saveur'] ?>" class="text-indigo-600 hover:text-indigo-900 transition-colors" title="Modifier"><i class="fas fa-edit"></i></a>

                                        <!-- Formulaire POST pour suppression (sécurisé CSRF) -->
                                        <form method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>?page=saveurs" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette saveur ?');">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$saveur['id_saveur'] ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-900 transition-colors" title="Supprimer"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="flex justify-center mt-6">
                    <nav class="flex items-center gap-1">
                        <?php if ($page > 1): ?>
                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>?page=saveurs&page_num=<?= $page - 1 ?>" class="pagination-link px-3 py-1 rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50"><i class="fas fa-chevron-left"></i></a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>?page=saveurs&page_num=<?= $i ?>" class="pagination-link px-3 py-1 rounded-md border border-gray-300 <?= $i == $page ? 'bg-[#4ECDC4] text-white border-[#4ECDC4]' : 'text-gray-700 hover:bg-gray-50' ?>"><?= $i ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>?page=saveurs&page_num=<?= $page + 1 ?>" class="pagination-link px-3 py-1 rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50"><i class="fas fa-chevron-right"></i></a>
                        <?php endif; ?>
                    </nav>
                </div>
                <?php endif; ?>

                <?php else: ?>
                <div class="text-center py-12 text-gray-500">
                    <i class="fas fa-ice-cream text-4xl mb-4 text-gray-300"></i>
                    <p class="text-lg">Aucune saveur trouvée.</p>
                    <p class="mt-2">Cliquez sur "Ajouter une saveur" pour commencer.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Afficher le formulaire si on clique sur le bouton d'ajout
        document.getElementById('add-saveur-btn').addEventListener('click', function() {
            document.getElementById('saveur-form').classList.remove('hidden');
            window.scrollTo({ top: document.getElementById('saveur-form').offsetTop - 20, behavior: 'smooth' });
        });

        // Afficher automatiquement le formulaire si on est en mode édition
        <?php if ($saveur_edit): ?>
        document.getElementById('saveur-form').classList.remove('hidden');
        window.scrollTo({ top: document.getElementById('saveur-form').offsetTop - 20, behavior: 'smooth' });
        <?php endif; ?>

        // Fonctionnalité de recherche et filtrage côté client (fix selectors)
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('search-input');
            const filterType = document.getElementById('filter-type');
            const filterPopular = document.getElementById('filter-popular');
            const saveurRows = document.querySelectorAll('.saveur-row');

            function filterSaveurs() {
                const searchText = searchInput.value.toLowerCase();
                const typeValue = filterType.value;
                const popularValue = filterPopular.value;

                saveurRows.forEach(row => {
                    const nomEl = row.querySelector('.saveur-nom');
                    const descEl = row.querySelector('.saveur-desc');
                    const typeText = row.querySelector('td:nth-child(2) span').textContent.toLowerCase();
                    const popularText = row.querySelector('td:nth-child(3) span').textContent.toLowerCase();

                    const nom = nomEl ? nomEl.textContent.toLowerCase() : '';
                    const description = descEl ? descEl.textContent.toLowerCase() : '';

                    const matchesSearch = nom.includes(searchText) || description.includes(searchText);
                    const matchesType = !typeValue || (typeValue === 'cream' && typeText === 'crème') || (typeValue === 'sorbet' && typeText === 'sorbet') || (typeValue === 'nouveau' && typeText === 'nouveauté');
                    const matchesPopular = !popularValue || (popularValue === '1' && popularText === 'populaire') || (popularValue === '0' && popularText === 'standard');

                    if (matchesSearch && matchesType && matchesPopular) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }

            searchInput.addEventListener('input', filterSaveurs);
            filterType.addEventListener('change', filterSaveurs);
            filterPopular.addEventListener('change', filterSaveurs);
        });
    </script>
    <?php require_once'../includes/footer.php' ?>
</body>
</html>
