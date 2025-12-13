# Meme Generator - Evo Meme Lab

A modern, AI-powered meme generator built with Laravel (Backend) and React (Frontend).

## Features

-   **Meme Ideation:** Generate creative meme captions based on prompts.
-   **Tone & Style:** Select from various tones (Funny, Sarcastic, Dark, etc.).
-   **History:** Tracks your recent meme generation session.
-   **Shareable Links:** Create expiring share links for your memes.
-   **Image Generation:** *(Currently Disabled)* AI-powered image generation for memes.

## Tech Stack

-   **Backend:** Laravel 11.x
-   **Frontend:** React 19, Vite 5, Tailwind CSS 4
-   **UI Components:** Mantine UI

## Getting Started

### Prerequisites

-   PHP 8.2+
-   Node.js 20+
-   Composer
-   NPM

### Installation

1.  **Clone the repository**
2.  **Backend Setup:**
    ```bash
    cd Meme-Generator-Laravel
    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan migrate
    ```
3.  **Frontend Setup:**
    ```bash
    npm install
    ```
    *Note: If you encounter Node.js version issues with Vite 7, this project is configured to use Vite 5 which supports Node 20.11.0.*

### Running the Application

1.  **Start the Backend:**
    ```bash
    php artisan serve
    ```
    The API will be available at `http://127.0.0.1:8000`.

2.  **Start the Frontend:**
    ```bash
    npm run dev
    ```
    The application will be accessible at `http://127.0.0.1:5173`.

## Feature Notes

> [!NOTE]
> **Image Generation**: The image generation feature is currently disabled by default. The UI, including the rendered image toggle, has been hidden in this version. The system defaults to text-based meme ideation.

## License

This project is open-source and licensed under the MIT license.
