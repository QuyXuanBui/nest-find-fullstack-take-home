# NestFind — Take-Home Engineering Challenge Documentation

**Position:** Full-Stack & AI Engineer  
**Tech Stack:** Laravel 13 (Sail / Docker Backend), ReactJS (Frontend Matrix), Tailwind CSS (Styling Layer), Gemini 1.5 Flash via Google AI SDK (Semantic Intelligence)

---

## 1. Product & Scope Definition

### 1.1 Problem Statement & Rationale

Traditional property and rental platforms rely heavily on deterministic, rigid parametric search parameters (dropdown menus, date pickers, numeric counters, and binary option checkboxes). While effective for highly structured criteria, these systems break down when faced with **nuanced, qualitative, situational, and natural human behaviors**.

By reviewing the provided `nestfind.jpg` user interface, users are constrained to searching purely by City, Check-in/Check-out dates, and Guest counts. If a user has a specific situational requirement — such as _"a quiet studio apartment in Ba Dinh with a sunlit balcony suitable for remote work under $50/night"_ — they are forced to manually enter the broad location, iterate through dozens of generic product listing cards, open multiple detail pages, and meticulously parse textual property descriptions to confirm compatibility. This creates immense cognitive friction and leads to potential user drop-off.

**The Solution:** The **AI Smart Search Bar** transforms the primary search interface on the `nestfind.jpg` layout into a Natural Language User Interface (NLUI). It processes unstructured queries, extracts deep semantic constraints, normalizes variations (such as currencies and local accents), and translates them into machine-readable parameters.

### 1.2 System Assumptions

- **Data Layer Richness:** The underlying data collection layer contains rich description data fields or descriptive meta-tags detailing qualitative property factors (e.g., specific ambiance traits, quiet zones, work configurations).
- **Target Demographics:** The platform caters significantly to modern digital nomads, business travelers, and younger demographics who choose accommodations based on lifestyle compatibility over simple bedroom counts.
- **Network Infrastructure:** The system possesses high-availability internet connections to regional LLM edge APIs, and low-cost mini models can be leveraged effectively to minimize overhead.

### 1.3 User Intent & Logic Extraction Mapping

When unstructured user search strings are entered into the React client, tokens are semantically classified and strictly bound to precise database schema constraints:

| User Input Phrase                   | Extracted Field     | Downstream Database & Logic Mapping                          |
| :---------------------------------- | :------------------ | :----------------------------------------------------------- |
| `"studio"`                          | `property_type`     | `WHERE property_type = 'Studio'`                             |
| `"Ba Dinh"`                         | `location_district` | `WHERE location_district LIKE '%Ba Dinh%'`                   |
| `"under $50"`                       | `max_price`         | `WHERE price_per_night <= 50`                                |
| `"with a balcony"`, `"remote work"` | `tags` (Amenities)  | `WHERE JSON_CONTAINS(amenities, '["balcony", "workspace"]')` |

---

## 2. Architecture & System Design

### 2.1 The Technical Decoupled Blueprint

The application operates on a clean, scalable architectural pattern optimized for performance, security, and velocity:

- **Frontend Layer (ReactJS & Tailwind CSS):** Renders pixel-perfect, highly performant UI views mirroring the pastel aesthetic, rounded card borders, and badge tracking seen on the `nestfind.jpg` visual.
- **Backend Layer (Laravel Application Engine via Sail):** Containerized infrastructure handling API search requests, orchestrating secure client-to-LLM communications, evaluating data mapping bounds, and using Eloquent ORM to safely construct executable queries.
- **AI Processing Agent Layer:** Utilizes **Gemini 1.5 Flash** running in forced **JSON Schema Mode** with a minimal temperature context to ensure 100% deterministic, machine-readable parameter responses.
- **Storage Layer (Relational Database):** Containerized MySQL server storing indexed rows for speed, leveraging natively supported `JSON` field vectors to query tags seamlessly.

### 2.2 System Architecture Workflow Diagram

```
[ User types natural text string into main Search Bar ]
                           │
                           ▼
         (1) Frontend View (React Component Grid)
                           │  ⚡ Triggers Axios POST with text payload
                           ▼
     (2) Backend API Routing (Laravel Sail Container)
                           │  🔒 Wraps string inside isolated System Prompt Matrix
                           ▼
    (3) Intelligent Parsing Agent (Gemini 1.5 Flash Engine)
                           │  📦 Outputs normalized JSON schema (No conversational padding)
                           ▼
    (4) Dynamic Query Construction (Eloquent Builder)
                           │  🔍 Translates keys directly into strict SQL statements
                           ▼
       (5) Containerized Storage Layer (MySQL Service)
                           │  💾 Executes rapid indexed filter queries
                           ▼
          (6) Parsed Payload Data Output (Client Update)
                           │  🎨 Updates collection states & auto-selects UI badges
                           ▼
[ UI renders the exact matched property listings cards immediately ]
```

### 2.3 Client-Side State Management

To guarantee predictable UI behavior and zero layout shift, state inside the React architecture is divided into three distinct segments:

1. `listings`: A synchronized collection array holding active accommodation data cards fetched from database operations.
2. `isAiLoading`: A localized lifecycle tracking boolean used to safely mount visual block structural skeleton frames while processing LLM latency loops.
3. `aiFilters`: An entity object capturing structural details interpreted by the AI Agent layer. This object allows the system to automatically trigger physical CSS indicator badges on screen, showing the user exactly what parameters the system detected in their search text.

---

## 3. Implementation Blueprint

### 3.1 Database Migration Schema Blueprint

```php
Schema::create('listings', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->enum('property_type', ['Studio', 'Apartment', 'House', 'Villa']);
    $table->string('location_city');
    $table->string('location_district');
    $table->decimal('price_per_night', 8, 2);
    $table->integer('beds')->default(1);
    $table->integer('baths')->default(1);
    $table->float('rating')->default(5.0);
    $table->integer('review_count')->default(0);
    $table->string('thumbnail_url');
    $table->json('amenities'); // E.g., ["pool", "balcony", "workspace", "quiet"]
    $table->timestamps();
});
```

### 3.2 System Prompt & Operational Matrix

The following exact structural layout prompt is bound within the service execution layer:

```text
Task: Extract structured filtering criteria from the user's natural text string.
Output Constraint: Return exactly ONE valid JSON object matching the schema. No markdown wrapping. No conversational filler text.

Target Schema:
{
  "location": string|null,
  "property_type": "Studio"|"Apartment"|"House"|"Villa"|null,
  "max_price": number|null,
  "min_price": number|null,
  "guests": number|null,
  "tags": string[] // Subset of ["pool", "balcony", "pet-friendly", "quiet", "workspace", "budget-friendly", "top-rated"]
}

Rule: If prices are supplied in VNĐ, dynamically convert to USD using an operational exchange rate index ($1 = 25,000 VNĐ).
```

---

## 4. Setup Instructions

This full-stack project is built using Laravel 13 (Backend API), ReactJS with TypeScript (Frontend SPA) powered by React Router for client-side navigation, and Tailwind CSS v4 for modern, utility-first styling. The entire development environment is containerized using Docker (Laravel Sail).

### 4.1 Prerequisites

Before getting started, ensure your local machine has the following installed:

- Docker Desktop (Running and initialized)
- Git (For version control).

Note: You do not need PHP, Composer, or Node.js installed on your local host machine. Docker handles everything.

### 4.2 First-Time Setup (Laravel Sail)

1. Navigate into the backend root directory:
    ```bash
    cd nest-find-fullstack-take-home
    ```
2. Initialize the application environment file:
    ```bash
    cp .env.example .env
    ```
3. Open your `.env` file, ensure the database block uses the Sail defaults, and append your Gemini credentials:

    ```env
    DB_CONNECTION=mysql
    DB_HOST=mysql
    DB_PORT=3306
    DB_DATABASE=laravel
    DB_USERNAME=sail
    DB_PASSWORD=password
    ```

4. Install PHP dependencies using a small temporary runtime container (so you don't need local PHP/Composer):
    ```bash
    docker run --rm \
        -u "$(id -u):$(id -g)" \
        -v "$(pwd)":/var/www/html \
        -w /var/www/html \
        laravelsail/php84-composer:latest \
        composer install --ignore-platform-reqs
    ```
5. Configure the sail alias permanently (Recommended)
   To prevent zsh: command not found: sail errors, add the shortcut alias to your shell configuration (configured here for Zsh):

    ```bash
     echo "alias sail='[ -f sail ] && sh sail || vendor/bin/sail'" >> ~/.zshrc
     source ~/.zshrc
    ```

6. Boot up the Laravel Sail orchestration containers in detached mode:
    ```bash
    sail up -d
    ```
7. Generate the application encryption key inside the running container environment:
    ```bash
    sail artisan key:generate
    ```
8. Execute database migrations and seed the database with mock `listings` entries context:

    ```bash
    sail artisan migrate --seed
    ```

    The backend API ecosystem is now available and hosted at `http://localhost`.

9. Install Frontend Dependencies (React & Tailwind v4)
   Warning: Always run this via sail to prevent OS architecture conflicts (Native Binding errors).

    ```bash
     sail npm install
    ```

10. Start the frontend compilation server (Vite)
    ```bash
    sail npm run dev
    ```

You can now access the project via: `http://localhost`

### 4.3 Daily Development Workflow

Every time you open the project to start coding, run these two steps:

1. Spin up the core backend and database containers

    ```bash
     sail up -d
    ```

    (To stop the containers completely when you're done: sail down)

2. Start the frontend compilation server (Vite)
    ```bash
    sail npm run dev
    ```

Keep this terminal window open. You can now access the project via:

🌐 Main Web App (Laravel + React): http://localhost

🗄️ MySQL Database Port: localhost:3306 (User: sail | Pass: password)

### Quick Cheatsheet

Always prefix your commands with sail to ensure code execution is consistent inside the Docker environment:

- Install a new PHP/Composer package: sail composer require <package-name>
- Install a new Frontend/NPM package: sail npm install <package-name>
- Create a new Database Migration: sail artisan make:migration <migration_name>
- Wipe the database and rerun all migrations from scratch: sail artisan migrate:fresh
- Clear Vite's compilation cache: sail artisan vite:clean

---

## 5. Testing, Validation & Long-Term Roadmap

### 5.1 Testing & Validation Methodology

- **Functional Integrity:** Automated unit assertions verify that explicit API calls mapping exact parametric properties (e.g., `/api/v1/listings?type=Studio`) match standard predictable bounds.
- **AI Extraction Exception Handling:** To shield production databases against structural structural mutations or anomalies, the agent uses full structural serialization validation. If an incoming LLM string payload structure fails schema parsing, a `try-catch` exception block overrides the operational failure, logs standard telemetry alerts, and gracefully degrades into a baseline SQL full-text fallback routine.
- **Performance Tuning (Latency Handling):** Gemini 1.5 Flash is selected due to its remarkable token processing speeds. Models are executed with `temperature = 0.1` and configured with a capped token limit, keeping round-trip processing speeds tightly bounded at $T \le 1200	ext{ms}$.

### 5.2 Production Evaluation & Long-Term Roadmap

- **Behavior Optimization Tracking:** Integrate dedicated analytical telemetry middleware platforms (such as LangSmith or Helicone) to observe ongoing parameter prediction accuracy, monitor processing latency drift, and gauge active billing token burn rates.
- **Eliminating Data Hallucinations:** Because of this architecture's strict decoupling, the AI Agent never touches or hallucinates database rows. The AI operates entirely as an **Intent & Entity Translator**, converting text into static SQL filter variables. If an option does not exist within the physical relational storage index, the engine safely returns zero records instead of arbitrary fake matching properties.
- **Horizontal Scalability Execution:** To protect infrastructure under peak volume conditions, implement an edge-caching layer using Redis. Incoming natural language queries can be run against a vector embedding model to perform similarity checking. If an incoming text string shares an identical semantic intent signature with a recently run query, skip the LLM network request entirely and pull data directly from the cache for sub-millisecond response times.
