@echo off
echo Starting Python AI Engine (FastAPI) on port 8002...
call backend_ai\.venv\Scripts\activate.bat
uvicorn backend_ai.api.main:app --host 127.0.0.1 --port 8002 --reload
