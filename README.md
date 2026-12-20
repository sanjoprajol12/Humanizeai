# HumanWrite AI

This local Laravel 13 and Vue 3 workspace was reconstructed from the visible development conversation. It has a fresh private PostgreSQL database and a new application key. No prior accounts, documents or personal adapters are included.

## Start and stop

Run the following commands from the project root in separate terminals, starting the frontend first so it can bring up the private PostgreSQL cluster. Redis should also be available locally.

    (cd frontend && pnpm dev)
    (cd backend && PHP_INI_SCAN_DIR=":$PWD/php" php artisan serve --host=127.0.0.1 --port=8000)
    (cd backend && php artisan queue:work training --queue=training --sleep=2 --tries=1 --timeout=1800 --memory=256)

Open http://127.0.0.1:5197 and create an account. The third terminal is required for training jobs. Restart the worker after PHP changes.

When you want to free RAM, run the following from the project root after current jobs finish.

    ./stop.sh

This stops the development servers, training worker and private PostgreSQL cluster. It leaves shared Redis and all application files intact. Inference processes release their weights on exit.

## Local data

The PostgreSQL 18 cluster under .pgdata uses peer authentication over a private Unix socket on port 55439 with TCP disabled. Start manually from the project root if needed.

    /usr/lib/postgresql/18/bin/pg_ctl -D .pgdata -l "$PWD/.pgdata/log" -o "-k $PWD/.pgdata -h '' -p 55439" start

Keep the repository, private data, credentials, adapters and model files outside publicly served directories. Only expose backend/public and the compiled frontend. This setup is for trusted local use. Back up the database separately while running with pg_dump and save private training files separately if you need them. A source archive does not include them.

## Installation from source

Install poppler-utils for PDF reading. Use PHP 8.3 with PostgreSQL, Redis and SQLite extensions, Composer, PostgreSQL, Redis, Node 24, pnpm 12 and Python. Configure the database and Redis settings in backend/.env before migrating.

    cd backend
    composer install
    cp .env.example .env
    php artisan key:generate
    php artisan migrate
    cd ../frontend
    pnpm install --frozen-lockfile
    cd ../ai-service
    npm ci --ignore-scripts
    mkdir -p models
    curl -fL --retry 4 https://huggingface.co/Qwen/Qwen2.5-3B-Instruct-GGUF/resolve/7dabda4d13d513e3e842b20f0d435c732f172cbe/qwen2.5-3b-instruct-q4_k_m.gguf -o models/qwen2.5-3b-instruct-q4_k_m.gguf.part
    node verify-model.mjs 3b --install

For the optional smaller model use Qwen/Qwen2.5-0.5B-Instruct-GGUF file qwen2.5-0.5b-instruct-q4_k_m.gguf as models/qwen.gguf.part and run node verify-model.mjs 0.5b --install. Set LOCAL_MODEL=0.5b and restart Laravel to use it. Default LOCAL_MODEL=3b runs on CPU using node-llama-cpp. No API key is required. AI_PROVIDER=openai explicitly enables external generation using OPENAI_API_KEY and OPENAI_MODEL. There is no automatic cloud fallback.

## Writing and training

Save drafts before navigating away. Each save adds a revision. Deleting a document removes its versions and feedback. Choose any installed local model in the workspace. Your choice is remembered in the browser. Check my writing lists corrections to accept or ignore one at a time and saves nothing by itself. Light is the default and only corrects mistakes. Balanced edits for flow and Advanced rewrites for structure.

Refining works one paragraph at a time. Each rewrite is checked for changed numbers, names, quotations, references, negations and words such as may or must. A failed check is retried with the reason, up to three times. If it still fails, your paragraph stays and What changed shows the reason and the AI version, which you can still choose. The checks count words, so they cannot see every change of meaning. Always review the output.

A refinement stops after LOCAL_SECONDS (100 by default) and reports the paragraphs it did not reach, so refine long documents a few paragraphs at a time. LOCAL_GPU=vulkan uses a graphics card. On a laptop with two, set GGML_VK_VISIBLE_DEVICES to the number of the faster one. The texts and temperatures of the three levels are in ai-service/levels.json.

Training opens a private studio. Auto Train collects up to 100 long passages per run, each about 800 to 2,000 characters, from Wikipedia, Wikinews and Wikisource books, either at random or on a topic, or upload a PDF or TXT book or article. Pages are read as they stood at the end of 2018, before AI writing was common. An upload adds up to 100 passages per run. Collecting 100 can take over an hour. Training takes about 10 seconds per long pair and blocks refinement until it ends. Drafts whose numbers or references differ from the source are skipped. Only the topic is sent to those sites, and uploads stay on this machine. Upload only text you wrote, have permission to train on, or that is in the public domain. Wikipedia and Wikinews text needs attribution, so keep the source links if you share the data. Scanned PDFs need OCR first. Internet access is needed for article collection. Check each pair before approving. No draft is automatically used for training. Assign separate documents to train, validation and test. If automatic training is selected, the last review starts fitting once every split has approved material. You can activate a candidate or restore the default writer. See [training details](training/README.md).

## Checks

Run php artisan test from backend, pnpm test and pnpm build from frontend, node --test from ai-service and .venv/bin/python -m unittest from training. Browser tests use the development servers and create test accounts, so use an isolated test database. To run beside the real app, start a second backend on another port and a second frontend with API_URL set to it, then set E2E_URL to that frontend. Set CHROME_PATH for local Chromium, TEST_LOCAL_MODEL=1 for CPU inference, TEST_ADAPTER=1 for synthetic training and TEST_ARTICLES=1 for online article collection. Run pnpm e2e --workers=1.

To measure writing quality after changing a prompt, a check or a model, run node evaluation/run.mjs evaluation/results/name.json, with --gpu vulkan if available. It runs the real model over 59 passages. To compare models in detail, run evaluation/compare.mjs for each one and evaluation/score.mjs on the results. Read the results as well as the table. Never train on these passages.

[API contracts](docs/api/openapi.json) use same-origin session cookies. Fetch /sanctum/csrf-cookie and send the decoded XSRF-TOKEN cookie as X-XSRF-TOKEN for writes.
