@echo off
rem Double-click to get the newest MOdred and update the database. Start MySQL first.
(
  cd /d "%~dp0"
  git pull
  for %%S in (sql\update-*.sql) do "C:\xampp\mysql\bin\mysql.exe" -u root < "%%S"
  echo.
  echo Finished. If you see no error above, refresh the website with Ctrl+F5.
  pause
)
