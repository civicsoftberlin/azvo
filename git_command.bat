@echo off
chcp 65001 >nul
title Git-Config einrichten - Treptow-Kolleg

echo ============================================================
echo   Git-Config fuer Treptow-Kolleg einrichten
echo ============================================================
echo.

echo [1/4] Commit-Template setzen (.gitmessage)
git config commit.template .gitmessage
if %errorlevel% neq 0 (
    echo FEHLER: Commit-Template konnte nicht gesetzt werden.
    pause
    exit /b 1
)
echo OK: Commit-Template gesetzt.
echo.

echo [2/4] Alias 'tk' registrieren (Ticketsuche per ID)
git config --global alias.tk "!git log --oneline --all --grep"
if %errorlevel% neq 0 (
    echo FEHLER: Alias 'tk' konnte nicht gesetzt werden.
    pause
    exit /b 1
)
echo OK: Alias 'tk' gesetzt. (Aufruf: git tk HD-2026...)
echo.

echo [3/4] Alias 'tc' registrieren (alle Ticket-Commits)
git config --global alias.tc "!git log --oneline --all --grep=HD-"
if %errorlevel% neq 0 (
    echo FEHLER: Alias 'tc' konnte nicht gesetzt werden.
    pause
    exit /b 1
)
echo OK: Alias 'tc' gesetzt. (Aufruf: git tc)
echo.

echo [4/4] Alias 'tka' registrieren (alle Ticket-Commits)
git config --global alias.tka "!git log --oneline --all"
if %errorlevel% neq 0 (
    echo FEHLER: Alias 'tka' konnte nicht gesetzt werden.
    pause
    exit /b 1
)
echo OK: Alias 'tka' gesetzt. (Aufruf: git tka)
echo Dieses Command liefert extrem viel Ergbnisse. Lieber nicht benutzen.
echo.

echo ============================================================
echo   Fertig! Alle Git-Befehle wurden erfolgreich eingerichtet.
echo ============================================================
echo.
echo   Verfuegbare Befehle:
echo     git tk HD-2026...  - Suche nach Ticket-ID
echo     git tc             - Alle Ticket-Commits anzeigen
echo     git tka            - Alle Commits anzeigen
echo.

pause
