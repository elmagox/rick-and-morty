<?php
require_once __DIR__ . '/src/CharacterController.php';

session_start();

$controller = new CharacterController();
$controller->handlePostActions();

$params = $controller->getSearchParams();
$search = $params['search'];
$status = $params['status'];
$species = $params['species'];
$gender = $params['gender'];
$characterFilter = $params['character_filter'];
$selectedId = $params['selected_id'];

$hasFilters = !empty($params['search']) || !empty($params['status']) || !empty($params['species']) || !empty($params['gender']);
$charactersData = $controller->getCharacters($params, false, $hasFilters, 1);
$allCharacters = $charactersData['all'];
$characters = $charactersData['filtered'];
$separated = [
    'starred' => $charactersData['starred'],
    'others' => $charactersData['others'],
];

$resultsCount = count($characters);
$activeFiltersCount = $controller->countActiveFilters($params);
$selectedCharacter = $controller->getSelectedCharacter($allCharacters, $selectedId, $characters);
$characterManager = $controller->getCharacterManager();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Character list - Rick and Morty</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'background': '#F5F5F5',
                        'card': '#FFFFFF',
                        'foreground': '#1F2937',
                        'muted': '#F3F4F6',
                        'muted-foreground': '#6B7280',
                        'secondary': '#E8E0F0',
                        'secondary-foreground': '#8054C7',
                        'border': '#E5E7EB',
                        'favorite': '#97CE4C',
                    },
                    fontFamily: {
                        'sans': ['Inter', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-screen font-sans">
    <div class="min-h-screen">
        <div class="grid md:grid-cols-[360px_1fr]">
                    <div class="border-r border-border flex flex-col">
                        <div class="p-4">
                            <h1 class="text-xl font-bold text-foreground mb-4">Rick and Morty list</h1>
                        </div>
                        <div class="p-4">
                            <form method="GET" action="" class="flex items-center gap-3 bg-gray-100 rounded-xl">
                                <div class="flex-1 flex items-center gap-3 px-4 py-3">
                                    <svg class="w-5 h-5 text-muted-foreground" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                    <input 
                                        type="text" 
                                        name="search" 
                                        value="<?= htmlspecialchars($search) ?>"
                                        placeholder="Search or filter results"
                                        class="flex-1 bg-transparent border-none outline-none text-foreground placeholder:text-muted-foreground text-base"
                                    >
                                </div>
                                <button type="button" id="filterToggle" class="p-3 rounded-xl transition-all duration-200 hover:bg-muted text-muted-foreground">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="4" y1="21" x2="4" y2="14"></line>
                                        <line x1="4" y1="10" x2="4" y2="3"></line>
                                        <line x1="12" y1="21" x2="12" y2="12"></line>
                                        <line x1="12" y1="8" x2="12" y2="3"></line>
                                        <line x1="20" y1="21" x2="20" y2="16"></line>
                                        <line x1="20" y1="12" x2="20" y2="3"></line>
                                        <line x1="1" y1="14" x2="7" y2="14"></line>
                                        <line x1="9" y1="8" x2="15" y2="8"></line>
                                        <line x1="17" y1="16" x2="23" y2="16"></line>
                                    </svg>
                                </button>
                                <?php if ($status): ?><input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>"><?php endif; ?>
                                <?php if ($species): ?><input type="hidden" name="species" value="<?= htmlspecialchars($species) ?>"><?php endif; ?>
                                <?php if ($gender): ?><input type="hidden" name="gender" value="<?= htmlspecialchars($gender) ?>"><?php endif; ?>
                                <?php if ($characterFilter !== 'all'): ?><input type="hidden" name="character_filter" value="<?= htmlspecialchars($characterFilter) ?>"><?php endif; ?>
                            </form>
                        </div>
                        <?php if ($hasFilters): ?>
                        <div class="px-4 pb-2 flex items-center justify-between">
                            <span class="text-blue-600 font-medium text-sm"><?= $resultsCount ?> Result<?= $resultsCount !== 1 ? 's' : '' ?></span>
                            <?php if ($activeFiltersCount > 0): ?>
                                <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-xs font-medium">
                                    <?= $activeFiltersCount ?> Filter<?= $activeFiltersCount !== 1 ? 's' : '' ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <div id="filtersContainer" class="px-4 pb-4 hidden">
                            <div class="bg-card rounded-2xl border border-border p-6 space-y-6 shadow-sm overflow-hidden">
                                <div class="space-y-3">
                                    <h3 class="text-lg font-medium text-foreground">Character</h3>
                                    <div class="flex gap-2 flex-wrap">
                                        <a href="?<?= http_build_query(array_merge($_GET, ['character_filter' => 'all'])) ?>" 
                                           class="flex-1 min-w-0 pt-4 pb-4 px-2 rounded-xl text-base font-medium transition-all duration-200 text-center whitespace-nowrap <?= $characterFilter === 'all' ? 'bg-secondary text-secondary-foreground' : 'bg-card border border-border text-foreground hover:bg-muted' ?>">
                                            All
                                        </a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['character_filter' => 'starred'])) ?>" 
                                           class="flex-1 min-w-0 pt-4 pb-4 px-2 rounded-xl text-base font-medium transition-all duration-200 text-center whitespace-nowrap <?= $characterFilter === 'starred' ? 'bg-secondary text-secondary-foreground' : 'bg-card border border-border text-foreground hover:bg-muted' ?>">
                                            Starred
                                        </a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['character_filter' => 'others'])) ?>" 
                                           class="flex-1 min-w-0 pt-4 pb-4 px-2 rounded-xl text-base font-medium transition-all duration-200 text-center whitespace-nowrap <?= $characterFilter === 'others' ? 'bg-secondary text-secondary-foreground' : 'bg-card border border-border text-foreground hover:bg-muted' ?>">
                                            Others
                                        </a>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <h3 class="text-lg font-medium text-foreground">Specie</h3>
                                    <div class="flex gap-2 flex-wrap">
                                        <a href="?<?= http_build_query(array_merge($_GET, ['species' => ''])) ?>" 
                                           class="flex-1 min-w-0 pt-4 pb-4 px-2 rounded-xl text-base font-medium transition-all duration-200 text-center whitespace-nowrap <?= !$species ? 'bg-secondary text-secondary-foreground' : 'bg-card border border-border text-foreground hover:bg-muted' ?>">
                                            All
                                        </a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['species' => 'Human'])) ?>" 
                                           class="flex-1 min-w-0 pt-4 pb-4 px-2 rounded-xl text-base font-medium transition-all duration-200 text-center whitespace-nowrap <?= $species === 'Human' ? 'bg-secondary text-secondary-foreground' : 'bg-card border border-border text-foreground hover:bg-muted' ?>">
                                            Human
                                        </a>
                                        <a href="?<?= http_build_query(array_merge($_GET, ['species' => 'Alien'])) ?>" 
                                           class="flex-1 min-w-0 pt-4 pb-4 px-2 rounded-xl text-base font-medium transition-all duration-200 text-center whitespace-nowrap <?= $species === 'Alien' ? 'bg-secondary text-secondary-foreground' : 'bg-card border border-border text-foreground hover:bg-muted' ?>">
                                            Alien
                                        </a>
                                    </div>
                                </div>

                                <form method="GET" action="">
                                    <?php if ($search): ?><input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>"><?php endif; ?>
                                    <?php if ($status): ?><input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>"><?php endif; ?>
                                    <?php if ($species): ?><input type="hidden" name="species" value="<?= htmlspecialchars($species) ?>"><?php endif; ?>
                                    <?php if ($gender): ?><input type="hidden" name="gender" value="<?= htmlspecialchars($gender) ?>"><?php endif; ?>
                                    <?php if ($characterFilter !== 'all'): ?><input type="hidden" name="character_filter" value="<?= htmlspecialchars($characterFilter) ?>"><?php endif; ?>
                                    <button type="submit" class="w-full py-4 bg-muted text-muted-foreground rounded-xl font-medium hover:bg-muted/80 transition-colors">
                                        Filter
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div id="charactersList" class="px-4 pb-4 max-h-screen overflow-y-auto" data-page="1" data-loading="false">
                            <?php if (!empty($separated['starred'])): ?>
                                <div class="mb-4">
                                    <p class="text-xs font-medium text-muted-foreground uppercase tracking-wider mb-2 px-1">
                                        Starred Characters (<?= count($separated['starred']) ?>)
                                    </p>
                                    <div class="space-y-1">
                                        <?php foreach ($separated['starred'] as $char): ?>
                                            <a href="?<?= http_build_query(array_merge($_GET, ['id' => $char['id']])) ?>" 
                                               class="flex items-center gap-3 p-3 rounded-xl cursor-pointer transition-all duration-200 <?= $selectedCharacter && $selectedCharacter['id'] === $char['id'] ? 'bg-secondary' : 'hover:bg-muted' ?>">
                                                <img src="<?= htmlspecialchars($char['image']) ?>" 
                                                     alt="<?= htmlspecialchars($char['name']) ?>" 
                                                     class="w-10 h-10 rounded-full object-cover">
                                                <div class="flex-1 min-w-0">
                                                    <h3 class="font-medium text-sm truncate <?= $selectedCharacter && $selectedCharacter['id'] === $char['id'] ? 'text-secondary-foreground' : 'text-foreground' ?>">
                                                        <?= htmlspecialchars($char['name']) ?>
                                                    </h3>
                                                    <p class="text-xs <?= $selectedCharacter && $selectedCharacter['id'] === $char['id'] ? 'text-secondary-foreground/70' : 'text-muted-foreground' ?>">
                                                        <?= htmlspecialchars($char['species']) ?>
                                                    </p>
                                                </div>
                                                <form method="POST" class="flex-shrink-0 p-1" onsubmit="event.stopPropagation(); event.preventDefault(); this.submit();">
                                                    <input type="hidden" name="toggle_starred" value="<?= $char['id'] ?>">
                                                    <?php foreach ($_GET as $key => $value): ?>
                                                        <input type="hidden" name="<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars($value) ?>">
                                                    <?php endforeach; ?>
                                                    <button type="submit" class="transition-colors">
                                                        <svg class="w-5 h-5 fill-favorite text-favorite" viewBox="0 0 20 20">
                                                            <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"></path>
                                                        </svg>
                                                    </button>
                                                </form>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($characters)): ?>
                                <div id="charactersSection">
                                    <p class="text-xs font-medium text-muted-foreground uppercase tracking-wider mb-2 px-1">
                                        Characters (<span id="charactersCount"><?= isset($charactersData['info']['count']) ? $charactersData['info']['count'] : count($characters) ?></span>)
                                    </p>
                                    <div id="charactersContainer" class="space-y-1">
                                        <?php 
                                        foreach ($characters as $index => $char): 
                                            if ($characterFilter === 'starred' || !$characterManager->isStarred($char['id'])):
                                        ?>
                                                <a href="?<?= http_build_query(array_merge($_GET, ['id' => $char['id']])) ?>" 
                                                   class="character-item flex items-center gap-3 p-3 rounded-xl cursor-pointer transition-all duration-200 <?= $selectedCharacter && $selectedCharacter['id'] === $char['id'] ? 'bg-secondary' : 'hover:bg-muted' ?>"
                                                   data-char-id="<?= $char['id'] ?>">
                                                    <img src="<?= htmlspecialchars($char['image']) ?>" 
                                                         alt="<?= htmlspecialchars($char['name']) ?>" 
                                                         class="w-10 h-10 rounded-full object-cover">
                                                    <div class="flex-1 min-w-0">
                                                        <h3 class="font-medium text-sm truncate <?= $selectedCharacter && $selectedCharacter['id'] === $char['id'] ? 'text-secondary-foreground' : 'text-foreground' ?>">
                                                            <?= htmlspecialchars($char['name']) ?>
                                                        </h3>
                                                        <p class="text-xs <?= $selectedCharacter && $selectedCharacter['id'] === $char['id'] ? 'text-secondary-foreground/70' : 'text-muted-foreground' ?>">
                                                            <?= htmlspecialchars($char['species']) ?>
                                                        </p>
                                                    </div>
                                                    <form method="POST" class="flex-shrink-0 p-1" onsubmit="event.stopPropagation(); event.preventDefault(); this.submit();">
                                                        <input type="hidden" name="toggle_starred" value="<?= $char['id'] ?>">
                                                        <?php foreach ($_GET as $key => $value): ?>
                                                            <input type="hidden" name="<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars($value) ?>">
                                                        <?php endforeach; ?>
                                                        <button type="submit" class="transition-colors">
                                                            <svg class="w-5 h-5 <?= $characterManager->isStarred($char['id']) ? 'fill-favorite text-favorite' : 'text-muted-foreground/40' ?>" viewBox="0 0 20 20" stroke="currentColor" stroke-width="1.5" fill="<?= $characterManager->isStarred($char['id']) ? 'currentColor' : 'none' ?>">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>
                                                            </svg>
                                                        </button>
                                                    </form>
                                                </a>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </div>
                                    <div id="loadMoreIndicator" class="text-center py-4 hidden">
                                        <div class="inline-block animate-spin rounded-full h-6 w-6 border-2 border-muted-foreground border-t-transparent"></div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="p-4 text-center text-muted-foreground text-sm">
                                    No characters found
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="bg-card">
                        <?php if ($selectedCharacter): ?>
                            <div class="p-8">
                                <div class="relative inline-block mb-6">
                                    <img src="<?= htmlspecialchars($selectedCharacter['image']) ?>" 
                                         alt="<?= htmlspecialchars($selectedCharacter['name']) ?>" 
                                         class="w-32 h-32 rounded-full object-cover">
                                    <?php if ($characterManager->isStarred($selectedCharacter['id'])): ?>
                                        <div class="absolute bottom-0 right-0 bg-card rounded-full p-1">
                                            <svg class="w-6 h-6 fill-favorite text-favorite" viewBox="0 0 20 20">
                                                <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"></path>
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <h2 class="text-3xl font-bold text-foreground mb-8"><?= htmlspecialchars($selectedCharacter['name']) ?></h2>
                                <div class="space-y-0">
                                    <div class="py-4 border-b border-border">
                                        <div class="text-sm text-muted-foreground mb-1">Specie</div>
                                        <div class="text-lg font-semibold text-foreground"><?= htmlspecialchars($selectedCharacter['species']) ?></div>
                                    </div>
                                    <div class="py-4 border-b border-border">
                                        <div class="text-sm text-muted-foreground mb-1">Status</div>
                                        <div class="text-lg font-semibold text-foreground"><?= htmlspecialchars($selectedCharacter['status']) ?></div>
                                    </div>
                                    <div class="py-4 border-b border-border">
                                        <div class="text-sm text-muted-foreground mb-1">Location</div>
                                        <div class="text-lg font-semibold text-foreground"><?= htmlspecialchars($selectedCharacter['location']['name']) ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="flex items-center justify-center h-full text-muted-foreground">
                                <div class="text-center">
                                    <p class="text-lg">Select a character to view details</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
    <script>
        const filterToggle = document.getElementById('filterToggle');
        const filtersContainer = document.getElementById('filtersContainer');
        let showFilters = false;
        
        if (filterToggle && filtersContainer) {
            filterToggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                showFilters = !showFilters;
                filtersContainer.classList.toggle('hidden');
                
                if (showFilters) {
                    filterToggle.classList.remove('hover:bg-muted', 'text-muted-foreground');
                    filterToggle.classList.add('bg-secondary', 'text-secondary-foreground');
                } else {
                    filterToggle.classList.remove('bg-secondary', 'text-secondary-foreground');
                    filterToggle.classList.add('hover:bg-muted', 'text-muted-foreground');
                }
            });
        }

        const charactersList = document.getElementById('charactersList');
        const charactersContainer = document.getElementById('charactersContainer');
        const loadMoreIndicator = document.getElementById('loadMoreIndicator');
        let currentPage = 1;
        let isLoading = false;
        let hasMorePages = <?= (isset($charactersData['info']['next']) && $charactersData['info']['next'] !== null) ? 'true' : 'false' ?>;

        if (charactersList && charactersContainer) {
            function loadMoreCharacters() {
                if (isLoading || !hasMorePages) {
                    return;
                }

                isLoading = true;
                if (loadMoreIndicator) {
                    loadMoreIndicator.classList.remove('hidden');
                }

                currentPage++;
                const urlParams = new URLSearchParams(window.location.search);
                urlParams.set('page', currentPage);
                
                fetch('load-characters.php?' + urlParams.toString())
                    .then(response => response.json())
                    .then(data => {
                        if (data.html) {
                            const tempDiv = document.createElement('div');
                            tempDiv.innerHTML = data.html;
                            const newItems = tempDiv.querySelectorAll('.character-item');
                            newItems.forEach(item => {
                                charactersContainer.appendChild(item);
                            });
                        }
                        hasMorePages = data.hasNext;
                        isLoading = false;
                        
                        if (!hasMorePages && loadMoreIndicator) {
                            loadMoreIndicator.classList.add('hidden');
                        }
                    })
                    .catch(error => {
                        console.error('Error loading characters:', error);
                        isLoading = false;
                        currentPage--; // Revert page on error
                        if (loadMoreIndicator) {
                            loadMoreIndicator.classList.add('hidden');
                        }
                    });
            }

            charactersList.addEventListener('scroll', function() {
                const scrollTop = charactersList.scrollTop;
                const scrollHeight = charactersList.scrollHeight;
                const clientHeight = charactersList.clientHeight;

                if (scrollTop + clientHeight >= scrollHeight - 100) {
                    loadMoreCharacters();
                }
            });
        }
    </script>
</body>
</html>
