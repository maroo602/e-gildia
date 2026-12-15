# Instrukcja uruchomienia testów.
Testy muszą być wykonywane na czystej bazie danych.
0. Podmień .env w głównym folderze.

PHP:
1. Otwórz terminal i wpisz ścieżke do folderu testy.
2. Wpisz w terminalu:
C:\xampp\php\php.exe testy_api.php http://localhost/e_gildia/public C:\xampp\htdocs\e_gildia\.env

LLM: 
1. Otwórz terminal i wpisz ścieżke do folderu testy.
2. Wpisz w terminalu:
C:\xampp\php\php.exe -S 127.0.0.1:8081 mock_llm.php