<nav class="hidden lg:block">
    <ul class="flex space-x-8">
        <li><a href="index.php" class="nav-link text-lg font-medium text-dark hover:text-primary">Accueil</a></li>
        <li><a href="index.php#savours" class="nav-link text-lg font-medium text-dark hover:text-primary">Saveurs</a></li>
        <li><a href="index.php#pots" class="nav-link text-lg font-medium text-dark hover:text-primary">Pots</a></li>
        <li><a href="index.php#extras" class="nav-link text-lg font-medium text-dark hover:text-primary">Accompagnements</a></li>
        <li><a href="index.php#contact" class="nav-link text-lg font-medium text-dark hover:text-primary">Contact</a></li>
        <?php if(isset($_SESSION['admin'])): ?>
            <li><a href="admin/" class="nav-link text-lg font-medium text-primary">Admin</a></li>
        <?php endif; ?>
    </ul>
</nav>