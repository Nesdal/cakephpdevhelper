# CodeExplorer - CakePHP 5 Codebase Analyzer

A standalone local developer tool that analyzes CakePHP 5 codebases without executing any of the target project's code.

![CodeExplorer](https://img.shields.io/badge/PHP-8.2+-blue)
![Vue](https://img.shields.io/badge/Vue-3-green)
![License](https://img.shields.io/badge/License-MIT-yellow)

## Features

- 📂 **File Explorer** - Browse any CakePHP 5 project structure
- 📝 **Code Viewer** - Syntax-highlighted code viewing with PHP structure analysis
- 📊 **Flowcharts** - AST-based Mermaid flowcharts for methods and controllers
- 🔗 **Dependency Graphs** - Interactive Cytoscape.js visualization of class relationships
- 🤖 **AI Analysis** - Local LLM-powered code explanations via Ollama

## Prerequisites

- PHP 8.2+
- Composer
- Node.js 18+ and npm
- [Ollama](https://ollama.ai/) (for AI features)

## Quick Start

### 1. Clone and Setup

```bash
cd code-explorer
```

### 2. Install Backend Dependencies

```bash
cd backend
composer install
```

### 3. Install Frontend Dependencies

```bash
cd ../frontend
npm install
```

### 4. Start Ollama (for AI features)

```bash
# Install Ollama from https://ollama.ai/
# Then pull a model and start the server:
ollama pull llama3.2
ollama serve
```

### 5. Start the Backend Server

```bash
cd backend
composer start
# Or manually:
php -S localhost:8080 -t public
```

### 6. Start the Frontend Dev Server

```bash
cd frontend
npm run dev
```

### 7. Open in Browser

Navigate to `http://localhost:5173`

## Usage

1. **Select a Project**: Click "Select Project" and enter the path to your CakePHP 5 project
2. **Browse Files**: Use the file explorer to navigate the project structure
3. **View Code**: Click any file to view its contents with syntax highlighting
4. **Analyze Structure**: PHP files automatically show class/method structure
5. **Generate Flowcharts**: Switch to the Flowchart tab to see visual representations
6. **View Dependencies**: The Dependencies tab shows class relationships
7. **AI Analysis**: Use the AI tab to get intelligent code explanations

## API Endpoints

### Project Management

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/project` | Get current project status |
| POST | `/api/project` | Set project path |
| DELETE | `/api/project` | Clear current project |
| POST | `/api/project/validate` | Validate a path |
| GET | `/api/project/classes` | Get CakePHP classes |

### File Operations

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/files/list` | List directory contents |
| GET | `/api/files/content` | Get file content |
| GET | `/api/files/search` | Search PHP files |

### Code Analysis

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/analysis/parse` | Parse PHP file structure |
| GET | `/api/analysis/flowchart/method` | Get method flowchart |
| GET | `/api/analysis/flowchart/controller` | Get controller flowchart |
| GET | `/api/analysis/dependencies/file` | Get file dependencies |
| GET | `/api/analysis/dependencies/project` | Get project-wide dependencies |

### AI Analysis

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/ai/status` | Check Ollama availability |
| POST | `/api/ai/explain` | Explain code |
| POST | `/api/ai/refactor` | Get refactoring suggestions |
| POST | `/api/ai/risks` | Analyze potential risks |
| POST | `/api/ai/analyze` | Full comprehensive analysis |

## Example Outputs

### Mermaid Flowchart (Method Flow)

```mermaid
flowchart TD
    classDef startEnd fill:#10b981,stroke:#059669,color:white
    classDef condition fill:#f59e0b,stroke:#d97706,color:white
    classDef statement fill:#3b82f6,stroke:#2563eb,color:white
    
    N0(["🚀 Start: index()"]):::startEnd
    N1["$users = $this->Users->find()"]:::statement
    N2{{"If: $this->request->is('post')"}}:::condition
    N3["Then block"]:::statement
    N4(["🏁 End"]):::startEnd
    
    N0 --> N1
    N1 --> N2
    N2 -->|true| N3
    N3 --> N4
    N2 -->|false| N4
```

### Dependency Graph JSON

```json
{
  "nodes": [
    { "id": "UsersController", "type": "controller", "file": "src/Controller/UsersController.php" },
    { "id": "UsersTable", "type": "table", "file": "src/Model/Table/UsersTable.php" },
    { "id": "User", "type": "entity", "file": "src/Model/Entity/User.php" },
    { "id": "AppController", "type": "controller", "external": false }
  ],
  "edges": [
    { "source": "UsersController", "target": "AppController", "type": "extends" },
    { "source": "UsersController", "target": "UsersTable", "type": "uses" },
    { "source": "UsersTable", "target": "User", "type": "uses" }
  ]
}
```

## Architecture

```
code-explorer/
├── backend/                    # PHP Backend (Slim Framework)
│   ├── public/
│   │   └── index.php          # Entry point
│   ├── config/
│   │   └── routes.php         # API routes
│   ├── src/
│   │   ├── Controllers/       # API controllers
│   │   ├── Services/          # Business logic
│   │   │   ├── FileScanner.php
│   │   │   ├── ASTParser.php
│   │   │   ├── FlowchartGenerator.php
│   │   │   ├── DependencyMapper.php
│   │   │   └── OllamaService.php
│   │   └── Middleware/        # HTTP middleware
│   ├── storage/               # Project config storage
│   └── composer.json
│
├── frontend/                   # Vue.js Frontend
│   ├── src/
│   │   ├── components/
│   │   │   ├── ProjectPicker.vue
│   │   │   ├── FileExplorer.vue
│   │   │   ├── CodeViewer.vue
│   │   │   ├── FlowchartViewer.vue
│   │   │   ├── DependencyGraph.vue
│   │   │   ├── AIPanel.vue
│   │   │   └── StatusBar.vue
│   │   ├── stores/
│   │   │   └── project.js     # Pinia store
│   │   ├── api/
│   │   │   └── index.js       # API client
│   │   ├── App.vue
│   │   └── main.js
│   ├── package.json
│   ├── vite.config.js
│   └── tailwind.config.js
│
└── README.md
```

## Security

⚠️ **Important Security Notes:**

- This tool **NEVER** executes code from the target project
- It only **reads** files as static text
- No database connections are made to the target project
- No modifications are made to the target project
- The AST parser only analyzes syntax, never evaluates

## Configuration

### Backend

The backend stores the current project path in `backend/storage/project.json`. This persists between sessions.

### AI Server Configuration

By default, the AI service connects to `http://localhost:11434` (Ollama default).

To use a different AI server (like LM Studio or a remote server), set the environment variable:

```bash
# For LM Studio (default port 1234)
export AI_API_URL=http://localhost:1234

# For a remote server
export AI_API_URL=http://your-server:1234
```

Or modify directly in `backend/src/Services/OllamaService.php`.

Recommended models:
- `llama3.2` - Good balance of speed and quality
- `codellama` - Optimized for code analysis
- `mistral` - Fast responses

## Troubleshooting

### Backend won't start

```bash
# Check PHP version
php -v  # Should be 8.2+

# Install dependencies
cd backend && composer install
```

### Frontend won't start

```bash
# Check Node version
node -v  # Should be 18+

# Clear node_modules and reinstall
cd frontend
rm -rf node_modules
npm install
```

### Ollama not connecting

```bash
# Check if Ollama is running
curl http://localhost:11434/api/tags

# Start Ollama
ollama serve

# Pull a model if none exist
ollama pull llama3.2
```

### CORS Issues

The backend includes CORS middleware. If you're running on different ports, ensure the frontend's proxy is configured correctly in `vite.config.js`.

## Development

### Running Tests

```bash
# Backend tests
cd backend
./vendor/bin/phpunit

# Frontend tests (if configured)
cd frontend
npm test
```

### Building for Production

```bash
# Build frontend
cd frontend
npm run build

# The built files will be in frontend/dist/
```

## License

MIT License - See LICENSE file for details.

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Submit a pull request

## Credits

- [nikic/php-parser](https://github.com/nikic/PHP-Parser) - PHP AST parsing
- [Slim Framework](https://www.slimframework.com/) - PHP micro framework
- [Vue.js](https://vuejs.org/) - Frontend framework
- [Mermaid.js](https://mermaid.js.org/) - Flowchart generation
- [Cytoscape.js](https://js.cytoscape.org/) - Graph visualization
- [Ollama](https://ollama.ai/) - Local AI models

