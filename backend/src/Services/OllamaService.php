<?php

declare(strict_types=1);

namespace CodeExplorer\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class OllamaService
{
    private Client $client;
    private string $baseUrl;
    private string $model;

    public function __construct(
        ?string $baseUrl = null,
        string $model = 'default'
    ) {
        // Use environment variable, or fall back to localhost
        $baseUrl = $baseUrl ?? getenv('AI_API_URL') ?: 'http://localhost:11434';
        $this->baseUrl = $baseUrl;
        $this->model = $model;
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => 120.0,
        ]);
    }

    public function setModel(string $model): void
    {
        $this->model = $model;
    }

    public function isAvailable(): bool
    {
        try {
            $response = $this->client->get('/v1/models');
            return $response->getStatusCode() === 200;
        } catch (GuzzleException $e) {
            return false;
        }
    }

    public function getAvailableModels(): array
    {
        try {
            $response = $this->client->get('/v1/models');
            $data = json_decode($response->getBody()->getContents(), true);
            
            return array_map(function ($model) {
                return [
                    'name' => $model['id'] ?? $model['name'] ?? 'unknown',
                    'size' => $model['size'] ?? null,
                    'modified' => $model['created'] ?? null,
                ];
            }, $data['data'] ?? []);
        } catch (GuzzleException $e) {
            return [];
        }
    }

    public function explainCode(string $code, string $filePath, ?string $methodName = null): array
    {
        $prompt = $this->buildExplainPrompt($code, $filePath, $methodName);
        
        try {
            $response = $this->generate($prompt);
            
            return [
                'success' => true,
                'explanation' => $response,
                'model' => $this->model,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'model' => $this->model,
            ];
        }
    }

    public function suggestRefactoring(string $code, string $filePath): array
    {
        $prompt = $this->buildRefactorPrompt($code, $filePath);
        
        try {
            $response = $this->generate($prompt);
            
            return [
                'success' => true,
                'suggestions' => $response,
                'model' => $this->model,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'model' => $this->model,
            ];
        }
    }

    public function analyzeRisks(string $code, string $filePath): array
    {
        $prompt = $this->buildRiskPrompt($code, $filePath);
        
        try {
            $response = $this->generate($prompt);
            
            return [
                'success' => true,
                'risks' => $response,
                'model' => $this->model,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'model' => $this->model,
            ];
        }
    }

    public function fullAnalysis(string $code, string $filePath, ?string $methodName = null): array
    {
        $prompt = $this->buildFullAnalysisPrompt($code, $filePath, $methodName);
        
        try {
            $response = $this->generate($prompt);
            
            return [
                'success' => true,
                'analysis' => $response,
                'model' => $this->model,
                'filePath' => $filePath,
                'methodName' => $methodName,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'model' => $this->model,
            ];
        }
    }

    private function generate(string $prompt): string
    {
        try {
            // Use OpenAI-compatible chat completions endpoint
            $response = $this->client->post('/v1/chat/completions', [
                'json' => [
                    'model' => $this->model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are an expert PHP and CakePHP 5 developer. Analyze code thoroughly and provide clear, actionable insights.'
                        ],
                        [
                            'role' => 'user',
                            'content' => $prompt
                        ]
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 2048,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            
            // OpenAI format response
            if (isset($data['choices'][0]['message']['content'])) {
                return trim($data['choices'][0]['message']['content']);
            }
            
            throw new \RuntimeException('Invalid response from AI server');
        } catch (GuzzleException $e) {
            throw new \RuntimeException('Failed to communicate with AI server: ' . $e->getMessage());
        }
    }

    private function buildExplainPrompt(string $code, string $filePath, ?string $methodName): string
    {
        $context = $methodName 
            ? "Focus specifically on the method `{$methodName}`." 
            : "Analyze the entire file.";

        return <<<PROMPT
You are analyzing a CakePHP 5 code file.

File: {$filePath}
{$context}

Please explain what this code does. Your explanation should include:

1. **Purpose**: What is the main responsibility of this class/method?
2. **Key Logic**: Walk through the important logic flow
3. **Dependencies**: What other classes or services does this code depend on?
4. **CakePHP Conventions**: Does it follow CakePHP 5 conventions properly?

Here is the code:

```php
{$code}
```

Provide a clear, developer-friendly explanation.
PROMPT;
    }

    private function buildRefactorPrompt(string $code, string $filePath): string
    {
        return <<<PROMPT
You are analyzing a CakePHP 5 code file for potential refactoring opportunities.

File: {$filePath}

Please analyze this code and suggest refactoring improvements. Consider:

1. **Code Organization**: Can the code be better organized?
2. **SOLID Principles**: Does the code violate any SOLID principles?
3. **CakePHP Best Practices**: Are there CakePHP 5 features that could improve this code?
4. **Performance**: Are there any obvious performance improvements?
5. **Readability**: Can the code be made more readable?

Here is the code:

```php
{$code}
```

Provide specific, actionable refactoring suggestions with code examples where helpful.
PROMPT;
    }

    private function buildRiskPrompt(string $code, string $filePath): string
    {
        return <<<PROMPT
You are analyzing a CakePHP 5 code file for potential risks and issues.

File: {$filePath}

Please identify any potential risks or issues in this code:

1. **Security Risks**: SQL injection, XSS, CSRF, authentication/authorization issues
2. **Error Handling**: Missing try-catch blocks, unhandled edge cases
3. **Data Validation**: Missing or insufficient input validation
4. **Race Conditions**: Potential concurrency issues
5. **Memory/Performance**: Potential memory leaks or performance bottlenecks
6. **Deprecated Features**: Use of deprecated PHP or CakePHP features

Here is the code:

```php
{$code}
```

List each risk with its severity (High/Medium/Low) and suggest how to address it.
PROMPT;
    }

    private function buildFullAnalysisPrompt(string $code, string $filePath, ?string $methodName): string
    {
        $context = $methodName 
            ? "Focus specifically on the method `{$methodName}`." 
            : "Analyze the entire file.";

        return <<<PROMPT
You are an expert CakePHP 5 developer analyzing a code file.

File: {$filePath}
{$context}

Please provide a comprehensive analysis with the following sections:

## 1. Overview
What does this code do? What is its purpose in the application?

## 2. Responsibilities
List the key responsibilities of this class/method.

## 3. Dependencies
What other classes, services, or external resources does this code depend on?

## 4. Code Quality Assessment
Rate the code quality and explain why:
- Readability (1-5)
- Maintainability (1-5)
- CakePHP Convention Adherence (1-5)

## 5. Potential Issues
Identify any bugs, security risks, or problematic patterns.

## 6. Refactoring Suggestions
Provide specific improvements that could be made.

## 7. Summary
A brief 2-3 sentence summary for quick reference.

Here is the code:

```php
{$code}
```

Provide a thorough, professional analysis.
PROMPT;
    }
}
