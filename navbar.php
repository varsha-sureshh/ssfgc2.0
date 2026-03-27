<nav class="w-full px-6 py-4 flex justify-between items-center glass-card !rounded-none !border-t-0 !border-l-0 !border-r-0 !shadow-md mb-8 sticky top-0 z-50">
    <div class="flex items-center gap-4">
        <a href="index.php" class="flex flex-col items-start transition-opacity hover:opacity-80">
            <!-- Ensure logo fits compactly -->
            <img src="logo.png" alt="SSFGC Logo" class="h-10 md:h-12 object-contain bg-white rounded-lg p-1">
        </a>
        <div class="hidden sm:block">
            <h1 class="font-bold text-lg leading-tight uppercase tracking-wider text-inherit">S.S.F.G.C</h1>
            <p class="text-xs opacity-80 text-inherit">Admission Portal</p>
        </div>
    </div>

    <div class="flex items-center gap-4">
        <!-- Dark Mode Toggle Button -->
        <button id="darkModeToggle" class="p-2 rounded-full cursor-pointer hover:bg-black/10 dark:hover:bg-white/10 transition-colors text-inherit" aria-label="Toggle Dark Mode">
            <i id="themeIcon" class="fas fa-moon text-xl"></i>
        </button>
        
        <?php if(isset($_SESSION['email'])): ?>
            <a href="index1.php" class="hidden sm:inline-block text-inherit hover:opacity-80 text-sm font-medium mr-2">
                Dashboard
            </a>
            <a href="logout.php" class="text-inherit hover:bg-black/5 dark:hover:bg-white/20 px-4 py-2 rounded-full border border-black/20 dark:border-white/30 transition-all shadow-sm text-sm font-semibold flex items-center gap-2">
                <i class="fas fa-sign-out-alt"></i> <span class="hidden sm:inline">Logout</span>
            </a>
        <?php endif; ?>
    </div>
</nav>
