# Rick and Morty Character Search

Frontend application built with PHP 8+ and TailwindCSS that consumes the Rick and Morty REST API to search and display characters from the series.

## Features

- Character search by name
- Advanced filters (status, species, gender)
- Starred characters (favorites)
- Responsive two-column layout
- Soft delete functionality
- Real-time filter count

## Requirements

- Docker and Docker Compose (recommended)
- Or PHP 8.0+ with a web server

## Installation

### Using Docker (Recommended)

```bash
make up
```

The server will be available at `http://localhost:8080`

**Available Make commands:**
- `make up` - Start server
- `make down` - Stop server
- `make restart` - Restart server
- `make logs` - View logs
- `make clean` - Clean containers and images

### Local Installation

```bash
php -S localhost:8000
```

## Usage

1. Enter a character name in the search field
2. Use filters to narrow down results (Character, Specie)
3. Click on a character to view details
4. Star/unstar characters using the heart icon
5. Filter count badge shows active filters

## API

The application consumes the [Rick and Morty API](https://rickandmortyapi.com/documentation).

**Endpoint:** `GET https://rickandmortyapi.com/api/character`

**Supported parameters:**
- `name` - Character name
- `status` - alive, dead, unknown
- `species` - Human, Alien, etc.
- `gender` - Male, Female, Genderless, unknown

## Project Structure

```
blossom-test/
├── index.php                 # Main entry point
├── src/
│   ├── CharacterController.php
│   ├── RickMortyAPI.php
│   └── CharacterManager.php
├── Dockerfile
├── docker-compose.yml
└── Makefile
```

## Technologies

- PHP 8.2
- TailwindCSS (CDN)
- Docker & Docker Compose
- Rick and Morty API

## License

MIT License - Educational purposes only.
