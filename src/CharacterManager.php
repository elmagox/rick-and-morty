<?php

/**
 * CharacterManager
 * 
 * Manages character operations including soft delete and starred (favorite) functionality.
 * Uses PHP sessions to persist data across page requests.
 */
class CharacterManager {
    private const SESSION_KEY = 'deleted_characters';
    private const STARRED_KEY = 'starred_characters';
    
    /**
     * Constructor - initializes session arrays if they don't exist
     */
    public function __construct() {
        if (!isset($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = [];
        }
        if (!isset($_SESSION[self::STARRED_KEY])) {
            $_SESSION[self::STARRED_KEY] = [];
        }
    }
    
    /**
     * Performs a soft delete on a character
     * The character is marked as deleted but not removed from the data
     * 
     * @param int $characterId ID of the character to delete
     */
    public function softDelete(int $characterId): void {
        if (!in_array($characterId, $_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY][] = $characterId;
        }
    }
    
    /**
     * Restores a deleted character
     * Removes the character from the deleted list
     * 
     * @param int $characterId ID of the character to restore
     */
    public function restore(int $characterId): void {
        $key = array_search($characterId, $_SESSION[self::SESSION_KEY]);
        if ($key !== false) {
            unset($_SESSION[self::SESSION_KEY][$key]);
            $_SESSION[self::SESSION_KEY] = array_values($_SESSION[self::SESSION_KEY]);
        }
    }
    
    /**
     * Checks if a character is deleted
     * 
     * @param int $characterId ID of the character
     * @return bool True if the character is deleted
     */
    public function isDeleted(int $characterId): bool {
        return in_array($characterId, $_SESSION[self::SESSION_KEY]);
    }
    
    /**
     * Filters out deleted characters from an array
     * 
     * @param array $characters Array of characters
     * @return array Filtered array without deleted characters
     */
    public function filterDeleted(array $characters): array {
        return array_filter($characters, function($character) {
            return !$this->isDeleted($character['id']);
        });
    }
    
    /**
     * Gets all deleted character IDs
     * 
     * @return array Array of character IDs
     */
    public function getDeletedIds(): array {
        return $_SESSION[self::SESSION_KEY] ?? [];
    }
    
    /**
     * Clears all deleted characters (restores all)
     */
    public function clearDeleted(): void {
        $_SESSION[self::SESSION_KEY] = [];
    }
    
    /**
     * Toggles the starred (favorite) status of a character
     * If the character is starred, it unstars it, and vice versa
     * 
     * @param int $characterId ID of the character
     */
    public function toggleStarred(int $characterId): void {
        if (in_array($characterId, $_SESSION[self::STARRED_KEY])) {
            $key = array_search($characterId, $_SESSION[self::STARRED_KEY]);
            unset($_SESSION[self::STARRED_KEY][$key]);
            $_SESSION[self::STARRED_KEY] = array_values($_SESSION[self::STARRED_KEY]);
        } else {
            $_SESSION[self::STARRED_KEY][] = $characterId;
        }
    }
    
    /**
     * Checks if a character is starred (favorite)
     * 
     * @param int $characterId ID of the character
     * @return bool True if the character is starred
     */
    public function isStarred(int $characterId): bool {
        return in_array($characterId, $_SESSION[self::STARRED_KEY]);
    }
    
    /**
     * Gets all starred character IDs
     * 
     * @return array Array of character IDs
     */
    public function getStarredIds(): array {
        return $_SESSION[self::STARRED_KEY] ?? [];
    }
    
    /**
     * Separates characters into starred and others
     * 
     * @param array $characters Array of characters
     * @return array ['starred' => [], 'others' => []]
     */
    public function separateStarred(array $characters): array {
        $starred = [];
        $others = [];
        
        foreach ($characters as $character) {
            if ($this->isStarred($character['id'])) {
                $starred[] = $character;
            } else {
                $others[] = $character;
            }
        }
        
        return ['starred' => $starred, 'others' => $others];
    }
}

