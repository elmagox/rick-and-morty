<?php
require_once __DIR__ . '/src/CharacterController.php';

header('Content-Type: application/json');

session_start();

$controller = new CharacterController();
$params = $controller->getSearchParams();
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$hasFilters = !empty($params['search']) || !empty($params['status']) || !empty($params['species']) || !empty($params['gender']);

$charactersData = $controller->getCharacters($params, false, $hasFilters, $page);
$allCharacters = $charactersData['all'];
$characters = $charactersData['filtered'];
$characterManager = $controller->getCharacterManager();
$characterFilter = $params['character_filter'];

$html = '';
foreach ($characters as $char) {
    if ($characterFilter === 'starred' || !$characterManager->isStarred($char['id'])) {
        $queryParams = array_merge($_GET, ['id' => $char['id']]);
        unset($queryParams['page']); // Remove page from query params
        
        $html .= '<a href="?' . http_build_query($queryParams) . '" ' .
                 'class="character-item flex items-center gap-3 p-3 rounded-xl cursor-pointer transition-all duration-200 hover:bg-muted" ' .
                 'data-char-id="' . $char['id'] . '">' .
                 '<img src="' . htmlspecialchars($char['image']) . '" ' .
                 'alt="' . htmlspecialchars($char['name']) . '" ' .
                 'class="w-10 h-10 rounded-full object-cover">' .
                 '<div class="flex-1 min-w-0">' .
                 '<h3 class="font-medium text-sm truncate text-foreground">' . htmlspecialchars($char['name']) . '</h3>' .
                 '<p class="text-xs text-muted-foreground">' . htmlspecialchars($char['species']) . '</p>' .
                 '</div>' .
                 '<form method="POST" class="flex-shrink-0 p-1" onsubmit="event.stopPropagation(); event.preventDefault(); this.submit();">' .
                 '<input type="hidden" name="toggle_starred" value="' . $char['id'] . '">';
        
        foreach ($_GET as $key => $value) {
            if ($key !== 'page') {
                $html .= '<input type="hidden" name="' . htmlspecialchars($key) . '" value="' . htmlspecialchars($value) . '">';
            }
        }
        
        $html .= '<button type="submit" class="transition-colors">' .
                 '<svg class="w-5 h-5 ' . ($characterManager->isStarred($char['id']) ? 'fill-favorite text-favorite' : 'text-muted-foreground/40') . '" viewBox="0 0 20 20" stroke="currentColor" stroke-width="1.5" fill="' . ($characterManager->isStarred($char['id']) ? 'currentColor' : 'none') . '">' .
                 '<path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path>' .
                 '</svg>' .
                 '</button>' .
                 '</form>' .
                 '</a>';
    }
}

$hasNext = isset($charactersData['info']['next']) && $charactersData['info']['next'] !== null;

echo json_encode([
    'html' => $html,
    'hasNext' => $hasNext,
    'page' => $page
]);
