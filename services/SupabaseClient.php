<?php

require_once __DIR__ . "/../config/config.php";
require_once __DIR__ . "/Logger.php";

class SupabaseClient
{
    private string $url;
    private string $key;
    private string $tableName = 'movies';

    public function __construct()
    {
        $this->url = SUPABASE_URL;
        $this->key = SUPABASE_KEY;

        if (empty($this->url) || empty($this->key)) {
            Logger::error("SUPABASE_URL or SUPABASE_KEY is not defined.");
            throw new Exception("Supabase credentials are not defined.");
        }
    }

    /**
     * Search for a movie by title in Supabase.
     * Returns ['channel_id' => ..., 'message_id' => ...] or null.
     */
    public function searchMovie(string $query): ?array
    {
        // Supabase REST API: GET /rest/v1/movies?name=ilike.*query*&limit=1
        $endpoint = $this->url . "/rest/v1/movies";
        $params = http_build_query([
            'name' => 'ilike.*' . $query . '*',
            'select' => 'id,name',
            'limit' => 1,
        ]);

        $fullUrl = $endpoint . '?' . $params;
        Logger::info("Querying Supabase Movies: " . $fullUrl);

        $movieData = $this->makeRequest($fullUrl);

        if (empty($movieData) || !isset($movieData[0])) {
            Logger::info("Movie not found in Supabase for query: " . $query);
            return null;
        }

        $movie = $movieData[0];
        $movieId = $movie['id'];

        // Now fetch parts for this movie from 'movie_parts' table
        $partsEndpoint = $this->url . "/rest/v1/movie_parts";
        $partsParams = http_build_query([
            'movie_id' => 'eq.' . $movieId,
            'select' => 'message_id,channel_id,part_number',
            'order' => 'part_number.asc'
        ]);

        $partsUrl = $partsEndpoint . '?' . $partsParams;
        Logger::info("Querying Supabase Movie Parts: " . $partsUrl);

        $partsData = $this->makeRequest($partsUrl);

        return [
            'id'    => $movie['id'],
            'title' => $movie['name'],
            'parts' => $partsData ?: []
        ];
    }

    private function makeRequest(string $url): ?array
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'apikey: ' . $this->key,
            'Authorization: Bearer ' . $this->key,
            'Content-Type: application/json'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            return null;
        }

        if ($httpCode !== 200) {
            Logger::error("Supabase request failed with code {$httpCode}: " . $response);
            return null;
        }

        return json_decode($response, true);
    }
}
