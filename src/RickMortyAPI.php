<?php

/**
 * RickMortyAPI
 * 
 * Handles all HTTP requests to the Rick and Morty API.
 * Provides methods to search, filter, and retrieve character data.
 */
class RickMortyAPI {
    private const BASE_URL = 'https://rickandmortyapi.com/api';
    
    /**
     * Searches characters with optional filters
     * 
     * @param string $name Character name
     * @param string $status Character status (alive, dead, unknown)
     * @param string $species Character species
     * @param string $gender Character gender
     * @param int $page Page number
     * @return array Result with 'info' and 'results'
     */
    public function searchCharacters(string $name = '', string $status = '', string $species = '', string $gender = '', int $page = 1): array {
        $params = [];
        
        if (!empty($name)) {
            $params['name'] = $name;
        }
        if (!empty($status)) {
            $params['status'] = $status;
        }
        if (!empty($species)) {
            $params['species'] = $species;
        }
        if (!empty($gender)) {
            $params['gender'] = $gender;
        }
        if ($page > 1) {
            $params['page'] = $page;
        }
        
        $url = self::BASE_URL . '/character';
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        return $this->makeRequest($url);
    }
    
    /**
     * Gets all characters that match the filters (all pages)
     * Iterates through all pages to collect complete results
     * 
     * @param string $name Character name
     * @param string $status Character status (alive, dead, unknown)
     * @param string $species Character species
     * @param string $gender Character gender
     * @return array Array with all results from all pages
     */
    public function getAllCharacters(string $name = '', string $status = '', string $species = '', string $gender = ''): array {
        $allResults = [];
        $page = 1;
        $hasMore = true;
        
        while ($hasMore) {
            $result = $this->searchCharacters($name, $status, $species, $gender, $page);
            
            if (empty($result['results'])) {
                $hasMore = false;
                break;
            }
            
            $allResults = array_merge($allResults, $result['results']);
            
            if (isset($result['info']['next']) && $result['info']['next']) {
                $page++;
            } else {
                $hasMore = false;
            }
        }
        
        return [
            'info' => [
                'count' => count($allResults),
                'pages' => $page,
                'next' => null,
                'prev' => null
            ],
            'results' => $allResults
        ];
    }
    
    /**
     * Gets a single character by ID
     * 
     * @param int $id Character ID
     * @return array|null Character data or null if not found
     */
    public function getCharacter(int $id): ?array {
        $url = self::BASE_URL . '/character/' . $id;
        $result = $this->makeRequest($url);
        
        return $result['id'] ?? null ? $result : null;
    }
    
    /**
     * Makes an HTTP request to the API
     * Handles errors and normalizes single character responses to list format
     * 
     * @param string $url Complete API URL
     * @return array API response with 'info' and 'results'
     */
    private function makeRequest(string $url): array {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => [
                    'Accept: application/json',
                    'User-Agent: RickMortyPHPApp/1.0'
                ],
                'timeout' => 10
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response === false) {
            return [
                'info' => null,
                'results' => []
            ];
        }
        
        $data = json_decode($response, true);
        
        // If it's a single character, normalize to list format
        if (isset($data['id'])) {
            return [
                'info' => [
                    'count' => 1,
                    'pages' => 1,
                    'next' => null,
                    'prev' => null
                ],
                'results' => [$data]
            ];
        }
        
        return $data ?? ['info' => null, 'results' => []];
    }
}

