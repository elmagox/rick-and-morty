<?php

require_once __DIR__ . '/RickMortyAPI.php';
require_once __DIR__ . '/CharacterManager.php';

/**
 * CharacterController
 * 
 * Main controller that handles character-related operations.
 * Coordinates between the API layer and the CharacterManager for business logic.
 */
class CharacterController {
    private $api;
    private $characterManager;
    
    /**
     * Constructor - initializes API and CharacterManager instances
     */
    public function __construct() {
        $this->api = new RickMortyAPI();
        $this->characterManager = new CharacterManager();
    }
    
    /**
     * Handles POST actions (toggle starred, delete character)
     * Performs the action and redirects to maintain GET parameters
     */
    public function handlePostActions(): void {
        if (isset($_POST['toggle_starred'])) {
            $this->characterManager->toggleStarred((int)$_POST['toggle_starred']);
            $this->redirect();
        }
        
        if (isset($_POST['delete_character'])) {
            $this->characterManager->softDelete($_POST['delete_character']);
            $this->redirect();
        }
    }
    
    /**
     * Gets search parameters from GET request
     * Normalizes and returns all search/filter parameters
     * 
     * @return array Array with search, status, species, gender, character_filter, and selected_id
     */
    public function getSearchParams(): array {
        return [
            'search' => $_GET['search'] ?? '',
            'status' => $_GET['status'] ?? '',
            'species' => $_GET['species'] ?? '',
            'gender' => $_GET['gender'] ?? '',
            'character_filter' => $_GET['character_filter'] ?? 'all',
            'selected_id' => isset($_GET['id']) ? (int)$_GET['id'] : null,
        ];
    }
    
    /**
     * Gets characters based on search parameters
     * Can fetch all pages or just a specific page
     * Filters deleted characters and separates starred/others
     * 
     * @param array $params Search parameters
     * @param bool $getAll If true, fetches all pages of results
     * @param bool $hasFilters If true, indicates that filters are applied
     * @param int $page Page number (only used when $getAll is false)
     * @return array Array with 'all', 'filtered', 'starred', 'others', and 'info'
     */
    public function getCharacters(array $params, bool $getAll = false, bool $hasFilters = false, int $page = 1): array {
        if ($params['search'] || $params['status'] || $params['species'] || $params['gender'] || $getAll) {
            if ($getAll) {
                $result = $this->api->getAllCharacters(
                    $params['search'],
                    $params['status'],
                    $params['species'],
                    $params['gender']
                );
            } else {
                $result = $this->api->searchCharacters(
                    $params['search'],
                    $params['status'],
                    $params['species'],
                    $params['gender'],
                    $page
                );
            }
        } else {
            $result = $this->api->searchCharacters('', '', '', '', $page);
        }
        
        $allCharacters = $this->characterManager->filterDeleted($result['results'] ?? []);
        $separated = $this->characterManager->separateStarred($allCharacters);
        
        if ($params['character_filter'] === 'starred') {
            $characters = $separated['starred'];
        } elseif ($params['character_filter'] === 'others') {
            $characters = $separated['others'];
        } else {
            $characters = $allCharacters;
        }
        
        return [
            'all' => $allCharacters,
            'filtered' => $characters,
            'starred' => $separated['starred'],
            'others' => $separated['others'],
            'info' => $result['info'] ?? null,
        ];
    }
    
    /**
     * Gets the selected character from the list
     * If an ID is provided, finds that character
     * Otherwise, returns the first character from filtered list
     * 
     * @param array $allCharacters All available characters
     * @param int|null $selectedId ID of the selected character
     * @param array $filteredCharacters Filtered character list
     * @return array|null Selected character or null if not found
     */
    public function getSelectedCharacter(array $allCharacters, ?int $selectedId, array $filteredCharacters): ?array {
        $selectedCharacter = null;
        
        if ($selectedId) {
            foreach ($allCharacters as $char) {
                if ($char['id'] === $selectedId) {
                    $selectedCharacter = $char;
                    break;
                }
            }
        }
        
        if (!$selectedCharacter && !empty($filteredCharacters)) {
            $selectedCharacter = $filteredCharacters[0];
        }
        
        return $selectedCharacter;
    }
    
    /**
     * Counts the number of active filters
     * Only counts filters that have non-empty values
     * Does not count 'all' as an active filter (it's the default state)
     * 
     * @param array $params Search parameters
     * @return int Number of active filters
     */
    public function countActiveFilters(array $params): int {
        $count = 0;
        if (!empty($params['search'])) $count++;
        if (!empty($params['status'])) $count++;
        if (!empty($params['species'])) $count++;
        if (!empty($params['gender'])) $count++;
        if ($params['character_filter'] !== 'all' && !empty($params['character_filter'])) $count++;
        return $count;
    }
    
    /**
     * Gets the CharacterManager instance
     * Used to access manager methods from the view
     * 
     * @return CharacterManager CharacterManager instance
     */
    public function getCharacterManager(): CharacterManager {
        return $this->characterManager;
    }
    
    /**
     * Redirects to the same page maintaining GET parameters
     * Used after POST actions to prevent form resubmission
     */
    private function redirect(): void {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?' . http_build_query($_GET));
        exit;
    }
}

